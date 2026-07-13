<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Modelo\TipoDocumento;
use Exception;

class DaoTipoDocumento {
    // Consulta los tipos de documentos (ej. DNI, Pasaporte) aplicando filtros.
    public static function get_tipos_documento($filtro = []) {
        try {
            $where = [];

            $id = $filtro['id_tipo_doc'] ?? ($filtro['id'] ?? null);
            if (!empty($id)) {
                if (!is_numeric($id)) {
                    throw new Exception('El ID proporcionado no es valido para buscar un tipo de documento.', CodigoExcepcion::INFO);
                }
                $where[] = 'id_tipo_doc = ' . Conexion::escapar($id);
            }

            $nombre = $filtro['nombre_tipo'] ?? ($filtro['nombre'] ?? null);
            if (!empty($nombre)) {
                $nombre = Conexion::escapar($nombre);
                $where[] = "nombre_tipo LIKE '%$nombre%'";
            }

            $sql = 'SELECT * FROM tipos_documento';
            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY nombre_tipo';

            $resultado = Conexion::ejecutar($sql);

            $tipos_documento = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $tipos_documento[] = new TipoDocumento($fila);
            }

            return $tipos_documento;
        } catch (\Throwable $e) {
            if ($e instanceof Exception && $e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al obtener la lista de tipos de documento: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Devuelve todos los tipos de documentos registrados en el sistema.
    public static function obtenerTodas() {
        return self::get_tipos_documento();
    }

    // Busca un tipo de documento específico utilizando su ID.
    public static function obtenerPorId($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('El ID proporcionado no es valido para buscar un tipo de documento.', CodigoExcepcion::INFO);
        }

        try {
            $tipos_documento = self::get_tipos_documento(['id_tipo_doc' => $id]);
            return $tipos_documento[0] ?? null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar el tipo de documento con ID {$id}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }
}
