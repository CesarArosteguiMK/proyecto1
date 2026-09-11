<?php
namespace Models\ReclutamientoData;

class RolRepositorio { public function __construct(private \Core\DatabaseReclutamiento $db) {} 
    /** Crea los catálogos mínimos sin alterar las configuraciones ya hechas. */
    public function inicializarCatalogo(): array
    {
        $permisos = [
            ['dashboard', 'Ver Tablero', 'Tablero', 'seccion'], ['vacancies', 'Ver Vacantes', 'Vacantes', 'seccion'], ['candidates', 'Ver Prospectos', 'Prospectos', 'seccion'], ['campaigns', 'Ver Campañas', 'Campañas', 'seccion'], ['messages', 'Ver Mensajes', 'Mensajes', 'seccion'], ['leader_review', 'Ver Revisión de CV', 'Revisión de CV', 'seccion'], ['assignments', 'Ver Asignaciones', 'Asignaciones', 'seccion'], ['metrics', 'Ver Métricas', 'Métricas', 'seccion'], ['roles', 'Ver Roles y permisos', 'Administración', 'seccion'], ['templates', 'Ver Plantillas', 'Plantillas', 'seccion'],
            ['vacantes_crear', 'Crear vacantes', 'Vacantes', 'accion'], ['vacantes_editar_pendiente', 'Editar vacantes pendientes', 'Vacantes', 'accion'], ['vacantes_asignar_autorizadores', 'Asignar autorizadores', 'Vacantes', 'accion'], ['vacantes_aprobar', 'Aprobar vacantes', 'Vacantes', 'accion'], ['vacantes_rechazar', 'Rechazar vacantes', 'Vacantes', 'accion'], ['vacantes_cancelar', 'Cancelar vacantes', 'Vacantes', 'accion'], ['vacantes_publicar', 'Publicar vacantes', 'Vacantes', 'accion'], ['vacantes_ver_sueldo', 'Ver sueldo', 'Vacantes', 'accion'], ['vacantes_editar_sueldo', 'Editar sueldo', 'Vacantes', 'accion'], ['vacantes_asignar_plantilla', 'Asignar plantilla a vacante', 'Vacantes', 'accion'],
            ['prospectos_registrar', 'Registrar prospectos', 'Prospectos', 'accion'], ['prospectos_editar', 'Editar prospectos', 'Prospectos', 'accion'], ['prospectos_asignar_lider', 'Asignar prospectos a líder', 'Prospectos', 'accion'], ['prospectos_descartar', 'Descartar prospectos', 'Prospectos', 'accion'], ['campanas_crear', 'Crear campañas', 'Campañas', 'accion'], ['campanas_publicar', 'Publicar campañas', 'Campañas', 'accion'], ['mensajes_enviar', 'Enviar mensajes', 'Mensajes', 'accion'], ['plantillas_gestionar', 'Gestionar plantillas', 'Plantillas', 'accion'], ['roles_gestionar', 'Gestionar roles y permisos', 'Administración', 'accion'],
        ];
        $roles = [
            ['administrador', 'Administrador', 'Control integral del módulo y configuración de roles.', array_column($permisos, 0)],
            ['coordinador', 'Coordinador RH', 'Operación integral de Reclutamiento en todas las áreas.', ['dashboard','vacancies','candidates','campaigns','messages','assignments','leader_review','metrics','templates','vacantes_crear','vacantes_editar_pendiente','vacantes_asignar_autorizadores','vacantes_ver_sueldo','vacantes_editar_sueldo','prospectos_registrar','prospectos_editar','prospectos_asignar_lider','prospectos_descartar','campanas_crear','campanas_publicar','mensajes_enviar','plantillas_gestionar']],
            ['coordinador_area', 'Coordinador de área', 'Mismas acciones de RH, limitadas al alcance organizacional asignado.', ['dashboard','vacancies','candidates','campaigns','messages','assignments','leader_review','metrics','templates','vacantes_crear','vacantes_editar_pendiente','vacantes_asignar_autorizadores','vacantes_ver_sueldo','prospectos_registrar','prospectos_editar','prospectos_asignar_lider','prospectos_descartar','campanas_crear','campanas_publicar','mensajes_enviar','plantillas_gestionar']],
            ['coordinador_cobranza', 'Coordinador de Cobranza', 'Mismas acciones de Coordinación RH, limitadas a vacantes de Cobranza.', ['dashboard','vacancies','candidates','campaigns','messages','assignments','leader_review','metrics','templates','vacantes_crear','vacantes_editar_pendiente','vacantes_asignar_autorizadores','vacantes_ver_sueldo','vacantes_editar_sueldo','prospectos_registrar','prospectos_editar','prospectos_asignar_lider','prospectos_descartar','campanas_crear','campanas_publicar','mensajes_enviar','plantillas_gestionar']],
            ['gestor', 'Directivo', 'Opera vacantes, prospectos y seguimiento; no administra campañas, mensajes ni roles.', ['dashboard','vacancies','candidates','assignments','metrics','vacantes_crear','vacantes_editar_pendiente','prospectos_registrar','prospectos_editar','prospectos_asignar_lider','prospectos_descartar']],
            ['lider', 'Líder solicitante', 'Consulta y revisa exclusivamente las postulaciones que se le asignan.', ['dashboard','candidates','leader_review']],
            ['analista', 'Analista', 'Registra y da seguimiento a prospectos y conversaciones.', ['dashboard','candidates','messages','prospectos_registrar','prospectos_editar','mensajes_enviar']],
            ['marketing', 'Marketing', 'Consulta vacantes, asigna plantillas y opera campañas.', ['dashboard','vacancies','campaigns','metrics','templates','vacantes_asignar_plantilla','campanas_crear','campanas_publicar']],
        ];

        return $this->db->transaction(function () use ($permisos, $roles): array {
            $permisosPorClave = [];
            foreach ($permisos as [$clave, $nombre, $seccion, $tipo]) {
                $existente = $this->db->one('SELECT id FROM reclutamiento_permiso WHERE clave = :clave LIMIT 1', ['clave' => $clave]);
                if ($existente) {
                    $id = (int) $existente['id'];
                    $this->db->execute('UPDATE reclutamiento_permiso SET nombre = :nombre, seccion = :seccion, tipo = :tipo, activo = 1 WHERE id = :id', ['nombre' => $nombre, 'seccion' => $seccion, 'tipo' => $tipo, 'id' => $id]);
                } else {
                    $id = $this->db->insert('INSERT INTO reclutamiento_permiso (clave, nombre, seccion, tipo, activo) VALUES (:clave, :nombre, :seccion, :tipo, 1)', ['clave' => $clave, 'nombre' => $nombre, 'seccion' => $seccion, 'tipo' => $tipo]);
                }
                $permisosPorClave[$clave] = $id;
            }

            foreach ($roles as [$clave, $nombre, $descripcion, $clavesPermiso]) {
                $existente = $this->db->one('SELECT id FROM reclutamiento_rol WHERE clave = :clave LIMIT 1', ['clave' => $clave]);
                $rolNuevo = !$existente;
                if ($existente) {
                    $rolId = (int) $existente['id'];
                    $this->db->execute('UPDATE reclutamiento_rol SET nombre = :nombre, descripcion = :descripcion, es_base = 1, activo = 1 WHERE id = :id', ['nombre' => $nombre, 'descripcion' => $descripcion, 'id' => $rolId]);
                } else {
                    $rolId = $this->db->insert('INSERT INTO reclutamiento_rol (clave, nombre, descripcion, es_base, activo) VALUES (:clave, :nombre, :descripcion, 1, 1)', ['clave' => $clave, 'nombre' => $nombre, 'descripcion' => $descripcion]);
                }
                if ($rolNuevo) {
                    foreach ($clavesPermiso as $clavePermiso) {
                        $permisoId = $permisosPorClave[$clavePermiso];
                        $this->db->execute('INSERT INTO reclutamiento_rol_permiso (rol_id, permiso_id) VALUES (:rol, :permiso)', ['rol' => $rolId, 'permiso' => $permisoId]);
                    }
                }
            }
            return ['roles' => count($roles), 'permisos' => count($permisos)];
        });
    }

    public function crearRol(string $clave, string $nombre, string $descripcion): int
    {
        if ($this->db->one('SELECT id FROM reclutamiento_rol WHERE clave = :clave LIMIT 1', ['clave' => $clave])) {
            throw new \RuntimeException('Ya existe un rol con esa clave.');
        }
        return $this->db->insert(
            'INSERT INTO reclutamiento_rol (clave, nombre, descripcion, es_base, activo) VALUES (:clave, :nombre, :descripcion, 0, 1)',
            ['clave' => $clave, 'nombre' => $nombre, 'descripcion' => $descripcion]
        );
    }

    public function crearPermiso(string $clave, string $nombre, string $seccion, string $tipo = 'accion'): int
    {
        if ($this->db->one('SELECT id FROM reclutamiento_permiso WHERE clave = :clave LIMIT 1', ['clave' => $clave])) {
            throw new \RuntimeException('Ya existe un permiso con esa clave.');
        }
        return $this->db->insert(
            'INSERT INTO reclutamiento_permiso (clave, nombre, seccion, tipo, activo) VALUES (:clave, :nombre, :seccion, :tipo, 1)',
            ['clave' => $clave, 'nombre' => $nombre, 'seccion' => $seccion, 'tipo' => $tipo]
        );
    }

    public function actualizarPermisosRol(int $rolId, array $permisoIds, bool $puedeModificarBase = false): void
    {
        $this->db->transaction(function () use ($rolId, $permisoIds, $puedeModificarBase): void {
            $rol = $this->db->one(
                'SELECT clave, es_base FROM reclutamiento_rol WHERE id = :id LIMIT 1',
                ['id' => $rolId]
            );
            if (!$rol) {
                throw new \RuntimeException('No se encontró el rol seleccionado.');
            }
            if ((int) $rol['es_base'] === 1 && !$puedeModificarBase) throw new \RuntimeException('Sólo Administrador puede modificar permisos de roles base.');
            $this->db->execute('DELETE FROM reclutamiento_rol_permiso WHERE rol_id = :rol', ['rol' => $rolId]);
            foreach (array_unique(array_map('intval', $permisoIds)) as $permisoId) {
                $this->db->execute('INSERT INTO reclutamiento_rol_permiso (rol_id, permiso_id) VALUES (:rol, :permiso)', ['rol' => $rolId, 'permiso' => $permisoId]);
            }
        });
    }

    public function asignarRol(int $personaId, int $rolId, int $asignador, array $alcance = []): int
    {
        if (!$this->db->one('SELECT id FROM reclutamiento_rol WHERE id = :rol AND activo = 1 LIMIT 1', ['rol' => $rolId])) {
            throw new \RuntimeException('El rol seleccionado no está disponible.');
        }
        $existente = $this->db->one(
            'SELECT id FROM reclutamiento_usuario_rol WHERE persona_id = :persona AND rol_id = :rol AND activo = 1 AND fecha_fin IS NULL LIMIT 1',
            ['persona' => $personaId, 'rol' => $rolId]
        );
        $usuarioRolId = $existente ? (int) $existente['id'] : $this->db->insert(
            'INSERT INTO reclutamiento_usuario_rol (persona_id, rol_id, asignado_por_persona_id) VALUES (:persona, :rol, :asignador)',
            ['persona' => $personaId, 'rol' => $rolId, 'asignador' => $asignador]
        );
        $tipo = (string) ($alcance['tipo'] ?? 'total');
        if (!in_array($tipo, ['total','direccion','area','departamento'], true)) throw new \RuntimeException('El alcance organizacional no es válido.');
        $ids = ['direccion' => (int) ($alcance['direccion_id'] ?? 0), 'area' => (int) ($alcance['area_id'] ?? 0), 'departamento' => (int) ($alcance['departamento_id'] ?? 0)];
        if ($tipo !== 'total' && $ids[$tipo] <= 0) throw new \RuntimeException('Selecciona el nivel organizacional del alcance.');
        if ($tipo === 'total') $this->db->execute('DELETE FROM reclutamiento_usuario_rol_alcance WHERE usuario_rol_id = :usuario_rol', ['usuario_rol' => $usuarioRolId]);
        else $this->db->execute("DELETE FROM reclutamiento_usuario_rol_alcance WHERE usuario_rol_id = :usuario_rol AND tipo_alcance = 'total'", ['usuario_rol' => $usuarioRolId]);
        $existeAlcance = $this->db->one('SELECT id FROM reclutamiento_usuario_rol_alcance WHERE usuario_rol_id = :usuario_rol AND tipo_alcance = :tipo AND COALESCE(direccion_organizacional_id,0) = :direccion AND COALESCE(area_organizacional_id,0) = :area AND COALESCE(departamento_id,0) = :departamento LIMIT 1', ['usuario_rol' => $usuarioRolId, 'tipo' => $tipo, 'direccion' => $tipo === 'direccion' ? $ids['direccion'] : 0, 'area' => $tipo === 'area' ? $ids['area'] : 0, 'departamento' => $tipo === 'departamento' ? $ids['departamento'] : 0]);
        if (!$existeAlcance) $this->db->insert('INSERT INTO reclutamiento_usuario_rol_alcance (usuario_rol_id, tipo_alcance, direccion_organizacional_id, area_organizacional_id, departamento_id, asignado_por_persona_id) VALUES (:usuario_rol, :tipo, :direccion, :area, :departamento, :asignador)', ['usuario_rol' => $usuarioRolId, 'tipo' => $tipo, 'direccion' => $tipo === 'direccion' ? $ids['direccion'] : null, 'area' => $tipo === 'area' ? $ids['area'] : null, 'departamento' => $tipo === 'departamento' ? $ids['departamento'] : null, 'asignador' => $asignador]);
        return $usuarioRolId;
    }
}
