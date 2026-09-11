<?php

namespace Services;

/**
 * Catálogo cerrado de contratos autorizables para Capital Humano.
 *
 * Las coordenadas son una propuesta basada en los machotes entregados. Cada
 * plantilla permanece bloqueada hasta que Capital Humano valide visualmente
 * sus áreas en FAD y active la variable de aprobación correspondiente.
 */
final class FadRrhhTemplateCatalog
{
    public const AMIGO_GENERAL_NUEVO = 'AMIGO_GENERAL_NUEVO';
    public const AMIGO_ACTUALIZACION = 'AMIGO_ACTUALIZACION';
    public const PENSIONAMAX_NUEVO = 'PENSIONAMAX_NUEVO';
    public const AMIGO_GESTOR_COBRANZA = 'AMIGO_GESTOR_COBRANZA';
    public const SUBJECT_CANDIDATE = 'CANDIDATE';
    public const SUBJECT_EMPLOYEE = 'EMPLOYEE';

    public function all(): array
    {
        return [
            self::AMIGO_GENERAL_NUEVO => $this->definition(
                self::AMIGO_GENERAL_NUEVO,
                'Contrato general — nuevo ingreso corporativo',
                'AMIGO_EFECTIVO',
                'Amigo Efectivo S.A.P.I. de C.V.',
                'GABRIELA LUCERO SANCHEZ',
                self::SUBJECT_CANDIDATE,
                8,
                'FAD_RRHH_TEMPLATE_AMIGO_GENERAL_APPROVED'
            ),
            self::AMIGO_ACTUALIZACION => $this->definition(
                self::AMIGO_ACTUALIZACION,
                'Actualización y reconocimiento de antigüedad',
                'AMIGO_EFECTIVO',
                'Amigo Efectivo S.A.P.I. de C.V.',
                'GABRIELA LUCERO SANCHEZ',
                self::SUBJECT_EMPLOYEE,
                8,
                'FAD_RRHH_TEMPLATE_AMIGO_ACTUALIZACION_APPROVED'
            ),
            self::PENSIONAMAX_NUEVO => $this->definition(
                self::PENSIONAMAX_NUEVO,
                'Contrato Pensionamax — nuevo ingreso',
                'PENSIONAMAX',
                'Pensionamax S.A.P.I. de C.V.',
                'MARIA DEL CARMEN JARAMILLO CAMACHO',
                self::SUBJECT_CANDIDATE,
                9,
                'FAD_RRHH_TEMPLATE_PENSIONAMAX_APPROVED'
            ),
            self::AMIGO_GESTOR_COBRANZA => $this->definition(
                self::AMIGO_GESTOR_COBRANZA,
                'Contrato gestor de cobranza',
                'AMIGO_EFECTIVO',
                'Amigo Efectivo S.A.P.I. de C.V.',
                'GABRIELA LUCERO SANCHEZ',
                self::SUBJECT_CANDIDATE,
                8,
                'FAD_RRHH_TEMPLATE_GESTOR_COBRANZA_APPROVED'
            ),
        ];
    }

    public function get(string $code): array
    {
        $code = strtoupper(trim($code));
        $templates = $this->all();
        if ($code === '' || !isset($templates[$code])) {
            throw new \InvalidArgumentException('Selecciona un tipo de contrato FAD válido.');
        }
        return $templates[$code];
    }

    public function publicCatalog(): array
    {
        return array_values(array_map(static function (array $template): array {
            return [
                'code' => $template['code'],
                'label' => $template['label'],
                'company_code' => $template['company_code'],
                'company_name' => $template['company_name'],
                'legal_signer_name' => $template['legal_signer_name'],
                'subject_scope' => $template['subject_scope'],
                'expected_pages' => $template['expected_pages'],
                'approved' => $template['approved'],
                'generator_supported' => $template['generator_supported'],
                'beneficiaries_min' => $template['beneficiaries_min'],
                'beneficiaries_max' => $template['beneficiaries_max'],
            ];
        }, $this->all()));
    }

    private function definition(
        string $code,
        string $label,
        string $companyCode,
        string $companyName,
        string $legalSignerName,
        string $subjectScope,
        int $pages,
        string $approvalEnv
    ): array {
        return [
            'code' => $code,
            'label' => $label,
            'company_code' => $companyCode,
            'company_name' => $companyName,
            'legal_signer_name' => $legalSignerName,
            'subject_scope' => $subjectScope,
            'expected_pages' => $pages,
            'approval_env' => $approvalEnv,
            'approved' => $this->envBool($approvalEnv),
            'generator_supported' => in_array($code, [
                self::AMIGO_GENERAL_NUEVO,
                self::AMIGO_ACTUALIZACION,
                self::PENSIONAMAX_NUEVO,
                self::AMIGO_GESTOR_COBRANZA,
            ], true),
            'beneficiaries_min' => 1,
            // El generador amplía la tabla contractual de forma controlada
            // cuando se capturan más de dos beneficiarios.
            'beneficiaries_max' => 8,
            'worker_signatures' => $this->signatureBoxes($pages, false, $code),
            'legal_signatures' => $this->signatureBoxes($pages, true, $code),
            'certificate' => $this->certificateBox($pages, $code),
        ];
    }

    private function signatureBoxes(int $pages, bool $legal, string $templateCode): array
    {
        $boxes = [];
        // Las firmas laterales aparecen en todas las hojas salvo la ultima.
        // La ultima pagina utiliza unicamente las dos lineas finales.
        for ($page = 1; $page < $pages; $page++) {
            $boxes[] = [
                'page' => $page,
                'positionX1' => 0.88,
                'positionX2' => 0.985,
                // Calibrado contra la referencia visual de FAD: la responsable
                // ocupa el primer recuadro de la franja media y el colaborador
                // el segundo, sin salir del margen derecho de la hoja.
                'positionY1' => $legal ? 0.35 : 0.46,
                'positionY2' => $legal ? 0.44 : 0.55,
            ];
        }
        // El machote de Amigo Efectivo deja las líneas finales más arriba que
        // Pensionamax. Las coordenadas no pueden compartirse sin desplazar las
        // firmas fuera de los nombres impresos en la última hoja.
        // La coordenada final se calibra contra la linea impresa de cada PDF;
        // no puede compartirse porque los machotes terminan a alturas distintas.
        if ($templateCode === self::AMIGO_GENERAL_NUEVO) {
            // La linea final del machote vigente queda aproximadamente al
            // 65.4 % de la hoja. La firma termina sobre la linea y no invade
            // el parrafo de consentimiento.
            $lastPageY1 = 0.594;
            $lastPageY2 = 0.654;
        } elseif ($templateCode === self::AMIGO_ACTUALIZACION) {
            // La linea impresa se encuentra aproximadamente al 69.2 % de la
            // ultima hoja. El borde inferior del area termina justo sobre esa
            // linea para no cubrir GENERALIDADES ni los nombres impresos.
            $lastPageY1 = 0.632;
            $lastPageY2 = 0.692;
        } elseif ($templateCode === self::AMIGO_GESTOR_COBRANZA) {
            $lastPageY1 = 0.657;
            $lastPageY2 = 0.722;
        } else {
            $lastPageY1 = 0.455;
            $lastPageY2 = 0.515;
        }
        // En la ultima hoja solo se agregan las dos areas de firma finales.
        $lastPageX1 = $legal ? 0.15 : 0.52;
        $lastPageX2 = $legal ? 0.42 : 0.79;
        if ($templateCode === self::AMIGO_ACTUALIZACION) {
            // Ajuste independiente validado contra la ultima hoja del machote:
            // la firma legal conserva su posicion aprobada y solo el espacio
            // del colaborador se centra sobre su linea impresa.
            $lastPageX1 = $legal ? 0.14 : 0.47;
            $lastPageX2 = $legal ? 0.41 : 0.74;
        }
        $boxes[] = [
            'page' => $pages,
            'positionX1' => $lastPageX1,
            'positionX2' => $lastPageX2,
            'positionY1' => $lastPageY1,
            'positionY2' => $lastPageY2,
        ];
        return $boxes;
    }

    private function certificateBox(int $pages, string $templateCode): array
    {
        // El bloque de nombres termina a distinta altura en cada machote. El
        // certificado se mantiene pequeno, pero siempre debajo de los nombres.
        if ($templateCode === self::AMIGO_ACTUALIZACION) {
            // Debajo de los nombres del patrón, separado del texto impreso.
            $y1 = 0.76;
            $y2 = 0.79;
        } elseif ($templateCode === self::AMIGO_GESTOR_COBRANZA) {
            $y1 = 0.80;
            $y2 = 0.83;
        } elseif ($templateCode === self::PENSIONAMAX_NUEVO) {
            $y1 = 0.61;
            $y2 = 0.64;
        } else {
            $y1 = 0.76;
            $y2 = 0.79;
        }
        return [
            'page' => $pages,
            'positionX1' => 0.15,
            'positionX2' => 0.33,
            'positionY1' => $y1,
            'positionY2' => $y2,
        ];
    }

    private function envBool(string $name): bool
    {
        return in_array(strtolower(trim((string) getenv($name))), ['1', 'true', 'yes', 'on'], true);
    }
}
