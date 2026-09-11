<?php

namespace Controllers;

use Core\Controller;
use Core\Database;
use Core\DatabaseInduccion;
use Core\InduccionDatabaseValidator;
use Core\LocalDevelopmentAccess;

/**
 * Administración demostrativa del Curso de Inducción.
 * Mientras se aprueba la conexión definitiva, la configuración se conserva en JSON.
 */
class InduccionAdministracion extends Controller
{
    /** Permiso exclusivo de Administración CI. */
    private const MODULO_ADMINISTRACION_CI = 209;
    private const CONFIG_PATH = RAIZ . '/storage/induccion/administracion_catalogos.json';

    private static function puedeAdministrar(): bool
    {
        if (LocalDevelopmentAccess::allows('administracion_ci')) return true;

        $modulos = array_map('intval', (array) ($_SESSION['modulos'] ?? []));
        return in_array(self::MODULO_ADMINISTRACION_CI, $modulos, true);
    }

    private static function validarAccesoJson(): void
    {
        if (self::puedeAdministrar()) return;
        http_response_code(403);
        self::respuestaJSON(['success' => false, 'message' => 'No tienes permiso para administrar el Curso de Inducción.']);
        exit;
    }

    public function index(): void
    {
        if (!self::puedeAdministrar()) {
            http_response_code(403);
            $this->set('titulo', 'Acceso restringido');
            $this->set('mensaje', 'No tienes permiso para administrar el Curso de Inducción.');
            self::render('error');
            return;
        }
        $this->set('titulo', 'Administración del Curso de Inducción | ' . CONFIGURACION['EMPRESA']);
        $section = (string) ($_GET['seccion'] ?? 'dashboard');
        $this->set('induccionAdminSection', $section === 'datos' ? 'datos' : 'dashboard');
        $this->set('induccionAdminPositions', self::readAvailablePositions());
        $this->set('induccionAdminSummary', self::readDashboardSummary());
        $this->set('induccionAdminEmployees', []);
        $this->set('induccionAdminCanValidateDatabase', InduccionDatabaseValidator::canUseForSession());
        self::render('induccion_administracion');
    }

    /** Diagnóstico exclusivo, de solo lectura, contra la conexión principal del sistema. */
    public function validarBase(): void
    {
        if (!self::puedeAdministrar() || !InduccionDatabaseValidator::canUseForSession()) {
            http_response_code(403);
            self::respuestaJSON(['success' => false, 'message' => 'No tienes permiso para ejecutar esta validación.']);
        }
        try {
            self::respuestaJSON(['success' => true, 'data' => InduccionDatabaseValidator::validate('administracion')]);
        } catch (\Throwable $exception) {
            http_response_code(500);
            self::respuestaJSON(['success' => false, 'message' => 'No fue posible consultar la conexión principal.']);
        }
    }

    /** Fragmento asíncrono: cambia solo el panel inferior de administración. */
    public function contenido(): void
    {
        if (!self::puedeAdministrar()) {
            http_response_code(403);
            self::respuestaJSON(['success' => false, 'message' => 'No tienes permiso para administrar el Curso de Inducción.']);
            return;
        }
        $section = (string) ($_GET['seccion'] ?? 'dashboard');
        if ($section === 'datos') {
            $this->set('induccionAdminConfig', self::readConfiguration());
            $this->set('induccionAdminQuestions', self::readQuestionsFromDatabase());
            $this->set('induccionAdminVideos', self::readVideosFromDatabase());
            $this->set('induccionAdminPositions', self::readAvailablePositions());
            $this->set('induccionAdminEmployees', []);
            $this->set('induccionAdminSection', 'datos');
            $this->set('induccionAdminLegacyDataOnly', true);
            self::render('induccion_administracion', true);
            return;
        }

        $this->set('induccionAdminSummary', self::readDashboardSummary());
        $this->set('induccionAdminEmployees', []);
        self::render('induccion_administracion_estadisticas', true);
    }

    /** API paginada del seguimiento: evita cargar todos los colaboradores en el navegador. */
    public function seguimiento(): void
    {
        self::validarAccesoJson();
        $export = (string) ($_GET['export'] ?? '') === 'excel';
        $filters = [
            'page' => max(1, (int) ($_GET['page'] ?? 1)),
            'per_page' => $export ? 5000 : min(50, max(10, (int) ($_GET['per_page'] ?? 10))),
            'search' => trim((string) ($_GET['search'] ?? '')),
            'status' => (string) ($_GET['status'] ?? ''),
            'date_from' => trim((string) ($_GET['date_from'] ?? '')),
            'date_to' => trim((string) ($_GET['date_to'] ?? '')),
            'sort' => (string) ($_GET['sort'] ?? 'start'),
            'direction' => (string) ($_GET['direction'] ?? 'desc'),
        ];
        $data = self::readDashboardPage($filters);
        if ($export) self::exportDashboardCsv($data['items'] ?? []);
        self::respuestaJSON(['success' => true, 'data' => $data]);
    }

    /** Resumen liviano para actualizar indicadores sin recargar la vista administrativa. */
    public function resumen(): void
    {
        self::validarAccesoJson();
        self::respuestaJSON(['success' => true, 'data' => self::readDashboardSummary()]);
    }


    /** API del banco de preguntas: trabaja con las tablas de inducción. */
    public function preguntas(): void
    {
        self::validarAccesoJson();
        try {
            $database = new DatabaseInduccion();
            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                self::respuestaJSON(['success' => true, 'data' => self::readQuestionsFromDatabase($database)]);
            }
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                self::respuestaJSON(['success' => false, 'message' => 'Método no permitido.']);
            }

            $payload = json_decode((string) file_get_contents('php://input'), true);
            $action = (string) ($payload['action'] ?? '');
            $question = (array) ($payload['question'] ?? []);
            $evaluationId = (int) ($question['id_evaluacion'] ?? 0);
            if ($evaluationId <= 0) throw new \RuntimeException('Selecciona una evaluación válida.');

            $evaluation = $database->queryOne('SELECT id, id_induccion_curso, codigo, nombre, tipo, calificacion_minima FROM induccion_evaluacion WHERE id = :id AND activo = 1 LIMIT 1', ['id' => $evaluationId]);
            if (!$evaluation) throw new \RuntimeException('La evaluación seleccionada no está disponible.');

            if ($action === 'delete') {
                $questionId = (int) ($question['id'] ?? 0);
                if ($questionId <= 0) throw new \RuntimeException('La pregunta solicitada no es válida.');
                $database->execute('UPDATE induccion_pregunta SET activa = 0 WHERE id = :id AND id_induccion_evaluacion = :evaluation', ['id' => $questionId, 'evaluation' => $evaluationId]);
            } elseif ($action === 'save') {
                $targetEvaluationId = self::resolveQuestionEvaluation($database, $evaluation, $question);
                self::saveDatabaseQuestion($database, $targetEvaluationId, $question);
            } else {
                throw new \RuntimeException('Acción de preguntas no reconocida.');
            }

            self::respuestaJSON(['success' => true, 'data' => self::readQuestionsFromDatabase($database)]);
        } catch (\Throwable $exception) {
            http_response_code(422);
            self::respuestaJSON(['success' => false, 'message' => $exception->getMessage()]);
        }
    }

    /** API del catálogo de videos: alta, edición, orden y baja lógica. */
    public function videos(): void
    {
        self::validarAccesoJson();
        try {
            $database = new DatabaseInduccion();
            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                self::respuestaJSON(['success' => true, 'data' => self::readVideosFromDatabase($database)]);
            }
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                self::respuestaJSON(['success' => false, 'message' => 'Método no permitido.']);
            }
            $payload = json_decode((string) file_get_contents('php://input'), true);
            $action = (string) ($payload['action'] ?? '');
            $video = (array) ($payload['video'] ?? []);
            if ($action === 'delete') self::disableDatabaseVideo($database, (int) ($video['id'] ?? 0));
            elseif ($action === 'save') self::saveDatabaseVideo($database, $video);
            else throw new \RuntimeException('Acción de videos no reconocida.');
            self::respuestaJSON(['success' => true, 'data' => self::readVideosFromDatabase($database)]);
        } catch (\Throwable $exception) {
            http_response_code(422);
            self::respuestaJSON(['success' => false, 'message' => $exception->getMessage()]);
        }
    }

    /** API temporal para administrar catálogos antes de llevarlos a tablas. */
    public function configuracion(): void
    {
        self::validarAccesoJson();
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            self::respuestaJSON(['success' => true, 'data' => self::readConfiguration()]);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            self::respuestaJSON(['success' => false, 'message' => 'Método no permitido.']);
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($payload) || !isset($payload['porcentajes'], $payload['directorio'], $payload['documentacion'])) {
            http_response_code(422);
            self::respuestaJSON(['success' => false, 'message' => 'La configuración está incompleta.']);
        }

        $weights = array_map(static fn($value) => (float) $value, (array) $payload['porcentajes']);
        if (round(array_sum($weights), 2) !== 100.0) {
            http_response_code(422);
            self::respuestaJSON(['success' => false, 'message' => 'Los porcentajes deben sumar 100%.']);
        }

        foreach ((array) $payload['directorio'] as $contact) {
            if (!is_array($contact)) continue;
            if (trim((string) ($contact['whatsapp'] ?? '')) === '' && trim((string) ($contact['correo'] ?? '')) === '') {
                http_response_code(422);
                self::respuestaJSON(['success' => false, 'message' => 'Cada contacto debe tener WhatsApp, correo o ambos.']);
            }
        }

        self::writeConfiguration($payload);
        self::respuestaJSON(['success' => true, 'message' => 'Configuración guardada.', 'data' => $payload]);
    }

    /** Carga un archivo del catálogo documental y actualiza su registro JSON. */
    public function documento(): void
    {
        self::validarAccesoJson();
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                self::respuestaJSON(['success' => false, 'message' => 'Método no permitido.']);
            }

            $config = self::readConfiguration();
            $documents = array_values((array) ($config['documentacion'] ?? []));
            $id = trim((string) ($_POST['id'] ?? ''));
            $title = trim((string) ($_POST['titulo'] ?? ''));
            $type = trim((string) ($_POST['tipo'] ?? ''));
            $description = trim((string) ($_POST['descripcion'] ?? ''));
            $url = trim((string) ($_POST['url'] ?? ''));
            if ($title === '' || $type === '') throw new \RuntimeException('Captura el nombre y tipo del documento.');

            $index = null;
            foreach ($documents as $position => $document) {
                if ((string) ($document['id'] ?? '') === $id && $id !== '') {
                    $index = $position;
                    break;
                }
            }

            $file = $_FILES['archivo'] ?? null;
            $hasFile = is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if ($index === null && !$hasFile) throw new \RuntimeException('Selecciona el archivo del documento.');

            $storedUrl = $index === null ? '' : trim((string) ($documents[$index]['archivo_url'] ?? ''));
            $storedName = $index === null ? '' : trim((string) ($documents[$index]['archivo_nombre'] ?? ''));
            if ($hasFile) {
                if ((int) ($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new \RuntimeException('No fue posible recibir el archivo.');
                if ((int) ($file['size'] ?? 0) > 20 * 1024 * 1024) throw new \RuntimeException('El archivo no puede exceder 20 MB.');
                $mime = \Core\SecureUpload::getMimeType((string) ($file['tmp_name'] ?? ''));
                $allowedMimes = array_merge(\Core\SecureUpload::MIME_PDF, \Core\SecureUpload::MIME_DOC);
                if ($mime === null || !in_array($mime, $allowedMimes, true)) throw new \RuntimeException('Solo se permiten archivos PDF, DOC o DOCX.');

                $folder = sparta_uploads_join('induccion', 'documentos');
                \Core\SecureUpload::ensureDir($folder);
                $extension = \Core\SecureUpload::extensionFromMime($mime);
                $filename = 'induccion_' . date('Ymd_His') . '_' . \Core\SecureUpload::generateSafeFilename($extension);
                if (!move_uploaded_file((string) $file['tmp_name'], $folder . DIRECTORY_SEPARATOR . $filename)) {
                    throw new \RuntimeException('No fue posible guardar el archivo en el servidor.');
                }
                $storedUrl = '/uploads/induccion/documentos/' . $filename;
                $storedName = basename((string) $file['name']);
            }

            $document = [
                'id' => $id !== '' ? $id : 'doc-' . bin2hex(random_bytes(6)),
                'titulo' => $title,
                'tipo' => $type,
                'descripcion' => $description,
                'url' => $url,
                'archivo_url' => $storedUrl,
                'archivo_nombre' => $storedName,
                'activo' => true,
            ];
            if ($index === null) $documents[] = $document;
            else $documents[$index] = $document;
            $config['documentacion'] = $documents;
            self::writeConfiguration($config);
            self::respuestaJSON(['success' => true, 'message' => 'Documento guardado.', 'data' => $document, 'documentacion' => $documents]);
        } catch (\Throwable $exception) {
            http_response_code(422);
            self::respuestaJSON(['success' => false, 'message' => $exception->getMessage()]);
        }
    }

    private static function readConfiguration(): array
    {
        if (is_file(self::CONFIG_PATH)) {
            $config = json_decode((string) file_get_contents(self::CONFIG_PATH), true);
            if (is_array($config)) {
                return [
                    'porcentajes' => (array) ($config['porcentajes'] ?? []),
                    'directorio' => array_values((array) ($config['directorio'] ?? [])),
                    'documentacion' => array_values((array) ($config['documentacion'] ?? [])),
                ];
            }
        }
        return [];
    }

    /** Puestos institucionales disponibles para crear bancos especializados independientes. */
    private static function readAvailablePositions(): array
    {
        try {
            $positions = (new Database())->queryAll(
                'SELECT puesto.id, puesto.nombre, COALESCE(departamento.nombre, \'Sin área\') AS area
                 FROM puesto
                 LEFT JOIN departamento ON departamento.id = puesto.departamento_id
                 ORDER BY departamento.nombre, puesto.nombre'
            );
            if (!$positions) return [];

            $database = new DatabaseInduccion();
            $ownEvaluations = $database->queryAll(
                "SELECT mapping.id_puesto
                 FROM induccion_evaluacion_puesto mapping
                 INNER JOIN induccion_evaluacion evaluation ON evaluation.id = mapping.id_induccion_evaluacion
                 WHERE mapping.activo = 1 AND evaluation.activo = 1 AND evaluation.tipo = 'puesto' AND evaluation.codigo <> 'quiz_puesto'"
            );
            $ownByPosition = [];
            foreach ($ownEvaluations as $row) $ownByPosition[(int) $row['id_puesto']] = true;
            foreach ($positions as &$position) $position['tiene_evaluacion_propia'] = !empty($ownByPosition[(int) $position['id']]);
            unset($position);
            return $positions;
        } catch (\Throwable $exception) {
            return [];
        }
    }

    private static function writeConfiguration(array $configuration): void
    {
        $directory = dirname(self::CONFIG_PATH);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('No fue posible preparar el almacenamiento de configuración.');
        }
        $catalogs = [
            'porcentajes' => (array) ($configuration['porcentajes'] ?? []),
            'directorio' => array_values((array) ($configuration['directorio'] ?? [])),
            'documentacion' => array_values((array) ($configuration['documentacion'] ?? [])),
        ];
        $temporaryPath = self::CONFIG_PATH . '.tmp';
        if (file_put_contents($temporaryPath, json_encode($catalogs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false || !rename($temporaryPath, self::CONFIG_PATH)) {
            @unlink($temporaryPath);
            throw new \RuntimeException('No fue posible guardar la configuración.');
        }
    }

    private static function readQuestionsFromDatabase(?DatabaseInduccion $database = null): array
    {
        try {
            $database ??= new DatabaseInduccion();
            $positions = self::readAvailablePositions();
            $positionNames = [];
            foreach ($positions as $position) $positionNames[(int) ($position['id'] ?? 0)] = trim((string) (($position['area'] ?? '') . ' - ' . ($position['nombre'] ?? '')));
            $evaluations = $database->queryAll(
                'SELECT evaluation.id, evaluation.codigo, evaluation.nombre, evaluation.tipo,
                        (SELECT mapping.id_puesto FROM induccion_evaluacion_puesto mapping WHERE mapping.id_induccion_evaluacion = evaluation.id AND mapping.activo = 1 ORDER BY mapping.id DESC LIMIT 1) AS id_puesto
                 FROM induccion_evaluacion evaluation WHERE evaluation.activo = 1 ORDER BY evaluation.tipo, evaluation.nombre'
            );
            $sections = [];
            foreach ($evaluations as $evaluation) {
                $questionRows = $database->queryAll(
                    'SELECT id, texto FROM induccion_pregunta WHERE id_induccion_evaluacion = :evaluation AND activa = 1 ORDER BY orden, id',
                    ['evaluation' => (int) $evaluation['id']]
                );
                $questions = [];
                foreach ($questionRows as $row) {
                    $responses = $database->queryAll(
                        'SELECT texto, es_correcta FROM induccion_pregunta_respuesta WHERE id_induccion_pregunta = :question AND activa = 1 ORDER BY orden, id',
                        ['question' => (int) $row['id']]
                    );
                    $correct = 0;
                    $answers = [];
                    foreach ($responses as $index => $response) {
                        $answers[] = (string) $response['texto'];
                        if (!empty($response['es_correcta'])) $correct = $index;
                    }
                    $questions[] = ['id' => (int) $row['id'], 'pregunta' => (string) $row['texto'], 'respuestas' => $answers, 'correcta' => $correct, 'activo' => true];
                }
                $key = (string) $evaluation['codigo'];
                $limit = ($evaluation['tipo'] ?? '') === 'puesto' ? 10 : 5;
                $positionId = (int) ($evaluation['id_puesto'] ?? 0);
                $positionName = $positionNames[$positionId] ?? '';
                $sections[$key] = [
                    'id_evaluacion' => (int) $evaluation['id'],
                    'titulo' => (string) $evaluation['nombre'] . ($positionName !== '' ? ' - ' . $positionName : ''),
                    'tipo' => (string) ($evaluation['tipo'] ?? ''),
                    'id_puesto' => $positionId ?: null,
                    'puesto_nombre' => $positionName,
                    'cantidad_mostrar' => $limit,
                    'total_activas' => count($questions),
                    'reactivos' => $questions,
                ];
            }
            return ['source' => 'database', 'sections' => $sections];
        } catch (\Throwable $exception) {
            return ['source' => 'unavailable', 'sections' => []];
        }
    }

    /**
     * Para nuevas preguntas de puesto crea, una sola vez, una evaluación propia
     * ligada al puesto. La evaluación general quiz_puesto permanece como respaldo.
     */
    private static function resolveQuestionEvaluation(DatabaseInduccion $database, array $selectedEvaluation, array $question): int
    {
        $evaluationId = (int) ($selectedEvaluation['id'] ?? 0);
        if (($selectedEvaluation['tipo'] ?? '') !== 'puesto') return $evaluationId;

        $questionId = (int) ($question['id'] ?? 0);
        $positionId = (int) ($question['id_puesto'] ?? 0);
        if ($questionId > 0) return $evaluationId;
        if ($positionId <= 0) {
            throw new \RuntimeException('Selecciona el puesto al que pertenecerán estas preguntas especializadas.');
        }

        $positions = self::readAvailablePositions();
        $position = null;
        foreach ($positions as $candidate) {
            if ((int) ($candidate['id'] ?? 0) === $positionId) {
                $position = $candidate;
                break;
            }
        }
        if (!$position) throw new \RuntimeException('El puesto seleccionado no está disponible.');

        $existing = $database->queryOne(
            "SELECT evaluation.id
             FROM induccion_evaluacion_puesto mapping
             INNER JOIN induccion_evaluacion evaluation ON evaluation.id = mapping.id_induccion_evaluacion
             WHERE mapping.id_puesto = :position AND mapping.activo = 1 AND evaluation.id_induccion_curso = :course AND evaluation.tipo = 'puesto' AND evaluation.activo = 1 AND evaluation.codigo <> 'quiz_puesto'
             ORDER BY mapping.id DESC LIMIT 1",
            ['position' => $positionId, 'course' => (int) $selectedEvaluation['id_induccion_curso']]
        );
        if ($existing) return (int) $existing['id'];

        $code = 'quiz_puesto_' . $positionId;
        $name = 'Quiz por Puesto - ' . trim((string) ($position['nombre'] ?? $positionId));
        $database->execute(
            'INSERT INTO induccion_evaluacion (id_induccion_curso, codigo, nombre, tipo, calificacion_minima, activo) VALUES (:course, :code, :name, \'puesto\', :minimum, 1)',
            ['course' => (int) $selectedEvaluation['id_induccion_curso'], 'code' => $code, 'name' => $name, 'minimum' => (float) ($selectedEvaluation['calificacion_minima'] ?? 8)]
        );
        $created = $database->queryOne(
            'SELECT id FROM induccion_evaluacion WHERE id_induccion_curso = :course AND codigo = :code LIMIT 1',
            ['course' => (int) $selectedEvaluation['id_induccion_curso'], 'code' => $code]
        );
        $createdId = (int) ($created['id'] ?? 0);
        if ($createdId <= 0) throw new \RuntimeException('No fue posible preparar el banco propio del puesto.');
        $database->execute(
            'INSERT INTO induccion_evaluacion_puesto (id_induccion_evaluacion, id_puesto, activo) VALUES (:evaluation, :position, 1)',
            ['evaluation' => $createdId, 'position' => $positionId]
        );
        return $createdId;
    }

    private static function saveDatabaseQuestion(DatabaseInduccion $database, int $evaluationId, array $question): void
    {
        $text = trim((string) ($question['pregunta'] ?? ''));
        if ($text !== '') {
            if (!str_starts_with($text, '¿')) $text = '¿' . ltrim($text, '?¿ ');
            if (!str_ends_with($text, '?')) $text .= '?';
        }
        $plainText = trim(preg_replace('/^[?¿\s]+|[?\s]+$/u', '', $text) ?? $text);
        $normalized = mb_strtolower((string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $plainText));
        $isInterrogative = (bool) preg_match('/^(que|cual|cuales|como|cuando|donde|quien|quienes|cuanto|cuanta|cuantos|cuantas|por que|para que|a que|en que)\b/u', $normalized);
        $text = $isInterrogative ? '¿' . $plainText . '?' : $plainText;
        $answers = array_values(array_filter(array_map(static fn($answer) => trim((string) $answer), (array) ($question['respuestas'] ?? [])), static fn($answer) => $answer !== ''));
        $correct = (int) ($question['correcta'] ?? -1);
        if ($text === '' || count($answers) < 2 || count($answers) > 5 || !isset($answers[$correct])) {
            throw new \RuntimeException('Captura una pregunta, de dos a cinco respuestas y una respuesta correcta.');
        }

        $questionId = (int) ($question['id'] ?? 0);
        if ($questionId > 0) {
            $existing = $database->queryOne('SELECT id FROM induccion_pregunta WHERE id = :id AND id_induccion_evaluacion = :evaluation LIMIT 1', ['id' => $questionId, 'evaluation' => $evaluationId]);
            if (!$existing) throw new \RuntimeException('La pregunta ya no pertenece a la evaluación seleccionada.');
            $database->execute('UPDATE induccion_pregunta SET texto = :text, activa = 1 WHERE id = :id', ['text' => $text, 'id' => $questionId]);
        } else {
            $last = $database->queryOne('SELECT COALESCE(MAX(orden), 0) AS ultimo FROM induccion_pregunta WHERE id_induccion_evaluacion = :evaluation', ['evaluation' => $evaluationId]);
            $database->execute(
                'INSERT INTO induccion_pregunta (id_induccion_evaluacion, texto, orden, puntaje, activa) VALUES (:evaluation, :text, :order, 1, 1)',
                ['evaluation' => $evaluationId, 'text' => $text, 'order' => ((int) ($last['ultimo'] ?? 0)) + 1]
            );
            $created = $database->queryOne('SELECT id FROM induccion_pregunta WHERE id_induccion_evaluacion = :evaluation ORDER BY id DESC LIMIT 1', ['evaluation' => $evaluationId]);
            $questionId = (int) ($created['id'] ?? 0);
        }
        if ($questionId <= 0) throw new \RuntimeException('No fue posible guardar la pregunta.');

        $existingAnswers = $database->queryAll('SELECT id FROM induccion_pregunta_respuesta WHERE id_induccion_pregunta = :question ORDER BY orden, id', ['question' => $questionId]);
        $database->execute('UPDATE induccion_pregunta_respuesta SET orden = orden + 1000 WHERE id_induccion_pregunta = :question', ['question' => $questionId]);
        foreach ($answers as $index => $answer) {
            if (!empty($existingAnswers[$index]['id'])) {
                $database->execute(
                    'UPDATE induccion_pregunta_respuesta SET texto = :text, es_correcta = :correct, orden = :order, activa = 1 WHERE id = :id',
                    ['text' => $answer, 'correct' => $index === $correct ? 1 : 0, 'order' => $index + 1, 'id' => (int) $existingAnswers[$index]['id']]
                );
            } else {
                $database->execute(
                    'INSERT INTO induccion_pregunta_respuesta (id_induccion_pregunta, texto, es_correcta, orden, activa) VALUES (:question, :text, :correct, :order, 1)',
                    ['question' => $questionId, 'text' => $answer, 'correct' => $index === $correct ? 1 : 0, 'order' => $index + 1]
                );
            }
        }
        for ($index = count($answers); $index < count($existingAnswers); $index++) {
            $database->execute('UPDATE induccion_pregunta_respuesta SET activa = 0 WHERE id = :id', ['id' => (int) $existingAnswers[$index]['id']]);
        }
    }

    private static function supportsWelcomeVideoFlag(DatabaseInduccion $database): bool
    {
        static $available = null;
        if ($available !== null) return $available;
        try {
            $available = (bool) $database->queryOne("SHOW COLUMNS FROM induccion_video LIKE 'es_bienvenida'");
        } catch (\Throwable $exception) {
            $available = false;
        }
        return $available;
    }

    private static function readVideosFromDatabase(?DatabaseInduccion $database = null): array
    {
        try {
            $database ??= new DatabaseInduccion();
            $course = $database->queryOne('SELECT id FROM induccion_curso WHERE activo = 1 ORDER BY id LIMIT 1');
            if (!$course) return ['source' => 'database', 'videos' => []];
            // La identidad de bienvenida la determina el código fijo, aun cuando exista
            // la columna auxiliar es_bienvenida de los alcances posteriores.
            $welcomeField = "(codigo = 'bienvenida') AS es_bienvenida";
            $videos = $database->queryAll(
                'SELECT id, codigo, titulo, ruta_archivo, orden, duracion_segundos, activo, ' . $welcomeField . ' FROM induccion_video WHERE id_induccion_curso = :course ORDER BY orden, id',
                ['course' => (int) $course['id']]
            );
            return ['source' => 'database', 'videos' => $videos];
        } catch (\Throwable $exception) {
            return ['source' => 'unavailable', 'videos' => []];
        }
    }

    private static function saveDatabaseVideo(DatabaseInduccion $database, array $video): void
    {
        $course = $database->queryOne('SELECT id FROM induccion_curso WHERE activo = 1 ORDER BY id LIMIT 1');
        if (!$course) throw new \RuntimeException('No existe un curso activo para administrar sus videos.');
        $courseId = (int) $course['id'];
        $id = (int) ($video['id'] ?? 0);
        $code = strtolower(trim((string) ($video['codigo'] ?? '')));
        $title = trim((string) ($video['titulo'] ?? ''));
        $path = trim((string) ($video['ruta_archivo'] ?? ''));
        $order = max(1, (int) ($video['orden'] ?? 1));
        $duration = max(0, (int) ($video['duracion_segundos'] ?? 0));
        $hasWelcomeFlag = self::supportsWelcomeVideoFlag($database);
        // La bienvenida es un registro lógico único: conserva el mismo código.
        if (!empty($video['es_bienvenida']) && $code !== 'bienvenida') {
            throw new \RuntimeException('El video institucional debe conservar el código bienvenida.');
        }
        $isWelcome = $code === 'bienvenida';
        if (!preg_match('/^[a-z0-9_]{2,60}$/', $code) || $title === '' || $path === '') {
            throw new \RuntimeException('Captura código, título y ruta válida para el video.');
        }

        if ($id > 0) {
            $current = $database->queryOne('SELECT id, orden, codigo FROM induccion_video WHERE id = :id AND id_induccion_curso = :course LIMIT 1', ['id' => $id, 'course' => $courseId]);
            if (!$current) throw new \RuntimeException('El video solicitado no pertenece al curso activo.');
            if (($current['codigo'] ?? '') === 'bienvenida' && $code !== 'bienvenida') {
                throw new \RuntimeException('El video de bienvenida debe conservar su identificador. Modifica su archivo desde este mismo registro.');
            }
            $other = $database->queryOne('SELECT id FROM induccion_video WHERE id_induccion_curso = :course AND codigo = :code AND id <> :id LIMIT 1', ['course' => $courseId, 'code' => $code, 'id' => $id]);
            if ($other) throw new \RuntimeException('El código del video ya está en uso.');
            $oldOrder = (int) $current['orden'];
            $database->execute('UPDATE induccion_video SET orden = -id WHERE id = :id', ['id' => $id]);
            if ($order < $oldOrder) $database->execute('UPDATE induccion_video SET orden = orden + 1 WHERE id_induccion_curso = :course AND orden >= :new AND orden < :old', ['course' => $courseId, 'new' => $order, 'old' => $oldOrder]);
            if ($order > $oldOrder) $database->execute('UPDATE induccion_video SET orden = orden - 1 WHERE id_induccion_curso = :course AND orden > :old AND orden <= :new', ['course' => $courseId, 'old' => $oldOrder, 'new' => $order]);
            if ($hasWelcomeFlag) {
                $database->execute('UPDATE induccion_video SET codigo = :code, titulo = :title, ruta_archivo = :path, orden = :order, duracion_segundos = :duration, es_bienvenida = :welcome, activo = 1 WHERE id = :id', ['code' => $code, 'title' => $title, 'path' => $path, 'order' => $order, 'duration' => $duration ?: null, 'welcome' => $isWelcome ? 1 : 0, 'id' => $id]);
                return;
            }
            $database->execute('UPDATE induccion_video SET codigo = :code, titulo = :title, ruta_archivo = :path, orden = :order, duracion_segundos = :duration, activo = 1 WHERE id = :id', ['code' => $code, 'title' => $title, 'path' => $path, 'order' => $order, 'duration' => $duration ?: null, 'id' => $id]);
            return;
        }
        $existing = $database->queryOne('SELECT id FROM induccion_video WHERE id_induccion_curso = :course AND codigo = :code LIMIT 1', ['course' => $courseId, 'code' => $code]);
        if ($existing) {
            if ($isWelcome) throw new \RuntimeException('El video de bienvenida ya existe. Para reemplazarlo usa Modificar video en el registro con código bienvenida.');
            throw new \RuntimeException('El código del video ya está en uso.');
        }
        $database->execute('UPDATE induccion_video SET orden = orden + 1 WHERE id_induccion_curso = :course AND orden >= :order', ['course' => $courseId, 'order' => $order]);
        if ($hasWelcomeFlag) {
            $database->execute('INSERT INTO induccion_video (id_induccion_curso, codigo, titulo, ruta_archivo, orden, duracion_segundos, es_bienvenida, activo) VALUES (:course, :code, :title, :path, :order, :duration, :welcome, 1)', ['course' => $courseId, 'code' => $code, 'title' => $title, 'path' => $path, 'order' => $order, 'duration' => $duration ?: null, 'welcome' => $isWelcome ? 1 : 0]);
            return;
        }
        $database->execute('INSERT INTO induccion_video (id_induccion_curso, codigo, titulo, ruta_archivo, orden, duracion_segundos, activo) VALUES (:course, :code, :title, :path, :order, :duration, 1)', ['course' => $courseId, 'code' => $code, 'title' => $title, 'path' => $path, 'order' => $order, 'duration' => $duration ?: null]);
    }

    private static function disableDatabaseVideo(DatabaseInduccion $database, int $id): void
    {
        if ($id <= 0) throw new \RuntimeException('El video solicitado no es válido.');
        $video = $database->queryOne('SELECT codigo FROM induccion_video WHERE id = :id LIMIT 1', ['id' => $id]);
        if (($video['codigo'] ?? '') === 'bienvenida') throw new \RuntimeException('El video de bienvenida debe permanecer activo; reemplázalo desde Modificar video.');
        $database->execute('UPDATE induccion_video SET activo = 0 WHERE id = :id', ['id' => $id]);
    }

    /** Métricas agregadas, sin trasladar el listado completo al navegador. */
    private static function readDashboardSummary(): array
    {
        try {
            $row = (new DatabaseInduccion())->queryOne(
                'SELECT COUNT(*) AS total, SUM(CASE WHEN porcentaje_avance >= 100 THEN 1 ELSE 0 END) AS completed,
                        SUM(CASE WHEN porcentaje_avance > 0 AND porcentaje_avance < 100 THEN 1 ELSE 0 END) AS in_progress,
                        SUM(CASE WHEN porcentaje_avance <= 0 THEN 1 ELSE 0 END) AS not_started,
                        COALESCE(AVG(porcentaje_avance), 0) AS average_progress
                 FROM induccion_persona'
            ) ?? [];
            $certificates = (new DatabaseInduccion())->queryOne(
                'SELECT SUM(CASE WHEN tipo = \'corporativa\' AND estatus = \'D\' THEN 1 ELSE 0 END) AS corporate,
                        SUM(CASE WHEN tipo = \'puesto\' AND estatus = \'D\' THEN 1 ELSE 0 END) AS position
                 FROM induccion_constancia'
            ) ?? [];
            return ['total' => (int) ($row['total'] ?? 0), 'completed' => (int) ($row['completed'] ?? 0), 'in_progress' => (int) ($row['in_progress'] ?? 0), 'not_started' => (int) ($row['not_started'] ?? 0), 'average_progress' => (float) ($row['average_progress'] ?? 0), 'corporate_downloads' => (int) ($certificates['corporate'] ?? 0), 'position_downloads' => (int) ($certificates['position'] ?? 0)];
        } catch (\Throwable $exception) {
            return ['total' => 0, 'completed' => 0, 'in_progress' => 0, 'not_started' => 0, 'average_progress' => 0, 'corporate_downloads' => 0, 'position_downloads' => 0];
        }
    }

    /** Página filtrada del seguimiento. Solo los registros visibles salen de la base de datos. */
    private static function readDashboardPage(array $filters): array
    {
        try {
            $database = new DatabaseInduccion();
            $where = ['1 = 1'];
            $params = [];
            $status = in_array($filters['status'] ?? '', ['completed', 'progress', 'not_started'], true) ? $filters['status'] : '';
            if ($status === 'completed') $where[] = 'person.porcentaje_avance >= 100';
            if ($status === 'progress') $where[] = 'person.porcentaje_avance > 0 AND person.porcentaje_avance < 100';
            if ($status === 'not_started') $where[] = 'person.porcentaje_avance <= 0';
            foreach (['date_from' => '>=', 'date_to' => '<='] as $key => $operator) {
                $value = (string) ($filters[$key] ?? '');
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                    $where[] = 'DATE(person.fecha_inicio) ' . $operator . ' :' . $key;
                    $params[$key] = $value;
                }
            }
            $search = trim((string) ($filters['search'] ?? ''));
            if ($search !== '') {
                $terms = [
                    'CAST(person.id_persona AS CHAR) LIKE :search',
                    "CONCAT_WS(' ', source_person.nombres, source_person.segundo_nombre, source_person.apellidop, source_person.apellidom) LIKE :search",
                    'position.nombre LIKE :search',
                ];
                $params['search'] = '%' . $search . '%';
                $where[] = '(' . implode(' OR ', $terms) . ')';
            }
            $whereSql = implode(' AND ', $where);
            $from = ' FROM induccion_persona person
                      LEFT JOIN persona source_person ON source_person.id = person.id_persona
                      LEFT JOIN asigna_puesto assignment ON assignment.id_persona = person.id_persona AND assignment.activo = 1
                      LEFT JOIN puesto position ON position.id = assignment.id_puesto';
            $count = $database->queryOne('SELECT COUNT(DISTINCT person.id) AS total' . $from . ' WHERE ' . $whereSql, $params);
            $total = (int) ($count['total'] ?? 0);
            $perPage = (int) ($filters['per_page'] ?? 10);
            $pages = max(1, (int) ceil($total / $perPage));
            $page = min(max(1, (int) ($filters['page'] ?? 1)), $pages);
            $offset = ($page - 1) * $perPage;
            $sorts = [
                'employee' => "CONCAT_WS(' ', source_person.nombres, source_person.segundo_nombre, source_person.apellidop, source_person.apellidom)",
                'position' => 'position.nombre',
                'start' => 'person.fecha_inicio',
                'end' => 'person.fecha_termino',
                'status' => 'person.porcentaje_avance',
                'progress' => 'person.porcentaje_avance',
            ];
            $orderBy = $sorts[(string) ($filters['sort'] ?? 'start')] ?? $sorts['start'];
            $direction = strtolower((string) ($filters['direction'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
            $rows = $database->queryAll(
                "SELECT person.id_persona, person.porcentaje_avance, person.fecha_inicio, person.fecha_termino,
                        TRIM(CONCAT_WS(' ', source_person.nombres, source_person.segundo_nombre, source_person.apellidop, source_person.apellidom)) AS nombre,
                        COALESCE(NULLIF(position.nombre, ''), 'Sin puesto asignado') AS puesto,
                        EXISTS(SELECT 1 FROM induccion_constancia certificate WHERE certificate.id_induccion_persona = person.id AND certificate.tipo = 'corporativa' AND certificate.estatus = 'D') AS constancia_corporativa,
                        EXISTS(SELECT 1 FROM induccion_constancia certificate WHERE certificate.id_induccion_persona = person.id AND certificate.tipo = 'puesto' AND certificate.estatus = 'D') AS constancia_puesto" . $from . '
                 WHERE ' . $whereSql . '
                 ORDER BY ' . $orderBy . ' ' . $direction . ', person.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset,
                $params
            );
            $items = array_map(static function (array $row): array {
                $personId = (int) $row['id_persona'];
                $name = trim((string) ($row['nombre'] ?? ''));
                return ['id' => $personId, 'nombre' => $name !== '' ? $name : 'Sin nombre configurado', 'puesto' => (string) ($row['puesto'] ?? 'Sin puesto asignado'), 'inicio' => $row['fecha_inicio'] ?? null, 'termino' => $row['fecha_termino'] ?? null, 'avance' => (int) round((float) ($row['porcentaje_avance'] ?? 0)), 'constancia_corporativa' => !empty($row['constancia_corporativa']), 'constancia_puesto' => !empty($row['constancia_puesto'])];
            }, $rows);
            return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => $pages];
        } catch (\Throwable $exception) {
            return ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => 10, 'pages' => 1];
        }
    }

    /** Busca por nombre o puesto en la fuente institucional, sin exponer toda su información. */
    private static function searchInstitutionalPersonIds(string $search): array
    {
        try {
            $rows = (new Database())->queryAll(
                'SELECT DISTINCT person.id FROM persona person
                 LEFT JOIN asigna_puesto assignment ON assignment.id_persona = person.id AND assignment.activo = 1
                 LEFT JOIN puesto position ON position.id = assignment.id_puesto
                 WHERE CONCAT_WS(\' \', person.nombres, person.segundo_nombre, person.apellidop, person.apellidom) LIKE :search OR position.nombre LIKE :search
                 LIMIT 250',
                ['search' => '%' . $search . '%']
            );
            return array_map(static fn(array $row): int => (int) $row['id'], $rows);
        } catch (\Throwable $exception) {
            return [];
        }
    }

    /** Obtiene los datos institucionales únicamente de la página solicitada. */
    private static function dashboardIdentities(array $personIds): array
    {
        $personIds = array_values(array_unique(array_filter($personIds)));
        if (!$personIds) return [];
        try {
            $params = [];
            $placeholders = [];
            foreach ($personIds as $index => $personId) {
                $key = 'id_' . $index;
                $placeholders[] = ':' . $key;
                $params[$key] = $personId;
            }
            $rows = (new Database())->queryAll(
                'SELECT person.id, CONCAT_WS(\' \', person.nombres, person.segundo_nombre, person.apellidop, person.apellidom) AS nombre, position.nombre AS puesto
                 FROM persona person
                 LEFT JOIN asigna_puesto assignment ON assignment.id_persona = person.id AND assignment.activo = 1
                 LEFT JOIN puesto position ON position.id = assignment.id_puesto
                 WHERE person.id IN (' . implode(', ', $placeholders) . ')',
                $params
            );
            $result = [];
            foreach ($rows as $row) $result[(int) $row['id']] = ['nombre' => trim((string) ($row['nombre'] ?? '')), 'puesto' => trim((string) ($row['puesto'] ?? '')) ?: 'Sin puesto asignado'];
            return $result;
        } catch (\Throwable $exception) {
            return [];
        }
    }

    /** Exportación compatible con Excel del conjunto que cumplen los filtros activos. */
    private static function exportDashboardCsv(array $items): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="seguimiento-curso-induccion.csv"');
        echo "\xEF\xBB\xBF";
        $stream = fopen('php://output', 'wb');
        fputcsv($stream, ['Colaborador', 'Número de empleado', 'Puesto', 'Inicio', 'Término', 'Estado', 'Avance', 'Constancia corporativa', 'Constancia por puesto'], ';');
        foreach ($items as $item) {
            $progress = (int) ($item['avance'] ?? 0);
            fputcsv($stream, [(string) ($item['nombre'] ?? ''), (string) ($item['id'] ?? ''), (string) ($item['puesto'] ?? ''), (string) ($item['inicio'] ?? ''), (string) ($item['termino'] ?? ''), $progress >= 100 ? 'Completado' : ($progress <= 0 ? 'Sin iniciar' : 'En proceso'), $progress . '%', !empty($item['constancia_corporativa']) ? 'Sí' : 'No', !empty($item['constancia_puesto']) ? 'Sí' : 'No'], ';');
        }
        fclose($stream);
        exit;
    }
}
