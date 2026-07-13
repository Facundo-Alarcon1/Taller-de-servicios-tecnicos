<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Modelo\Provincia;
use Exception;

class DaoProvincia {
    // Consulta la lista de provincias aplicando filtros opcionales (por país, ID o nombre).
    public static function get_provincias($filtro = []) {
        try {
            $where = [];

            if (!empty($filtro['id'])) {
                if (!is_numeric($filtro['id'])) {
                    throw new Exception('El ID proporcionado no es valido para buscar una provincia.', CodigoExcepcion::INFO);
                }
                $where[] = 'id = ' . Conexion::escapar($filtro['id']);
            }

            if (!empty($filtro['nombre'])) {
                $nombre = Conexion::escapar($filtro['nombre']);
                $where[] = "nombre LIKE '%$nombre%'";
            }

            $id_pais = $filtro['id_pais'] ?? ($filtro['pais'] ?? null);
            if (!empty($id_pais)) {
                if (!is_numeric($id_pais)) {
                    throw new Exception('El ID de pais proporcionado no es valido para buscar provincias.', CodigoExcepcion::INFO);
                }
                $where[] = 'pais = ' . Conexion::escapar($id_pais);
            }

            $sql = 'SELECT * FROM provincias';
            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY nombre';

            $resultado = Conexion::ejecutar($sql);

            $provincias = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $provincias[] = new Provincia($fila);
            }

            return $provincias;
        } catch (\Throwable $e) {
            if ($e instanceof Exception && $e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al obtener la lista de provincias: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Devuelve todas las provincias registradas en el sistema.
    public static function obtenerTodas() {
        return self::get_provincias();
    }

    // Busca una provincia específica utilizando su ID.
    public static function obtenerPorId($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('El ID proporcionado no es valido para buscar una provincia.', CodigoExcepcion::INFO);
        }

        try {
            $provincias = self::get_provincias(['id' => $id]);
            return $provincias[0] ?? null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar la provincia con ID {$id}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }
}
