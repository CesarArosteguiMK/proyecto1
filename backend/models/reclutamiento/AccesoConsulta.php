<?php

namespace Models\ReclutamientoData;

use Core\DatabaseReclutamiento;

/** Consultas de roles y permisos exclusivos del módulo. */
final class AccesoConsulta
{
    public function __construct(private DatabaseReclutamiento $db)
    {
    }

    public function obtener(int $personaId): array
    {
        $roles = $this->db->all(
            "SELECT ur.id AS usuario_rol_id, r.id, r.clave, r.nombre, r.es_base
             FROM reclutamiento_usuario_rol ur
             INNER JOIN reclutamiento_rol r ON r.id = ur.rol_id
             WHERE ur.persona_id = :persona AND ur.activo = 1 AND r.activo = 1
               AND (ur.fecha_fin IS NULL OR ur.fecha_fin > NOW())",
            ['persona' => $personaId]
        );
        if (!$roles) return ['roles' => [], 'permisos' => [], 'alcances' => []];

        $ids = array_column($roles, 'id');
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $permisos = $this->db->all(
            "SELECT DISTINCT p.clave FROM reclutamiento_rol_permiso rp
             INNER JOIN reclutamiento_permiso p ON p.id = rp.permiso_id
             WHERE rp.rol_id IN ({$marks}) AND p.activo = 1",
            $ids
        );
        $usuarioRolIds = array_column($roles, 'usuario_rol_id');
        $marcasAlcance = implode(',', array_fill(0, count($usuarioRolIds), '?'));
        $alcances = $this->db->all("SELECT usuario_rol_id, tipo_alcance, direccion_organizacional_id, area_organizacional_id, departamento_id FROM reclutamiento_usuario_rol_alcance WHERE activo = 1 AND usuario_rol_id IN ({$marcasAlcance})", $usuarioRolIds);
        return ['roles' => $roles, 'permisos' => array_column($permisos, 'clave'), 'alcances' => $alcances];
    }

    public function simulacion(): array
    {
        $roles = $this->db->all('SELECT id, clave, nombre FROM reclutamiento_rol WHERE activo = 1 ORDER BY id');
        $permisos = $this->db->all('SELECT clave FROM reclutamiento_permiso WHERE activo = 1');
        return ['roles' => $roles, 'permisos' => array_column($permisos, 'clave')];
    }

    /** Permisos generales de un rol para la subsesión local de pruebas. */
    public function porRol(int $rolId): array
    {
        $rol = $this->db->one('SELECT id, clave, nombre, es_base FROM reclutamiento_rol WHERE id = :id AND activo = 1 LIMIT 1', ['id' => $rolId]);
        if (!$rol) return ['roles' => [], 'permisos' => [], 'alcances' => []];
        $permisos = $this->db->all(
            'SELECT p.clave FROM reclutamiento_rol_permiso rp INNER JOIN reclutamiento_permiso p ON p.id = rp.permiso_id WHERE rp.rol_id = :rol AND p.activo = 1',
            ['rol' => $rolId]
        );
        return ['roles' => [$rol], 'permisos' => array_column($permisos, 'clave'), 'alcances' => []];
    }

    /** Perfiles disponibles para probar permisos, sin requerir asignación a una persona. */
    public function rolesSimulables(): array
    {
        return $this->db->all('SELECT id AS rol_id, clave AS rol_clave, nombre AS rol_nombre FROM reclutamiento_rol WHERE activo = 1 ORDER BY nombre');
    }

    /** Sólo personas con un rol local vigente pueden participar en una subsesión. */
    public function usuariosSimulables(): array
    {
        return $this->db->all(
            "SELECT ur.id AS usuario_rol_id, ur.persona_id, r.id AS rol_id, r.clave AS rol_clave, r.nombre AS rol_nombre,
                    ur.nombre_simulado AS nombre, ur.catalogo_puesto_vacante_id,
                    cp.direccion_organizacional_nombre
             FROM reclutamiento_usuario_rol ur
             INNER JOIN reclutamiento_rol r ON r.id = ur.rol_id AND r.activo = 1
             INNER JOIN reclutamiento_catalogo_puesto_vacante cp ON cp.id = ur.catalogo_puesto_vacante_id AND cp.activo = 1
             WHERE ur.activo = 1 AND ur.nombre_simulado IS NOT NULL AND TRIM(ur.nombre_simulado) <> ''
               AND (ur.fecha_fin IS NULL OR ur.fecha_fin > NOW())
             ORDER BY ur.nombre_simulado"
        );
    }
}
