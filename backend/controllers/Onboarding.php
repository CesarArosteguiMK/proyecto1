<?php

namespace Controllers;

use Core\Controller;
use Core\Database;
use Core\DatabaseInduccion;
use Core\InduccionDatabaseValidator;

class Onboarding extends Controller
{
    /** Nombre histórico (copiado desde backend/uploads). */
    private const VIDEO_PREFERRED = 'YTDown.com_YouTube_Onboarding-Video-for-Kissflow-SaaS-Onboa_Media_0N5xAiHiqFY_001_1080p.mp4';

    /** Catálogo explícito: evita que un parámetro permita leer cualquier archivo de uploads. */
    private const VIDEOS_MODULO = [
        'bienvenida'       => 'bienvenida.mp4',
        'legacyapp'        => 'legacyapp.mp4',
        'asistencia'       => 'asistencia.mp4',
        'nomina'           => 'nomine.mp4',
        'bonos'            => 'bonos.mp4',
        'recibos_nomina'   => 'recibos_nomina.mp4',
        'cambio_cuenta'    => 'cambio_cuenta.mp4',
        'incapacidades'    => 'incapacidades.mp4',
        'valores'          => 'cultura_corporativa.mp4',
        'cultura'          => 'nuestra_cultura.mp4',
    ];

    /** Ponderaciones visibles del avance global de Onboarding. */
    private const PROGRESS_WEIGHTS = [
        'bienvenida'  => 10,
        'modulo'      => 3,
        'corporativo' => 23,
        'especializado' => 35,
        'feedback'    => 5,
    ];

    private const MODULE_PROGRESS_KEYS = [
        'legacyapp', 'asistencia', 'nomina', 'bonos', 'recibos_nomina',
        'cambio_cuenta', 'incapacidades', 'valores', 'cultura',
    ];

    private static ?DatabaseInduccion $databaseInduccion = null;
    private static bool $databaseInduccionVerificada = false;

    public function index()
    {
        $usuarioId = (int) ($_SESSION['usuario_id'] ?? $_SESSION['persona_id'] ?? 0);
        $nombreDiploma = trim((string) ($_SESSION['usuario_nombre'] ?? ''));
        $puestoOnboarding = trim((string) ($_SESSION['puesto'] ?? $_SESSION['usuario_puesto'] ?? ''));
        $asignacionPuesto = self::assignedPosition($usuarioId);
        if ($usuarioId > 0) {
            try {
                $persona = (new Database())->queryOne('SELECT nombres, segundo_nombre, apellidop, apellidom FROM persona WHERE id = :id LIMIT 1', ['id' => $usuarioId]);
                if ($persona) $nombreDiploma = trim(implode(' ', array_filter([$persona['nombres'] ?? '', $persona['segundo_nombre'] ?? '', $persona['apellidop'] ?? '', $persona['apellidom'] ?? ''], static fn($value) => trim((string) $value) !== '')));
                if (!empty($asignacionPuesto['nombre'])) $puestoOnboarding = trim((string) $asignacionPuesto['nombre']);
            } catch (\Throwable $exception) {
                // Se conserva el nombre disponible en sesión si la consulta no está disponible.
            }
        }
        $specializedEvaluationCode = self::specializedEvaluationCodeForUser($usuarioId);
        $this->set('titulo', 'Curso de Inducción | ' . CONFIGURACION['EMPRESA']);
        $this->set('onboardingCertificateName', $nombreDiploma ?: 'Colaborador Maxikash');
        $this->set('onboardingAssignedPosition', $puestoOnboarding);
        $this->set('onboardingSpecializedQuizType', self::specializedQuizType($puestoOnboarding));
        $this->set('onboardingResponsibilities', self::responsibilitiesForUser($usuarioId));
        $this->set('onboardingWelcomeVideo', self::courseWelcomeVideoForView());
        $this->set('onboardingCourseVideos', self::courseVideosForView());
        $this->set('onboardingCorporateQuestions', self::quizQuestionsForView('quiz_corporativo', 5, $usuarioId));
        $this->set('onboardingSpecializedQuestionsDynamic', self::quizQuestionsForView($specializedEvaluationCode, 10, $usuarioId));
        $this->set('onboardingCanValidateDatabase', InduccionDatabaseValidator::canUseForSession());
        self::render('onboarding_contenido', false);
    }

    /** Diagnóstico exclusivo, de solo lectura, contra la conexión principal del sistema. */
    public function validarBase(): void
    {
        if (!InduccionDatabaseValidator::canUseForSession()) {
            http_response_code(403);
            self::respuestaJSON(['success' => false, 'message' => 'No tienes permiso para ejecutar esta validación.']);
        }
        try {
            self::respuestaJSON(['success' => true, 'data' => InduccionDatabaseValidator::validate('curso')]);
        } catch (\Throwable $exception) {
            http_response_code(500);
            self::respuestaJSON(['success' => false, 'message' => 'No fue posible consultar la conexión principal.']);
        }
    }

    /** Genera el diploma horizontal únicamente para evaluaciones aprobadas. */
    public function diploma()
    {
        $usuarioId = (int) ($_SESSION['usuario_id'] ?? $_SESSION['persona_id'] ?? 0);
        $tipo = (string) ($_GET['tipo'] ?? 'corporativo');
        $key = $tipo === 'especializado' ? 'especializada' : 'corporativa';
        $record = self::loadProgressRecord($usuarioId);
        if ($usuarioId <= 0 || empty($record['evaluaciones'][$key])) {
            http_response_code(403);
            exit('El diploma estará disponible al aprobar la evaluación.');
        }
        $nombre = trim((string) ($_SESSION['usuario_nombre'] ?? 'Colaborador Maxikash'));
        try {
            $persona = (new Database())->queryOne('SELECT nombres, segundo_nombre, apellidop, apellidom FROM persona WHERE id = :id LIMIT 1', ['id' => $usuarioId]);
            if ($persona) $nombre = trim(implode(' ', array_filter([$persona['nombres'] ?? '', $persona['segundo_nombre'] ?? '', $persona['apellidop'] ?? '', $persona['apellidom'] ?? ''], static fn($value) => trim((string) $value) !== '')));
        } catch (\Throwable $exception) { }
        $html = self::certificatePdfHtml($tipo, $nombre, (int) ($record['evaluaciones']['especializada_score'] ?? 0));
        $mpdf = new \Mpdf\Mpdf([
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 8,
            'margin_bottom' => 8,
        ]);
        $mpdf->SetTitle($tipo === 'especializado' ? 'Certificado de competencia técnica' : 'Constancia de inducción');
        $mpdf->WriteHTML($html);
        self::recordCertificateDownload($usuarioId, $tipo);
        $mpdf->Output(($tipo === 'especializado' ? 'certificado-competencia-tecnica' : 'constancia-induccion') . '.pdf', \Mpdf\Output\Destination::DOWNLOAD);
        exit;

        $titulo = $tipo === 'especializado' ? 'DIPLOMA DE COMPETENCIA TÉCNICA' : 'DIPLOMA DE INDUCCIÓN';
        $texto = $tipo === 'especializado' ? 'Acreditó exitosamente la evaluación especializada de su puesto.' : 'Acreditó exitosamente la inducción corporativa sobre políticas de asistencia, nómina y cultura.';
        $fecha = date('d de F de Y');
        $html = '<style>body{font-family:dejavusans;color:#07548a}.frame{border:5px solid #07548a;padding:28px;text-align:center;background:#fff}.brand{font-size:20px;font-weight:bold;color:#0d6efd}.title{font-family:serif;font-size:52px;letter-spacing:4px;margin:30px 0 4px}.name{font-family:serif;font-size:34px;color:#07548a;border-bottom:2px solid #55bdc9;display:inline-block;padding:0 35px 7px;margin:15px 0}.sub{color:#5d7990;font-size:15px}.corners{color:#2bbdcc;font-size:18px;letter-spacing:12px}</style><div class="frame"><div class="corners">■ ■ ■ ■ ■ ■</div><div class="brand">◆ Maxikash</div><div class="title">' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</div><div class="sub">otorgado a</div><div class="name">' . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . '</div><p style="font-size:15px">' . htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') . '</p><p class="sub">Amigo Efectivo S.A. de C.V. &nbsp; | &nbsp; Área de Recursos Humanos<br>Fecha: ' . htmlspecialchars($fecha, ENT_QUOTES, 'UTF-8') . '</p><div class="corners">■ ■ ■ ■ ■ ■</div></div>';
        $titulo = 'DIPLOMA';
        $texto = $tipo === 'especializado' ? 'Acreditó exitosamente la evaluación especializada de su puesto.' : 'Acreditó exitosamente la inducción corporativa sobre políticas de asistencia, nómina y cultura.';
        $html = '<style>
            body{font-family:dejavusans;color:#004fd3}.frame{position:relative;min-height:470px;overflow:hidden;border:5px solid #004fd3;padding:52px 72px;text-align:center;background:#fff}.brand{font-size:23px;font-weight:bold;color:#004fd3}.brand-mark{color:#c3d64c}.title{font-family:serif;font-size:62px;letter-spacing:7px;margin:48px 0 3px;color:#004fd3}.award{color:#91a400;font-size:13px;font-weight:bold;letter-spacing:3px}.sub{color:#61758d;font-size:15px}.name{font-family:serif;font-size:37px;color:#004fd3;border-bottom:3px solid #c3d64c;display:inline-block;padding:0 44px 9px;margin:16px 0}.copy{max-width:510px;margin:0 auto 35px;font-size:15px;line-height:1.55;color:#3c536d}.footer{font-size:12px;color:#61758d}.corner{position:absolute;width:108px;height:108px}.tl{top:0;left:0;border-right:22px solid #004fd3;border-bottom:22px solid #004fd3}.tr{top:0;right:0;border-left:22px solid #004fd3;border-bottom:22px solid #004fd3}.bl{bottom:0;left:0;border-right:22px solid #004fd3;border-top:22px solid #004fd3}.br{right:0;bottom:0;border-left:22px solid #004fd3;border-top:22px solid #004fd3}.corner i{position:absolute;display:block;background:#c3d64c}.tl i,.bl i{right:20px;width:38px;height:16px}.tr i,.br i{left:20px;width:38px;height:16px}.tl i,.tr i{bottom:22px}.bl i,.br i{top:22px}</style><div class="frame"><div class="corner tl"><i></i></div><div class="corner tr"><i></i></div><div class="corner bl"><i></i></div><div class="corner br"><i></i></div><div class="brand"><span class="brand-mark">◆</span> Maxikash</div><div class="title">' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</div><div class="sub">otorgado a</div><div class="name">' . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . '</div><div class="award">OTORGADO CON HONORES POR MAXIKASH MÉXICO</div><p class="copy">' . htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') . '</p><div class="footer">Amigo Efectivo S.A. de C.V. &nbsp; | &nbsp; Área de Recursos Humanos &nbsp; | &nbsp; ID: <strong style="color:#91a400">MK-2026-OK</strong></div></div>';
        $reconocimiento = $tipo !== 'especializado' || (int) ($record['evaluaciones']['especializada_score'] ?? 0) === 10
            ? 'OTORGADO CON HONORES POR MAXIKASH MÉXICO'
            : 'ACREDITADO POR MAXIKASH MÉXICO';
        // El alto anterior (en px) excedía el área útil de mPDF y partía el
        // contenido del diploma en una segunda hoja. Se fija en milímetros
        // para que el diploma completo ocupe una única página A4 horizontal.
        $html = str_replace(
            'position:relative;min-height:470px;overflow:hidden;border:5px solid #004fd3;padding:52px 72px;',
            'position:relative;height:168mm;box-sizing:border-box;overflow:hidden;border:5px solid #004fd3;padding:12mm 18mm;',
            $html
        );
        $html = str_replace(
            'font-size:62px;letter-spacing:7px;margin:48px 0 3px;',
            'font-size:52px;letter-spacing:7px;margin:12mm 0 1mm;',
            $html
        );
        $html = str_replace('margin:0 auto 35px;', 'margin:0 auto 8mm;', $html);
        $html = preg_replace('#<div class="award">.*?</div>#', '<div class="award">' . htmlspecialchars($reconocimiento, ENT_QUOTES, 'UTF-8') . '</div>', $html, 1) ?: $html;
        $logoPath = dirname(RAIZ) . '/public/assets/img/logo_nombre.svg';
        $logoUri = 'file:///' . str_replace('\\', '/', $logoPath);
        $logoTag = '<div class="brand"><img src="' . htmlspecialchars($logoUri, ENT_QUOTES, 'UTF-8') . '" style="width:190px;height:auto" alt="Maxikash"></div><div class="title">';
        $html = preg_replace('#<div class="brand">.*?</div><div class="title">#', $logoTag, $html, 1) ?: $html;
        // mPDF gira las dimensiones al usar orientación L; esta base 210 x 297
        // produce de forma explícita una página final A4 horizontal: 297 x 210 mm.
        $mpdf = new \Mpdf\Mpdf(['format' => [210, 297], 'orientation' => 'L', 'margin_left' => 10, 'margin_right' => 10, 'margin_top' => 10, 'margin_bottom' => 10]);
        $mpdf->SetTitle('Diploma Maxikash');
        $mpdf->WriteHTML($html);
        $mpdf->Output('diploma-maxikash-' . $tipo . '.pdf', \Mpdf\Output\Destination::DOWNLOAD);
        exit;
    }

    /** Determina el cuestionario asignado a partir del puesto autenticado. */
    private static function specializedQuizType(string $position): string
    {
        $normalized = strtolower(trim((string) iconv('UTF-8', 'ASCII//TRANSLIT', $position)));
        $rules = [
            'cobranza domiciliaria' => 'gestor_domiciliaria', 'cobranza telefonica' => 'gestor_telefonica',
            'supervisor de cobranza' => 'supervisor_cobranza', 'gerente de cobranza' => 'gerente_cobranza',
            'credito individual' => 'asesor_credito', 'credito y riesgos' => 'analista_credito',
            'ventas fintech' => 'ventas_fintech', 'recursos humanos' => 'rrhh', 'soporte tecnico' => 'soporte',
            'atencion a clientes' => 'atencion', 'auditor' => 'auditor', 'capacitacion' => 'capacitacion',
            'business intelligence' => 'bi', 'contador' => 'contador', 'facturacion' => 'facturacion',
            'calidad' => 'qa', 'desarrollador' => 'desarrollador', 'disenador' => 'ux', 'marketing' => 'marketing',
            'seo' => 'seo', 'reclutador' => 'reclutador', 'abogado' => 'abogado', 'cumplimiento' => 'pld',
            'operaciones' => 'gerente_operaciones', 'area comercial' => 'supervisor_comercial',
            'auxiliar contable' => 'auxiliar_contable', 'recepcionista' => 'recepcionista',
        ];
        foreach ($rules as $needle => $quiz) if (str_contains($normalized, $needle)) return $quiz;
        return $normalized !== '' ? 'general' : '';
    }

    /** Selecciona una muestra estable del banco activo y la asocia al intento cuando existe el alcance 005. */
    private static function quizQuestionsForView(string $evaluationCode, int $limit, int $userId): array
    {
        $database = self::getDatabaseInduccion();
        if (!$database instanceof DatabaseInduccion) return [];
        try {
            $courseId = self::courseId($database);
            $evaluation = $database->queryOne(
                'SELECT id FROM induccion_evaluacion WHERE id_induccion_curso = :course AND codigo = :code AND activo = 1 LIMIT 1',
                ['course' => $courseId, 'code' => $evaluationCode]
            );
            if (!$evaluation) return [];
            $questions = $database->queryAll(
                'SELECT id, texto FROM induccion_pregunta WHERE id_induccion_evaluacion = :evaluation AND activa = 1 ORDER BY id',
                ['evaluation' => (int) $evaluation['id']]
            );
            if (!$questions) return [];
            $available = array_map(static fn(array $row): int => (int) $row['id'], $questions);
            $quantity = min($limit, count($available));
            $saved = [];
            if ($userId > 0 && self::supportsEvaluationQuestionAssignment($database)) {
                $person = self::ensureInduccionPersona($database, $userId);
                $attemptId = self::ensureEvaluationAttempt($database, (int) $person['id'], (int) $evaluation['id']);
                $assigned = $database->queryAll(
                    'SELECT id_induccion_pregunta FROM induccion_persona_evaluacion_pregunta WHERE id_induccion_persona_evaluacion = :attempt ORDER BY orden, id',
                    ['attempt' => $attemptId]
                );
                $saved = array_values(array_filter(array_map(static fn(array $row): int => (int) $row['id_induccion_pregunta'], $assigned), static fn($id): bool => in_array($id, $available, true)));
                if (!$saved) {
                    shuffle($available);
                    $saved = array_slice($available, 0, $quantity);
                    foreach ($saved as $index => $questionId) {
                        $database->execute(
                            'INSERT INTO induccion_persona_evaluacion_pregunta (id_induccion_persona_evaluacion, id_induccion_pregunta, orden) VALUES (:attempt, :question, :order)',
                            ['attempt' => $attemptId, 'question' => $questionId, 'order' => $index + 1]
                        );
                    }
                }
            } else {
                $sessionKey = 'curso_induccion_preguntas';
                $selectionKey = $courseId . ':' . $evaluationCode . ':' . max(0, $userId);
                $saved = $_SESSION[$sessionKey][$selectionKey] ?? [];
                $saved = array_values(array_filter((array) $saved, static fn($id): bool => in_array((int) $id, $available, true)));
                if (count($saved) !== $quantity) {
                    shuffle($available);
                    $saved = array_slice($available, 0, $quantity);
                    $_SESSION[$sessionKey][$selectionKey] = $saved;
                }
            }
            $byId = [];
            foreach ($questions as $question) $byId[(int) $question['id']] = $question;
            $result = [];
            foreach ($saved as $questionId) {
                if (empty($byId[(int) $questionId])) continue;
                $answers = $database->queryAll(
                    'SELECT id, texto, es_correcta FROM induccion_pregunta_respuesta WHERE id_induccion_pregunta = :question AND activa = 1 ORDER BY orden, id',
                    ['question' => (int) $questionId]
                );
                if (count($answers) < 2) continue;
                $options = [];
                $responseIds = [];
                $correct = -1;
                foreach ($answers as $index => $answer) {
                    $options[] = (string) $answer['texto'];
                    $responseIds[] = (int) $answer['id'];
                    if (!empty($answer['es_correcta'])) $correct = $index;
                }
                if ($correct < 0) continue;
                $result[] = ['id' => (int) $questionId, 'pregunta' => (string) $byId[(int) $questionId]['texto'], 'respuestas' => $options, 'respuesta_ids' => $responseIds, 'correcta' => $correct];
            }
            return $result;
        } catch (\Throwable $exception) {
            return [];
        }
    }

    /** Catálogo activo mostrado en el reproductor; la bienvenida se presenta aparte. */
    private static function courseVideosForView(): array
    {
        $database = self::getDatabaseInduccion();
        if ($database instanceof DatabaseInduccion) {
            try {
                $courseId = self::courseId($database);
                $videos = $database->queryAll(
                    "SELECT codigo, titulo, ruta_archivo, orden FROM induccion_video WHERE id_induccion_curso = :course AND activo = 1 AND codigo <> 'bienvenida' ORDER BY orden, id",
                    ['course' => $courseId]
                );
                if ($videos) return $videos;
            } catch (\Throwable $exception) {
                // Se conserva el catálogo local mientras la tabla no esté disponible.
            }
        }
        $titles = ['legacyapp' => 'LegacyApp', 'asistencia' => 'Asistencia', 'nomina' => 'Pago de Nómina', 'bonos' => 'Bonos e Incentivos', 'recibos_nomina' => 'Recibos de Nómina', 'cambio_cuenta' => 'Cambio de Cuenta', 'incapacidades' => 'Incidencias Médicas', 'valores' => 'Nuestros Valores', 'cultura' => 'Nuestra Cultura'];
        return [];
    }

    /** La bienvenida conserva el código fijo, pero su archivo se obtiene del catálogo activo. */
    private static function courseWelcomeVideoForView(): array
    {
        $database = self::getDatabaseInduccion();
        if ($database instanceof DatabaseInduccion) {
            try {
                $courseId = self::courseId($database);
                $video = $database->queryOne(
                    "SELECT codigo, titulo, ruta_archivo, orden FROM induccion_video WHERE id_induccion_curso = :course AND codigo = 'bienvenida' AND activo = 1 LIMIT 1",
                    ['course' => $courseId]
                );
                if ($video) return $video;
            } catch (\Throwable $exception) {
                // Se conserva la ruta estática mientras el catálogo no está disponible.
            }
        }
        return [];
    }

    /** Obtiene el puesto activo desde la fuente institucional, no desde el navegador. */
    private static function assignedPosition(int $usuarioId): array
    {
        if ($usuarioId <= 0) return [];
        try {
            return (new Database())->queryOne(
                'SELECT ap.id AS id_asigna_puesto, ap.id_puesto, pu.nombre FROM asigna_puesto ap INNER JOIN puesto pu ON pu.id = ap.id_puesto WHERE ap.id_persona = :id AND ap.activo = 1 ORDER BY ap.id DESC LIMIT 1',
                ['id' => $usuarioId]
            ) ?? [];
        } catch (\Throwable $exception) {
            return [];
        }
    }

    /** Usa evaluación propia del puesto cuando existe; conserva quiz_puesto como respaldo compartido. */
    private static function specializedEvaluationCodeForUser(int $usuarioId): string
    {
        $assignment = self::assignedPosition($usuarioId);
        $positionId = (int) ($assignment['id_puesto'] ?? 0);
        $database = self::getDatabaseInduccion();
        if ($positionId > 0 && $database instanceof DatabaseInduccion) {
            try {
                $courseId = self::courseId($database);
                $evaluation = $database->queryOne(
                    'SELECT evaluation.codigo
                     FROM induccion_evaluacion_puesto mapping
                     INNER JOIN induccion_evaluacion evaluation ON evaluation.id = mapping.id_induccion_evaluacion
                     WHERE mapping.id_puesto = :position AND mapping.activo = 1 AND evaluation.id_induccion_curso = :course AND evaluation.tipo = \'puesto\' AND evaluation.activo = 1
                     ORDER BY mapping.id DESC LIMIT 1',
                    ['position' => $positionId, 'course' => $courseId]
                );
                if (!empty($evaluation['codigo'])) return (string) $evaluation['codigo'];
            } catch (\Throwable $exception) {
                // Se conserva la evaluación general como respaldo seguro.
            }
        }
        return 'quiz_puesto';
    }

    /** Responsabilidades vigentes vinculadas al puesto activo del colaborador. */
    private static function responsibilitiesForUser(int $usuarioId): array
    {
        $assignment = self::assignedPosition($usuarioId);
        $positionId = (int) ($assignment['id_puesto'] ?? 0);
        $database = self::getDatabaseInduccion();
        if ($positionId <= 0 || !$database instanceof DatabaseInduccion) return [];
        try {
            return $database->queryAll(
                'SELECT responsibility.titulo, responsibility.descripcion, relation.obligatoria
                 FROM induccion_puesto_responsabilidad relation
                 INNER JOIN induccion_responsabilidad responsibility ON responsibility.id = relation.id_induccion_responsabilidad
                 WHERE relation.id_puesto = :position AND relation.activa = 1 AND responsibility.activo = 1
                 ORDER BY relation.orden, relation.id',
                ['position' => $positionId]
            );
        } catch (\Throwable $exception) {
            return [];
        }
    }

    /**
     * Construye la constancia/certificado con una estructura única reutilizable.
     * Cada tipo sólo aporta sus textos y datos de validación.
     */
    private static function certificatePdfHtml(string $type, string $name, int $score): string
    {
        $isSpecialized = $type === 'especializado';
        $safeName = htmlspecialchars($name ?: 'Colaborador Maxikash', ENT_QUOTES, 'UTF-8');
        $recordId = $isSpecialized
            ? 'MK-CERT-2026-' . strtoupper(preg_replace('/[^A-Z0-9]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $name)) ?: 'COLABORADOR')
            : 'MK-2026-OK';
        $content = $isSpecialized
            ? [
                'title' => 'CERTIFICADO DE COMPETENCIA TÉCNICA',
                'recognition' => 'PUESTO: EVALUACIÓN ESPECIALIZADA',
                'grant' => 'Otorgado con éxito a la trayectoria de:',
                'body' => 'Por haber completado y aprobado satisfactoriamente los 10 criterios de evaluación específicos exigidos por los comités operativos de Maxikash para el correcto desarrollo de sus funciones estructurales.',
                'issuer' => 'Amigo Efectivo S.A. de C.V. - Unidad de Evaluación Fintech',
                'right' => 'ID DE REGISTRO ÚNICO: ' . $recordId,
            ]
            : [
                'title' => 'CONSTANCIA',
                'recognition' => 'OTORGADO CON HONORES POR MAXIKASH MÉXICO',
                'grant' => 'Se otorga con orgullo el presente reconocimiento a:',
                'body' => 'Por haber acreditado exitosamente la inducción corporativa sobre políticas de asistencia, nómina, cultura y normativas vigentes del ejercicio 2026.',
                'issuer' => 'Amigo Efectivo S.A. de C.V.<br>Área de Recursos Humanos',
                'right' => 'FECHA: ' . date('d/m/Y') . '<br>ID: ' . $recordId,
            ];
        $logoPath = str_replace('\\', '/', dirname(RAIZ) . '/public/assets/img/Logotipo-Maxikash-Outline.png');
        $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        $issuer = $isSpecialized ? $escape($content['issuer']) : $content['issuer'];

        return '<style>
            body{font-family:dejavusans;color:#004fd3}
            .frame{width:100%;border:3px solid #004fd3;border-collapse:collapse;background:#fff}
            .frame td{padding:0}.header{height:11mm;background:#004fd3}.accent{height:4mm;background:#c3d64c}
            .blue-side{width:2.5mm;background:#004fd3}.lime-side{width:2.5mm;background:#c3d64c}
            .body-cell{padding:0 13mm;text-align:center;vertical-align:top}.layout{width:100%;border-collapse:collapse}.layout td{padding:0;text-align:center}
            .logo-row{height:37mm;vertical-align:bottom}.logo{width:62mm;height:auto}.title-row{height:27mm;vertical-align:middle}
            .title{font-family:serif;font-size:34pt;line-height:1;color:#004fd3;letter-spacing:2px}.recognition-row{height:15mm;vertical-align:middle}
            .recognition{font-size:12pt;font-weight:bold;letter-spacing:1.2px;color:#91a400}.honor-mark{display:inline-block;width:9mm;height:9mm;line-height:9mm;text-align:center;background:#004fd3;border:1px solid #c3d64c;border-radius:50%;color:#c3d64c;font-size:15pt;font-weight:bold}
            .grant-row{height:12mm;vertical-align:middle}.grant{font-size:13pt;color:#55708d}.name-row{height:28mm;vertical-align:middle}
            .name{font-family:serif;font-size:24pt;line-height:1.15;color:#004fd3;border-bottom:2px solid #c3d64c;padding:0 8mm 4mm;display:inline-block}.text-row{height:34mm;vertical-align:top}
            .copy-table{width:100mm;border-collapse:collapse}.copy-table td{padding:0;text-align:center}.copy{font-size:13pt;line-height:1.65;color:#38516b;margin:0}
            .space-row{height:61mm}.footer-row{height:28mm;vertical-align:middle}.footer{font-size:10.5pt;line-height:1.6;color:#61758d}.footer strong{color:#004fd3}.bottom{height:5mm;background:#004fd3}
        </style>
        <table class="frame" cellspacing="0" cellpadding="0">
            <tr><td colspan="5" class="header"></td></tr><tr><td colspan="5" class="accent"></td></tr><tr>
                <td class="blue-side"></td><td class="lime-side"></td><td class="body-cell"><table class="layout" cellspacing="0" cellpadding="0">
                    <tr><td class="logo-row"><img class="logo" src="' . $escape($logoPath) . '" alt="Maxikash"></td></tr>
                    <tr><td class="title-row"><div class="title">' . $escape($content['title']) . '</div></td></tr>
                    <tr><td class="recognition-row"><table width="100%" cellspacing="0" cellpadding="0"><tr><td width="25%" align="right"><span class="honor-mark">&#9733;</span></td><td width="50%"><div class="recognition">' . $escape($content['recognition']) . '</div></td><td width="25%" align="left"><span class="honor-mark">&#9733;</span></td></tr></table></td></tr>
                    <tr><td class="grant-row"><div class="grant">' . $escape($content['grant']) . '</div></td></tr><tr><td class="name-row"><div class="name">' . $safeName . '</div></td></tr>
                    <tr><td class="text-row"><table class="copy-table" align="center" cellspacing="0" cellpadding="0"><tr><td><p class="copy">' . $escape($content['body']) . '</p></td></tr></table></td></tr><tr><td class="space-row"></td></tr>
                    <tr><td class="footer-row"><table width="100%" cellspacing="0" cellpadding="0"><tr><td width="50%" class="footer"><strong>' . $issuer . '</strong></td><td width="50%" class="footer">' . ($isSpecialized ? $escape($content['right']) : $content['right']) . '</td></tr></table></td></tr>
                </table></td><td class="lime-side"></td><td class="blue-side"></td>
            </tr><tr><td colspan="5" class="bottom"></td></tr>
        </table>';
    }

    /**
     * Consulta y registra el avance persistente del usuario autenticado.
     * El identificador nunca se recibe desde el navegador: se obtiene de sesión.
     * URL: /onboarding/progress
     */
    public function progress()
    {
        $usuarioId = (int) ($_SESSION['usuario_id'] ?? $_SESSION['persona_id'] ?? $_SESSION['id_usuario'] ?? $_SESSION['id'] ?? 0);
        if ($usuarioId <= 0) {
            self::respuestaJSON(['success' => false, 'message' => 'No se encontró una sesión de usuario válida.']);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            try {
                self::respuestaJSON(['success' => true, 'data' => self::loadProgressRecord($usuarioId)]);
            } catch (\Throwable $exception) {
                http_response_code(503);
                self::respuestaJSON(['success' => false, 'message' => 'No fue posible consultar el avance en este momento.']);
            }
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            self::respuestaJSON(['success' => false, 'message' => 'Método no permitido.']);
        }

        $body = json_decode((string) file_get_contents('php://input'), true);
        $action = is_array($body) ? (string) ($body['action'] ?? '') : '';
        $module = is_array($body) ? (string) ($body['module'] ?? '') : '';
        $score = is_array($body) ? (int) ($body['score'] ?? 0) : 0;
        $rating = is_array($body) ? (int) ($body['rating'] ?? 0) : 0;
        $comment = is_array($body) ? trim((string) ($body['comment'] ?? '')) : '';
        $answers = is_array($body) && is_array($body['answers'] ?? null) ? $body['answers'] : [];
        $allowedActions = ['video_complete', 'corporate_quiz_complete', 'specialized_quiz_complete', 'feedback_sent', 'celebration_shown'];
        if (!in_array($action, $allowedActions, true)) {
            http_response_code(422);
            self::respuestaJSON(['success' => false, 'message' => 'Acción de avance no válida.']);
        }
        if ($action === 'video_complete' && !preg_match('/^[a-z0-9_]{2,60}$/', $module)) {
            http_response_code(422);
            self::respuestaJSON(['success' => false, 'message' => 'Módulo de video no válido.']);
        }
        if ($action === 'specialized_quiz_complete' && ($score < 8 || $score > 10)) {
            http_response_code(422);
            self::respuestaJSON(['success' => false, 'message' => 'La calificación especializada no es válida.']);
        }
        if ($action === 'feedback_sent' && ($rating < 1 || $rating > 5)) {
            http_response_code(422);
            self::respuestaJSON(['success' => false, 'message' => 'La calificación de retroalimentación no es válida.']);
        }

        try {
            $record = self::saveProgressRecord($usuarioId, $action, $module, $score, $rating, $comment, $answers);
            self::respuestaJSON(['success' => true, 'data' => $record]);
        } catch (\Throwable $exception) {
            http_response_code(503);
            self::respuestaJSON(['success' => false, 'message' => 'No fue posible guardar el avance en este momento.']);
        }
    }

    /** Obtiene la conexión del módulo sin afectar la conexión principal. */
    private static function getDatabaseInduccion(): ?DatabaseInduccion
    {
        if (self::$databaseInduccionVerificada) {
            return self::$databaseInduccion;
        }
        self::$databaseInduccionVerificada = true;
        try {
            self::$databaseInduccion = new DatabaseInduccion();
        } catch (\Throwable $exception) {
            error_log('[Curso de Inducción] No fue posible usar la base de datos: ' . $exception->getMessage());
            self::$databaseInduccion = null;
        }
        return self::$databaseInduccion;
    }

    /** Lee el avance desde base de datos; conserva JSON como recuperación segura. */
    private static function loadProgressRecord(int $usuarioId): array
    {
        $database = self::getDatabaseInduccion();
        if ($database instanceof DatabaseInduccion) {
            return self::readDatabaseProgressRecord($database, $usuarioId);
        }
        throw new \RuntimeException('No fue posible consultar la base de datos del Curso de Inducción.');
    }

    /** Guarda el avance en base de datos; JSON permanece como recuperación si la conexión no está disponible. */
    private static function saveProgressRecord(int $usuarioId, string $action, string $module, int $score, int $rating, string $comment, array $answers = []): array
    {
        $database = self::getDatabaseInduccion();
        if ($database instanceof DatabaseInduccion) {
            return self::writeDatabaseProgressRecord($database, $usuarioId, $action, $module, $score, $rating, $comment, $answers);
        }
        throw new \RuntimeException('No fue posible guardar el avance en la base de datos del Curso de Inducción.');
    }

    private static function courseId(DatabaseInduccion $database): int
    {
        $course = $database->queryOne('SELECT id FROM induccion_curso WHERE activo = 1 ORDER BY id ASC LIMIT 1');
        if (!$course) {
            throw new \RuntimeException('No existe un curso de inducción activo.');
        }
        return (int) $course['id'];
    }

    private static function ensureInduccionPersona(DatabaseInduccion $database, int $usuarioId): array
    {
        $courseId = self::courseId($database);
        $assignment = self::assignedPosition($usuarioId);
        $assignmentId = (int) ($assignment['id_asigna_puesto'] ?? 0) ?: null;
        $database->execute(
            'INSERT INTO induccion_persona (id_induccion_curso, id_persona, id_asigna_puesto, porcentaje_avance, estatus)
             VALUES (:course, :person, :assignment, 0.00, \'S\')
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), id_asigna_puesto = COALESCE(VALUES(id_asigna_puesto), id_asigna_puesto)',
            ['course' => $courseId, 'person' => $usuarioId, 'assignment' => $assignmentId]
        );
        $person = $database->queryOne(
            'SELECT id, id_induccion_curso, porcentaje_avance, estatus, celebracion_mostrada, fecha_ultimo_avance
             FROM induccion_persona
             WHERE id_induccion_curso = :course AND id_persona = :person
             LIMIT 1',
            ['course' => $courseId, 'person' => $usuarioId]
        );
        if (!$person) {
            throw new \RuntimeException('No fue posible preparar el avance del usuario.');
        }
        return $person;
    }

    /** Crea el intento en proceso sin marcar avance; sirve para fijar sus preguntas aleatorias. */
    private static function ensureEvaluationAttempt(DatabaseInduccion $database, int $personId, int $evaluationId): int
    {
        $database->execute(
            'INSERT INTO induccion_persona_evaluacion (id_induccion_persona, id_induccion_evaluacion, numero_intento, estatus, aprobada, fecha_inicio)
             VALUES (:person, :evaluation, 1, \'E\', 0, NOW())
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)',
            ['person' => $personId, 'evaluation' => $evaluationId]
        );
        $attempt = $database->queryOne(
            'SELECT id FROM induccion_persona_evaluacion WHERE id_induccion_persona = :person AND id_induccion_evaluacion = :evaluation AND numero_intento = 1 LIMIT 1',
            ['person' => $personId, 'evaluation' => $evaluationId]
        );
        if (!$attempt) throw new \RuntimeException('No fue posible preparar el intento de evaluación.');
        return (int) $attempt['id'];
    }

    private static function supportsEvaluationQuestionAssignment(DatabaseInduccion $database): bool
    {
        static $available = null;
        if ($available !== null) return $available;
        try {
            $available = (bool) $database->queryOne("SHOW TABLES LIKE 'induccion_persona_evaluacion_pregunta'");
        } catch (\Throwable $exception) {
            $available = false;
        }
        return $available;
    }

    private static function readDatabaseProgressRecord(DatabaseInduccion $database, int $usuarioId): array
    {
        $person = self::ensureInduccionPersona($database, $usuarioId);
        $record = self::emptyProgressRecord($usuarioId);
        $record['updated_at'] = $person['fecha_ultimo_avance'] ?? null;
        $record['celebracion_mostrada'] = !empty($person['celebracion_mostrada']);

        $videos = $database->queryAll(
            'SELECT video.codigo, progress.visto
             FROM induccion_video video
             LEFT JOIN induccion_persona_video progress
                ON progress.id_induccion_video = video.id
               AND progress.id_induccion_persona = :person
             WHERE video.id_induccion_curso = :course AND video.activo = 1',
            ['person' => (int) $person['id'], 'course' => (int) $person['id_induccion_curso']]
        );
        foreach ($videos as $video) {
            if (empty($video['visto'])) continue;
            if (($video['codigo'] ?? '') === 'bienvenida') $record['videos']['bienvenida'] = true;
            else $record['videos']['modulos'][(string) $video['codigo']] = true;
        }
        $record['video_total_modules'] = count(array_filter($videos, static fn(array $video): bool => ($video['codigo'] ?? '') !== 'bienvenida'));

        $evaluations = $database->queryAll(
            'SELECT evaluation.codigo, evaluation.tipo, attempt.calificacion
             FROM induccion_persona_evaluacion attempt
             INNER JOIN induccion_evaluacion evaluation ON evaluation.id = attempt.id_induccion_evaluacion
             WHERE attempt.id_induccion_persona = :person AND attempt.aprobada = 1
             ORDER BY attempt.fecha_evaluacion DESC, attempt.id DESC',
            ['person' => (int) $person['id']]
        );
        foreach ($evaluations as $evaluation) {
            if (($evaluation['codigo'] ?? '') === 'quiz_corporativo') $record['evaluaciones']['corporativa'] = true;
            if (($evaluation['tipo'] ?? '') === 'puesto' && empty($record['evaluaciones']['especializada'])) {
                $record['evaluaciones']['especializada'] = true;
                $record['evaluaciones']['especializada_score'] = (int) round((float) ($evaluation['calificacion'] ?? 0));
            }
        }

        $record['feedback'] = (bool) $database->queryOne(
            'SELECT id FROM induccion_retroalimentacion WHERE id_induccion_persona = :person LIMIT 1',
            ['person' => (int) $person['id']]
        );
        return self::formatProgressRecord($record);
    }

    private static function writeDatabaseProgressRecord(DatabaseInduccion $database, int $usuarioId, string $action, string $module, int $score, int $rating, string $comment, array $answers = []): array
    {
        $person = self::ensureInduccionPersona($database, $usuarioId);
        $personId = (int) $person['id'];
        $courseId = (int) $person['id_induccion_curso'];

        if ($action === 'video_complete') {
            $video = $database->queryOne(
                'SELECT id FROM induccion_video WHERE id_induccion_curso = :course AND codigo = :code AND activo = 1 LIMIT 1',
                ['course' => $courseId, 'code' => $module]
            );
            if (!$video) throw new \RuntimeException('El video solicitado no existe en el curso.');
            $database->execute(
                'INSERT INTO induccion_persona_video (id_induccion_persona, id_induccion_video, visto, fecha_inicio, fecha_visto)
                 VALUES (:person, :video, 1, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE visto = 1, fecha_inicio = COALESCE(fecha_inicio, NOW()), fecha_visto = NOW()',
                ['person' => $personId, 'video' => (int) $video['id']]
            );
        } elseif ($action === 'corporate_quiz_complete') {
            self::completeDatabaseEvaluation($database, $personId, $courseId, 'quiz_corporativo', $answers);
        } elseif ($action === 'specialized_quiz_complete') {
            self::completeDatabaseEvaluation($database, $personId, $courseId, self::specializedEvaluationCodeForUser($usuarioId), $answers);
        } elseif ($action === 'feedback_sent') {
            $database->execute(
                'INSERT INTO induccion_retroalimentacion (id_induccion_persona, calificacion, comentario, fecha_envio)
                 VALUES (:person, :rating, :comment, NOW())
                 ON DUPLICATE KEY UPDATE calificacion = VALUES(calificacion), comentario = VALUES(comentario), fecha_envio = NOW()',
                ['person' => $personId, 'rating' => $rating, 'comment' => $comment === '' ? null : $comment]
            );
        }

        $record = self::readDatabaseProgressRecord($database, $usuarioId);
        $finished = !empty($record['finalizado']);
        $database->execute(
            'UPDATE induccion_persona
             SET porcentaje_avance = :progress,
                 estatus = :status,
                 fecha_inicio = COALESCE(fecha_inicio, NOW()),
                 fecha_ultimo_avance = NOW(),
                 fecha_termino = CASE WHEN :finished = 1 THEN COALESCE(fecha_termino, NOW()) ELSE fecha_termino END,
                 celebracion_mostrada = CASE WHEN :celebration = 1 AND :finished = 1 THEN 1 ELSE celebracion_mostrada END
             WHERE id = :id',
            [
                'progress' => (float) $record['progress']['percentage'],
                'status' => $finished ? 'C' : 'E',
                'finished' => $finished ? 1 : 0,
                'celebration' => $action === 'celebration_shown' ? 1 : 0,
                'id' => $personId,
            ]
        );
        return self::readDatabaseProgressRecord($database, $usuarioId);
    }

    /** Valida respuestas contra el banco, persiste cada selección y completa únicamente intentos aprobados. */
    private static function completeDatabaseEvaluation(DatabaseInduccion $database, int $personId, int $courseId, string $code, array $answers): void
    {
        $evaluation = $database->queryOne(
            'SELECT id, tipo, calificacion_minima FROM induccion_evaluacion WHERE id_induccion_curso = :course AND codigo = :code AND activo = 1 LIMIT 1',
            ['course' => $courseId, 'code' => $code]
        );
        if (!$evaluation) throw new \RuntimeException('La evaluación solicitada no existe en el curso.');
        $attemptId = self::ensureEvaluationAttempt($database, $personId, (int) $evaluation['id']);
        $expected = [];
        if (self::supportsEvaluationQuestionAssignment($database)) {
            $rows = $database->queryAll(
                'SELECT assignment.id_induccion_pregunta
                 FROM induccion_persona_evaluacion_pregunta assignment
                 WHERE assignment.id_induccion_persona_evaluacion = :attempt
                 ORDER BY assignment.orden, assignment.id',
                ['attempt' => $attemptId]
            );
            $expected = array_map(static fn(array $row): int => (int) $row['id_induccion_pregunta'], $rows);
        }
        if (!$expected) {
            $rows = $database->queryAll(
                'SELECT id FROM induccion_pregunta WHERE id_induccion_evaluacion = :evaluation AND activa = 1 ORDER BY orden, id',
                ['evaluation' => (int) $evaluation['id']]
            );
            $expected = array_map(static fn(array $row): int => (int) $row['id'], $rows);
        }
        if (!$expected) throw new \RuntimeException('La evaluación no tiene preguntas activas.');

        $submitted = [];
        foreach ($answers as $answer) {
            $questionId = (int) (is_array($answer) ? ($answer['pregunta_id'] ?? 0) : 0);
            $responseId = (int) (is_array($answer) ? ($answer['respuesta_id'] ?? 0) : 0);
            if ($questionId > 0 && $responseId > 0) $submitted[$questionId] = $responseId;
        }
        foreach ($expected as $questionId) {
            if (empty($submitted[$questionId])) throw new \RuntimeException('Debes responder todas las preguntas antes de enviar la evaluación.');
        }

        $correct = 0;
        foreach ($expected as $questionId) {
            $response = $database->queryOne(
                'SELECT id, es_correcta FROM induccion_pregunta_respuesta WHERE id = :response AND id_induccion_pregunta = :question AND activa = 1 LIMIT 1',
                ['response' => $submitted[$questionId], 'question' => $questionId]
            );
            if (!$response) throw new \RuntimeException('Una de las respuestas no pertenece a la pregunta evaluada.');
            $isCorrect = !empty($response['es_correcta']);
            if ($isCorrect) $correct++;
            $database->execute(
                'INSERT INTO induccion_persona_respuesta (id_induccion_persona_evaluacion, id_induccion_pregunta, id_induccion_pregunta_respuesta, es_correcta, fecha_respuesta)
                 VALUES (:attempt, :question, :response, :correct, NOW())
                 ON DUPLICATE KEY UPDATE id_induccion_pregunta_respuesta = VALUES(id_induccion_pregunta_respuesta), es_correcta = VALUES(es_correcta), fecha_respuesta = NOW()',
                ['attempt' => $attemptId, 'question' => $questionId, 'response' => (int) $response['id'], 'correct' => $isCorrect ? 1 : 0]
            );
        }
        $score = round(($correct / count($expected)) * 10, 2);
        $approved = $score >= (float) ($evaluation['calificacion_minima'] ?? 8);
        $database->execute(
            'UPDATE induccion_persona_evaluacion
             SET estatus = :status, calificacion = :score, aprobada = :approved, fecha_envio = NOW(), fecha_evaluacion = NOW()
             WHERE id = :attempt',
            ['status' => $approved ? 'A' : 'R', 'score' => $score, 'approved' => $approved ? 1 : 0, 'attempt' => $attemptId]
        );
        if (!$approved) throw new \RuntimeException('La calificación mínima no fue alcanzada. Revisa las respuestas marcadas como incorrectas.');
        $type = $code === 'quiz_corporativo' ? 'corporativa' : 'puesto';
        $folio = sprintf('MK-%s-%s-%s-%s', date('Y'), strtoupper($type === 'puesto' ? 'P' : 'C'), $personId, (int) $evaluation['id']);
        $database->execute(
            'INSERT INTO induccion_constancia (id_induccion_persona, id_induccion_persona_evaluacion, tipo, folio, estatus, fecha_generacion)
             VALUES (:person, :attempt, :type, :folio, \'G\', NOW())
             ON DUPLICATE KEY UPDATE estatus = estatus',
            ['person' => $personId, 'attempt' => $attemptId, 'type' => $type, 'folio' => $folio]
        );
    }

    /** Registra la descarga más reciente de una constancia ya generada. */
    private static function recordCertificateDownload(int $usuarioId, string $tipo): void
    {
        $database = self::getDatabaseInduccion();
        if (!$database instanceof DatabaseInduccion || $usuarioId <= 0) return;

        $person = $database->queryOne(
            'SELECT id FROM induccion_persona WHERE id_persona = :usuario LIMIT 1',
            ['usuario' => $usuarioId]
        );
        if (!$person) return;

        $certificate = $database->queryOne(
            'SELECT id FROM induccion_constancia
             WHERE id_induccion_persona = :person AND tipo = :type
             ORDER BY id DESC LIMIT 1',
            ['person' => (int) $person['id'], 'type' => $tipo === 'especializado' ? 'puesto' : 'corporativa']
        );
        if (!$certificate) return;

        $database->execute(
            'UPDATE induccion_constancia SET estatus = \'D\', fecha_descarga = NOW() WHERE id = :id',
            ['id' => (int) $certificate['id']]
        );
    }

    private static function progressDatabasePath(): string
    {
        return RAIZ . '/storage/onboarding/progress.json';
    }

    private static function emptyProgressRecord(int $usuarioId): array
    {
        return [
            'id_usuario' => $usuarioId,
            'videos' => ['bienvenida' => false, 'modulos' => []],
            'evaluaciones' => ['corporativa' => false, 'especializada' => false],
            'feedback' => false,
            'finalizado' => false,
            'celebracion_mostrada' => false,
            'updated_at' => null,
        ];
    }

    private static function readProgressDatabase(): array
    {
        $path = self::progressDatabasePath();
        if (!is_file($path)) {
            return ['version' => 1, 'users' => []];
        }
        $content = file_get_contents($path);
        $database = is_string($content) ? json_decode($content, true) : null;
        return is_array($database) && isset($database['users']) && is_array($database['users'])
            ? $database
            : ['version' => 1, 'users' => []];
    }

    private static function updateProgressRecord(int $usuarioId, string $action, string $module, int $score = 0): array
    {
        $path = self::progressDatabasePath();
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('No se pudo preparar el almacenamiento de avance.');
        }
        $handle = fopen($path, 'c+');
        if ($handle === false || !flock($handle, LOCK_EX)) {
            throw new \RuntimeException('No se pudo bloquear el archivo de avance.');
        }
        try {
            rewind($handle);
            $content = stream_get_contents($handle);
            $database = is_string($content) ? json_decode($content, true) : null;
            if (!is_array($database) || !isset($database['users']) || !is_array($database['users'])) {
                $database = ['version' => 1, 'users' => []];
            }
            $key = (string) $usuarioId;
            $record = $database['users'][$key] ?? self::emptyProgressRecord($usuarioId);
            if ($action === 'video_complete') {
                if ($module === 'bienvenida') $record['videos']['bienvenida'] = true;
                else $record['videos']['modulos'][$module] = true;
            } elseif ($action === 'corporate_quiz_complete') {
                $record['evaluaciones']['corporativa'] = true;
            } elseif ($action === 'specialized_quiz_complete') {
                $record['evaluaciones']['especializada'] = true;
                $record['evaluaciones']['especializada_score'] = $score;
            } elseif ($action === 'feedback_sent') {
                $record['feedback'] = true;
            } elseif ($action === 'celebration_shown' && !empty($record['finalizado'])) {
                $record['celebracion_mostrada'] = true;
            }
            $completedModules = count(array_intersect(self::MODULE_PROGRESS_KEYS, array_keys(array_filter($record['videos']['modulos'] ?? []))));
            $record['finalizado'] = !empty($record['videos']['bienvenida'])
                && $completedModules === count(self::MODULE_PROGRESS_KEYS)
                && !empty($record['evaluaciones']['corporativa'])
                && !empty($record['evaluaciones']['especializada'])
                && !empty($record['feedback']);
            if ($action === 'celebration_shown' && $record['finalizado']) {
                $record['celebracion_mostrada'] = true;
            }
            $record['id_usuario'] = $usuarioId;
            $record['updated_at'] = date(DATE_ATOM);
            $database['users'][$key] = $record;

            $encoded = json_encode($database, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            if ($encoded === false) throw new \RuntimeException('No se pudo codificar el avance.');
            rewind($handle);
            if (!ftruncate($handle, 0) || fwrite($handle, $encoded) === false || !fflush($handle)) {
                throw new \RuntimeException('No se pudo guardar el avance.');
            }
            return $record;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private static function formatProgressRecord(array $record): array
    {
        $moduleCount = count(array_filter($record['videos']['modulos'] ?? []));
        $totalModules = max(0, (int) ($record['video_total_modules'] ?? count(self::MODULE_PROGRESS_KEYS)));
        $moduleCount = min($totalModules, $moduleCount);
        $moduleWeight = $totalModules > 0 ? 27 / $totalModules : 0;
        $total = (empty($record['videos']['bienvenida']) ? 0 : self::PROGRESS_WEIGHTS['bienvenida'])
            + ($moduleCount * $moduleWeight)
            + (empty($record['evaluaciones']['corporativa']) ? 0 : self::PROGRESS_WEIGHTS['corporativo'])
            + (empty($record['evaluaciones']['especializada']) ? 0 : self::PROGRESS_WEIGHTS['especializado'])
            + (empty($record['feedback']) ? 0 : self::PROGRESS_WEIGHTS['feedback']);
        $record['progress'] = ['percentage' => min(100, round($total, 2)), 'completed_modules' => $moduleCount, 'total_modules' => $totalModules];
        $record['finalizado'] = !empty($record['finalizado']) || $total === 100;
        $record['celebracion_mostrada'] = !empty($record['celebracion_mostrada']);
        return $record;
    }

    /**
     * Sirve el video desde public/uploads/ (raíz) o public/uploads/onboarding/ (con sesión y módulo 44).
     * Orden: uploads/{VIDEO_PREFERRED} → uploads/onboarding/* → primer *.mp4 en onboarding/.
     * URL: /onboarding/video
     */
    public function video()
    {
        $modulo = isset($_GET['modulo']) ? (string) $_GET['modulo'] : null;
        $file = self::resolverRutaVideoOnboarding($modulo);
        if ($file === null || !is_readable($file)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            exit('Video no encontrado. Coloque el .mp4 en public/uploads/ o en public/uploads/onboarding/.');
        }

        $size = filesize($file);
        if ($size === false) {
            http_response_code(500);
            exit;
        }
        $mime = 'video/mp4';

        // Range (seek en <video>); sin esto muchos navegadores no reproducen bien vía PHP
        if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d+)-(\d*)/', (string) $_SERVER['HTTP_RANGE'], $m)) {
            $start = (int) $m[1];
            $end   = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : $size - 1;
            $end = min($end, $size - 1);
            if ($start > $end || $start < 0) {
                header('HTTP/1.1 416 Range Not Satisfiable');
                header("Content-Range: bytes */$size");
                exit;
            }
            $length = $end - $start + 1;

            header('HTTP/1.1 206 Partial Content');
            header("Content-Range: bytes $start-$end/$size");
            header("Content-Length: $length");
            header("Content-Type: $mime");
            header('Accept-Ranges: bytes');
            header('Cache-Control: private, max-age=3600');

            $fp = fopen($file, 'rb');
            if ($fp === false) {
                http_response_code(500);
                exit;
            }
            fseek($fp, $start);
            $buf = 1024 * 64;
            $sent = 0;
            while ($sent < $length && !feof($fp)) {
                $chunk = fread($fp, min($buf, $length - $sent));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                echo $chunk;
                $sent += strlen($chunk);
                if (function_exists('ob_get_level') && ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            }
            fclose($fp);
        } else {
            header("Content-Type: $mime");
            header('Content-Length: ' . (string) $size);
            header('Accept-Ranges: bytes');
            header('Cache-Control: private, max-age=3600');
            readfile($file);
        }
        exit;
    }

    /**
     * Ruta absoluta al .mp4 de onboarding o null.
     * Prioridad: public/uploads/{nombre fijo} → public/uploads/onboarding/…
     */
    public static function resolverRutaVideoOnboarding(?string $modulo = null): ?string
    {
        $root = rtrim(sparta_uploads_root(), DIRECTORY_SEPARATOR . '/\\');

        if ($modulo !== null && isset(self::VIDEOS_MODULO[$modulo])) {
            $archivoModulo = sparta_uploads_join('onboarding', self::VIDEOS_MODULO[$modulo]);
            return is_file($archivoModulo) && is_readable($archivoModulo) ? $archivoModulo : null;
        }
        $enRaiz = $root . DIRECTORY_SEPARATOR . self::VIDEO_PREFERRED;
        if (is_file($enRaiz) && is_readable($enRaiz)) {
            return $enRaiz;
        }

        $dir = sparta_uploads_join('onboarding');
        if (is_dir($dir)) {
            $candidates = [
                $dir . DIRECTORY_SEPARATOR . self::VIDEO_PREFERRED,
                $dir . DIRECTORY_SEPARATOR . 'onboarding.mp4',
            ];
            foreach ($candidates as $p) {
                if (is_file($p) && is_readable($p)) {
                    return $p;
                }
            }
            $glob = glob($dir . DIRECTORY_SEPARATOR . '*.mp4', GLOB_NOSORT) ?: [];
            foreach ($glob as $p) {
                if (is_readable($p)) {
                    return $p;
                }
            }
        }

        return null;
    }
}
