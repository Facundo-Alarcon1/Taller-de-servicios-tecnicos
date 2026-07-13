<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Modelo\EstadoOrden;
use Exception;

class DaoEstadoOrden {
    // Obtiene la lista de estados de orden aplicando filtros opcionales.
    public static function get_estados_orden($filtro = []) {
        try {
            $where = [];

            $id = $filtro['id_estado'] ?? ($filtro['id'] ?? null);
            if (!empty($id)) {
                if (!is_numeric($id)) {
                    throw new Exception('El ID proporcionado no es valido para buscar un estado de orden.', CodigoExcepcion::INFO);
                }
                $where[] = 'id_estado = ' . Conexion::escapar($id);
            }

            $nombre = $filtro['nombre_estado'] ?? ($filtro['nombre'] ?? null);
            if (!empty($nombre)) {
                $nombre = Conexion::escapar($nombre);
                $where[] = "nombre_estado LIKE '%$nombre%'";
            }

            $sql = 'SELECT * FROM estados_orden';
            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY id_estado';

            $resultado = Conexion::ejecutar($sql);

            $estados_orden = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $estados_orden[] = new EstadoOrden($fila);
            }

            return $estados_orden;
        } catch (\Throwable $e) {
            if ($e instanceof Exception && $e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al obtener la lista de estados de orden: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Devuelve todos los estados de orden disponibles en el sistema.
    public static function obtenerTodos() {
        return self::get_estados_orden();
    }

    // Busca y retorna un estado de orden específico por su ID.
    public static function obtenerPorId($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('El ID proporcionado no es valido para buscar un estado de orden.', CodigoExcepcion::INFO);
        }

        try {
            $estados_orden = self::get_estados_orden(['id_estado' => $id]);
            return $estados_orden[0] ?? null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar el estado de orden con ID {$id}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }
}
