<?php

namespace Controllers;

use Core\Controller;
use Core\UsuarioFantasmaReporteria;
use Models\Login as LoginDao;
use Models\Perfil as PerfilDao;
use Services\CorreoRecuperacionAcceso;

class login extends Controller
{
    public function index()
    {
        $script = <<<HTML
            <script>
                const validaUsuario = (btn) => {
                    const datos = {
                        usuario: $("#usuario").val(),
                        password: $("#password").val()
                    }

                    $.ajax({
                        url: "/login/validaUsuario",
                        type: "POST",
                        data: datos,
                        success: (respuesta) => {
                            if (respuesta.success) {
                                window.location.href = respuesta.datos.url;
                            } else {
                                showError(respuesta.mensaje);
                                if (respuesta.error) console.log(respuesta.error);
                                btn.removeAttribute("disabled");
                            }
                        },
                        error: () => {
                            showError("Error al procesar la solicitud.")
                            btn.removeAttribute("disabled")
                        }
                    })
                }

                const showError = (error) => {
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: error,
                        showConfirmButton: true,
                        timer: 3000
                    })
                }

                $(document).ready(() => {
                    const formAuthentication = document.querySelector("#formAuthentication")
                    const validacion = FormValidation.formValidation(formAuthentication, {
                        fields: {
                            usuario: {
                                validators: {
                                    notEmpty: {
                                        message: "Debe ingresar su nombre de usuario"
                                    }
                                }
                            },
                            password: {
                                validators: {
                                    notEmpty: {
                                        message: "Debe ingresar su contraseña"
                                    }
                                }
                            }
                        },
                        plugins: {
                            submitButton: new FormValidation.plugins.SubmitButton(),
                            defaultSubmit: new FormValidation.plugins.DefaultSubmit(),
                            trigger: new FormValidation.plugins.Trigger(),
                            autoFocus: new FormValidation.plugins.AutoFocus(),
                            bootstrap5: new FormValidation.plugins.Bootstrap5({
                                rowSelector: ".form-group"
                            })
                        },
                        init: (instance) => {
                            instance.on("plugins.message.placed", (e) => {
                                if (e.element.parentElement.classList.contains("input-group")) {
                                    e.element.parentElement.insertAdjacentElement("afterend", e.messageElement)
                                }
                            })
                        }
                    })

                    $("#usuario").on("keyup", (e) => {
                        e.target.value = e.target.value.toUpperCase()
                        if (e.keyCode === 13) $("#password").focus()
                    })

                    $("#password").on("keyup", (e) => {
                        if (e.keyCode === 13) {
                            e.preventDefault()
                            $("#btnLogin").click()
                        }
                    })

                    $("#btnLogin").on("click", (e) => {
                        e.preventDefault()
                        e.target.setAttribute("disabled", true)

                        validacion.validate().then((validacion) => {
                            if (validacion === "Valid") validaUsuario(e.target)
                            else e.target.removeAttribute("disabled")
                        })
                    })

                    $("#formRecuperarAcceso").on("submit", (e) => {
                        e.preventDefault()
                        const correo = String($("#recuperarCorreo").val() || "").trim()
                        const boton = document.querySelector("#btnSolicitarRecuperacion")

                        if (!/^\\S+@\\S+\\.\\S+$/.test(correo)) {
                            showError("Escribe el correo electrónico que registraste en Esparta.")
                            return
                        }

                        boton.setAttribute("disabled", true)
                        $.ajax({
                            url: "/login/solicitarRecuperacionAcceso",
                            type: "POST",
                            data: { correo },
                            success: (respuesta) => {
                                const modalEl = document.querySelector("#modalRecuperarAcceso")
                                const modal = window.bootstrap && window.bootstrap.Modal.getInstance(modalEl)
                                if (modal) modal.hide()
                                $("#recuperarCorreo").val("")
                                Swal.fire({
                                    icon: "success",
                                    title: "Revisa tu correo",
                                    text: respuesta.mensaje || "Si el correo corresponde a una cuenta activa, recibirás un enlace para recuperar tu acceso.",
                                    confirmButtonText: "Entendido"
                                })
                            },
                            error: () => {
                                showError("No se pudo procesar la solicitud. Intenta nuevamente.")
                            },
                            complete: () => boton.removeAttribute("disabled")
                        })
                    })
                })

            </script>
        HTML;

        self::set('script', $script);
        self::render("login", true);
    }

    public function validaUsuario()
    {
        $respuesta = self::respuesta(false, 'Credenciales incorrectas.');

        $validacion = LoginDao::validaUsuario($_POST);

        if ($validacion['success'] && !empty($validacion['datos'])) {

            $datos = $validacion['datos'];

            $_SESSION['login'] = true;
            $_SESSION['usuario_id'] = (int)$datos['id'];
            $_SESSION['usuario'] = $datos['user_name'];
            $_SESSION['usuario_nombre'] = trim(implode(' ', array_filter([
                $datos['nombres'] ?? '',
                $datos['segundo_nombre'] ?? '',
                $datos['apellidop'] ?? '',
                $datos['apellidom'] ?? '',
            ], static fn($value) => trim((string) $value) !== '')));
            // Identifica exclusivamente este inicio de sesion. El frontend de Leonidas
            // usa este valor para no restaurar presencia, panel o chat de una sesion anterior.
            $_SESSION['leonidas_session_token'] = bin2hex(random_bytes(16));


            $_SESSION['nivel_puesto'] = $datos['id_puesto'];
            $_SESSION['nombre_puesto'] = $datos['nombre_puesto'];
            $_SESSION['id_puesto'] = $datos['id_puesto'];
            $_SESSION['departamento'] = $datos['departamento_id'];

            // 🔐 CONTROL DE SESIÓN
            $_SESSION['session_version'] = (int)($datos['session_version'] ?? 1);
            $_SESSION['last_session_check'] = time();

            // 🔐 MÓDULOS PERMITIDOS
            $_SESSION['modulos'] = array_values(array_map('intval', (array) LoginDao::getModulosUsuario($datos['id'])));

            if (UsuarioFantasmaReporteria::matchUsername($datos['user_name'] ?? null)) {
                $_SESSION['usuario_fantasma_reporteria'] = true;
                $_SESSION['modulos'] = [UsuarioFantasmaReporteria::MODULO_COMPARATIVAS];
                $params = session_get_cookie_params();
                $vida = time() + (86400 * 365);
                setcookie(session_name(), session_id(), [
                    'expires' => $vida,
                    'path' => $params['path'] ?: '/',
                    'domain' => $params['domain'] ?: '',
                    'secure' => !empty($params['secure']),
                    'httponly' => !empty($params['httponly']),
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]);
            }

            $_SESSION['foto_perfil'] = "/assets/img/misc/user.svg";
            $perfil = PerfilDao::getByPersonaId($datos['id']);
            if ($perfil && !empty($perfil['foto'])) {
                $_SESSION['foto_perfil'] = $perfil['foto'];
            } elseif (!empty($datos['FOTO'])) {
                $_SESSION['foto_perfil'] = "/CapHum/getFotoPersona?personaId={$datos['FOTO']}";
            }

            $urlInicio = '/' . VISTA_DEFECTO;
            if (!empty($_SESSION['usuario_fantasma_reporteria'])) {
                $urlInicio = UsuarioFantasmaReporteria::URL_INICIO_SESION;
            }

            $respuesta = self::respuesta(true, 'Bienvenido', [
                'url' => $urlInicio,
            ]);

            // Persistir antes de devolver el JSON. Si el handler no puede
            // escribir, queda registrado y no se entrega un falso "Bienvenido".
            if (session_status() === PHP_SESSION_ACTIVE && !session_write_close()) {
                error_log('[Sparta][Sesion] No se pudo persistir la sesion del usuario ' . (int) $datos['id']);
                $respuesta = self::respuesta(false, 'No se pudo iniciar la sesion. Intenta nuevamente.');
            }
        }

        self::respuestaJSON($respuesta);
    }

    /**
     * Solicita por correo un enlace de recuperación. La respuesta nunca revela
     * si una cuenta existe para evitar enumerar usuarios desde la pantalla pública.
     */
    public function solicitarRecuperacionAcceso()
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            self::respuestaJSON(self::respuesta(false, 'Solicitud no válida.'));
        }

        $correo = trim((string) ($_POST['correo'] ?? ''));
        $resultado = LoginDao::solicitarRecuperacionAcceso(
            $correo,
            trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''))
        );

        if (!empty($resultado['success']) && !empty($resultado['datos']['enviar'])) {
            $datos = $resultado['datos'];
            $basePublica = $this->basePublica();
            $enviado = false;
            if ($basePublica !== '') {
                $url = rtrim($basePublica, '/') . '/Login/recuperarAcceso?token=' . rawurlencode((string) $datos['token']);
                $enviado = CorreoRecuperacionAcceso::enviar(
                    (string) $datos['correo'],
                    'Recupera tu acceso a Esparta',
                    $this->correoRecuperacionAcceso($datos, $url)
                );
            } else {
                error_log('Login::solicitarRecuperacionAcceso -> No hay URL publica configurada para el enlace de recuperacion.');
            }

            if (!$enviado) {
                error_log('Login::solicitarRecuperacionAcceso -> No se pudo enviar correo para persona con correo ' . strtolower($correo));
            }
        }

        // Misma respuesta para correo inexistente, inactivo, limitado o enviado.
        self::respuestaJSON(self::respuesta(
            true,
            'Si el correo corresponde a una cuenta activa, recibirás un enlace para recuperar tu acceso.'
        ));
    }

    /** Pantalla pública que solo muestra el usuario cuando el token vigente ya fue validado. */
    public function recuperarAcceso()
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        $token = trim((string) ($_GET['token'] ?? ''));
        $recuperacion = LoginDao::obtenerRecuperacionAccesoVigente($token);
        $this->set('recuperacionValida', $recuperacion !== null);
        $this->set('tokenRecuperacion', $recuperacion ? $token : '');
        $this->set('usuarioRecuperacion', (string) ($recuperacion['user_name'] ?? ''));
        $this->set('nombreRecuperacion', (string) ($recuperacion['nombre'] ?? ''));
        $this->render('login_recuperar_acceso', true);
    }

    /** Consume un enlace de recuperación y actualiza la contraseña de la persona. */
    public function restablecerAcceso()
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            self::respuestaJSON(self::respuesta(false, 'Solicitud no válida.'));
        }

        $contrasena = (string) ($_POST['contrasena'] ?? '');
        $confirmacion = (string) ($_POST['confirmacion'] ?? '');
        if (!hash_equals($contrasena, $confirmacion)) {
            self::respuestaJSON(self::respuesta(false, 'Las contraseñas no coinciden.'));
        }

        self::respuestaJSON(LoginDao::restablecerAcceso(
            trim((string) ($_POST['token'] ?? '')),
            $contrasena
        ));
    }

    private function basePublica(): string
    {
        $configurada = trim((string) (getenv('APP_URL') ?: getenv('SPARTA_APP_URL') ?: ''));
        if ($configurada !== '' && filter_var($configurada, FILTER_VALIDATE_URL)) {
            return rtrim($configurada, '/');
        }

        $configFile = defined('RAIZ') ? RAIZ . '/config/config.ini' : __DIR__ . '/../config/config.ini';
        if (is_readable($configFile)) {
            $config = @parse_ini_file($configFile, true);
            $baseConfigurada = trim((string) ($config['app']['base_url'] ?? ''));
            if ($baseConfigurada !== '' && filter_var($baseConfigurada, FILTER_VALIDATE_URL)) {
                return rtrim($baseConfigurada, '/');
            }
        }

        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if (!preg_match('/^[a-z0-9.-]+(?::\d{2,5})?$/i', $host)) {
            return '';
        }

        $forwarded = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        $usaHttps = $forwarded === 'https'
            || (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;

        return ($usaHttps ? 'https://' : 'http://') . $host;
    }

    private function correoRecuperacionAcceso(array $datos, string $url): string
    {
        $nombre = htmlspecialchars(trim((string) ($datos['nombre'] ?? '')), ENT_QUOTES, 'UTF-8');
        $usuario = htmlspecialchars(trim((string) ($datos['usuario'] ?? '')), ENT_QUOTES, 'UTF-8');
        $urlSegura = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        $saludo = $nombre !== '' ? 'Hola, ' . $nombre . '.' : 'Hola.';

        $body = <<<HTML
            <p style="margin-top:0; font-size:16px;">{$saludo}</p>
            <p>Recibimos una solicitud para recuperar el acceso a <strong>Esparta</strong>.</p>
            <p>Tu usuario es: <strong>{$usuario}</strong></p>
            <p style="margin:24px 0; text-align:center;">
                <a href="{$urlSegura}" style="display:inline-block; padding:12px 22px; background:#1e3a8a; color:#ffffff; text-decoration:none; border-radius:6px; font-weight:bold;">Restablecer mi contraseña</a>
            </p>
            <p>Este enlace es personal, se puede usar una sola vez y vence en 20 minutos.</p>
            <p>Si no solicitaste este cambio, ignora este correo. Tu acceso no se modificará.</p>
        HTML;

        return \Mensajero::Notificaciones($body);
    }


    public function cerrarSesion()
    {
        unset($_SESSION);
        session_unset();
        session_destroy();
        header('Location: /' . LOGIN);
        exit;
    }
}
