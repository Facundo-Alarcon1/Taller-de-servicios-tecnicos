<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Modelo\Marca;
use Exception;

class DaoMarca {
    // Consulta la lista de marcas aplicando filtros opcionales (ID o nombre).
    public static function get_marcas($filtro = []) {
        try {
            $where = [];

            $id = $filtro['id_marca'] ?? ($filtro['id'] ?? null);
            if (!empty($id)) {
                if (!is_numeric($id)) {
                    throw new Exception('El ID proporcionado no es valido para buscar una marca.', CodigoExcepcion::INFO);
                }
                $where[] = 'id_marca = ' . Conexion::escapar($id);
            }

            $nombre = $filtro['nombre_marca'] ?? ($filtro['nombre'] ?? null);
            if (!empty($nombre)) {
                $nombre = Conexion::escapar($nombre);
                $where[] = "nombre_marca LIKE '%$nombre%'";
            }

            $sql = 'SELECT * FROM marcas';
            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY nombre_marca';

            $resultado = Conexion::ejecutar($sql);

            $marcas = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $marcas[] = new Marca($fila);
            }

            return $marcas;
        } catch (\Throwable $e) {
            if ($e instanceof Exception && $e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al obtener la lista de marcas: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Devuelve todas las marcas registradas en el sistema.
    public static function obtenerTodos() {
        return self::get_marcas();
    }

    // Busca una marca específica utilizando su ID.
    public static function obtenerPorId($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('El ID proporcionado no es valido para buscar una marca.', CodigoExcepcion::INFO);
        }

        try {
            $marcas = self::get_marcas(['id_marca' => $id]);
            return $marcas[0] ?? null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar la marca con ID {$id}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Busca una marca por su nombre exacto para evitar duplicados.
    public static function obtenerPorNombreExacto($nombre) {
        if (empty(trim($nombre))) {
            throw new Exception('El nombre de la marca no puede estar vacio.', CodigoExcepcion::INFO);
        }

        try {
            $nombre_seguro = Conexion::escapar(trim($nombre));
            $sql = "SELECT * FROM marcas WHERE nombre_marca = '$nombre_seguro' LIMIT 1";
            $resultado = Conexion::ejecutar($sql);

            if ($fila = mysqli_fetch_assoc($resultado)) {
                return new Marca($fila);
            }

            return null;
        } catch (\Throwable $e) {
            if ($e instanceof Exception && $e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al buscar la marca por nombre: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Registra una nueva marca en el sistema si no existe previamente.
    public static function crear(Marca $marca) {
        if (empty(trim($marca->nombre_marca))) {
            throw new Exception('El nombre de la marca no puede estar vacio.', CodigoExcepcion::INFO);
        }

        try {
            $existente = self::obtenerPorNombreExacto($marca->nombre_marca);
            if ($existente !== null) {
                return $existente;
            }

            $nombre = Conexion::escapar(trim($marca->nombre_marca));
            $sql = "INSERT INTO marcas (nombre_marca) VALUES ('$nombre')";
            Conexion::ejecutar($sql);

            return new Marca([
                'id_marca' => mysqli_insert_id(Conexion::conectar()),
                'nombre_marca' => trim($marca->nombre_marca),
            ]);
        } catch (\Throwable $e) {
            if ($e instanceof Exception && $e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al crear la marca: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Devuelve una marca existente o la crea si no se encuentra en la base de datos.
    public static function obtenerOCrear($nombre) {
        return self::crear(new Marca(['nombre_marca' => $nombre]));
    }
}
