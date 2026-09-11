<?php

namespace Models;

use Core\Model;
use Core\Database;

/**
 * Perfil extendido por persona: nombre, apellidos, teléfono, correo, dirección, foto.
 * Vinculado a persona por id_persona (1:1). BD __SPARTA_SECRET_REDACTED__.
 */
class Perfil extends Model
{
    private const CAMPO_NOTIFICAR_FIN_AUSENCIA = 'notificar_fin_ausencia';

    /**
     * Obtiene datos de persona por id (tabla persona, __SPARTA_SECRET_REDACTED__).
     */
    public static function getPersonaById($idPersona)
    {
        $idPersona = (int) $idPersona;
        if ($idPersona <= 0) {
            return null;
        }
        $query = "SELECT id, nombres, segundo_nombre, apellidop, apellidom, user_name
                  FROM persona WHERE id = :id LIMIT 1";
        try {
            $db = new Database();
            return $db->queryOne($query, ['id' => $idPersona]);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Obtiene el perfil por id_persona (tabla perfil, __SPARTA_SECRET_REDACTED__).
     */
    public static function getByPersonaId($idPersona)
    {
        $idPersona = (int) $idPersona;
        if ($idPersona <= 0) {
            return null;
        }
        try {
            $db = new Database();
            $tienePreferenciaAusencia = self::asegurarCampoNotificarFinAusencia($db);
            $campoPreferencia = $tienePreferenciaAusencia
                ? ', ' . self::CAMPO_NOTIFICAR_FIN_AUSENCIA
                : ', 0 AS ' . self::CAMPO_NOTIFICAR_FIN_AUSENCIA;
            $query = "SELECT id, id_persona, nombre, apellidopat, apellidomat, telefono, correo, direccion, username, foto{$campoPreferencia}, fecha_actualizacion
                  FROM perfil WHERE id_persona = :id_persona LIMIT 1";
            return $db->queryOne($query, ['id_persona' => $idPersona]);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Guarda o actualiza perfil. Si no existe fila para id_persona, inserta; si existe, actualiza.
     * $datos: nombre, apellidopat, apellidomat, telefono, correo, direccion, username, pass (opcional), foto (ruta opcional).
     */
    public static function guardar($idPersona, array $datos)
    {
        $idPersona = (int) $idPersona;
        if ($idPersona <= 0) {
            return self::resultado(false, 'Id de persona inválido.');
        }
        try {
            $db = new Database();
            $existe = self::getByPersonaId($idPersona);
            $keys = ['nombre', 'apellidopat', 'apellidomat', 'telefono', 'correo', 'direccion', 'username', 'foto'];
            if (self::asegurarCampoNotificarFinAusencia($db)) {
                $keys[] = self::CAMPO_NOTIFICAR_FIN_AUSENCIA;
            }
            $campos = ['id_persona' => $idPersona];
            foreach ($keys as $k) {
                if (array_key_exists($k, $datos)) {
                    $campos[$k] = $k === self::CAMPO_NOTIFICAR_FIN_AUSENCIA
                        ? (empty($datos[$k]) ? 0 : 1)
                        : $datos[$k];
                }
            }
            if (!empty($datos['pass'])) {
                $campos['pass'] = $datos['pass'];
            }
            if ($existe) {
                $updateKeys = array_filter(array_keys($campos), function ($k) { return $k !== 'id_persona'; });
                if (empty($updateKeys)) {
                    return self::resultado(true, 'Sin cambios.');
                }
                $sets = [];
                $params = ['id_persona' => $idPersona];
                foreach ($updateKeys as $k) {
                    $sets[] = "`$k` = :$k";
                    $params[$k] = $campos[$k];
                }
                $sql = "UPDATE perfil SET " . implode(', ', $sets) . " WHERE id_persona = :id_persona";
                $db->CRUD($sql, $params);
            } else {
                $cols = array_keys($campos);
                $placeholders = array_map(function ($c) { return ':' . $c; }, $cols);
                $sql = "INSERT INTO perfil (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $db->CRUD($sql, $campos);
            }
            return self::resultado(true, 'Perfil guardado.');
        } catch (\Exception $e) {
            return self::resultado(false, 'Error al guardar el perfil.', null, $e->getMessage());
        }
    }

    /**
     * Actualiza solo la ruta de la foto.
     */
    public static function actualizarFoto($idPersona, $rutaFoto)
    {
        $idPersona = (int) $idPersona;
        if ($idPersona <= 0) {
            return self::resultado(false, 'Id de persona inválido.');
        }
        try {
            $db = new Database();
            $existe = self::getByPersonaId($idPersona);
            if ($existe) {
                $db->CRUD("UPDATE perfil SET foto = :foto WHERE id_persona = :id_persona", [
                    'foto' => $rutaFoto,
                    'id_persona' => $idPersona,
                ]);
            } else {
                $db->CRUD("INSERT INTO perfil (id_persona, foto) VALUES (:id_persona, :foto)", [
                    'id_persona' => $idPersona,
                    'foto' => $rutaFoto,
                ]);
            }
            return self::resultado(true, 'Foto actualizada.');
        } catch (\Exception $e) {
            return self::resultado(false, 'Error al actualizar la foto.', null, $e->getMessage());
        }
    }

    /**
     * Elimina la foto de perfil: pone foto = null en BD para el id_persona.
     */
    public static function eliminarFoto($idPersona)
    {
        $idPersona = (int) $idPersona;
        if ($idPersona <= 0) {
            return self::resultado(false, 'Id de persona inválido.');
        }
        try {
            $db = new Database();
            $existe = self::getByPersonaId($idPersona);
            if ($existe) {
                $db->CRUD("UPDATE perfil SET foto = NULL WHERE id_persona = :id_persona", [
                    'id_persona' => $idPersona,
                ]);
            }
            return self::resultado(true, 'Foto eliminada.');
        } catch (\Exception $e) {
            return self::resultado(false, 'Error al eliminar la foto.', null, $e->getMessage());
        }
    }

    public static function notificacionesFinAusenciaActivas($idPersona): bool
    {
        $perfil = self::getByPersonaId($idPersona);
        return !empty($perfil[self::CAMPO_NOTIFICAR_FIN_AUSENCIA]);
    }

    public static function guardarPreferenciaNotificarFinAusencia($idPersona, bool $activo)
    {
        $idPersona = (int) $idPersona;
        if ($idPersona <= 0) {
            return self::resultado(false, 'Id de persona invalido.');
        }

        try {
            $db = new Database();
            if (!self::asegurarCampoNotificarFinAusencia($db)) {
                return self::resultado(false, 'No se pudo preparar la preferencia de avisos.');
            }

            $existe = $db->queryOne(
                'SELECT id FROM perfil WHERE id_persona = :id_persona LIMIT 1',
                ['id_persona' => $idPersona]
            );
            $valor = $activo ? 1 : 0;

            if ($existe) {
                $db->CRUD(
                    'UPDATE perfil SET ' . self::CAMPO_NOTIFICAR_FIN_AUSENCIA . ' = :activo WHERE id_persona = :id_persona',
                    ['activo' => $valor, 'id_persona' => $idPersona]
                );
            } else {
                $persona = self::getPersonaById($idPersona) ?: [];
                $nombre = trim((string) (($persona['nombres'] ?? '') . ' ' . ($persona['segundo_nombre'] ?? '')));
                $db->CRUD(
                    'INSERT INTO perfil (id_persona, nombre, apellidopat, apellidomat, telefono, correo, direccion, username, foto, ' . self::CAMPO_NOTIFICAR_FIN_AUSENCIA . ')
                     VALUES (:id_persona, :nombre, :apellidopat, :apellidomat, :telefono, :correo, :direccion, :username, :foto, :activo)',
                    [
                        'id_persona' => $idPersona,
                        'nombre' => $nombre,
                        'apellidopat' => (string) ($persona['apellidop'] ?? ''),
                        'apellidomat' => (string) ($persona['apellidom'] ?? ''),
                        'telefono' => '',
                        'correo' => '',
                        'direccion' => '',
                        'username' => (string) ($persona['user_name'] ?? ''),
                        'foto' => null,
                        'activo' => $valor,
                    ]
                );
            }

            return self::resultado(true, 'Preferencia guardada.', ['activo' => $valor]);
        } catch (\Throwable $e) {
            error_log('Perfil::guardarPreferenciaNotificarFinAusencia -> ' . $e->getMessage());
            return self::resultado(false, 'No se pudo guardar la preferencia.', null, $e->getMessage());
        }
    }

    private static function asegurarCampoNotificarFinAusencia(Database $db): bool
    {
        try {
            $columna = $db->queryOne("SHOW COLUMNS FROM perfil LIKE '" . self::CAMPO_NOTIFICAR_FIN_AUSENCIA . "'");
            if ($columna) {
                return true;
            }

            $db->CRUD(
                "ALTER TABLE perfil ADD COLUMN " . self::CAMPO_NOTIFICAR_FIN_AUSENCIA . " TINYINT(1) NOT NULL DEFAULT 0 AFTER foto"
            );
            return true;
        } catch (\Throwable $e) {
            error_log('Perfil::asegurarCampoNotificarFinAusencia -> ' . $e->getMessage());
            return false;
        }
    }
}
