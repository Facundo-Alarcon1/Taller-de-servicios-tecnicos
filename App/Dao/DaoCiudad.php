<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Modelo\Ciudad;
use Exception;

class DaoCiudad {
    // Consulta la lista de ciudades aplicando filtros opcionales.
    public static function get_ciudades($filtro = []) {
        try {
            $where = [];

            if (!empty($filtro['id'])) {
                if (!is_numeric($filtro['id'])) {
                    throw new Exception('El ID proporcionado no es valido para buscar una ciudad.', CodigoExcepcion::INFO);
                }
                $where[] = 'id = ' . Conexion::escapar($filtro['id']);
            }

            if (!empty($filtro['nombre'])) {
                $nombre = Conexion::escapar($filtro['nombre']);
                $where[] = "nombre LIKE '%$nombre%'";
            }

            $id_provincia = $filtro['id_provincia'] ?? ($filtro['provincia'] ?? null);
            if (!empty($id_provincia)) {
                if (!is_numeric($id_provincia)) {
                    throw new Exception('El ID de provincia proporcionado no es valido para buscar ciudades.', CodigoExcepcion::INFO);
                }
                $where[] = 'provincia = ' . Conexion::escapar($id_provincia);
            }

            $sql = 'SELECT * FROM ciudades';
            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY nombre';

            $resultado = Conexion::ejecutar($sql);

            $ciudades = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $ciudades[] = new Ciudad($fila);
            }

            return $ciudades;
        } catch (\Throwable $e) {
            if ($e instanceof Exception && $e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al obtener la lista de ciudades: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Devuelve todas las ciudades registradas en el sistema.
    public static function obtenerTodas() {
        return self::get_ciudades();
    }

    // Busca una ciudad específica utilizando su ID.
    public static function obtenerPorId($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('El ID proporcionado no es valido para buscar una ciudad.', CodigoExcepcion::INFO);
        }

        try {
            $ciudades = self::get_ciudades(['id' => $id]);
            return $ciudades[0] ?? null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar la ciudad con ID {$id}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }
}
