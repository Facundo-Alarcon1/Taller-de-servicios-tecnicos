<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Modelo\Pais;
use Exception;

class DaoPais {
    // Consulta la lista de países disponibles aplicando filtros opcionales.
    public static function get_paises($filtro = []) {
        try {
            $where = [];

            if (!empty($filtro['id'])) {
                if (!is_numeric($filtro['id'])) {
                    throw new Exception('El ID proporcionado no es valido para buscar un pais.', CodigoExcepcion::INFO);
                }
                $where[] = 'id = ' . Conexion::escapar($filtro['id']);
            }

            if (!empty($filtro['nombre'])) {
                $nombre = Conexion::escapar($filtro['nombre']);
                $where[] = "nombre LIKE '%$nombre%'";
            }

            $sql = 'SELECT * FROM paises';
            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY nombre';

            $resultado = Conexion::ejecutar($sql);

            $paises = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $paises[] = new Pais($fila);
            }

            return $paises;
        } catch (\Throwable $e) {
            if ($e instanceof Exception && $e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al obtener la lista de paises: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Devuelve todos los países registrados en el sistema.
    public static function obtenerTodas() {
        return self::get_paises();
    }

    // Busca un país específico utilizando su ID.
    public static function obtenerPorId($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('El ID proporcionado no es valido para buscar un pais.', CodigoExcepcion::INFO);
        }

        try {
            $paises = self::get_paises(['id' => $id]);
            return $paises[0] ?? null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar el pais con ID {$id}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }
}
