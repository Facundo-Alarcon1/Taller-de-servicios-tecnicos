<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Modelo\TipoDispositivo;
use Exception;

class DaoTipoDispositivo {
    // Consulta los tipos de dispositivos (ej. Celular, PC) aplicando filtros.
    public static function get_tipos_dispositivo($filtro = []) {
        try {
            $where = [];

            $id = $filtro['id_tipo'] ?? ($filtro['id'] ?? null);
            if (!empty($id)) {
                if (!is_numeric($id)) {
                    throw new Exception('El ID proporcionado no es valido para buscar un tipo de dispositivo.', CodigoExcepcion::INFO);
                }
                $where[] = 'id_tipo = ' . Conexion::escapar($id);
            }

            $nombre = $filtro['nombre_tipo'] ?? ($filtro['nombre'] ?? null);
            if (!empty($nombre)) {
                $nombre = Conexion::escapar($nombre);
                $where[] = "nombre_tipo LIKE '%$nombre%'";
            }

            $sql = 'SELECT * FROM tipos_dispositivo';
            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY nombre_tipo';

            $resultado = Conexion::ejecutar($sql);

            $tipos_dispositivo = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $tipos_dispositivo[] = new TipoDispositivo($fila);
            }

            return $tipos_dispositivo;
        } catch (\Throwable $e) {
            if ($e instanceof Exception && $e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al obtener la lista de tipos de dispositivo: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Devuelve todos los tipos de dispositivos registrados en el sistema.
    public static function obtenerTodos() {
        return self::get_tipos_dispositivo();
    }

    // Busca un tipo de dispositivo específico utilizando su ID.
    public static function obtenerPorId($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('El ID proporcionado no es valido para buscar un tipo de dispositivo.', CodigoExcepcion::INFO);
        }

        try {
            $tipos_dispositivo = self::get_tipos_dispositivo(['id_tipo' => $id]);
            return $tipos_dispositivo[0] ?? null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar el tipo de dispositivo con ID {$id}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }
}
