<?php

namespace Services;

use Models\CapHum;

/** Consolida el contrato de actualizacion de un colaborador activo. */
final class FadRrhhEmployeeContractDataService
{
    public function forEmployee(int $idPersona, array $overrides = []): array
    {
        $result = CapHum::getDatosContratoFadPersona($idPersona);
        if (empty($result['success']) || empty($result['datos']['persona'])) {
            throw new \RuntimeException((string) ($result['mensaje'] ?? 'Colaborador no encontrado.'));
        }
        $bundle = $result['datos'];
        $persona = $bundle['persona'];
        if ((int) ($persona['id_empresa'] ?? 0) !== 1) {
            throw new \RuntimeException('La actualizacion y reconocimiento de antiguedad corresponde a colaboradores de MaxiKash / Amigo Efectivo.');
        }

        $fullName = trim(implode(' ', array_filter([
            $persona['nombres'] ?? '', $persona['segundo_nombre'] ?? '',
            $persona['apellidop'] ?? '', $persona['apellidom'] ?? '',
        ], static fn($value): bool => trim((string) $value) !== '')));
        $address = trim((string) ($persona['domicilio'] ?? ''));
        $postalCode = trim((string) ($persona['codigo_postal'] ?? ''));
        if ($postalCode !== '' && !str_contains($address, $postalCode)) {
            $address = trim($address . ($address !== '' ? ', ' : '') . $postalCode);
        }
        $contactRows = [];
        foreach (($bundle['contactos_emergencia'] ?? []) as $contact) {
            $name = trim((string) ($contact['nombre'] ?? ''));
            $phone = preg_replace('/\D+/', '', (string) ($contact['telefono'] ?? '')) ?? '';
            if ($name !== '' || $phone !== '') $contactRows[] = ['name' => $name, 'phone' => $phone];
        }
        $country = mb_strtoupper(trim((string) ($persona['pais'] ?? '')), 'UTF-8');
        $nationality = in_array($country, ['MEXICO', 'MÉXICO'], true) ? 'MEXICANA' : '';
        $currentDate = (new \DateTimeImmutable('today', new \DateTimeZone('America/Mexico_City')))->format('Y-m-d');
        $positionWithArea = FadRrhhContractDataService::positionWithArea(
            $persona['puesto'] ?? '',
            $persona['area'] ?? ''
        );
        $base = [
            'full_name' => $fullName,
            'nationality' => $nationality,
            'birth_date' => (string) ($persona['fecha_nacimiento'] ?? ''),
            'sex' => (string) ($persona['sexo'] ?? ''),
            'marital_status' => (string) ($persona['estado_civil'] ?? ''),
            'rfc' => (string) ($persona['rfc'] ?? ''),
            'curp' => (string) ($persona['curp'] ?? ''),
            'nss' => (string) ($persona['nss'] ?? ''),
            'address' => $address,
            'email' => (string) ($persona['correo'] ?? ''),
            'phone' => (string) ($persona['telefono'] ?? ''),
            'emergency_contacts' => self::serializeEmergencyContacts($contactRows),
            'clabe' => (string) ($bundle['cuenta_bancaria']['clabe'] ?? ''),
            'account_number' => (string) ($bundle['cuenta_bancaria']['numero_cuenta'] ?? ''),
            'bank' => (string) ($bundle['cuenta_bancaria']['banco'] ?? ''),
            'position' => $positionWithArea,
            'activities' => [],
            // En actualizacion el sueldo siempre se confirma manualmente; no se
            // precarga ni el bruto ni, mucho menos, el neto.
            'salary' => '',
            'start_date' => $currentDate,
            'beneficiaries' => $bundle['beneficiarios'] ?? [],
            'original_start_date' => (string) ($persona['fecha_ingreso'] ?? ''),
            // El puesto vigente es el punto de partida y continua siendo editable.
            'original_position' => $positionWithArea,
            'original_salary' => '',
        ];
        // No enviar valores vacios como override: asi el consolidado puede buscar
        // primero en la lectura de los documentos cargados del colaborador.
        $preferred = array_filter($base, static function ($value): bool {
            return !($value === null || $value === '' || (is_array($value) && !$value));
        });
        $manualFields = array_keys($overrides);
        $preferred = array_replace($preferred, $overrides);
        $documentBundle = is_array($bundle['expediente_documental'] ?? null)
            ? $bundle['expediente_documental']
            : ['documentos' => [], 'verificacion' => null];
        $contract = FadRrhhContractDataService::consolidate([], $documentBundle, $preferred);
        $needsDocumentReading = empty($contract['data']['beneficiaries'])
            || empty($contract['data']['sex'])
            || empty($contract['data']['marital_status'])
            || empty($contract['data']['emergency_contacts']);
        if ($needsDocumentReading && empty($overrides['beneficiaries'])) {
            $employeeReading = self::readEmployeeApplicationDocument(
                (int) $persona['id'],
                is_array($bundle['documentos_persona'] ?? null) ? $bundle['documentos_persona'] : []
            );
            if ($employeeReading) {
                $documentBundle['documentos'][] = [
                    'tipo_documento' => 'Solicitud interna del expediente del colaborador',
                    'verificacion_calidad' => $employeeReading,
                ];
                $contract = FadRrhhContractDataService::consolidate([], $documentBundle, $preferred);
            }
        }
        if (array_key_exists('emergency_contacts', $overrides) || !$contactRows) {
            $contactRows = self::parseEmergencyContacts($contract['data']['emergency_contacts'] ?? '');
        }
        $contract['data']['emergency_contacts_rows'] = $contactRows;
        $contract['data']['emergency_contacts'] = self::serializeEmergencyContacts($contactRows);
        $validation = FadRrhhContractDataService::validate($contract['data']);
        $contract['missing'] = $validation['missing'];
        $contract['errors'] = $validation['errors'];
        $contract['ready'] = !$validation['missing'] && !$validation['errors'];
        $contract['employee'] = [
            'id' => (int) $persona['id'],
            'numero_empleado' => (string) ($persona['numero_empleado'] ?? ''),
            'empresa' => (string) ($persona['empresa'] ?? 'MaxiKash'),
            'nombres' => (string) ($persona['nombres'] ?? ''),
            'segundo_nombre' => (string) ($persona['segundo_nombre'] ?? ''),
            'apellidop' => (string) ($persona['apellidop'] ?? ''),
            'apellidom' => (string) ($persona['apellidom'] ?? ''),
            'correo' => (string) ($persona['correo'] ?? ''),
            'telefono' => (string) ($persona['telefono'] ?? ''),
        ];
        foreach (array_keys($preferred) as $field) {
            if (array_key_exists($field, $contract['sources'])) {
                $contract['sources'][$field] = in_array($field, $manualFields, true) ? 'captura_manual' : 'gestion_personal';
            }
        }
        $contract['sources']['emergency_contacts'] = $contactRows
            ? (!empty($bundle['contactos_emergencia']) ? 'gestion_personal' : ($contract['sources']['emergency_contacts'] ?? 'expediente_documental'))
            : 'pendiente_revision';
        $contract['sources']['salary'] = trim((string) ($overrides['salary'] ?? '')) === '' ? 'pendiente_revision' : 'captura_manual';
        $contract['sources']['original_position'] = $base['original_position'] === '' ? 'pendiente_revision' : (in_array('original_position', $manualFields, true) ? 'captura_manual' : 'gestion_personal');
        $contract['sources']['original_salary'] = trim((string) ($overrides['original_salary'] ?? '')) === '' ? 'pendiente_revision' : 'captura_manual';
        $contract['sources']['original_start_date'] = $base['original_start_date'] === '' ? 'pendiente_revision' : 'gestion_personal';
        return $contract;
    }

    /** @return array<int,array{name:string,phone:string}> */
    private static function parseEmergencyContacts($value): array
    {
        $lines = is_array($value) ? $value : (preg_split('/[;\r\n]+/', (string) $value) ?: []);
        $rows = [];
        foreach ($lines as $line) {
            if (is_array($line)) {
                $name = trim((string) ($line['name'] ?? $line['nombre'] ?? $line['nombre_completo'] ?? ''));
                $phone = preg_replace('/\D+/', '', (string) ($line['phone'] ?? $line['telefono'] ?? $line['numero'] ?? '')) ?? '';
            } else {
                $text = trim((string) $line);
                $parts = array_map('trim', explode('|', $text));
                $name = (string) ($parts[0] ?? '');
                $phoneSource = count($parts) >= 3 ? (string) end($parts) : $text;
                $phone = preg_replace('/\D+/', '', $phoneSource) ?? '';
                if (count($parts) < 2 && preg_match('/(?<!\d)(\d[\d\s().-]{8,}\d)(?!\d)/u', $text, $match, PREG_OFFSET_CAPTURE)) {
                    $phone = preg_replace('/\D+/', '', (string) $match[1][0]) ?? '';
                    $name = trim(substr($text, 0, (int) $match[1][1]), " \t\n\r\0\x0B,;|-:");
                }
            }
            if (strlen($phone) === 12 && str_starts_with($phone, '52')) $phone = substr($phone, 2);
            if ($name !== '' || $phone !== '') $rows[] = ['name' => $name, 'phone' => $phone];
        }
        $unique = [];
        foreach ($rows as $row) $unique[mb_strtoupper($row['name'], 'UTF-8') . '|' . $row['phone']] = $row;
        return array_values($unique);
    }

    private static function serializeEmergencyContacts(array $rows): string
    {
        $contacts = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $phone = preg_replace('/\D+/', '', (string) ($row['phone'] ?? '')) ?? '';
            if ($name !== '' || $phone !== '') $contacts[] = trim($name . ' | ' . $phone, ' |');
        }
        return implode('; ', array_values(array_unique($contacts)));
    }

    /**
     * Lee la solicitud interna historica solo cuando faltan datos y no existe
     * una lectura estructurada del candidato. El resultado se conserva durante
     * la sesion para no volver a procesar el mismo PDF al previsualizar.
     */
    private static function readEmployeeApplicationDocument(int $idPersona, array $documents): array
    {
        static $runtimeCache = [];
        $selected = null;
        foreach ($documents as $document) {
            $type = mb_strtoupper(trim((string) ($document['tipo_documento'] ?? '')), 'UTF-8');
            if ((int) ($document['id_documento'] ?? 0) === 17 || str_contains($type, 'SOLICITUD INTERNA')) {
                $selected = $document;
                break;
            }
        }
        if (!$selected || trim((string) ($selected['archivo'] ?? '')) === '') return [];
        $cacheKey = $idPersona . ':' . (int) ($selected['id'] ?? 0);
        if (array_key_exists($cacheKey, $runtimeCache)) return $runtimeCache[$cacheKey];
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['fad_rrhh_employee_document_readings'][$cacheKey])) {
            $cached = $_SESSION['fad_rrhh_employee_document_readings'][$cacheKey];
            return $runtimeCache[$cacheKey] = is_array($cached) ? $cached : [];
        }

        $uploadsHelper = dirname(__DIR__) . '/core/UploadsPaths.php';
        if (!function_exists('sparta_uploads_join') && is_file($uploadsHelper)) require_once $uploadsHelper;
        $filename = basename((string) $selected['archivo']);
        $path = function_exists('sparta_uploads_join')
            ? sparta_uploads_join('documentos', $filename)
            : dirname(__DIR__, 2) . '/public/uploads/documentos/' . $filename;
        if (!is_file($path) || !function_exists('curl_init') || !class_exists('CURLFile')) {
            return $runtimeCache[$cacheKey] = [];
        }
        $configFile = dirname(__DIR__) . '/config/config.ini';
        $config = is_file($configFile) ? @parse_ini_file($configFile, true) : [];
        $apiUrl = trim((string) ($config['doc_verificacion']['api_url'] ?? ''));
        $apiKey = trim((string) ($config['doc_verificacion']['api_key'] ?? ''));
        if ($apiUrl === '' || $apiKey === '') return $runtimeCache[$cacheKey] = [];

        $baseUrl = preg_replace('#/verificar\s*$#', '', $apiUrl);
        $ch = curl_init(rtrim((string) $baseUrl, '/') . '/verificar-solicitud-interna-documento');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => ['documento' => new \CURLFile($path, 'application/pdf', $filename)],
            CURLOPT_HTTPHEADER => ['X-API-Key: ' . $apiKey, 'Expect:'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_FORBID_REUSE => true,
        ]);
        $body = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($body === false || $httpCode !== 200) {
            error_log('FAD RRHH lectura solicitud persona ' . $idPersona . ': ' . ($error !== '' ? $error : 'HTTP ' . $httpCode));
            return $runtimeCache[$cacheKey] = [];
        }
        $decoded = json_decode((string) $body, true);
        if (!is_array($decoded)) return $runtimeCache[$cacheKey] = [];
        foreach (['datos', 'data', 'resultado'] as $wrapper) {
            if (isset($decoded[$wrapper]) && is_array($decoded[$wrapper])) {
                $decoded = $decoded[$wrapper];
                break;
            }
        }
        $runtimeCache[$cacheKey] = $decoded;
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['fad_rrhh_employee_document_readings'][$cacheKey] = $decoded;
        }
        return $decoded;
    }
}
