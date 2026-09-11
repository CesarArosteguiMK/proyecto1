<?php

namespace Services;

use Models\Candidatos;
use Models\FadRrhh;
use Models\FadRrhhPersona;

final class FadRrhhService
{
    private ?FadRrhhPortalClient $client;
    private FadRrhhTemplateCatalog $templates;
    private ?string $accessToken = null;

    public function __construct(?FadRrhhPortalClient $client = null, ?FadRrhhTemplateCatalog $templates = null)
    {
        $this->client = $client;
        $this->templates = $templates ?? new FadRrhhTemplateCatalog();
    }

    public function configuracion(): array
    {
        $enabled = $this->envBool('FAD_RRHH_ENABLED');
        $enforce = $this->envBool('FAD_RRHH_ENFORCE_SIGNED');
        $relayStatus = $this->candidateRelayConfigurationStatus();
        $connectionRequired = [
            'username' => trim((string) getenv('FAD_RRHH_USERNAME')),
            'password' => trim((string) getenv('FAD_RRHH_PASSWORD')),
        ];
        $flowRequired = [
            'country_id' => $this->positiveId('FAD_RRHH_COUNTRY_ID'),
            'requisition_type_id' => $this->positiveId('FAD_RRHH_REQUISITION_TYPE_ID'),
            'sign_time_id' => $this->positiveId('FAD_RRHH_SIGN_TIME_ID'),
        ];
        $templateCatalog = $this->templates->publicCatalog();
        $approvedTemplates = array_values(array_filter(
            $templateCatalog,
            static fn(array $template): bool => !empty($template['approved'])
        ));
        $connectionReady = $enabled
            && count(array_filter($connectionRequired, static fn($value) => $value === '')) === 0;
        $flowReady = $connectionReady
            && count(array_filter($flowRequired, static fn($value) => $value === null)) === 0
            && count($approvedTemplates) > 0
            && $relayStatus['ready'];
        $flowMissing = array_keys(array_filter($flowRequired, static fn($value) => $value === null));
        if (!$approvedTemplates) {
            $flowMissing[] = 'approved_template';
        }
        if (!$relayStatus['ready']) {
            $flowMissing[] = 'candidate_relay';
        }

        return [
            'enabled' => $enabled,
            'enforce_signed' => $enforce,
            'ine_verification' => $this->ineVerificationEnabled(),
            'auth_mode' => 'portal_bootstrap',
            'api_ready' => $connectionReady,
            'flow_ready' => $flowReady,
            'flow_missing' => $flowMissing,
            'candidate_relay_ready' => $relayStatus['ready'],
            'templates' => $templateCatalog,
            'mode' => $enforce ? 'fad_required' : ($enabled ? 'fad_observation' : 'preparation'),
            'portal_url' => 'https://clientes.firmaautografa.com/home',
        ];
    }

    public function preparar(int $idCandidato, ?int $idUsuario = null): array
    {
        $candidateResult = Candidatos::getById($idCandidato);
        if (empty($candidateResult['success']) || empty($candidateResult['datos'])) {
            throw new \RuntimeException('Candidato no encontrado.');
        }
        $candidate = $candidateResult['datos'];
        $blockers = [];
        if (!filter_var(trim((string) ($candidate['email'] ?? '')), FILTER_VALIDATE_EMAIL)) {
            $blockers[] = 'El candidato no tiene un correo válido.';
        }
        if (strlen(preg_replace('/\D+/', '', (string) ($candidate['telefono'] ?? ''))) < 10) {
            $blockers[] = 'El candidato no tiene un teléfono válido.';
        }

        $record = FadRrhh::preparar($idCandidato, $idUsuario);
        return $this->withCandidateTemplates($this->estadoDesdeRegistro($record, $blockers), $candidate);
    }

    public function estado(int $idCandidato): array
    {
        $state = $this->estadoDesdeRegistro(FadRrhh::obtenerPorCandidato($idCandidato));
        $candidateResult = Candidatos::getById($idCandidato);
        if (!empty($candidateResult['success']) && !empty($candidateResult['datos'])) {
            return $this->withCandidateTemplates($state, $candidateResult['datos']);
        }
        return $state;
    }

    public function vincular(
        int $idCandidato,
        string $requisitionId,
        ?string $documentId,
        ?string $signerId,
        ?string $signingUrl,
        ?int $idUsuario = null,
        ?int $expectedCycle = null
    ): array {
        $signingUrl = trim((string) $signingUrl);
        if ($signingUrl !== '') {
            $urlParts = parse_url($signingUrl);
            $host = strtolower((string) ($urlParts['host'] ?? ''));
            if (!filter_var($signingUrl, FILTER_VALIDATE_URL)
                || strtolower((string) ($urlParts['scheme'] ?? '')) !== 'https'
                || ($host !== 'firmaautografa.com' && !str_ends_with($host, '.firmaautografa.com'))) {
                throw new \InvalidArgumentException('La URL de firma debe pertenecer al dominio seguro de FAD.');
            }
        }
        $record = FadRrhh::vincularSolicitud(
            $idCandidato,
            $requisitionId,
            $documentId,
            $signerId,
            $signingUrl !== '' ? $signingUrl : null,
            $idUsuario,
            $expectedCycle
        );
        return $this->estadoDesdeRegistro($record);
    }

    public function evaluarPasoGestion(int $idCandidato): array
    {
        $config = $this->configuracion();
        if (empty($config['enforce_signed'])) {
            return self::evaluarEvidencia($config, null);
        }
        return self::evaluarEvidencia($config, FadRrhh::obtenerPorCandidato($idCandidato));
    }

    public function probarConexion(): array
    {
        $config = $this->configuracion();
        if (empty($config['api_ready'])) {
            throw new \RuntimeException('Configura y habilita las credenciales del portal FAD RRHH.');
        }
        $token = $this->token();
        $user = $this->portalClient()->getCurrentUser($token);
        $types = $this->portalClient()->getRequisitionTypes($token);
        $lifeTimes = $this->portalClient()->getLifeTimes($token);
        $signers = $this->portalClient()->getSigners($token, (string) $user['userId']);
        $legalSigners = [];
        foreach ($this->templates->all() as $template) {
            $name = (string) $template['legal_signer_name'];
            if (isset($legalSigners[$name])) {
                continue;
            }
            try {
                $signer = $this->findLegalSigner($signers, $name);
                $this->legalPhone($signer);
                $legalSigners[$name] = ['localizado' => true, 'contacto_completo' => true];
            } catch (\Throwable $e) {
                $legalSigners[$name] = ['localizado' => false, 'contacto_completo' => false];
            }
        }
        return [
            'conexion' => 'OK',
            'user_id_disponible' => !empty($user['userId']),
            'tipos_solicitud' => $this->safeCatalog($types),
            'vigencias' => $this->safeCatalog($lifeTimes),
            'pais_mexico_sugerido' => $this->suggestCountry($signers),
            'representantes_legales' => $legalSigners,
            'escritura_realizada' => false,
        ];
    }

    public function enviarContrato(
        int $idCandidato,
        string $pdfPath,
        string $originalName,
        string $templateCode,
        ?int $idUsuario = null,
        array $signerOverrides = [],
        array $generatedLayout = []
    ): array {
        // El relay es una precondicion de seguridad, no una mejora opcional.
        // Se valida antes de autenticar, consultar catalogos o subir el PDF.
        $this->assertCandidateRelayConfigured();
        $template = $this->templates->get($templateCode);
        if ($generatedLayout !== [] && in_array($templateCode, [
            FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION,
            FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA,
        ], true)) {
            // La posicion final se obtiene del PDF recien generado en servidor,
            // nunca de coordenadas enviadas por el navegador.
            $template = (new FadRrhhTemplateLayoutResolver())->resolve($template, $generatedLayout);
        }
        if (empty($template['approved'])) {
            throw new \RuntimeException(
                'La plantilla seleccionada todavía no tiene aprobadas sus posiciones de firma en FAD.'
            );
        }
        $config = $this->configuracion();
        if (empty($config['flow_ready'])) {
            throw new \RuntimeException('La conexión o los catálogos FAD están incompletos.');
        }
        $this->validatePdf($pdfPath);
        $this->validatePdfPageCount($pdfPath, (int) $template['expected_pages']);
        $candidateResult = Candidatos::getById($idCandidato);
        if (empty($candidateResult['success']) || empty($candidateResult['datos'])) {
            throw new \RuntimeException('Candidato no encontrado.');
        }
        $candidate = $candidateResult['datos'];
        $candidateCompany = $this->candidateCompany($candidate);
        if ($candidateCompany['company_code'] !== $template['company_code']) {
            throw new \RuntimeException(sprintf(
                'La empresa seleccionada para el candidato es %s; el contrato elegido corresponde a %s.',
                $candidateCompany['display_name'],
                $template['company_name']
            ));
        }
        $allowedTemplateCodes = array_column($this->candidateTemplates($candidate), 'code');
        if (!in_array($template['code'], $allowedTemplateCodes, true)) {
            throw new \RuntimeException(
                'El contrato elegido no corresponde al puesto del candidato. Los puestos de gestor deben usar el contrato de Gestor de Cobranza.'
            );
        }
        $email = trim((string) ($signerOverrides['email'] ?? $candidate['email'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string) ($signerOverrides['phone'] ?? $candidate['telefono'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($phone) < 10) {
            throw new \RuntimeException('El candidato necesita correo y teléfono válidos para FAD.');
        }
        $phone = substr($phone, -10);
        $fullName = trim(implode(' ', array_filter([
            $candidate['nombres'] ?? '',
            $candidate['segundo_nombre'] ?? '',
            $candidate['apellidop'] ?? '',
            $candidate['apellidom'] ?? '',
        ])));
        $legacyFadName = trim(implode(' ', array_filter([
            $candidate['nombres'] ?? '',
            $candidate['apellidop'] ?? '',
            $candidate['apellidom'] ?? '',
        ])));
        $signingOrder = $this->normalizeSigningOrder(
            (string) ($signerOverrides['signing_order'] ?? 'WORKER_FIRST')
        );
        $correctionReason = $this->correctionReason($signerOverrides);
        $cycleIntent = $this->cycleIntent($signerOverrides, $correctionReason);
        $record = FadRrhh::preparar($idCandidato, $idUsuario);
        $status = strtoupper(trim((string) ($record['estatus'] ?? FadRrhh::STATUS_DRAFT)));
        $historicalWorkerSignerId = $this->candidateHistoricalWorkerSignerId(
            $record,
            FadRrhh::historial($idCandidato),
            $cycleIntent
        );
        if ($this->isTerminalStatus($status)) {
            // Tambien rota ERROR previos a la obtencion del requisition_id.
            if ($cycleIntent === FadRrhh::CYCLE_TYPE_UPDATE && $correctionReason === null) {
                $correctionReason = 'Nueva actualización contractual';
            }
            $this->assertNewCycleAuthorized($signerOverrides, $correctionReason);
            $record = FadRrhh::iniciarNuevoCiclo($idCandidato, $idUsuario, $correctionReason, $cycleIntent);
            $status = FadRrhh::STATUS_DRAFT;
        } elseif ($status === FadRrhh::STATUS_PENDING) {
            if (($record['template_code'] ?? '') !== $template['code']) {
                throw new \RuntimeException('El candidato ya tiene una solicitud pendiente con otro tipo de contrato.');
            }
        } elseif ($status === FadRrhh::STATUS_CREATING) {
            throw new \RuntimeException($this->creationInProgressMessage($record));
        } elseif ($status !== FadRrhh::STATUS_DRAFT) {
            throw new \RuntimeException(
                'La solicitud FAD existente tiene un estado no reconocido ('
                . ($status !== '' ? $status : 'SIN ESTADO') . ').'
            );
        } elseif (trim((string) ($record['requisition_id'] ?? '')) !== '') {
            throw new \RuntimeException(
                'Existe un folio FAD en este borrador. Sincronizalo antes de intentar otro envio.'
            );
        }
        if (!empty($record['document_id'])
            && !empty($record['template_code'])
            && $record['template_code'] !== $template['code']) {
            throw new \RuntimeException('El PDF ya cargado pertenece a otra plantilla contractual.');
        }

        $fadEmail = $this->candidateRelayAddress(
            'CANDIDATE',
            $idCandidato,
            (string) $template['code'],
            (int) ($record['ciclo'] ?? 1)
        );
        if ($status === FadRrhh::STATUS_PENDING) {
            $this->assertStoredCandidateRelay($record, $fadEmail);
            $storedEmail = trim((string) ($record['correo_firma_colaborador'] ?? ''));
            $state = $this->relayStateWithAutomaticContext(
                'CANDIDATE',
                $idCandidato,
                $record,
                (string) ($record['orden_firma'] ?? $signingOrder),
                $fullName,
                $storedEmail,
                $template,
                true
            );
            return $state;
        }

        // Se persisten ambos correos antes de reservar la creacion. El modelo
        // limpia un signer_id historico cuando el alias del borrador no coincide.
        $record = FadRrhh::registrarContextoInvitacion(
            $idCandidato,
            $email,
            $signingOrder,
            $idUsuario,
            $fadEmail
        );

        $creationAttemptId = $this->creationAttemptId(
            'CANDIDATE',
            $idCandidato,
            (string) $template['code'],
            (int) ($record['ciclo'] ?? 1)
        );
        $record = FadRrhh::reclamarCreacion($idCandidato, $creationAttemptId, $idUsuario);
        $requisitionAttempted = false;
        $requisitionPersisted = false;
        $requisitionId = '';

        try {

        $token = $this->token();
        $user = $this->portalClient()->getCurrentUser($token);
        $userId = (string) $user['userId'];
        $fadSigners = $this->portalClient()->getSigners($token, $userId);
        $legalSigner = $this->findLegalSigner($fadSigners, (string) $template['legal_signer_name']);
        $legalSignerId = $this->signerIdentifier($legalSigner);
        if ($legalSignerId === '') {
            throw new \RuntimeException('El representante legal localizado en FAD no tiene signer_id.');
        }
        $record = FadRrhh::guardarContextoFirma(
            $idCandidato,
            (string) $template['code'],
            (string) $template['company_code'],
            null,
            $legalSignerId,
            null,
            null,
            $idUsuario
        );
        $documentId = trim((string) ($record['document_id'] ?? ''));
        if ($documentId === '') {
            $safePdfName = $this->safePdfName(
                $originalName,
                $idCandidato,
                (string) ($signerOverrides['upload_key'] ?? '')
            );
            $documentId = $this->findExistingDocumentId($token, $userId, $safePdfName);
            $upload = [];
            if ($documentId === '') {
                $upload = $this->portalClient()->uploadDocument(
                    $token,
                    $userId,
                    $pdfPath,
                    $safePdfName
                );
                $documentId = $this->documentIdentifier($upload);
            }
            if ($documentId === '') {
                $documentId = $this->recoverUploadedDocumentId($token, $userId, $safePdfName);
            }
            if ($documentId === '') {
                throw new \RuntimeException(
                    'FAD recibió el PDF, pero no fue posible confirmar su folio. '
                    . 'La solicitud de firma no fue creada; no vuelvas a enviarla hasta revisar la carga en FAD.'
                );
            }
            $record = FadRrhh::guardarProgreso($idCandidato, $documentId, null, $idUsuario);
        }

        $workerName = $fullName;
        $workerSignerId = trim((string) ($record['worker_signer_id'] ?? $record['signer_id'] ?? ''));
        if ($workerSignerId !== ''
            && !$this->signerIdUsesExactEmail($fadSigners, $workerSignerId, $fadEmail)) {
            // Nunca se reutiliza un firmante historico cuyo correo sea el real.
            $workerSignerId = '';
        }
        if ($workerSignerId === '' && $historicalWorkerSignerId !== '') {
            $workerSignerId = $this->validatedHistoricalSignerId(
                $fadSigners,
                $historicalWorkerSignerId,
                $phone,
                $workerName
            );
        }
        if ($workerSignerId === '') {
            $workerSignerId = $this->resolveOrCreateWorkerSignerId(
                $token,
                $userId,
                $fadSigners,
                $this->candidateSignerPayload($candidate, $fadEmail, $phone),
                $workerName,
                $fadEmail,
                $phone,
                true,
                $email,
                $legacyFadName
            );
            $record = FadRrhh::guardarContextoFirma(
                $idCandidato,
                (string) $template['code'],
                (string) $template['company_code'],
                $workerSignerId,
                $legalSignerId,
                null,
                null,
                $idUsuario
            );
        }

        $workerSignatures = array_map(
            fn(array $box): array => $this->formatBox($box, true),
            $template['worker_signatures']
        );
        $legalSignatures = array_map(
            fn(array $box): array => $this->formatBox($box, true),
            $template['legal_signatures']
        );
        $certificate = $this->formatBox($template['certificate'], false);
        $reference = $this->safeFadReference(
            (string) ($record['referencia'] ?? ''),
            'SPARTA-RRHH-CAND-' . $idCandidato
        );
        $workerDelivery = $this->qrDelivery(false, $signingOrder === 'WORKER_FIRST');
        $legalDelivery = $this->qrDelivery(true, $signingOrder === 'LEGAL_FIRST');
        $identityVerification = $this->identityVerification(
            $this->ineVerificationRequested($signerOverrides)
        );
        $legalIdentityVerification = $this->identityVerification(
            $this->legalIneVerificationRequested($signerOverrides)
        );
        $requisitionPayload = [
            'name' => substr('Contrato laboral - ' . $fullName, 0, 255),
            'requisitionTypeId' => $this->env('FAD_RRHH_REQUISITION_TYPE_ID'),
            'reference' => $reference,
            'signTimeId' => $this->env('FAD_RRHH_SIGN_TIME_ID'),
            'acceptanceLegend' => $this->acceptanceLegend($fullName),
            'documentId' => $documentId,
            'cardId' => null,
            'certificate' => $certificate,
            'localizationNotRequired' => $this->envBool('FAD_RRHH_LOCALIZATION_NOT_REQUIRED'),
            'acceptanceVideoNotRequired' => $this->envBool('FAD_RRHH_ACCEPTANCE_VIDEO_NOT_REQUIRED'),
            'isSingleDeviceSignAvailable' => false,
            'signOnWeb' => true,
            'signers' => $this->orderedSigners([
                // El colaborador es un solo firmante. FAD recibe su area final
                // y todas las areas C laterales dentro del mismo signerId, para
                // reutilizar la unica firma capturada en todas las posiciones.
                'signerId' => $workerSignerId,
                'countryCode' => $this->env('FAD_RRHH_COUNTRY_CODE', '+52'),
                'phone' => $phone,
                // FAD exige al menos un canal para entregar la invitacion/QR.
                // Estos indicadores no controlan la distribucion del documento
                // final: FAD puede enviar la copia firmada a todas las partes.
                'notification' => $workerDelivery['notification'],
                'sendSMS' => $workerDelivery['sendSMS'],
                'signDevicePhone' => $this->env('FAD_RRHH_COUNTRY_CODE', '+52') . $phone,
                'status' => 'ACTIVE',
                'signatures' => $workerSignatures,
            ] + $identityVerification, [
                'signerId' => $legalSignerId,
                'countryCode' => $this->legalCountryCode($legalSigner),
                'phone' => $this->legalPhone($legalSigner),
                'notification' => $legalDelivery['notification'],
                'sendSMS' => $legalDelivery['sendSMS'],
                'signDevicePhone' => $this->legalCountryCode($legalSigner) . $this->legalPhone($legalSigner),
                'status' => 'ACTIVE',
                'signatures' => $legalSignatures,
            ] + $legalIdentityVerification, $signingOrder),
        ];
        $requisitionAttempted = true;
        $requisition = $this->portalClient()->createRequisition($token, $userId, $requisitionPayload);
        $requisitionId = $this->findValue($requisition, ['requisitionId', 'idRequisition', 'id']);
        if ($requisitionId === '') {
            throw new \RuntimeException('FAD creó la solicitud pero no devolvió requisition_id.');
        }
        $record = FadRrhh::confirmarCreacion(
            $idCandidato,
            $creationAttemptId,
            $requisitionId,
            $documentId,
            $workerSignerId,
            $idUsuario
        );
        $requisitionPersisted = true;
        [$signingUrl, $legalSigningUrl] = $this->resolveSigningUrls(
            $token, $requisition, $requisitionId, $workerSignerId, $legalSignerId, $signingOrder
        );
        $record = FadRrhh::guardarContextoFirma(
            $idCandidato,
            (string) $template['code'],
            (string) $template['company_code'],
            $workerSignerId,
            $legalSignerId,
            $signingUrl,
            $legalSigningUrl,
            $idUsuario
        );
        return $this->relayStateWithAutomaticContext(
            'CANDIDATE',
            $idCandidato,
            $record,
            $signingOrder,
            $fullName,
            $email,
            $template,
            false,
            $requisition,
            $legalSigner
        );
        } catch (\Throwable $e) {
            if (!$requisitionAttempted) {
                try {
                    FadRrhh::liberarCreacion(
                        $idCandidato,
                        $creationAttemptId,
                        $e->getMessage(),
                        $idUsuario
                    );
                } catch (\Throwable $releaseError) {
                    error_log('No se pudo liberar la reserva FAD de candidato: ' . $releaseError->getMessage());
                }
                throw $e;
            }
            if (!$requisitionPersisted) {
                $detail = $requisitionId !== ''
                    ? 'FAD devolvio el folio ' . $requisitionId . ', pero Sparta no pudo resguardarlo.'
                    : 'FAD no confirmo un folio despues de intentar crear la solicitud.';
                try {
                    FadRrhh::marcarCreacionAmbigua(
                        $idCandidato,
                        $creationAttemptId,
                        $detail . ' ' . $e->getMessage(),
                        $idUsuario
                    );
                } catch (\Throwable $markError) {
                    error_log('No se pudo marcar el intento FAD ambiguo de candidato: ' . $markError->getMessage());
                }
                throw new \RuntimeException(
                    $detail . ' No reintentes el envio: sincroniza o reconcilia la referencia en FAD.',
                    0,
                    $e
                );
            }
            throw $e;
        }
    }

    /** Envia el contrato de actualizacion de un colaborador activo. */
    public function enviarContratoPersona(
        int $idPersona,
        array $persona,
        string $pdfPath,
        string $originalName,
        string $templateCode,
        ?int $idUsuario = null,
        array $signerOverrides = [],
        array $generatedLayout = []
    ): array {
        // Falla antes de cualquier autenticacion o escritura remota si el relay
        // obligatorio no esta completamente configurado.
        $this->assertCandidateRelayConfigured();
        $template = $this->templates->get($templateCode);
        if ($templateCode === FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION) {
            // Las posiciones finales dependen de la paginacion de este PDF.
            // La metadata proviene del renderizador del servidor, nunca del
            // navegador ni del payload capturado por el usuario.
            $template = (new FadRrhhTemplateLayoutResolver())->resolve($template, $generatedLayout);
        }
        if (($template['subject_scope'] ?? '') !== FadRrhhTemplateCatalog::SUBJECT_EMPLOYEE) {
            throw new \RuntimeException('La plantilla elegida no corresponde a un colaborador activo.');
        }
        if (($template['company_code'] ?? '') !== 'AMIGO_EFECTIVO') {
            throw new \RuntimeException('La actualizacion contractual solo esta configurada para MaxiKash / Amigo Efectivo.');
        }
        if (empty($template['approved'])) {
            throw new \RuntimeException('La plantilla de actualizacion todavia no tiene aprobadas sus posiciones de firma en FAD.');
        }
        if (empty($this->configuracion()['flow_ready'])) {
            throw new \RuntimeException('La conexion o los catalogos FAD estan incompletos.');
        }
        $this->validatePdf($pdfPath);
        $this->validatePdfPageCount($pdfPath, (int) $template['expected_pages']);
        $email = trim((string) ($signerOverrides['email'] ?? $persona['correo'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string) ($signerOverrides['phone'] ?? $persona['telefono'] ?? '')) ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($phone) < 10) {
            throw new \RuntimeException('El colaborador necesita correo y telefono validos para FAD.');
        }
        $phone = substr($phone, -10);
        $fullName = trim(implode(' ', array_filter([
            $persona['nombres'] ?? '',
            $persona['segundo_nombre'] ?? '',
            $persona['apellidop'] ?? '',
            $persona['apellidom'] ?? '',
        ])));
        $legacyFadName = trim(implode(' ', array_filter([
            $persona['nombres'] ?? '',
            $persona['apellidop'] ?? '',
            $persona['apellidom'] ?? '',
        ])));
        $signingOrder = $this->normalizeSigningOrder(
            (string) ($signerOverrides['signing_order'] ?? 'WORKER_FIRST')
        );
        $correctionReason = $this->correctionReason($signerOverrides);
        $cycleIntent = $this->cycleIntent($signerOverrides, $correctionReason);
        $record = FadRrhhPersona::preparar($idPersona, $templateCode, $idUsuario);
        $status = strtoupper(trim((string) ($record['estatus'] ?? FadRrhhPersona::STATUS_DRAFT)));
        if ($this->isTerminalStatus($status)) {
            // Tambien rota ERROR previos a la obtencion del requisition_id.
            if ($cycleIntent === FadRrhhPersona::CYCLE_TYPE_UPDATE && $correctionReason === null) {
                $correctionReason = 'Nueva actualización contractual';
            }
            $this->assertNewCycleAuthorized($signerOverrides, $correctionReason);
            $record = FadRrhhPersona::iniciarNuevoCiclo(
                $idPersona,
                $templateCode,
                $idUsuario,
                $correctionReason,
                $cycleIntent
            );
            $status = FadRrhhPersona::STATUS_DRAFT;
        } elseif ($status === FadRrhhPersona::STATUS_PENDING) {
            // La solicitud se reutiliza unicamente despues de comprobar que el
            // correo registrado en FAD es el alias del ciclo actual.
        } elseif ($status === FadRrhhPersona::STATUS_CREATING) {
            throw new \RuntimeException($this->creationInProgressMessage($record));
        } elseif ($status !== FadRrhhPersona::STATUS_DRAFT) {
            throw new \RuntimeException(
                'La solicitud FAD existente tiene un estado no reconocido ('
                . ($status !== '' ? $status : 'SIN ESTADO') . ').'
            );
        } elseif (trim((string) ($record['requisition_id'] ?? '')) !== '') {
            throw new \RuntimeException(
                'Existe un folio FAD en este borrador. Sincronizalo antes de intentar otro envio.'
            );
        }

        $fadEmail = $this->candidateRelayAddress(
            'EMPLOYEE',
            $idPersona,
            $templateCode,
            (int) ($record['ciclo'] ?? 1)
        );
        if ($status === FadRrhhPersona::STATUS_PENDING) {
            $this->assertStoredCandidateRelay($record, $fadEmail);
            return $this->relayStateWithAutomaticContext(
                'EMPLOYEE',
                $idPersona,
                $record,
                (string) ($record['orden_firma'] ?? $signingOrder),
                $fullName,
                trim((string) ($record['correo_firma_colaborador'] ?? '')),
                $template,
                true
            );
        }

        $record = FadRrhhPersona::registrarContextoInvitacion(
            $idPersona,
            $templateCode,
            $email,
            $signingOrder,
            $idUsuario,
            $fadEmail
        );

        $creationAttemptId = $this->creationAttemptId(
            'EMPLOYEE',
            $idPersona,
            $templateCode,
            (int) ($record['ciclo'] ?? 1)
        );
        $record = FadRrhhPersona::reclamarCreacion(
            $idPersona,
            $templateCode,
            $creationAttemptId,
            $idUsuario
        );
        $requisitionAttempted = false;
        $requisitionPersisted = false;
        $requisitionId = '';

        try {

        $token = $this->token();
        $user = $this->portalClient()->getCurrentUser($token);
        $userId = (string) $user['userId'];
        $fadSigners = $this->portalClient()->getSigners($token, $userId);
        $legalSigner = $this->findLegalSigner($fadSigners, (string) $template['legal_signer_name']);
        $legalSignerId = $this->signerIdentifier($legalSigner);
        if ($legalSignerId === '') throw new \RuntimeException('El representante legal localizado en FAD no tiene signer_id.');
        $record = FadRrhhPersona::guardarContextoFirma(
            $idPersona, $templateCode, (string) $template['company_code'], null, $legalSignerId, null, null, $idUsuario
        );

        $documentId = trim((string) ($record['document_id'] ?? ''));
        if ($documentId === '') {
            $safePdfName = $this->safePdfName(
                $originalName,
                $idPersona,
                (string) ($signerOverrides['upload_key'] ?? '')
            );
            $documentId = $this->findExistingDocumentId($token, $userId, $safePdfName);
            if ($documentId === '') {
                $upload = $this->portalClient()->uploadDocument($token, $userId, $pdfPath, $safePdfName);
                $documentId = $this->documentIdentifier($upload);
            }
            if ($documentId === '') {
                $documentId = $this->recoverUploadedDocumentId($token, $userId, $safePdfName);
            }
            if ($documentId === '') {
                throw new \RuntimeException(
                    'FAD recibió el PDF, pero no fue posible confirmar su folio. '
                    . 'La solicitud de firma no fue creada; no vuelvas a enviarla hasta revisar la carga en FAD.'
                );
            }
            $record = FadRrhhPersona::guardarProgreso($idPersona, $templateCode, $documentId, null, $idUsuario);
        }

        $workerSignerId = trim((string) ($record['worker_signer_id'] ?? $record['signer_id'] ?? ''));
        if ($workerSignerId !== ''
            && !$this->signerIdUsesExactEmail($fadSigners, $workerSignerId, $fadEmail)) {
            $workerSignerId = '';
        }
        if ($workerSignerId === '') {
            $workerSignerId = $this->resolveOrCreateWorkerSignerId($token, $userId, $fadSigners, [
                'name' => trim((string) ($persona['nombres'] ?? '')),
                'lastName' => trim((string) ($persona['apellidop'] ?? '')),
                'secondLastName' => trim((string) ($persona['apellidom'] ?? '')),
                'email' => $fadEmail, 'companyEmail' => $fadEmail, 'phone' => $phone,
                'securityCode' => substr($phone, -4),
                'countryId' => $this->env('FAD_RRHH_COUNTRY_ID'),
                'countryCode' => $this->env('FAD_RRHH_COUNTRY_CODE', '+52'),
            ], $fullName, $fadEmail, $phone, true,
                $email,
                $legacyFadName
            );
            $record = FadRrhhPersona::guardarContextoFirma(
                $idPersona, $templateCode, (string) $template['company_code'], $workerSignerId, $legalSignerId, null, null, $idUsuario
            );
        }

        $workerSignatures = array_map(fn(array $box): array => $this->formatBox($box, true), $template['worker_signatures']);
        $legalSignatures = array_map(fn(array $box): array => $this->formatBox($box, true), $template['legal_signatures']);
        $workerDelivery = $this->qrDelivery(false, $signingOrder === 'WORKER_FIRST');
        $legalDelivery = $this->qrDelivery(true, $signingOrder === 'LEGAL_FIRST');
        $identityVerification = $this->identityVerification(
            $this->ineVerificationRequested($signerOverrides)
        );
        $legalIdentityVerification = $this->identityVerification(
            $this->legalIneVerificationRequested($signerOverrides)
        );
        $requisitionPayload = [
            'name' => substr('Actualizacion contractual - ' . $fullName, 0, 255),
            'requisitionTypeId' => $this->env('FAD_RRHH_REQUISITION_TYPE_ID'),
            'reference' => $this->safeFadReference(
                (string) ($record['referencia'] ?? ''),
                'SPARTA-RRHH-PER-' . $idPersona
            ),
            'signTimeId' => $this->env('FAD_RRHH_SIGN_TIME_ID'),
            'acceptanceLegend' => $this->acceptanceLegend($fullName),
            'documentId' => $documentId, 'cardId' => null,
            'certificate' => $this->formatBox($template['certificate'], false),
            'localizationNotRequired' => $this->envBool('FAD_RRHH_LOCALIZATION_NOT_REQUIRED'),
            'acceptanceVideoNotRequired' => $this->envBool('FAD_RRHH_ACCEPTANCE_VIDEO_NOT_REQUIRED'),
            'isSingleDeviceSignAvailable' => false, 'signOnWeb' => true,
            'signers' => $this->orderedSigners([
                // Una sola identidad y captura del colaborador; las distintas
                // coordenadas son replicas de esa firma, no firmas separadas.
                'signerId' => $workerSignerId,
                'countryCode' => $this->env('FAD_RRHH_COUNTRY_CODE', '+52'), 'phone' => $phone,
                'notification' => $workerDelivery['notification'], 'sendSMS' => $workerDelivery['sendSMS'],
                'signDevicePhone' => $this->env('FAD_RRHH_COUNTRY_CODE', '+52') . $phone,
                'status' => 'ACTIVE', 'signatures' => $workerSignatures,
            ] + $identityVerification, [
                'signerId' => $legalSignerId,
                'countryCode' => $this->legalCountryCode($legalSigner), 'phone' => $this->legalPhone($legalSigner),
                'notification' => $legalDelivery['notification'], 'sendSMS' => $legalDelivery['sendSMS'],
                'signDevicePhone' => $this->legalCountryCode($legalSigner) . $this->legalPhone($legalSigner),
                'status' => 'ACTIVE', 'signatures' => $legalSignatures,
            ] + $legalIdentityVerification, $signingOrder),
        ];
        $requisitionAttempted = true;
        $requisition = $this->portalClient()->createRequisition($token, $userId, $requisitionPayload);
        $requisitionId = $this->findValue($requisition, ['requisitionId', 'idRequisition', 'id']);
        if ($requisitionId === '') throw new \RuntimeException('FAD creo la solicitud pero no devolvio requisition_id.');
        $record = FadRrhhPersona::confirmarCreacion(
            $idPersona,
            $templateCode,
            $creationAttemptId,
            $requisitionId,
            $documentId,
            $workerSignerId,
            $idUsuario
        );
        $requisitionPersisted = true;
        [$signingUrl, $legalSigningUrl] = $this->resolveSigningUrls(
            $token, $requisition, $requisitionId, $workerSignerId, $legalSignerId, $signingOrder
        );
        $record = FadRrhhPersona::guardarContextoFirma(
            $idPersona, $templateCode, (string) $template['company_code'], $workerSignerId,
            $legalSignerId, $signingUrl, $legalSigningUrl, $idUsuario
        );
        return $this->relayStateWithAutomaticContext(
            'EMPLOYEE',
            $idPersona,
            $record,
            $signingOrder,
            $fullName,
            $email,
            $template,
            false,
            $requisition,
            $legalSigner
        );
        } catch (\Throwable $e) {
            if (!$requisitionAttempted) {
                try {
                    FadRrhhPersona::liberarCreacion(
                        $idPersona,
                        $templateCode,
                        $creationAttemptId,
                        $e->getMessage(),
                        $idUsuario
                    );
                } catch (\Throwable $releaseError) {
                    error_log('No se pudo liberar la reserva FAD de persona: ' . $releaseError->getMessage());
                }
                throw $e;
            }
            if (!$requisitionPersisted) {
                $detail = $requisitionId !== ''
                    ? 'FAD devolvio el folio ' . $requisitionId . ', pero Sparta no pudo resguardarlo.'
                    : 'FAD no confirmo un folio despues de intentar crear la solicitud.';
                try {
                    FadRrhhPersona::marcarCreacionAmbigua(
                        $idPersona,
                        $templateCode,
                        $creationAttemptId,
                        $detail . ' ' . $e->getMessage(),
                        $idUsuario
                    );
                } catch (\Throwable $markError) {
                    error_log('No se pudo marcar el intento FAD ambiguo de persona: ' . $markError->getMessage());
                }
                throw new \RuntimeException(
                    $detail . ' No reintentes el envio: sincroniza o reconcilia la referencia en FAD.',
                    0,
                    $e
                );
            }
            throw $e;
        }
    }

    public function sincronizar(int $idCandidato, ?int $idUsuario = null): array
    {
        $record = FadRrhh::obtenerPorCandidato($idCandidato);
        $requisitionId = trim((string) ($record['requisition_id'] ?? ''));
        if ($requisitionId === '') {
            throw new \RuntimeException('El candidato todavía no tiene una solicitud FAD vinculada.');
        }
        $expectedCycle = max(1, (int) ($record['ciclo'] ?? 1));
        $templateCode = strtoupper(trim((string) ($record['template_code'] ?? '')));
        $expectedRelay = $this->candidateRelayAddress(
            'CANDIDATE', $idCandidato, $templateCode, $expectedCycle
        );
        $relayProtegido = $this->storedCandidateRelayMatches($record, $expectedRelay);
        $candidateResult = Candidatos::getById($idCandidato);
        $candidate = !empty($candidateResult['success']) && is_array($candidateResult['datos'] ?? null)
            ? $candidateResult['datos']
            : [];
        $workerName = trim(implode(' ', array_filter([
            $candidate['nombres'] ?? '', $candidate['segundo_nombre'] ?? '',
            $candidate['apellidop'] ?? '', $candidate['apellidom'] ?? '',
        ])));
        try {
        $token = $this->token();
        $info = $this->portalClient()->getRequisitionInfo($token, $requisitionId);
        $this->assertCandidateSyncActual($idCandidato, $expectedCycle, $requisitionId);
        $workerUrl = $this->findSigningUrlForSigner($info, trim((string) ($record['worker_signer_id'] ?? $record['signer_id'] ?? '')));
        $legalUrl = $this->findSigningUrlForSigner($info, trim((string) ($record['legal_signer_id'] ?? '')));
        if ($workerUrl !== null || $legalUrl !== null) {
            $record = FadRrhh::guardarContextoFirma(
                $idCandidato,
                (string) ($record['template_code'] ?? ''),
                (string) ($record['company_code'] ?? ''),
                (string) ($record['worker_signer_id'] ?? $record['signer_id'] ?? ''),
                (string) ($record['legal_signer_id'] ?? ''),
                $workerUrl,
                $legalUrl,
                $idUsuario,
                $expectedCycle,
                $requisitionId
            );
        }
        $status = $this->normalizeStatus($this->findValue($info, ['status', 'requisitionStatus', 'state']));
        $pdfPath = null;
        $pdfHash = null;
        if ($status === FadRrhh::STATUS_SIGNED) {
            $existingHash = strtolower(trim((string) ($record['pdf_firmado_sha256'] ?? '')));
            $existingPath = trim((string) ($record['pdf_firmado_ruta'] ?? ''));
            if (self::pdfFirmadoFinalVerificado($record)) {
                $pdfHash = $existingHash;
                $pdfPath = $existingPath;
            } else {
                $this->assertCandidateSyncActual($idCandidato, $expectedCycle, $requisitionId);
                // FAD separa el PDF base, las firmas, los videos y la
                // constancia. Se integran sus representaciones verificables
                // antes de etiquetarlo como contrato firmado completo.
                $pdf = $this->portalClient()->downloadVisiblySignedPdfFromManifest(
                    $token,
                    $requisitionId,
                    $this->templates->get($templateCode),
                    (string) ($record['orden_firma'] ?? 'WORKER_FIRST')
                );
                $pdfHash = hash('sha256', $pdf);
                $this->assertCandidateSyncActual($idCandidato, $expectedCycle, $requisitionId);
                $name = sprintf(
                    'contrato_firmado_fad_c%d_%s_%d.pdf',
                    $expectedCycle,
                    substr(preg_replace('/[^A-Za-z0-9]+/', '', $requisitionId) ?: 'req', 0, 18),
                    $idCandidato
                );
                $pdfPath = 'fad-rrhh://' . $requisitionId . '/manifest/complete-embedded-v3.pdf';
                $saved = Candidatos::guardarContratoFirmadoFadUnaVez(
                    $idCandidato,
                    $name,
                    $pdfPath,
                    $pdf
                );
                if (empty($saved['success'])) {
                    throw new \RuntimeException('No se pudo guardar el PDF firmado en el expediente.');
                }
                $this->assertCandidateSyncActual($idCandidato, $expectedCycle, $requisitionId);
            }
        }
        $record = FadRrhh::actualizarEstado(
            $idCandidato,
            $status,
            $pdfPath,
            $pdfHash,
            null,
            null,
            $idUsuario,
            $expectedCycle,
            $requisitionId
        );
        $signingOrder = (string) ($record['orden_firma'] ?? 'WORKER_FIRST');
        $legalRelaySigner = [];
        if ($relayProtegido && $this->automaticRelayRole(
            $this->normalizeSigningOrder($signingOrder),
            $record,
            $info,
            (string) ($record['worker_signer_id'] ?? $record['signer_id'] ?? ''),
            (string) ($record['legal_signer_id'] ?? '')
        ) === 'legal') {
            $legalRelaySigner = $this->relaySignerData(
                $token,
                $info,
                (string) ($record['legal_signer_id'] ?? '')
            );
        }
        $state = $relayProtegido
            ? $this->relayStateWithAutomaticContext(
                'CANDIDATE', $idCandidato, $record,
                $signingOrder,
                $workerName,
                (string) ($record['correo_firma_colaborador'] ?? ''),
                ['code' => $templateCode],
                true,
                $info,
                $legalRelaySigner
            )
            : $this->historicalUnprotectedSyncState($record);
        $state['notificacion_rrhh_pendiente'] = $status === FadRrhh::STATUS_SIGNED
            && empty($record['notificacion_rrhh_en']);
        return $state;
        } catch (\Throwable $e) {
            if ((int) $e->getCode() === 40901) {
                $state = $this->discardedSyncState(FadRrhh::obtenerPorCandidato($idCandidato));
                $state['canal_invitacion'] = 'SPARTA_RELAY';
                $state['correo_automatico_sparta'] = true;
                return $state;
            }
            throw $e;
        }
    }

    /**
     * Consulta FAD para una renovacion y, al quedar firmada por todos, guarda
     * el PDF final directamente como Contrato firmado sensible del empleado.
     */
    public function sincronizarPersona(
        int $idPersona,
        string $templateCode = FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION,
        ?int $idUsuario = null,
        array $auditContext = []
    ): array {
        $record = FadRrhhPersona::obtener($idPersona, $templateCode);
        $requisitionId = trim((string) ($record['requisition_id'] ?? ''));
        if ($requisitionId === '') {
            throw new \RuntimeException('El colaborador todavia no tiene una solicitud FAD vinculada.');
        }
        $expectedCycle = max(1, (int) ($record['ciclo'] ?? 1));
        $templateCode = strtoupper(trim($templateCode));
        $expectedRelay = $this->candidateRelayAddress(
            'EMPLOYEE', $idPersona, $templateCode, $expectedCycle
        );
        $relayProtegido = $this->storedCandidateRelayMatches($record, $expectedRelay);
        try {
        $token = $this->token();
        $info = $this->portalClient()->getRequisitionInfo($token, $requisitionId);
        $this->assertPersonaSyncActual($idPersona, $templateCode, $expectedCycle, $requisitionId);
        $workerUrl = $this->findSigningUrlForSigner($info, trim((string) ($record['worker_signer_id'] ?? $record['signer_id'] ?? '')));
        $legalUrl = $this->findSigningUrlForSigner($info, trim((string) ($record['legal_signer_id'] ?? '')));
        if ($workerUrl !== null || $legalUrl !== null) {
            $record = FadRrhhPersona::guardarContextoFirma(
                $idPersona,
                $templateCode,
                (string) ($record['company_code'] ?? ''),
                (string) ($record['worker_signer_id'] ?? $record['signer_id'] ?? ''),
                (string) ($record['legal_signer_id'] ?? ''),
                $workerUrl,
                $legalUrl,
                $idUsuario,
                $expectedCycle,
                $requisitionId
            );
        }
        $status = $this->normalizeStatus($this->findValue($info, ['status', 'requisitionStatus', 'state']));
        $pdfPath = null;
        $pdfHash = null;
        $storage = null;
        $artifactStorage = [];
        if ($status === FadRrhhPersona::STATUS_SIGNED) {
            $existingHash = strtolower(trim((string) ($record['pdf_firmado_sha256'] ?? '')));
            $existingPath = trim((string) ($record['pdf_firmado_ruta'] ?? ''));
            if (self::pdfFirmadoFinalVerificado($record)) {
                $pdfHash = $existingHash;
                $pdfPath = $existingPath;
            } else {
                $this->assertPersonaSyncActual($idPersona, $templateCode, $expectedCycle, $requisitionId);
                $pdf = $this->portalClient()->downloadVisiblySignedPdfFromManifest(
                    $token,
                    $requisitionId,
                    $this->templates->get($templateCode),
                    (string) ($record['orden_firma'] ?? 'WORKER_FIRST')
                );
                $pdfHash = hash('sha256', $pdf);
                $this->assertPersonaSyncActual($idPersona, $templateCode, $expectedCycle, $requisitionId);
                $storage = (new RrhhSignedContractStorage())->store(
                    $idPersona,
                    $pdf,
                    $pdfHash,
                    $idUsuario,
                    $auditContext
                );
                $pdfPath = 'expediente-rrhh://persona/' . $idPersona . '/documento/28/manifest-embedded-v3/' . $pdfHash;
                $this->assertPersonaSyncActual($idPersona, $templateCode, $expectedCycle, $requisitionId);
            }

            if (empty($record['evidencias_sync_en']) || empty($record['fad_archivo_sha256'])) {
                $artifactStorage = $this->sincronizarEvidenciasPersona(
                    $idPersona,
                    $templateCode,
                    $requisitionId,
                    $token,
                    $idUsuario,
                    $auditContext,
                    $expectedCycle,
                    $requisitionId
                );
            }
        }
        $record = FadRrhhPersona::actualizarEstado(
            $idPersona,
            $templateCode,
            $status,
            $pdfPath,
            $pdfHash,
            null,
            $idUsuario,
            $expectedCycle,
            $requisitionId
        );
        $signingOrder = (string) ($record['orden_firma'] ?? 'WORKER_FIRST');
        $legalRelaySigner = [];
        if ($relayProtegido && $this->automaticRelayRole(
            $this->normalizeSigningOrder($signingOrder),
            $record,
            $info,
            (string) ($record['worker_signer_id'] ?? $record['signer_id'] ?? ''),
            (string) ($record['legal_signer_id'] ?? '')
        ) === 'legal') {
            $legalRelaySigner = $this->relaySignerData(
                $token,
                $info,
                (string) ($record['legal_signer_id'] ?? '')
            );
        }
        $state = $relayProtegido
            ? $this->relayStateWithAutomaticContext(
                'EMPLOYEE', $idPersona, $record,
                $signingOrder,
                (string) ($auditContext['colaborador_nombre'] ?? ''),
                (string) ($record['correo_firma_colaborador'] ?? ''),
                ['code' => $templateCode],
                true,
                $info,
                $legalRelaySigner
            )
            : $this->historicalUnprotectedSyncState($record);
        $state['expediente_documento'] = $storage;
        $state['expediente_evidencias'] = $artifactStorage;
        $state['notificacion_rrhh_pendiente'] = $status === FadRrhhPersona::STATUS_SIGNED
            && empty($record['notificacion_rrhh_en']);
        return $state;
        } catch (\Throwable $e) {
            if ((int) $e->getCode() === 40901) {
                $state = $this->discardedSyncState(FadRrhhPersona::obtener($idPersona, $templateCode));
                $state['canal_invitacion'] = 'SPARTA_RELAY';
                $state['correo_automatico_sparta'] = true;
                $state['expediente_documento'] = null;
                $state['expediente_evidencias'] = [];
                return $state;
            }
            throw $e;
        }
    }

    /**
     * Resguarda el paquete monolitico FAD y, cuando el proveedor las publica,
     * la llave y el vector necesarios para abrirlo. Una falla de evidencia no
     * revierte el PDF firmado: queda registrada para diagnostico y reintento.
     */
    private function sincronizarEvidenciasPersona(
        int $idPersona,
        string $templateCode,
        string $requisitionId,
        string $token,
        ?int $idUsuario,
        array $auditContext,
        int $expectedCycle,
        string $expectedRequisitionId
    ): array {
        $fadPath = null;
        $fadHash = null;
        $vectorPath = null;
        $vectorHash = null;
        $stored = [];
        $errors = [];
        try {
            $manifest = $this->portalClient()->getSignedFadManifest($token, $requisitionId);
            $this->assertPersonaSyncActual(
                $idPersona,
                $templateCode,
                $expectedCycle,
                $expectedRequisitionId
            );
            $items = is_array($manifest['data']['items'] ?? null) ? $manifest['data']['items'] : [];
            $tar = null;
            $declaredHash = null;
            foreach ($items as $item) {
                if (!is_array($item)) continue;
                $name = strtolower(trim((string) ($item['name'] ?? '')));
                $type = strtolower(trim((string) ($item['type'] ?? '')));
                if (($name === 'tar' || $type === 'tar') && !empty($item['url'])) {
                    $tar = $item;
                }
                if ($name !== '' && preg_match('/sha256_fad1\s*:\s*([a-f0-9]{64})/i', $name, $match)) {
                    $declaredHash = strtolower($match[1]);
                }
            }
            if (!$tar) {
                throw new \RuntimeException('FAD no publico el paquete monolitico de evidencias.');
            }
            $fad = $this->portalClient()->downloadSignedFadArtifact($token, (string) $tar['url']);
            $fadHash = hash('sha256', $fad);
            if ($declaredHash !== null && !hash_equals($declaredHash, $fadHash)) {
                throw new \RuntimeException('La huella publicada por FAD no coincide con el paquete de evidencias.');
            }
            $this->assertPersonaSyncActual(
                $idPersona,
                $templateCode,
                $expectedCycle,
                $expectedRequisitionId
            );
            $fadStored = (new RrhhSignedContractStorage())->storeFad(
                $idPersona,
                $fad,
                $fadHash,
                $idUsuario,
                $auditContext
            );
            $this->assertPersonaSyncActual(
                $idPersona,
                $templateCode,
                $expectedCycle,
                $expectedRequisitionId
            );
            $stored['archivo_fad'] = $fadStored;
            $fadPath = 'expediente-rrhh://persona/' . $idPersona . '/documento/29/' . $fadHash;
        } catch (\Throwable $error) {
            if ((int) $error->getCode() === 40901) throw $error;
            $errors[] = $error->getMessage();
        }

        try {
            $currentUser = $this->portalClient()->getCurrentUser($token);
            $requisitions = $this->portalClient()->getRequisitions(
                $token,
                (string) ($currentUser['userId'] ?? '')
            );
            $this->assertPersonaSyncActual(
                $idPersona,
                $templateCode,
                $expectedCycle,
                $expectedRequisitionId
            );
            $remote = null;
            foreach ($requisitions as $candidate) {
                if (trim((string) ($candidate['requisitionId'] ?? '')) === $requisitionId) {
                    $remote = $candidate;
                    break;
                }
            }
            $key = trim((string) ($remote['key'] ?? ''));
            $vector = trim((string) ($remote['vector'] ?? ''));
            if ($key === '' || $vector === '') {
                throw new \RuntimeException('FAD entrego la evidencia firmada, pero no publico la llave y el vector para esta solicitud.');
            }
            $this->assertPersonaSyncActual(
                $idPersona,
                $templateCode,
                $expectedCycle,
                $expectedRequisitionId
            );
            $vectorStored = (new RrhhSignedContractStorage())->storeVectorKey(
                $idPersona,
                $key,
                $vector,
                $requisitionId,
                $idUsuario,
                $auditContext
            );
            $this->assertPersonaSyncActual(
                $idPersona,
                $templateCode,
                $expectedCycle,
                $expectedRequisitionId
            );
            $stored['llave_vector'] = $vectorStored;
            $vectorHash = (string) ($vectorStored['sha256'] ?? '');
            $vectorPath = 'expediente-rrhh://persona/' . $idPersona . '/documento/31/' . $vectorHash;
        } catch (\Throwable $error) {
            if ((int) $error->getCode() === 40901) throw $error;
            $errors[] = $error->getMessage();
        }

        FadRrhhPersona::registrarEvidencias(
            $idPersona,
            $templateCode,
            $fadPath,
            $fadHash,
            $vectorPath,
            $vectorHash,
            $errors ? implode(' ', array_unique($errors)) : null,
            $idUsuario,
            $expectedCycle,
            $expectedRequisitionId
        );
        $stored['advertencias'] = array_values(array_unique($errors));
        return $stored;
    }

    public function estadoPersona(
        int $idPersona,
        string $templateCode = FadRrhhTemplateCatalog::AMIGO_ACTUALIZACION
    ): array {
        $record = FadRrhhPersona::obtener($idPersona, $templateCode);
        $state = $this->estadoDesdeRegistro($record);
        $state['notificacion_rrhh_pendiente'] = strtoupper((string) ($record['estatus'] ?? '')) === FadRrhhPersona::STATUS_SIGNED
            && empty($record['notificacion_rrhh_en']);
        return $state;
    }

    public static function evaluarEvidencia(array $config, ?array $record): array
    {
        $enforce = !empty($config['enforce_signed']);
        if (!$enforce) {
            return [
                'permitido' => true,
                'motivo' => 'FAD RRHH está en preparación u observación; el flujo heredado continúa disponible.',
                'estatus' => strtoupper((string) ($record['estatus'] ?? 'NOT_STARTED')),
            ];
        }
        if (empty($config['enabled']) || empty($config['api_ready'])) {
            return [
                'permitido' => false,
                'motivo' => 'FAD RRHH está marcado como obligatorio, pero su configuración API está incompleta.',
                'estatus' => strtoupper((string) ($record['estatus'] ?? 'NOT_STARTED')),
            ];
        }
        if (!$record || strtoupper((string) ($record['estatus'] ?? '')) !== FadRrhh::STATUS_SIGNED) {
            return [
                'permitido' => false,
                'motivo' => 'El contrato todavía no aparece como firmado en FAD.',
                'estatus' => strtoupper((string) ($record['estatus'] ?? 'NOT_STARTED')),
            ];
        }
        if (!self::pdfFirmadoFinalVerificado($record)) {
            return [
                'permitido' => false,
                'motivo' => 'FAD reporta la firma, pero falta resguardar el PDF final desde el manifiesto de evidencias.',
                'estatus' => FadRrhh::STATUS_SIGNED,
            ];
        }
        return [
            'permitido' => true,
            'motivo' => 'Firma FAD y PDF final verificados.',
            'estatus' => FadRrhh::STATUS_SIGNED,
        ];
    }

    /** Solo acepta PDFs con firmas visibles y evidencias multimedia incrustadas. */
    public static function pdfFirmadoFinalVerificado(?array $record): bool
    {
        if (!$record) return false;
        $path = trim((string) ($record['pdf_firmado_ruta'] ?? ''));
        $hash = strtolower(trim((string) ($record['pdf_firmado_sha256'] ?? '')));
        $normalizedPath = strtolower($path);
        return preg_match('/^[a-f0-9]{64}$/', $hash) === 1
            && (str_contains($normalizedPath, '/manifest/complete-embedded-v3.pdf')
                || str_contains($normalizedPath, '/manifest-embedded-v3/'));
    }

    private function estadoDesdeRegistro(?array $record, array $blockers = []): array
    {
        $config = $this->configuracion();
        $gate = self::evaluarEvidencia($config, $record);
        return [
            'configuracion' => $config,
            'solicitud' => $record ? $this->publicRecord($record) : null,
            'permitido_pasar_gestion' => !empty($gate['permitido']),
            'motivo_bloqueo' => empty($gate['permitido']) ? $gate['motivo'] : null,
            'bloqueos_preparacion' => $blockers,
            'siguientes_pasos' => $this->nextSteps($record, $config),
        ];
    }

    private function withCandidateTemplates(array $state, array $candidate): array
    {
        $company = $this->candidateCompany($candidate);
        $state['empresa_contrato'] = $company;
        $state['plantillas_disponibles'] = $this->candidateTemplates($candidate);
        return $state;
    }

    private function candidateTemplates(array $candidate): array
    {
        $company = $this->candidateCompany($candidate);
        $position = mb_strtoupper(trim((string) ($candidate['nombre_puesto'] ?? '')), 'UTF-8');
        $isCollectionManager = preg_match('/^GESTOR(?:\s|$)/u', $position) === 1;
        $requiredCode = null;
        if ($company['company_code'] === 'AMIGO_EFECTIVO') {
            $requiredCode = $isCollectionManager
                ? FadRrhhTemplateCatalog::AMIGO_GESTOR_COBRANZA
                : FadRrhhTemplateCatalog::AMIGO_GENERAL_NUEVO;
        }

        return array_values(array_filter(
            $this->templates->publicCatalog(),
            static fn(array $template): bool => $template['company_code'] === $company['company_code']
                && $template['subject_scope'] === FadRrhhTemplateCatalog::SUBJECT_CANDIDATE
                && ($requiredCode === null || $template['code'] === $requiredCode)
        ));
    }

    private function candidateCompany(array $candidate): array
    {
        $idEmpresa = (int) ($candidate['id_empresa'] ?? 0);
        if ($idEmpresa === 1) {
            return [
                'id_empresa' => 1,
                'display_name' => 'MaxiKash',
                'company_code' => 'AMIGO_EFECTIVO',
                'legal_name' => 'Amigo Efectivo S.A.P.I. de C.V.',
            ];
        }
        if ($idEmpresa === 2) {
            return [
                'id_empresa' => 2,
                'display_name' => 'Furia Moto',
                'company_code' => 'PENSIONAMAX',
                'legal_name' => 'Pensionamax S.A.P.I. de C.V.',
            ];
        }
        throw new \RuntimeException('La empresa del candidato no tiene una razón social FAD configurada.');
    }

    private function publicRecord(array $record): array
    {
        $allowed = [
            'id', 'id_candidato', 'id_persona', 'referencia', 'ciclo', 'template_code', 'company_code',
            'requisition_id', 'estatus', 'pdf_firmado_sha256',
            'orden_firma',
            'creacion_iniciada_en', 'creacion_ambigua',
            'notificacion_firma_colaborador_en', 'notificacion_firma_colaborador_error',
            'notificacion_firma_legal_en', 'notificacion_firma_legal_error',
            'fad_archivo_sha256', 'llave_vector_sha256', 'evidencias_sync_en', 'evidencias_sync_error',
            'enviado_en', 'firmado_en', 'ultima_sync_en', 'notificacion_rrhh_en',
            'creado_en', 'actualizado_en',
        ];
        $public = array_intersect_key($record, array_flip($allowed));
        $public['pdf_firmado_final_verificado'] = self::pdfFirmadoFinalVerificado($record);
        return $public;
    }

    private function nextSteps(?array $record, array $config): array
    {
        if (!$record) {
            return ['Preparar el expediente local FAD de la persona.'];
        }
        if (($record['estatus'] ?? '') === FadRrhh::STATUS_DRAFT) {
            if (empty($config['api_ready'])) {
                return ['Configurar y validar la conexión de Capital Humano con FAD.'];
            }
            if (empty($config['flow_ready'])) {
                return ['Definir las posiciones de firma y certificado sobre la plantilla contractual.'];
            }
            return ['Elegir la plantilla aprobada, cargar el PDF y crear la solicitud con trabajador y representante legal.'];
        }
        if (($record['estatus'] ?? '') === FadRrhh::STATUS_PENDING) {
            return ['Esperar la firma y sincronizar el estado de la solicitud.'];
        }
        if (($record['estatus'] ?? '') === FadRrhh::STATUS_SIGNED) {
            return ['Verificar el PDF firmado y anexarlo al expediente de Capital Humano.'];
        }
        return ['Revisar el estado final en FAD antes de continuar.'];
    }

    private function envBool(string $name): bool
    {
        return in_array(strtolower(trim((string) getenv($name))), ['1', 'true', 'yes', 'on'], true);
    }

    private function assertStoredCandidateRelay(array $record, string $expectedRelay): void
    {
        if (!$this->storedCandidateRelayMatches($record, $expectedRelay)) {
            throw new \RuntimeException(
                'La solicitud pendiente fue creada antes de la proteccion de correo FAD. '
                . 'No puede reutilizarse de forma segura; cancelala en FAD antes de generar un ciclo protegido.'
            );
        }
    }

    private function storedCandidateRelayMatches(array $record, string $expectedRelay): bool
    {
        $stored = strtolower(trim((string) ($record['correo_fad_relay'] ?? '')));
        return $stored !== '' && hash_equals(strtolower($expectedRelay), $stored);
    }

    /**
     * Una solicitud previa al relay puede consultarse para cerrar su estado y
     * archivar evidencias. Nunca se le habilitan correo, copia o reenvío.
     */
    private function historicalUnprotectedSyncState(array $record): array
    {
        $state = $this->estadoDesdeRegistro($record);
        $state['canal_invitacion'] = 'HISTORICO_SIN_RELAY';
        $state['correo_automatico_sparta'] = false;
        $state['solicitud_historica_sin_proteccion'] = true;
        return $state;
    }

    private function relayStateWithAutomaticContext(
        string $scope,
        int $subjectId,
        array $record,
        string $signingOrder,
        string $fullName,
        string $realEmail,
        array $template,
        bool $reusedRequest,
        array $remoteInfo = [],
        array $legalSigner = []
    ): array {
        $state = $this->estadoDesdeRegistro($record);
        $state['canal_invitacion'] = 'SPARTA_RELAY';
        $state['correo_automatico_sparta'] = !empty($record['notificacion_firma_colaborador_en'])
            || !empty($record['notificacion_firma_legal_en']);

        $templateCode = strtoupper(trim((string) ($template['code'] ?? $record['template_code'] ?? '')));
        $expectedRelay = $this->candidateRelayAddress(
            $scope,
            $subjectId,
            $templateCode,
            max(1, (int) ($record['ciclo'] ?? 1))
        );
        $this->assertStoredCandidateRelay($record, $expectedRelay);
        $signingOrder = $this->normalizeSigningOrder($signingOrder);
        $workerSignerId = trim((string) ($record['worker_signer_id'] ?? $record['signer_id'] ?? ''));
        $legalSignerId = trim((string) ($record['legal_signer_id'] ?? ''));
        $pending = strtoupper(trim((string) ($record['estatus'] ?? ''))) === FadRrhh::STATUS_PENDING
            && trim((string) ($record['requisition_id'] ?? '')) !== '';
        $realEmail = trim($realEmail);
        if (!$pending) {
            return $state;
        }

        $role = $this->automaticRelayRole(
            $signingOrder,
            $record,
            $remoteInfo,
            $workerSignerId,
            $legalSignerId
        );

        $recipient = [];
        if ($role === 'worker') {
            $workerUrl = $this->validatedSigningUrl((string) ($record['signing_url'] ?? ''));
            if (filter_var($realEmail, FILTER_VALIDATE_EMAIL) !== false && $workerUrl !== null) {
                $recipient = [
                    'name' => trim($fullName),
                    'email' => $realEmail,
                    'url' => $workerUrl,
                ];
            }
        } elseif ($role === 'legal') {
            $legalUrl = $this->validatedSigningUrl((string) ($record['legal_signing_url'] ?? ''));
            $remoteLegalSigner = $this->signerDataForId($remoteInfo, $legalSignerId);
            $legalEmail = $this->findValue($remoteLegalSigner, [
                'email', 'companyEmail', 'personalEmail', 'mail', 'correo',
            ]);
            if (filter_var($legalEmail, FILTER_VALIDATE_EMAIL) === false) {
                $legalEmail = $this->findValue($legalSigner, [
                    'email', 'companyEmail', 'personalEmail', 'mail', 'correo',
                ]);
            }
            $legalName = $this->signerFullName($remoteLegalSigner ?: $legalSigner);
            if ($legalName === '') {
                $legalName = trim((string) ($template['legal_signer_name'] ?? 'Representante legal'));
            }
            if (filter_var($legalEmail, FILTER_VALIDATE_EMAIL) !== false && $legalUrl !== null) {
                $recipient = [
                    'name' => $legalName,
                    'email' => $legalEmail,
                    'url' => $legalUrl,
                ];
            }
        }
        if ($role === null || !$recipient) {
            return $state;
        }

        $state['_fad_email_context'] = [
            'channel_owner' => 'SPARTA_RELAY',
            'automatic_delivery' => true,
            'initial_delivery' => true,
            'manual_resend' => false,
            'scope' => strtoupper(trim($scope)),
            'subject_id' => $subjectId,
            'template_code' => $templateCode,
            'ciclo' => max(1, (int) ($record['ciclo'] ?? 1)),
            'requisition_id' => trim((string) ($record['requisition_id'] ?? '')),
            'signing_order' => $signingOrder,
            'reused_request' => $reusedRequest,
            $role => $recipient,
        ];
        return $state;
    }

    /** Localiza exclusivamente el registro del firmante solicitado dentro del detalle FAD. */
    private function signerDataForId(array $data, string $signerId): array
    {
        $signerId = trim($signerId);
        if ($signerId === '') return [];
        foreach (['signerId', 'idSigner', 'signer_id', 'id_signer', 'userSignerId', 'signerUuid', 'uuid', 'id'] as $key) {
            if (isset($data[$key]) && is_scalar($data[$key])
                && hash_equals($signerId, trim((string) $data[$key]))) {
                return $data;
            }
        }
        foreach ($data as $value) {
            if (!is_array($value)) continue;
            $found = $this->signerDataForId($value, $signerId);
            if ($found) return $found;
        }
        return [];
    }

    /**
     * El detalle de la solicitud no siempre incluye el correo. Solo al iniciar
     * el turno legal se completa el registro desde el catalogo de firmantes.
     */
    private function relaySignerData(string $token, array $remoteInfo, string $signerId): array
    {
        $signer = $this->signerDataForId($remoteInfo, $signerId);
        $email = $this->findValue($signer, [
            'email', 'companyEmail', 'personalEmail', 'mail', 'correo',
        ]);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) return $signer;
        try {
            $user = $this->portalClient()->getCurrentUser($token);
            $userId = trim((string) ($user['userId'] ?? ''));
            if ($userId === '') return $signer;
            $catalogSigner = $this->signerDataForId(
                $this->portalClient()->getSigners($token, $userId),
                $signerId
            );
            return $catalogSigner ?: $signer;
        } catch (\Throwable $e) {
            error_log('FadRrhhService::relaySignerData catalogo no disponible: ' . get_class($e));
            return $signer;
        }
    }

    /**
     * El portal oficial considera firmado un signer cuando signDate deja de ser
     * nulo. Se aceptan alias conocidos de fecha/estado para tolerar versiones de API.
     */
    private function signerHasSigned(array $remoteInfo, string $signerId): bool
    {
        $signer = $this->signerDataForId($remoteInfo, $signerId);
        if (!$signer) return false;
        $date = $this->findValue($signer, [
            'signDate', 'signedAt', 'signingDate', 'signatureDate', 'fechaFirma',
        ]);
        if ($date !== '') return true;
        $status = strtoupper(trim($this->findValue($signer, ['signerStatus', 'status', 'state'])));
        return in_array($status, ['SIGNED', 'COMPLETED', 'FIRMADO', 'FINALIZED'], true);
    }

    /** Devuelve un solo destinatario y nunca adelanta al segundo firmante. */
    private function automaticRelayRole(
        string $signingOrder,
        array $record,
        array $remoteInfo,
        string $workerSignerId,
        string $legalSignerId
    ): ?string {
        $workerSigned = $this->signerHasSigned($remoteInfo, $workerSignerId);
        $legalSigned = $this->signerHasSigned($remoteInfo, $legalSignerId);
        if ($signingOrder === 'WORKER_FIRST') {
            if (!$workerSigned && empty($record['notificacion_firma_colaborador_en'])) {
                return 'worker';
            }
            if ($workerSigned && !$legalSigned && empty($record['notificacion_firma_legal_en'])) {
                return 'legal';
            }
            return null;
        }
        // Juridico recibe el primer turno directamente de FAD. Sparta solo
        // habilita al colaborador cuando FAD confirma signDate de Legal.
        if ($legalSigned && !$workerSigned && empty($record['notificacion_firma_colaborador_en'])) {
            return 'worker';
        }
        return null;
    }

    private function positiveId(string $name): ?string
    {
        $value = trim((string) getenv($name));
        return preg_match('/^[1-9]\d*$/', $value) ? $value : null;
    }

    private function boxConfigValid(string $name): ?array
    {
        $box = json_decode(trim((string) getenv($name)), true);
        $required = ['page', 'positionX1', 'positionX2', 'positionY1', 'positionY2'];
        if (!is_array($box) || array_diff($required, array_keys($box))) {
            return null;
        }
        if (!is_numeric($box['page']) || (int) $box['page'] < 1) {
            return null;
        }
        foreach (array_slice($required, 1) as $key) {
            if (!is_numeric($box[$key]) || (float) $box[$key] < 0 || (float) $box[$key] > 1) {
                return null;
            }
        }
        if ((float) $box['positionX1'] >= (float) $box['positionX2']
            || (float) $box['positionY1'] >= (float) $box['positionY2']) {
            return null;
        }
        return $box;
    }

    private function portalClient(): FadRrhhPortalClient
    {
        if ($this->client === null) {
            $this->client = new FadRrhhPortalClient(
                null,
                $this->env('FAD_RRHH_API_BASE', 'https://api.firmaautografa.com'),
                $this->env('FAD_RRHH_PORTAL_BASE', 'https://clientes.firmaautografa.com')
            );
        }
        return $this->client;
    }

    private function token(): string
    {
        if ($this->accessToken !== null && $this->accessToken !== '') {
            return $this->accessToken;
        }
        $auth = $this->portalClient()->authenticate(
            $this->env('FAD_RRHH_USERNAME'),
            $this->env('FAD_RRHH_PASSWORD')
        );
        $this->accessToken = (string) ($auth['access_token'] ?? '');
        return $this->accessToken;
    }

    private function env(string $name, string $default = ''): string
    {
        $value = trim((string) getenv($name));
        return $value !== '' ? $value : $default;
    }

    private function candidateRelayEnabled(): bool
    {
        return $this->envBool('FAD_RRHH_CANDIDATE_RELAY_ENABLED');
    }

    /** @return array{domain:string,secret:string,mailbox_local:?string,mailbox_domain:?string} */
    private function assertCandidateRelayConfigured(): array
    {
        if (!$this->candidateRelayEnabled()) {
            throw new \RuntimeException(
                'El relay seguro del colaborador esta deshabilitado. No se enviara ninguna solicitud a FAD.'
            );
        }
        $domain = strtolower(trim((string) getenv('FAD_RRHH_CANDIDATE_RELAY_DOMAIN')));
        $secret = trim((string) getenv('FAD_RRHH_CANDIDATE_RELAY_SECRET'));
        $validDomain = $domain !== ''
            && strlen($domain) <= 253
            && filter_var($domain, FILTER_VALIDATE_IP) === false
            && filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
            && filter_var('fad-relay@' . $domain, FILTER_VALIDATE_EMAIL) !== false;
        if (!$validDomain) {
            throw new \RuntimeException('El dominio del relay FAD no es un hostname de correo valido.');
        }
        if (strlen($secret) < 32 || strlen($secret) > 4096) {
            throw new \RuntimeException(
                'El secreto del relay FAD debe tener al menos 32 bytes. No se enviara ninguna solicitud.'
            );
        }

        $mailbox = trim((string) getenv('FAD_RRHH_CANDIDATE_RELAY_MAILBOX'));
        $mailboxLocal = null;
        $mailboxDomain = null;
        if ($mailbox !== '') {
            $asciiOnly = preg_match('/^[\x21-\x7E]+$/D', $mailbox) === 1;
            if (!$asciiOnly
                || substr_count($mailbox, '@') !== 1
                || filter_var($mailbox, FILTER_VALIDATE_EMAIL) === false) {
                throw new \RuntimeException(
                    'El buzon plus-addressing del relay FAD debe ser un correo ASCII valido.'
                );
            }
            [$mailboxLocal, $mailboxDomain] = explode('@', $mailbox, 2);
            if ($mailboxLocal === '' || str_contains($mailboxLocal, '+')) {
                throw new \RuntimeException(
                    'El buzon plus-addressing del relay FAD no debe contener un signo + en su parte local.'
                );
            }
            // El tag siempre mide 37 caracteres: "+fad-" mas 32 hex del HMAC.
            if (strlen($mailboxLocal . '+fad-' . str_repeat('0', 32)) > 64) {
                throw new \RuntimeException(
                    'La parte local del buzon relay FAD excederia el limite de 64 caracteres con su alias.'
                );
            }
            $mailboxDomain = strtolower($mailboxDomain);
        }

        return [
            'domain' => $domain,
            'secret' => $secret,
            'mailbox_local' => $mailboxLocal,
            'mailbox_domain' => $mailboxDomain,
        ];
    }

    /** @return array{ready:bool} */
    private function candidateRelayConfigurationStatus(): array
    {
        try {
            $this->assertCandidateRelayConfigured();
            return ['ready' => true];
        } catch (\Throwable $e) {
            return ['ready' => false];
        }
    }

    private function candidateRelayAddress(
        string $scope,
        int $subjectId,
        string $templateCode,
        int $cycle
    ): string {
        $config = $this->assertCandidateRelayConfigured();
        $scope = strtoupper(trim($scope));
        $templateCode = strtoupper(trim($templateCode));
        if (!in_array($scope, ['CANDIDATE', 'EMPLOYEE'], true)
            || $subjectId <= 0 || $templateCode === '' || $cycle <= 0) {
            throw new \InvalidArgumentException('No fue posible identificar el ciclo para el relay FAD.');
        }
        $canonical = implode('|', [
            'SPARTA-FAD-RELAY-V1', $scope, (string) $subjectId, $templateCode, (string) $cycle,
        ]);
        $token = substr(hash_hmac('sha256', $canonical, $config['secret']), 0, 32);
        if ($config['mailbox_local'] !== null && $config['mailbox_domain'] !== null) {
            return $config['mailbox_local'] . '+fad-' . $token . '@' . $config['mailbox_domain'];
        }
        return 'fad-' . $token . '@' . $config['domain'];
    }

    private function validatePdf(string $path): void
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new \RuntimeException('No se recibió un contrato PDF válido.');
        }
        $size = (int) filesize($path);
        if ($size <= 0 || $size > 10 * 1024 * 1024) {
            throw new \RuntimeException('El contrato debe pesar entre 1 byte y 10 MB.');
        }
        $handle = fopen($path, 'rb');
        $magic = $handle ? fread($handle, 5) : '';
        if (is_resource($handle)) fclose($handle);
        if ($magic !== '%PDF-') {
            throw new \RuntimeException('El archivo recibido no es un PDF.');
        }
    }

    private function validatePdfPageCount(string $path, int $expectedPages): void
    {
        $pdf = file_get_contents($path);
        if (!is_string($pdf)) {
            throw new \RuntimeException('No se pudo revisar la paginación del contrato.');
        }
        preg_match_all('/\/Type\s*\/Page\b/', $pdf, $matches);
        $actualPages = count($matches[0] ?? []);
        if ($actualPages !== $expectedPages) {
            throw new \RuntimeException(sprintf(
                'La plantilla seleccionada requiere %d páginas y el PDF recibido contiene %d.',
                $expectedPages,
                $actualPages
            ));
        }
    }

    /**
     * Reutiliza un firmante existente antes de intentar crearlo. Esto vuelve
     * idempotente el reintento cuando FAD acepta el alta pero su POST no incluye
     * el identificador en la respuesta.
     */
    private function resolveOrCreateWorkerSignerId(
        string $token,
        string $userId,
        array $knownSigners,
        array $payload,
        string $fullName,
        string $email,
        string $phone,
        bool $requireExactEmail = false,
        string $legacyIdentityEmail = '',
        string $legacyIdentityName = ''
    ): string {
        $existing = $this->findWorkerSigner(
            $knownSigners,
            $fullName,
            $email,
            $phone,
            $requireExactEmail,
            $legacyIdentityEmail,
            $legacyIdentityName
        );
        $signerId = $existing === null ? '' : $this->signerIdentifier($existing);
        if ($signerId !== '') {
            return $signerId;
        }

        try {
            $created = $this->portalClient()->createSigner($token, $userId, $payload);
        } catch (\RuntimeException $e) {
            if (!$requireExactEmail || !$this->isPhoneAlreadyRegisteredError($e)) {
                throw $e;
            }

            // El catalogo puede llegar desactualizado. Si FAD informa que el
            // telefono ya existe, se consulta de nuevo y se reutiliza solamente
            // cuando nombre, telefono y espacio relay identifican a la persona.
            $refreshed = $this->portalClient()->getSigners($token, $userId);
            $existing = $this->findWorkerSigner(
                $refreshed,
                $fullName,
                $email,
                $phone,
                true,
                $legacyIdentityEmail,
                $legacyIdentityName
            );
            $signerId = $existing === null ? '' : $this->signerIdentifier($existing);
            if ($signerId !== '') {
                return $signerId;
            }
            throw new \RuntimeException(
                'El telefono del colaborador ya esta asociado en FAD, pero el nombre, el telefono '
                . 'y el correo no coinciden por completo con el firmante registrado.',
                0,
                $e
            );
        }
        $signerId = $this->signerIdentifier($created);
        if ($signerId !== '' && !$requireExactEmail) {
            return $signerId;
        }
        if ($requireExactEmail && $signerId !== ''
            && $this->signerUsesExactEmail($created, $email)) {
            return $signerId;
        }

        // Algunas versiones del portal responden únicamente success=true. El
        // alta ya ocurrió, por lo que se consulta el catálogo y se recupera el
        // registro por identidad en vez de volver a crear otro firmante.
        $refreshed = $this->portalClient()->getSigners($token, $userId);
        $existing = $this->findWorkerSigner(
            $refreshed,
            $fullName,
            $email,
            $phone,
            $requireExactEmail,
            $legacyIdentityEmail,
            $legacyIdentityName
        );
        $signerId = $existing === null ? '' : $this->signerIdentifier($existing);
        if ($signerId === '') {
            throw new \RuntimeException(
                'FAD recibió al colaborador, pero no fue posible recuperar su identificador del catálogo de firmantes.'
            );
        }
        return $signerId;
    }

    /**
     * Recupera el firmante ligado al ciclo anterior del mismo candidato. Un
     * borrador conserva la intención de corrección archivada aunque la pantalla
     * ya no vuelva a enviar cycle_intent en los reintentos posteriores.
     */
    private function candidateHistoricalWorkerSignerId(
        array $record,
        array $history,
        string $cycleIntent
    ): string {
        $currentStatus = strtoupper(trim((string) ($record['estatus'] ?? '')));
        $currentCycle = max(1, (int) ($record['ciclo'] ?? 1));
        $isCorrectionCycle = $cycleIntent === FadRrhh::CYCLE_TYPE_CORRECTION;
        if (!$isCorrectionCycle && $currentStatus === FadRrhh::STATUS_DRAFT && $currentCycle > 1) {
            foreach ($history as $entry) {
                if (!is_array($entry)) continue;
                $archivedCycle = (int) ($entry['ciclo'] ?? 0);
                $archivedIntent = strtoupper(trim((string) ($entry['tipo_nuevo_ciclo'] ?? '')));
                if ($archivedCycle === $currentCycle - 1
                    && $archivedIntent === FadRrhh::CYCLE_TYPE_CORRECTION) {
                    $isCorrectionCycle = true;
                    break;
                }
            }
        }
        if (!$isCorrectionCycle) {
            return '';
        }

        if ($this->isTerminalStatus($currentStatus)) {
            $currentSignerId = trim((string) (
                $record['worker_signer_id'] ?? $record['signer_id'] ?? ''
            ));
            if ($currentSignerId !== '') {
                return $currentSignerId;
            }
        }

        foreach ($history as $entry) {
            if (!is_array($entry)
                || strtoupper(trim((string) ($entry['tipo_nuevo_ciclo'] ?? '')))
                    !== FadRrhh::CYCLE_TYPE_CORRECTION) {
                continue;
            }
            $snapshot = $entry['snapshot_json'] ?? null;
            if (is_string($snapshot)) {
                $snapshot = json_decode($snapshot, true);
            }
            if (!is_array($snapshot) || !$this->isTerminalStatus(
                strtoupper(trim((string) ($snapshot['estatus'] ?? $entry['estatus'] ?? '')))
            )) {
                continue;
            }
            $signerId = trim((string) (
                $snapshot['worker_signer_id'] ?? $snapshot['signer_id'] ?? ''
            ));
            if ($signerId !== '') {
                return $signerId;
            }
        }
        return '';
    }

    /**
     * El identificador histórico solo se acepta si todavía existe en el
     * catálogo FAD y conserva exactamente el teléfono del candidato actual.
     */
    private function validatedHistoricalSignerId(
        array $signers,
        string $historicalSignerId,
        string $expectedPhone,
        string $expectedName = ''
    ): string {
        $historicalSignerId = trim($historicalSignerId);
        $expectedPhone = preg_replace('/\D+/', '', $expectedPhone) ?? '';
        $expectedPhone = strlen($expectedPhone) >= 10
            ? substr($expectedPhone, -10)
            : $expectedPhone;
        $expectedName = $this->normalizePersonName($expectedName);
        if ($historicalSignerId === '' || $expectedPhone === '') {
            return '';
        }

        foreach ($signers as $signer) {
            if (!is_array($signer)
                || !hash_equals($historicalSignerId, $this->signerIdentifier($signer))) {
                continue;
            }
            $signerPhone = preg_replace('/\D+/', '', $this->findValue($signer, [
                'phone', 'phoneNumber', 'cellphone', 'mobile', 'telefono',
            ])) ?? '';
            $signerPhone = strlen($signerPhone) >= 10 ? substr($signerPhone, -10) : $signerPhone;
            if (!hash_equals($expectedPhone, $signerPhone)) {
                return '';
            }
            if ($expectedName !== '') {
                $signerName = $this->normalizePersonName($this->signerFullName($signer));
                if (!hash_equals($expectedName, $signerName)) {
                    return '';
                }
            }
            return $historicalSignerId;
        }
        return '';
    }

    /** Construye la identidad FAD sin perder segundos nombres. */
    private function candidateSignerPayload(array $candidate, string $fadEmail, string $phone): array
    {
        $givenNames = trim(implode(' ', array_filter([
            trim((string) ($candidate['nombres'] ?? '')),
            trim((string) ($candidate['segundo_nombre'] ?? '')),
        ])));
        return [
            'name' => $givenNames,
            'lastName' => trim((string) ($candidate['apellidop'] ?? '')),
            'secondLastName' => trim((string) ($candidate['apellidom'] ?? '')),
            'email' => $fadEmail,
            'companyEmail' => $fadEmail,
            'phone' => $phone,
            'securityCode' => substr($phone, -4),
            'countryId' => $this->env('FAD_RRHH_COUNTRY_ID'),
            'countryCode' => $this->env('FAD_RRHH_COUNTRY_CODE', '+52'),
        ];
    }

    private function signerIdentifier(array $signer): string
    {
        return $this->findValue($signer, [
            'signerId', 'idSigner', 'signer_id', 'id_signer',
            'userSignerId', 'signerUuid', 'uuid', 'signer', 'id',
        ]);
    }

    private function findWorkerSigner(
        array $signers,
        string $fullName,
        string $email,
        string $phone,
        bool $requireExactEmail = false,
        string $legacyIdentityEmail = '',
        string $legacyIdentityName = ''
    ): ?array
    {
        $expectedName = $this->normalizePersonName($fullName);
        $expectedNames = array_values(array_unique(array_filter([
            $expectedName,
            $this->normalizePersonName($legacyIdentityName),
        ])));
        $expectedEmail = mb_strtolower(trim($email), 'UTF-8');
        $expectedPhone = preg_replace('/\D+/', '', $phone) ?? '';
        $expectedPhone = strlen($expectedPhone) >= 10 ? substr($expectedPhone, -10) : $expectedPhone;
        $best = null;
        $bestScore = 0;

        if ($requireExactEmail) {
            if ($expectedEmail === '') {
                throw new \RuntimeException('No se pudo validar el correo relay del firmante FAD.');
            }
            $matches = array_values(array_filter(
                $signers,
                fn($signer): bool => is_array($signer)
                    && $this->signerUsesExactEmail($signer, $expectedEmail)
            ));
            if (count($matches) > 1) {
                throw new \RuntimeException(
                    'FAD devolvio mas de un firmante con el mismo correo relay. '
                    . 'No se eligio ninguno para evitar mezclar identidades.'
                );
            }
            if ($matches) {
                return $matches[0];
            }

            // En una correccion cambia el alias relay del ciclo, pero FAD exige
            // un telefono unico por firmante. Se permite reutilizar el registro
            // anterior solo con coincidencia exacta de nombre y telefono y con
            // un correo perteneciente al mismo espacio relay protegido.
            $relayMatches = array_values(array_filter(
                $signers,
                function ($signer) use ($expectedEmail, $expectedNames, $expectedPhone): bool {
                    if (!is_array($signer)
                        || !$this->signerUsesRelayNamespace($signer, $expectedEmail)) {
                        return false;
                    }
                    $signerPhone = preg_replace('/\D+/', '', $this->findValue($signer, [
                        'phone', 'phoneNumber', 'cellphone', 'mobile', 'telefono',
                    ])) ?? '';
                    $signerPhone = strlen($signerPhone) >= 10 ? substr($signerPhone, -10) : $signerPhone;
                    $signerName = $this->normalizePersonName($this->signerFullName($signer));
                    return $expectedPhone !== ''
                        && $expectedNames !== []
                        && hash_equals($expectedPhone, $signerPhone)
                        && in_array($signerName, $expectedNames, true);
                }
            ));
            if (count($relayMatches) > 1) {
                throw new \RuntimeException(
                    'FAD devolvio mas de un firmante relay con el mismo nombre y telefono. '
                    . 'No se eligio ninguno para evitar mezclar identidades.'
                );
            }
            if ($relayMatches) {
                return $relayMatches[0];
            }

            // Los primeros contratos se enviaron con el correo personal antes
            // de que existiera el alias relay. En una correccion se puede
            // recuperar ese firmante legado, pero solo con coincidencia exacta
            // y unica de correo personal, nombre y telefono.
            $legacyEmail = mb_strtolower(trim($legacyIdentityEmail), 'UTF-8');
            if ($legacyEmail === '') {
                return null;
            }
            $legacyMatches = array_values(array_filter(
                $signers,
                function ($signer) use ($legacyEmail, $expectedNames, $expectedPhone): bool {
                    if (!is_array($signer)
                        || !$this->signerUsesExactEmail($signer, $legacyEmail)) {
                        return false;
                    }
                    $signerPhone = preg_replace('/\D+/', '', $this->findValue($signer, [
                        'phone', 'phoneNumber', 'cellphone', 'mobile', 'telefono',
                    ])) ?? '';
                    $signerPhone = strlen($signerPhone) >= 10 ? substr($signerPhone, -10) : $signerPhone;
                    $signerName = $this->normalizePersonName($this->signerFullName($signer));
                    return $expectedPhone !== ''
                        && $expectedNames !== []
                        && hash_equals($expectedPhone, $signerPhone)
                        && in_array($signerName, $expectedNames, true);
                }
            ));
            if (count($legacyMatches) > 1) {
                throw new \RuntimeException(
                    'FAD devolvio mas de un firmante legado con el mismo correo, nombre y telefono. '
                    . 'No se eligio ninguno para evitar mezclar identidades.'
                );
            }
            return $legacyMatches[0] ?? null;
        }

        foreach ($signers as $signer) {
            if (!is_array($signer)) continue;
            $signerEmail = mb_strtolower($this->findValue($signer, [
                'email', 'companyEmail', 'personalEmail', 'mail', 'correo',
            ]), 'UTF-8');
            $signerPhone = preg_replace('/\D+/', '', $this->findValue($signer, [
                'phone', 'phoneNumber', 'cellphone', 'mobile', 'telefono',
            ])) ?? '';
            $signerPhone = strlen($signerPhone) >= 10 ? substr($signerPhone, -10) : $signerPhone;
            $signerName = $this->normalizePersonName($this->signerFullName($signer));

            $score = 0;
            if ($expectedEmail !== '' && $signerEmail === $expectedEmail) $score += 8;
            if ($expectedPhone !== '' && $signerPhone === $expectedPhone) $score += 4;
            if ($expectedName !== '' && $signerName === $expectedName) $score += 2;
            // Correo exacto, o bien teléfono y nombre exactos, identifican al
            // colaborador sin depender de mayúsculas ni del formato telefónico.
            if ($score >= 6 && $score > $bestScore) {
                $best = $signer;
                $bestScore = $score;
            }
        }
        return $best;
    }

    private function signerUsesExactEmail(array $signer, string $expectedEmail): bool
    {
        $expectedEmail = mb_strtolower(trim($expectedEmail), 'UTF-8');
        if ($expectedEmail === '') {
            return false;
        }
        foreach (['email', 'companyEmail', 'personalEmail', 'mail', 'correo'] as $key) {
            $candidate = mb_strtolower(trim($this->findValue($signer, [$key])), 'UTF-8');
            if ($candidate !== '' && hash_equals($expectedEmail, $candidate)) {
                return true;
            }
        }
        return false;
    }

    private function signerUsesRelayNamespace(array $signer, string $expectedEmail): bool
    {
        $expectedNamespace = $this->relayEmailNamespace($expectedEmail);
        if ($expectedNamespace === '') {
            return false;
        }
        foreach (['email', 'companyEmail', 'personalEmail', 'mail', 'correo'] as $key) {
            $candidate = $this->findValue($signer, [$key]);
            if ($candidate !== '' && hash_equals($expectedNamespace, $this->relayEmailNamespace($candidate))) {
                return true;
            }
        }
        return false;
    }

    private function relayEmailNamespace(string $email): string
    {
        $email = mb_strtolower(trim($email), 'UTF-8');
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return '';
        }
        [$local, $domain] = explode('@', $email, 2);
        if (!preg_match('/^(.+\+fad-|fad-)[a-f0-9]{32}$/D', $local, $match)) {
            return '';
        }
        return $match[1] . '@' . $domain;
    }

    private function isPhoneAlreadyRegisteredError(\Throwable $e): bool
    {
        return preg_match(
            '/(?:numero|número)?\s*(?:de\s+)?(?:telefono|teléfono|phone).{0,100}'
            . '(?:ya\s+existe|exist|registrad|duplicad|in\s+use)/iu',
            $e->getMessage()
        ) === 1;
    }

    private function signerIdUsesExactEmail(array $signers, string $signerId, string $expectedEmail): bool
    {
        $signerId = trim($signerId);
        if ($signerId === '') {
            return false;
        }
        foreach ($signers as $signer) {
            if (!is_array($signer) || !hash_equals($signerId, $this->signerIdentifier($signer))) {
                continue;
            }
            return $this->signerUsesExactEmail($signer, $expectedEmail);
        }
        return false;
    }

    private function signerFullName(array $signer): string
    {
        $fullName = $this->findValue($signer, ['fullName', 'signerName', 'nombreCompleto']);
        if ($fullName !== '') return $fullName;
        return trim(implode(' ', array_filter([
            $signer['name'] ?? $signer['nombre'] ?? '',
            $signer['lastName'] ?? $signer['apellidoPaterno'] ?? '',
            $signer['secondLastName'] ?? $signer['apellidoMaterno'] ?? '',
        ])));
    }

    private function findLegalSigner(array $signers, string $expectedName): array
    {
        $expected = $this->normalizePersonName($expectedName);
        $bestDistance = null;
        $best = [];
        foreach ($signers as $signer) {
            if (!is_array($signer)) {
                continue;
            }
            $fullName = trim((string) ($signer['fullName'] ?? ''));
            if ($fullName === '') {
                $fullName = trim(implode(' ', array_filter([
                    $signer['name'] ?? '',
                    $signer['lastName'] ?? '',
                    $signer['secondLastName'] ?? '',
                ])));
            }
            $normalized = $this->normalizePersonName($fullName);
            if ($normalized === '') {
                continue;
            }
            $distance = levenshtein($expected, $normalized);
            if ($bestDistance === null || $distance < $bestDistance) {
                $bestDistance = $distance;
                $best = [$signer];
            } elseif ($distance === $bestDistance) {
                $best[] = $signer;
            }
        }
        if ($bestDistance === null || $bestDistance > 1) {
            throw new \RuntimeException(
                'No se encontró en FAD al representante legal ' . $expectedName . '. Capital Humano debe registrarlo primero.'
            );
        }
        if (count($best) !== 1) {
            throw new \RuntimeException(
                'Hay más de un firmante parecido al representante legal ' . $expectedName . '; se requiere depurar el catálogo FAD.'
            );
        }
        return $best[0];
    }

    private function normalizePersonName(string $name): string
    {
        $upper = mb_strtoupper(trim($name), 'UTF-8');
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $upper);
        return trim((string) preg_replace('/[^A-Z0-9]+/', ' ', $ascii !== false ? $ascii : $upper));
    }

    private function legalPhone(array $signer): string
    {
        $phone = preg_replace('/\D+/', '', (string) ($signer['phone'] ?? ''));
        if (!is_string($phone) || strlen($phone) < 10) {
            throw new \RuntimeException('El representante legal no tiene un teléfono válido registrado en FAD.');
        }
        return substr($phone, -10);
    }

    private function signerEmail(array $signer): string
    {
        $email = mb_strtolower(trim($this->findValue($signer, [
            'email', 'companyEmail', 'personalEmail', 'mail', 'correo',
        ])), 'UTF-8');
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }

    private function normalizeSigningOrder(string $signingOrder): string
    {
        $signingOrder = strtoupper(trim($signingOrder));
        if (!in_array($signingOrder, ['WORKER_FIRST', 'LEGAL_FIRST'], true)) {
            throw new \InvalidArgumentException('El orden de firma FAD no es válido.');
        }
        return $signingOrder;
    }

    private function creationAttemptId(
        string $scope,
        int $subjectId,
        string $templateCode,
        int $cycle
    ): string {
        try {
            $nonce = bin2hex(random_bytes(32));
        } catch (\Throwable $e) {
            throw new \RuntimeException('No fue posible generar una reserva segura para el envio FAD.', 0, $e);
        }
        return hash('sha256', implode('|', [
            strtoupper(trim($scope)),
            (string) $subjectId,
            strtoupper(trim($templateCode)),
            (string) max(1, $cycle),
            $nonce,
        ]));
    }

    private function creationInProgressMessage(array $record): string
    {
        if (!empty($record['creacion_ambigua'])) {
            return 'El intento anterior pudo haber creado una solicitud en FAD. '
                . 'No vuelvas a enviarla: sincroniza o reconcilia la referencia antes de continuar.';
        }
        return 'El envío a FAD ya está en proceso en otra sesión. Espera a que termine y sincroniza el estado.';
    }

    private function correctionReason(array $signerOverrides): ?string
    {
        $reason = trim((string) (
            $signerOverrides['correction_reason']
                ?? $signerOverrides['motivo_correccion']
                ?? ''
        ));
        if ($reason === '') {
            return null;
        }
        return trim((string) preg_replace('/\s+/u', ' ', $reason));
    }

    private function cycleIntent(array $signerOverrides, ?string $reason): string
    {
        $intent = strtoupper(trim((string) (
            $signerOverrides['cycle_intent']
                ?? $signerOverrides['new_cycle_type']
                ?? $signerOverrides['tipo_nuevo_ciclo']
                ?? ''
        )));
        $aliases = [
            'NUEVA_ACTUALIZACION' => FadRrhh::CYCLE_TYPE_UPDATE,
            'ACTUALIZACION' => FadRrhh::CYCLE_TYPE_UPDATE,
            'CORRECCION' => FadRrhh::CYCLE_TYPE_CORRECTION,
        ];
        $intent = $aliases[$intent] ?? $intent;
        if ($intent === '') {
            // Compatibilidad: los clientes anteriores solo mandaban un motivo
            // cuando querían corregir el contrato previo.
            return $reason === null
                ? FadRrhh::CYCLE_TYPE_UPDATE
                : FadRrhh::CYCLE_TYPE_CORRECTION;
        }
        if (!in_array($intent, [FadRrhh::CYCLE_TYPE_UPDATE, FadRrhh::CYCLE_TYPE_CORRECTION], true)) {
            throw new \InvalidArgumentException('El tipo de nuevo ciclo contractual no es válido.');
        }
        return $intent;
    }

    private function isTerminalStatus(string $status): bool
    {
        return in_array($status, [
            FadRrhh::STATUS_SIGNED,
            FadRrhh::STATUS_CANCELLED,
            FadRrhh::STATUS_EXPIRED,
            FadRrhh::STATUS_REJECTED,
            FadRrhh::STATUS_ERROR,
        ], true);
    }

    private function assertNewCycleAuthorized(array $signerOverrides, ?string $reason): void
    {
        if (($signerOverrides['force_new_cycle'] ?? false) !== true) {
            throw new \RuntimeException(
                'El contrato anterior ya terminó; confirma explícitamente la creación de un nuevo ciclo contractual.'
            );
        }
        $length = $reason === null ? 0 : mb_strlen($reason, 'UTF-8');
        if ($length < 10 || $length > 500) {
            throw new \RuntimeException(
                'Indica el motivo del nuevo ciclo contractual (entre 10 y 500 caracteres).'
            );
        }
    }

    private function assertCandidateSyncActual(
        int $idCandidato,
        int $expectedCycle,
        string $expectedRequisitionId
    ): void {
        if (!FadRrhh::coincideCicloActual($idCandidato, $expectedCycle, $expectedRequisitionId)) {
            throw new \RuntimeException(
                'La respuesta de FAD pertenece a un ciclo anterior del candidato y fue descartada.',
                40901
            );
        }
    }

    private function assertPersonaSyncActual(
        int $idPersona,
        string $templateCode,
        int $expectedCycle,
        string $expectedRequisitionId
    ): void {
        if (!FadRrhhPersona::coincideCicloActual(
            $idPersona,
            $templateCode,
            $expectedCycle,
            $expectedRequisitionId
        )) {
            throw new \RuntimeException(
                'La respuesta de FAD pertenece a un ciclo anterior del colaborador y fue descartada.',
                40901
            );
        }
    }

    private function discardedSyncState(?array $record): array
    {
        $state = $this->estadoDesdeRegistro($record);
        $state['sincronizacion_descartada'] = true;
        $state['mensaje_sincronizacion'] =
            'Se descartó una respuesta tardía de un ciclo FAD anterior. El ciclo actual no fue modificado.';
        return $state;
    }

    /**
     * Construye un contexto con ligas únicamente para un reenvío manual
     * autorizado. Nunca contiene el PDF firmado ni destinatarios de cierre.
     */
    private function legalCountryCode(array $signer): string
    {
        $countryCode = trim((string) ($signer['countryCode'] ?? ''));
        return preg_match('/^\+\d{1,4}$/', $countryCode)
            ? $countryCode
            : $this->env('FAD_RRHH_COUNTRY_CODE', '+52');
    }

    /** @return array{0:?string,1:?string} */
    private function resolveSigningUrls(
        string $token,
        array $requisition,
        string $requisitionId,
        string $workerSignerId,
        string $legalSignerId,
        string $signingOrder
    ): array {
        $workerUrl = $this->findSigningUrlForSigner($requisition, $workerSignerId);
        $legalUrl = $this->findSigningUrlForSigner($requisition, $legalSignerId);

        // La respuesta de alta puede incluir únicamente firstTicket. El detalle
        // de la solicitud contiene las ligas individuales de ambos firmantes.
        if ($workerUrl === null || $legalUrl === null) {
            try {
                $info = $this->portalClient()->getRequisitionInfo($token, $requisitionId);
                $workerUrl = $workerUrl ?? $this->findSigningUrlForSigner($info, $workerSignerId);
                $legalUrl = $legalUrl ?? $this->findSigningUrlForSigner($info, $legalSignerId);
            } catch (\Throwable $e) {
                error_log('FadRrhhService::resolveSigningUrls detalle no disponible: ' . $e->getMessage());
            }
        }

        $firstTicket = $this->validatedSigningUrl(
            $this->findValue($requisition, ['firstTicket', 'signingUrl', 'ticketUrl', 'url'])
        );
        $signingOrder = strtoupper(trim($signingOrder));
        if ($signingOrder === 'LEGAL_FIRST') {
            $legalUrl = $legalUrl ?? $firstTicket;
        } else {
            $workerUrl = $workerUrl ?? $firstTicket;
        }
        return [$workerUrl, $legalUrl];
    }

    private function validatedSigningUrl(string $url): ?string
    {
        $url = trim($url);
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return $scheme === 'https'
            && filter_var($url, FILTER_VALIDATE_URL)
            && ($host === 'firmaautografa.com' || str_ends_with($host, '.firmaautografa.com'))
            ? $url
            : null;
    }

    private function findSigningUrlForSigner(array $data, string $signerId): ?string
    {
        $signerId = trim($signerId);
        if ($signerId === '') return null;
        $rowSignerId = $this->findValue($data, ['signerId', 'idSigner']);
        if ($rowSignerId === $signerId) {
            $url = $this->findValue($data, ['signingUrl', 'ticketUrl', 'link', 'url']);
            $url = $this->validatedSigningUrl($url);
            if ($url !== null) return $url;
        }
        foreach ($data as $value) {
            if (is_array($value)) {
                $url = $this->findSigningUrlForSigner($value, $signerId);
                if ($url !== null) {
                    return $url;
                }
            }
        }
        return null;
    }

    private function safePdfName(string $name, int $idCandidato, string $uploadKey = ''): string
    {
        $base = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename($name));
        if (!is_string($base) || $base === '' || !str_ends_with(strtolower($base), '.pdf')) {
            $base = 'contrato.pdf';
        }
        $stem = preg_replace('/\.pdf$/i', '', $base) ?: 'contrato';
        $key = preg_replace('/[^A-Za-z0-9_-]+/', '', $uploadKey) ?: '';
        $suffix = '_' . $idCandidato . ($key !== '' ? '_' . substr($key, 0, 16) : '') . '.pdf';
        return substr($stem, 0, max(1, 180 - strlen($suffix))) . $suffix;
    }

    /** FAD acepta referencias simples; normaliza guiones bajos y símbolos antes del POST. */
    private function safeFadReference(string $reference, string $fallback): string
    {
        $reference = strtoupper(trim($reference));
        $reference = preg_replace('/[^A-Z0-9-]+/', '-', $reference) ?? '';
        $reference = trim(preg_replace('/-+/', '-', $reference) ?? '', '-');
        if ($reference === '') {
            $reference = strtoupper(trim($fallback));
            $reference = preg_replace('/[^A-Z0-9-]+/', '-', $reference) ?? 'SPARTA-RRHH';
            $reference = trim(preg_replace('/-+/', '-', $reference) ?? '', '-');
        }
        return substr($reference, 0, 120);
    }

    /** Extrae el folio de documento de cualquiera de las variantes conocidas de FAD. */
    private function documentIdentifier(array $document): string
    {
        return $this->findValue($document, [
            'documentId', 'idDocument', 'document_id', 'id_document',
            'fileId', 'file_id', 'uuid', 'id',
        ]);
    }

    private function documentName(array $document): string
    {
        return $this->findValue($document, [
            'name', 'fileName', 'filename', 'file_name',
            'documentName', 'document_name', 'originalName', 'original_name',
        ]);
    }

    /**
     * Busca únicamente un archivo cuyo nombre completo coincida. El nombre
     * incluye persona y vista previa, así que nunca reutiliza el PDF de otro flujo.
     */
    private function findExistingDocumentId(string $token, string $userId, string $fileName): string
    {
        $matches = [];
        foreach ($this->portalClient()->getDocuments($token, $userId) as $document) {
            if (!is_array($document)
                || strcasecmp(trim($this->documentName($document)), trim($fileName)) !== 0) {
                continue;
            }
            $id = $this->documentIdentifier($document);
            if ($id === '') continue;
            $date = $this->findValue($document, [
                'modificationDate', 'modifiedAt', 'modified_at',
                'creationDate', 'createdAt', 'created_at',
            ]);
            $matches[] = ['id' => $id, 'date' => $date];
        }
        usort($matches, static fn(array $a, array $b): int => strcmp($b['date'], $a['date']));
        return (string) ($matches[0]['id'] ?? '');
    }

    /** FAD puede confirmar la carga sin incluir el folio en la respuesta del POST. */
    private function recoverUploadedDocumentId(string $token, string $userId, string $fileName): string
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            if ($attempt > 0) usleep(250000);
            $documentId = $this->findExistingDocumentId($token, $userId, $fileName);
            if ($documentId !== '') return $documentId;
        }
        return '';
    }

    private function acceptanceLegend(string $fullName, ?\DateTimeInterface $date = null): string
    {
        $fullName = trim(preg_replace('/\s+/', ' ', $fullName) ?? '');
        if ($fullName === '') {
            throw new \InvalidArgumentException('No se puede generar la leyenda FAD sin el nombre del colaborador.');
        }
        $date = $date ?? new \DateTimeImmutable('now', new \DateTimeZone('America/Mexico_City'));
        $months = [
            1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
            'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
        ];
        return sprintf(
            'Yo (%s), firmo el presente contrato de forma digital, mediante FAD, reconociendo y produciendo los mismos efectos que firma autógrafa, dicha firma se realiza en fecha %s de %s de %s.',
            $fullName,
            $date->format('d'),
            $months[(int) $date->format('n')],
            $date->format('Y')
        );
    }

    private function orderedSigners(array $worker, array $legal, string $signingOrder): array
    {
        $signingOrder = strtoupper(trim($signingOrder));
        if (!in_array($signingOrder, ['WORKER_FIRST', 'LEGAL_FIRST'], true)) {
            throw new \InvalidArgumentException('Selecciona un orden de firma FAD válido.');
        }
        if ($signingOrder === 'LEGAL_FIRST') {
            $legal['order'] = 1;
            $worker['order'] = 2;
            return [$legal, $worker];
        }
        $worker['order'] = 1;
        $legal['order'] = 2;
        return [$worker, $legal];
    }

    /**
     * FAD no permite crear una solicitud sin indicar como entregara el QR.
     * El correo del proveedor se habilita para Juridico solo si tiene el primer
     * turno. Si va despues, queda deshabilitado y Sparta entrega su liga una vez
     * que FAD reporta signDate del colaborador. Para el colaborador segundo se
     * usa la notificacion dirigida al alias protegido, nunca SMS a su telefono.
     * Para Juridico segundo, SMS queda como canal tecnico exigido por FAD.
     */
    private function qrDelivery(bool $legalSigner = false, bool $firstInOrder = true): array
    {
        if ($firstInOrder) {
            return $legalSigner
                ? ['notification' => true, 'sendSMS' => false]
                : ['notification' => false, 'sendSMS' => true];
        }
        return $legalSigner
            ? ['notification' => false, 'sendSMS' => true]
            : ['notification' => true, 'sendSMS' => false];
    }

    /**
     * Replica la verificacion de identidad que utiliza el portal oficial FAD.
     * Se agrega al candidato o colaborador según su checkbox. Para el firmante
     * legal solo se agrega cuando su control independiente se activa de forma
     * expresa. Incluye INE contra selfie y selfie contra prueba.
     */
    private function identityVerification(bool $enabled): array
    {
        if (!$enabled) {
            return [];
        }
        return [
            'inePictureFront' => true,
            'inePictureBack' => true,
            'compareIneSelfie' => true,
            'compareSelfieProof' => true,
        ];
    }

    private function ineVerificationRequested(array $overrides): bool
    {
        if (!array_key_exists('verify_ine', $overrides)) {
            return $this->ineVerificationEnabled();
        }
        $value = $overrides['verify_ine'];
        if (is_bool($value)) return $value;
        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    private function legalIneVerificationRequested(array $overrides): bool
    {
        if (!array_key_exists('verify_ine_legal', $overrides)) {
            return false;
        }
        $value = $overrides['verify_ine_legal'];
        if (is_bool($value)) return $value;
        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    private function ineVerificationEnabled(): bool
    {
        $value = trim((string) getenv('FAD_RRHH_INE_VERIFICATION'));
        return $value === '' || in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }

    private function formatBox(array $box, bool $signature): array
    {
        $required = ['page', 'positionX1', 'positionX2', 'positionY1', 'positionY2'];
        if (!is_array($box) || array_diff($required, array_keys($box))) {
            throw new \RuntimeException('Una posición de firma de la plantilla no es válida.');
        }
        $normalized = [];
        foreach (array_slice($required, 1) as $key) {
            $value = (float) $box[$key];
            if ($value < 0 || $value > 1) {
                throw new \RuntimeException('Las coordenadas FAD deben estar entre 0 y 1.');
            }
            $normalized[$key] = $value;
        }
        if ($normalized['positionX2'] <= $normalized['positionX1']
            || $normalized['positionY2'] <= $normalized['positionY1']) {
            throw new \RuntimeException('El área FAD debe tener ancho y alto positivos.');
        }
        // El catálogo interno usa fracciones normalizadas (0..1), mientras
        // que el visor móvil de FAD aplica los valores directamente como CSS %.
        // Por ejemplo, 0.88 debe enviarse como 88 para aparecer al 88% de la hoja.
        foreach ($normalized as $key => $value) {
            $box[$key] = number_format($value * 100, 4, '.', '');
        }
        $box['page'] = (string) max(1, (int) $box['page']);
        if ($signature) {
            $box['signerType'] = 'Firmante';
            $box['centerX'] = number_format(((float) $box['positionX1'] + (float) $box['positionX2']) / 2, 4, '.', '');
            $box['centerY'] = number_format(((float) $box['positionY1'] + (float) $box['positionY2']) / 2, 4, '.', '');
            $box['optional'] = false;
        }
        return $box;
    }

    private function findValue(array $data, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_scalar($data[$key])) {
                return trim((string) $data[$key]);
            }
        }
        foreach ($data as $value) {
            if (is_array($value)) {
                $found = $this->findValue($value, $keys);
                if ($found !== '') return $found;
            }
        }
        return '';
    }

    private function normalizeStatus(string $status): string
    {
        $status = strtoupper(trim($status));
        $map = [
            'COMPLETED' => FadRrhh::STATUS_SIGNED,
            'SIGNED' => FadRrhh::STATUS_SIGNED,
            'PENDING' => FadRrhh::STATUS_PENDING,
            'IN_PROCESS' => FadRrhh::STATUS_PENDING,
            'CANCEL' => FadRrhh::STATUS_CANCELLED,
            'CANCELED' => FadRrhh::STATUS_CANCELLED,
            'CANCELLED' => FadRrhh::STATUS_CANCELLED,
            'CANCELADO' => FadRrhh::STATUS_CANCELLED,
            'CANCELADA' => FadRrhh::STATUS_CANCELLED,
            'VOID' => FadRrhh::STATUS_CANCELLED,
            'VOIDED' => FadRrhh::STATUS_CANCELLED,
            'EXPIRED' => FadRrhh::STATUS_EXPIRED,
            'REJECTED' => FadRrhh::STATUS_REJECTED,
            'ERROR' => FadRrhh::STATUS_ERROR,
        ];
        return $map[$status] ?? FadRrhh::STATUS_PENDING;
    }

    private function safeCatalog(array $items): array
    {
        $result = [];
        foreach ($items as $item) {
            if (!is_array($item)) continue;
            $id = $this->findValue($item, ['id', 'requisitionTypeId', 'signTimeId', 'lifeTimeId']);
            $name = $this->findValue($item, [
                'name', 'description', 'label', 'type', 'requisitionType', 'signTime',
            ]);
            if ($id !== '') {
                $result[] = ['id' => $id, 'nombre' => $name];
            }
        }
        return $result;
    }

    private function suggestCountry(array $signers): ?array
    {
        foreach ($signers as $signer) {
            if (!is_array($signer)) continue;
            $code = $this->findValue($signer, ['countryCode']);
            $id = $this->findValue($signer, ['countryId']);
            if ($id !== '' && in_array($code, ['+52', '+521', '52', '521'], true)) {
                return ['id' => $id, 'codigo' => '+52'];
            }
        }
        return null;
    }
}
