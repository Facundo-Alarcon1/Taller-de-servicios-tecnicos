<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Modelo\Rol;
use Exception;

class DaoRol {
    // Consulta la lista de roles aplicando filtros opcionales.
    public static function get_roles($filtro = []) {
        try {
            $where = [];

            $id = $filtro['id_rol'] ?? ($filtro['id'] ?? null);
            if (!empty($id)) {
                if (!is_numeric($id)) {
                    throw new Exception('El ID proporcionado no es valido para buscar un rol.', CodigoExcepcion::INFO);
                }
                $where[] = 'id_rol = ' . Conexion::escapar($id);
            }

            $nombre = $filtro['nombre_rol'] ?? ($filtro['nombre'] ?? null);
            if (!empty($nombre)) {
                $nombre = Conexion::escapar($nombre);
                $where[] = "nombre_rol LIKE '%$nombre%'";
            }

            $sql = 'SELECT * FROM roles';
            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY nombre_rol';

            $resultado = Conexion::ejecutar($sql);

            $roles = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $roles[] = new Rol($fila);
            }

            return $roles;
        } catch (\Throwable $e) {
            if ($e instanceof Exception && $e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al obtener la lista de roles: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Alias de get_roles para mantener compatibilidad con otras partes del sistema.
    public static function get_perfiles($filtro = []) {
        return self::get_roles($filtro);
    }

    // Devuelve todos los roles disponibles en el sistema.
    public static function obtenerTodos() {
        return self::get_roles();
    }

    // Busca un rol específico utilizando su ID.
    public static function obtenerPorId($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('El ID proporcionado no es valido para buscar un rol.', CodigoExcepcion::INFO);
        }

        try {
            $roles = self::get_roles(['id_rol' => $id]);
            return $roles[0] ?? null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar el rol con ID {$id}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }
}
