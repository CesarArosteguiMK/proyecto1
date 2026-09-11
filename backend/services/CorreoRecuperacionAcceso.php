<?php

namespace Services;

/**
 * Sender dedicated to the public account-recovery flow.
 *
 * It deliberately reads the same secure MAIL_* variables and [mail] fallback
 * used by the current Capital Humano mail flow, instead of the legacy
 * Mensajero configuration.
 */
class CorreoRecuperacionAcceso
{
    public static function enviar(string $destinatario, string $asunto, string $cuerpoHtml): bool
    {
        $destinatario = trim($destinatario);
        if (!filter_var($destinatario, FILTER_VALIDATE_EMAIL)) {
            error_log('[RecuperacionAcceso] Destinatario invalido.');
            return false;
        }

        $config = self::configuracion();
        if ($config['driver'] === 'sendgrid') {
            return self::enviarConSendGrid($destinatario, $asunto, $cuerpoHtml, $config);
        }

        return self::enviarConSmtp($destinatario, $asunto, $cuerpoHtml, $config);
    }

    /** @return array<string, string|int> */
    private static function configuracion(): array
    {
        $env = self::leerVariablesMail();
        $ini = [];
        $configFile = defined('RAIZ')
            ? RAIZ . '/config/config.ini'
            : dirname(__DIR__) . '/config/config.ini';
        if (is_readable($configFile)) {
            $datosIni = @parse_ini_file($configFile, true);
            $ini = is_array($datosIni['mail'] ?? null) ? $datosIni['mail'] : [];
        }

        $valor = static function (string $envKey, string $iniKey, string $porDefecto = '') use ($env, $ini): string {
            $directo = getenv($envKey);
            $valor = $env[$envKey]
                ?? (($directo !== false && trim((string) $directo) !== '') ? $directo : null)
                ?? ($ini[$iniKey] ?? $porDefecto);
            return trim((string) $valor);
        };

        $smtpHost = $valor('MAIL_SMTP_HOST', 'smtp_host');
        $smtpUser = $valor('MAIL_SMTP_USER', 'smtp_user');
        $smtpPass = preg_replace('/\s+/', '', $valor('MAIL_SMTP_PASS', 'smtp_pass')) ?? '';
        $smtpPort = (int) ($valor('MAIL_SMTP_PORT', 'smtp_port', '587') ?: 587);
        $smtpSecure = strtolower($valor('MAIL_SMTP_SECURE', 'smtp_secure', 'tls'));
        $forzar587 = $valor('MAIL_GMAIL_FORCE_587', 'gmail_force_587', '') !== '1';

        if (strcasecmp($smtpHost, 'smtp.gmail.com') === 0 && $forzar587 && ($smtpPort === 587 || $smtpSecure === 'tls')) {
            $smtpPort = 465;
            $smtpSecure = 'ssl';
        }

        $from = $valor('MAIL_FROM', 'mail_from', $smtpUser);
        if (strcasecmp($smtpHost, 'smtp.gmail.com') === 0 && filter_var($smtpUser, FILTER_VALIDATE_EMAIL)) {
            $from = $smtpUser;
        }

        return [
            'driver' => strtolower($valor('MAIL_DRIVER', 'mail_driver', 'smtp')),
            'from' => $from,
            'from_name' => $valor('MAIL_FROM_NAME', 'mail_from_name', 'Esparta'),
            'smtp_host' => $smtpHost,
            'smtp_user' => $smtpUser,
            'smtp_pass' => $smtpPass,
            'smtp_port' => $smtpPort,
            'smtp_secure' => $smtpSecure,
            'smtp_timeout' => max(5, min(30, (int) ($valor('MAIL_SMTP_TIMEOUT_SECONDS', 'smtp_timeout_seconds', '12') ?: 12))),
            'sendgrid_key' => $valor('MAIL_SENDGRID_API_KEY', 'sendgrid_api_key'),
        ];
    }

    /** @return array<string, string> */
    private static function leerVariablesMail(): array
    {
        $variables = [];
        $envFile = getenv('SPARTA_ENV_FILE') ?: 'C:\\xampp\\secure\\sparta_ledger.env';
        if (!is_readable($envFile)) {
            return $variables;
        }

        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $linea) {
            $linea = trim((string) $linea);
            if ($linea === '' || str_starts_with($linea, '#') || !str_contains($linea, '=')) {
                continue;
            }
            [$clave, $valor] = explode('=', $linea, 2);
            $clave = trim($clave);
            if (!str_starts_with($clave, 'MAIL_')) {
                continue;
            }
            $variables[$clave] = trim(trim($valor), " \t\n\r\0\x0B\"'");
        }

        return $variables;
    }

    /** @param array<string, string|int> $config */
    private static function enviarConSendGrid(string $destinatario, string $asunto, string $cuerpoHtml, array $config): bool
    {
        $apiKey = trim((string) $config['sendgrid_key']);
        $from = trim((string) $config['from']);
        if ($apiKey === '' || !filter_var($from, FILTER_VALIDATE_EMAIL) || !function_exists('curl_init')) {
            error_log('[RecuperacionAcceso] SendGrid no esta configurado.');
            return false;
        }

        $datosCorreo = [
            'personalizations' => [['to' => [['email' => $destinatario]]]],
            'from' => ['email' => $from, 'name' => (string) $config['from_name']],
            'subject' => $asunto,
            'content' => [['type' => 'text/html', 'value' => $cuerpoHtml]],
        ];

        $logoMaxikash = self::rutaLogoMaxikash();
        if (is_readable($logoMaxikash)) {
            $contenidoLogo = file_get_contents($logoMaxikash);
            if (is_string($contenidoLogo) && $contenidoLogo !== '') {
                $datosCorreo['attachments'] = [[
                    'content' => base64_encode($contenidoLogo),
                    'type' => 'image/png',
                    'filename' => 'maxi-sin-fondo.png',
                    'disposition' => 'inline',
                    'content_id' => 'logo-maxikash',
                ]];
            }
        }

        $payload = json_encode($datosCorreo, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($payload)) {
            return false;
        }

        $curl = curl_init('https://api.sendgrid.com/v3/mail/send');
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $apiKey, 'Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
        ]);
        curl_exec($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = (string) curl_error($curl);
        curl_close($curl);

        if ($httpCode !== 202) {
            error_log('[RecuperacionAcceso] SendGrid no acepto el correo. HTTP=' . $httpCode . ' error=' . $curlError);
            return false;
        }

        self::registrarEnvio($destinatario, 'sendgrid');
        return true;
    }

    /** @param array<string, string|int> $config */
    private static function enviarConSmtp(string $destinatario, string $asunto, string $cuerpoHtml, array $config): bool
    {
        $host = trim((string) $config['smtp_host']);
        $usuario = trim((string) $config['smtp_user']);
        $password = trim((string) $config['smtp_pass']);
        $from = trim((string) $config['from']);
        if ($host === '' || $usuario === '' || $password === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            error_log('[RecuperacionAcceso] SMTP no esta configurado.');
            return false;
        }

        try {
            require_once dirname(__DIR__) . '/bootstrap_composer.php';
            sparta_require_composer_autoload();

            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'base64';
            $mail->isHTML(true);
            $mail->Subject = $asunto;
            $mail->Body = $cuerpoHtml;
            $mail->AltBody = trim(strip_tags(preg_replace('/<br\\s*\\/?>(\\s*)/i', "\n", $cuerpoHtml) ?? $cuerpoHtml));
            $mail->setFrom($from, (string) $config['from_name']);
            $mail->addAddress($destinatario);

            $logoMaxikash = self::rutaLogoMaxikash();
            if (is_readable($logoMaxikash)) {
                $mail->addEmbeddedImage(
                    $logoMaxikash,
                    'logo-maxikash',
                    'maxi-sin-fondo.png',
                    'base64',
                    'image/png'
                );
            }

            $mail->isSMTP();
            $mail->Host = $host;
            $mail->SMTPAuth = true;
            $mail->Username = $usuario;
            $mail->Password = $password;
            $mail->Port = (int) $config['smtp_port'];
            $mail->Timeout = (int) $config['smtp_timeout'];
            $mail->getSMTPInstance()->Timelimit = (int) $config['smtp_timeout'];
            $mail->SMTPSecure = strtolower((string) $config['smtp_secure']) === 'ssl'
                ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;

            if (strcasecmp($host, 'smtp.gmail.com') === 0) {
                $mail->AuthType = 'LOGIN';
                $mail->SMTPOptions = [
                    'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
                ];
            }

            $mail->send();
            self::registrarEnvio($destinatario, 'smtp');
            return true;
        } catch (\Throwable $e) {
            error_log('[RecuperacionAcceso] SMTP fallo: ' . $e->getMessage());
            return false;
        }
    }

    private static function registrarEnvio(string $destinatario, string $canal): void
    {
        $referencia = substr(hash('sha256', strtolower($destinatario)), 0, 12);
        error_log('[RecuperacionAcceso] Correo aceptado por ' . $canal . '. destinatario_ref=' . $referencia);
    }

    private static function rutaLogoMaxikash(): string
    {
        return dirname(__DIR__, 2) . '/public/assets/img/maxi sin fondo.png';
    }
}
