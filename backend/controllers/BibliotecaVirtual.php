<?php

namespace Controllers;

use Core\Controller;
use Core\BibliotecaDatabaseValidator;
use Core\LocalDevelopmentAccess;
use Core\SecureUpload;
use Models\BibliotecaVirtual as BibliotecaDAO;

class BibliotecaVirtual extends Controller
{
    /** Permiso exclusivo de Biblioteca virtual. */
    private const MODULO_BIBLIOTECA_VIRTUAL = 208;
    private static function usuario(): int { return (int)($_SESSION['usuario_id'] ?? $_SESSION['persona_id'] ?? $_SESSION['id_usuario'] ?? 0); }
    private static function modulos(): array { return array_map('intval', (array)($_SESSION['modulos'] ?? [])); }
    /** En localhost, el panel Desarrollo Local habilita el módulo completo para pruebas. */
    private static function accesoDesarrolloLocal(): bool { return LocalDevelopmentAccess::allows('biblioteca_virtual'); }
    private static function puede(int $permiso): bool { return self::accesoDesarrolloLocal() || self::usuario() === 1 || in_array($permiso, self::modulos(), true); }
    /**
     * Control temporal para configuración y carga documental.
     * Al formalizar permisos, sustituir por BibliotecaDAO::MODULO_ADMINISTRAR
     * o un permiso exclusivo; hoy se limita al mismo usuario técnico que valida la base.
     */
    private static function puedeAdministrarBiblioteca(): bool { return self::accesoConsulta() && BibliotecaDatabaseValidator::canUseForSession(); }
    private static function accesoConsulta(): bool { return self::accesoDesarrolloLocal() || in_array(self::MODULO_BIBLIOTECA_VIRTUAL, self::modulos(), true); }
    private static function jsonError(string $mensaje, int $status = 403): void { http_response_code($status); self::respuestaJSON(['success'=>false,'mensaje'=>$mensaje]); }

    public function index()
    {
        if (!self::accesoConsulta()) { http_response_code(403); self::set('titulo', 'Acceso restringido'); self::set('mensaje', 'No tienes permiso para consultar Biblioteca Virtual.'); self::render('error'); return; }
        self::set('titulo', 'Biblioteca Virtual');
        self::set('permisos', ['consulta'=>self::accesoConsulta(), 'administrar'=>self::puedeAdministrarBiblioteca(), 'aprobar'=>self::puede(BibliotecaDAO::MODULO_APROBAR), 'publicar'=>self::puede(BibliotecaDAO::MODULO_PUBLICAR), 'auditar'=>self::puede(BibliotecaDAO::MODULO_AUDITAR)]);
        self::set('bibliotecaCanValidateDatabase', BibliotecaDatabaseValidator::canUseForSession());
        self::render('biblioteca_virtual');
    }

    /** Diagnóstico exclusivo y de solo lectura contra la conexión principal configurada. */
    public function validarBase(): void
    {
        if (!self::accesoConsulta() || !BibliotecaDatabaseValidator::canUseForSession()) self::jsonError('No tienes permiso para ejecutar esta validación.');
        try {
            $resultado = BibliotecaDatabaseValidator::validate();
            BibliotecaDAO::registrarLogModulo('validar_estructura', 'Diagnóstico de conexión principal: ' . ($resultado['ok'] ? 'completo.' : 'con elementos faltantes.'), self::usuario());
            self::respuestaJSON(['success' => true, 'datos' => $resultado]);
        } catch (\Throwable $e) {
            http_response_code(500);
            self::respuestaJSON(['success' => false, 'mensaje' => 'No fue posible consultar la conexión principal.']);
        }
    }

    public function catalogos() { if (!self::accesoConsulta()) self::jsonError('No tienes permiso.'); try { self::respuestaJSON(BibliotecaDAO::catalogos()); } catch (\Throwable $e) { self::respuestaJSON(['success'=>false,'mensaje'=>'No se pudieron cargar catálogos.','error'=>$e->getMessage()]); } }
    public function sugerirCodigo() { if (!self::puedeAdministrarBiblioteca()) self::jsonError('No tienes permiso.'); try { self::respuestaJSON(BibliotecaDAO::sugerirCodigo((int)($_GET['id_area'] ?? 0), (int)($_GET['id_tipo_documento'] ?? 0))); } catch (\Throwable $e) { self::respuestaJSON(['success'=>false,'mensaje'=>'No se pudo generar el código.','error'=>$e->getMessage()]); } }
    public function tiposDocumento() { if (!self::puedeAdministrarBiblioteca()) self::jsonError('No tienes permiso para administrar tipos.'); try { self::respuestaJSON(BibliotecaDAO::tiposDocumento()); } catch (\Throwable $e) { self::respuestaJSON(['success'=>false,'mensaje'=>'No se pudieron cargar los tipos de documento.','error'=>$e->getMessage()]); } }
    public function guardarTipoDocumento() { if (!self::puedeAdministrarBiblioteca()) self::jsonError('No tienes permiso para administrar tipos.'); try { self::respuestaJSON(BibliotecaDAO::guardarTipoDocumento($_POST)); } catch (\Throwable $e) { self::respuestaJSON(['success'=>false,'mensaje'=>'No se pudo guardar el tipo de documento.','error'=>$e->getMessage()]); } }
    public function areasOrganizacionales() { if (!self::puedeAdministrarBiblioteca()) self::jsonError('No tienes permiso para consultar áreas.'); try { self::respuestaJSON(BibliotecaDAO::areasOrganizacionales()); } catch (\Throwable $e) { self::respuestaJSON(['success'=>false,'mensaje'=>'No se pudieron cargar las áreas organizacionales.','error'=>$e->getMessage()]); } }
    public function codigosDocumento() { if (!self::puedeAdministrarBiblioteca()) self::jsonError('No tienes permiso para administrar códigos documentales.'); try { self::respuestaJSON(BibliotecaDAO::codigosDocumento()); } catch (\Throwable $e) { self::respuestaJSON(['success'=>false,'mensaje'=>'No se pudieron cargar los códigos documentales.','error'=>$e->getMessage()]); } }
    public function guardarCodigoDocumento() { if (!self::puedeAdministrarBiblioteca()) self::jsonError('No tienes permiso para administrar códigos documentales.'); try { self::respuestaJSON(BibliotecaDAO::guardarCodigoDocumento($_POST)); } catch (\Throwable $e) { self::respuestaJSON(['success'=>false,'mensaje'=>'No se pudo guardar el código documental.','error'=>$e->getMessage()]); } }
    public function listar() { if (!self::accesoConsulta()) self::jsonError('No tienes permiso.'); try { self::respuestaJSON(BibliotecaDAO::listar($_GET)); } catch (\Throwable $e) { self::respuestaJSON(['success'=>false,'mensaje'=>'No se pudo consultar la biblioteca.','error'=>$e->getMessage()]); } }
    public function detalle() { if (!self::accesoConsulta()) self::jsonError('No tienes permiso.'); $resultado = BibliotecaDAO::detalle((int)($_GET['id']??0), self::puede(BibliotecaDAO::MODULO_AUDITAR)); if (!empty($resultado['success'])) BibliotecaDAO::registrarVisita((int)$resultado['datos']['documento']['id'], (int)($resultado['datos']['documento']['id_version_vigente'] ?? 0) ?: null, self::usuario()); self::respuestaJSON($resultado); }
    public function guardar() { if (!self::puedeAdministrarBiblioteca()) self::jsonError('No tienes permiso para administrar documentos.'); try { self::respuestaJSON(BibliotecaDAO::guardar($_POST, self::usuario())); } catch (\Throwable $e) { self::respuestaJSON(['success'=>false,'mensaje'=>'No se pudo guardar el documento.','error'=>$e->getMessage()]); } }

    public function cargarVersion()
    {
        if (!self::puedeAdministrarBiblioteca()) self::jsonError('No tienes permiso para cargar versiones.');
        $file = $_FILES['archivo'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { self::respuestaJSON(['success'=>false,'mensaje'=>'Selecciona un archivo válido.']); return; }
        $mimesPermitidos = array_merge(SecureUpload::MIME_PDF, SecureUpload::MIME_EXCEL);
        $mime = SecureUpload::getMimeType((string)$file['tmp_name']);
        if ((int)$file['size'] > 25 * 1024 * 1024 || !$mime || !in_array($mime, $mimesPermitidos, true)) { self::respuestaJSON(['success'=>false,'mensaje'=>'Sólo se permiten PDF, XLS o XLSX de hasta 25 MB.']); return; }
        require_once RAIZ . '/core/UploadsPaths.php';
        $dir = sparta_project_root() . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'biblioteca_virtual';
        SecureUpload::ensureDir($dir); $filename = SecureUpload::generateSafeFilename(SecureUpload::extensionFromMime($mime)); $path = $dir . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $path)) { self::respuestaJSON(['success'=>false,'mensaje'=>'No se pudo guardar el archivo.']); return; }
        try { self::respuestaJSON(BibliotecaDAO::registrarVersion((int)($_POST['id_documento']??0), ['nombre'=>basename((string)$file['name']), 'ruta'=>$filename, 'mime'=>$mime, 'tamano'=>(int)$file['size'], 'hash'=>hash_file('sha256',$path)], trim((string)($_POST['motivo_reemplazo']??'')), self::usuario())); }
        catch (\Throwable $e) { @unlink($path); self::respuestaJSON(['success'=>false,'mensaje'=>'No se pudo registrar la versión.','error'=>$e->getMessage()]); }
    }

    public function cambiarEstado()
    {
        if (!self::accesoConsulta()) self::jsonError('No tienes permiso para esta acción.');
        $accion=(string)($_POST['accion']??''); $puede = in_array($accion, ['enviar_revision','preparar_reemplazo'], true) ? self::puedeAdministrarBiblioteca() : self::puede(in_array($accion,['aprobar','devolver'],true) ? BibliotecaDAO::MODULO_APROBAR : BibliotecaDAO::MODULO_PUBLICAR);
        if (!$puede) self::jsonError('No tienes permiso para esta acción.');
        try { self::respuestaJSON(BibliotecaDAO::cambiarEstado((int)($_POST['id']??0),$accion,self::usuario())); } catch (\Throwable $e) { self::respuestaJSON(['success'=>false,'mensaje'=>'No se pudo actualizar el estado.','error'=>$e->getMessage()]); }
    }

    public function descargar()
    {
        if (!self::accesoConsulta()) { http_response_code(403); exit('Acceso denegado.'); }
        $res=BibliotecaDAO::detalle((int)($_GET['id']??0), false); $doc=$res['datos']['documento']??[];
        $fueraDeVigencia = (!empty($doc['fecha_vigencia_desde']) && $doc['fecha_vigencia_desde'] > date('Y-m-d'))
            || (!empty($doc['fecha_vigencia_hasta']) && $doc['fecha_vigencia_hasta'] < date('Y-m-d'));
        if (!$res['success'] || ($doc['estado']??'') !== 'publicado' || (!self::puedeAdministrarBiblioteca() && $fueraDeVigencia)) { http_response_code(404); exit('Documento no disponible.'); }
        $versionId=(int)($doc['id_version_vigente']??0); $version=[]; foreach (($res['datos']['versiones']??[]) as $v) if ((int)$v['id']===$versionId) { $version=$v; break; }
        $ruta=RAIZ . '/storage/biblioteca_virtual/' . basename((string)($version['ruta_archivo']??''));
        if (!is_file($ruta)) { http_response_code(404); exit('Archivo no encontrado.'); }
        BibliotecaDAO::registrarVisita((int)$doc['id'], $versionId, self::usuario());
        BibliotecaDAO::bitacora(new \Core\DatabaseBiblioteca(), (int)$doc['id'], $versionId, 'descargar', 'Descarga protegida.', self::usuario());
        $mimesPermitidos = array_merge(SecureUpload::MIME_PDF, SecureUpload::MIME_EXCEL);
        $mime = (string)($version['mime_type'] ?? '');
        if (!in_array($mime, $mimesPermitidos, true)) $mime = 'application/octet-stream';
        $disposicion = $mime === 'application/pdf' ? 'inline' : 'attachment';
        header('Content-Type: ' . $mime); header('Content-Length: '.filesize($ruta)); header('Content-Disposition: ' . $disposicion . '; filename="'.rawurlencode((string)$version['nombre_original']).'"'); readfile($ruta); exit;
    }
}
