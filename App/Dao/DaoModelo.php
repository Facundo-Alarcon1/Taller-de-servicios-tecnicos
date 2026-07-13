<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Modelo\ModeloDispositivo;
use Exception;

class DaoModelo {
    // Consulta modelos de dispositivos filtrando por ID, marca o nombre.
    public static function get_modelos($filtro = []) {
        try {
            $where = [];

            $id = $filtro['id_modelo'] ?? ($filtro['id'] ?? null);
            if (!empty($id)) {
                if (!is_numeric($id)) {
                    throw new Exception('El ID proporcionado no es valido para buscar un modelo.', CodigoExcepcion::INFO);
                }
                $where[] = 'id_modelo = ' . Conexion::escapar($id);
            }

            $id_marca = $filtro['id_marca'] ?? null;
            if (!empty($id_marca)) {
                if (!is_numeric($id_marca)) {
                    throw new Exception('El ID de marca proporcionado no es valido para buscar modelos.', CodigoExcepcion::INFO);
                }
                $where[] = 'id_marca = ' . Conexion::escapar($id_marca);
            }

            $nombre = $filtro['nombre_modelo'] ?? ($filtro['nombre'] ?? null);
            if (!empty($nombre)) {
                $nombre = Conexion::escapar($nombre);
                $where[] = "nombre_modelo LIKE '%$nombre%'";
            }

            $sql = 'SELECT * FROM modelos';
            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY nombre_modelo';

            $resultado = Conexion::ejecutar($sql);

            $modelos = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $modelos[] = new ModeloDispositivo($fila);
            }

            return $modelos;
        } catch (\Throwable $e) {
            if ($e instanceof Exception && $e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al obtener la lista de modelos: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Devuelve todos los modelos registrados en el sistema.
    public static function obtenerTodos() {
        return self::get_modelos();
    }

    // Busca un modelo específico utilizando su ID.
    public static function obtenerPorId($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('El ID proporcionado no es valido para buscar un modelo.', CodigoExcepcion::INFO);
        }

        try {
            $modelos = self::get_modelos(['id_modelo' => $id]);
            return $modelos[0] ?? null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar el modelo con ID {$id}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Busca un modelo por su nombre exacto dentro de una marca específica.
    public static function obtenerPorNombreExacto($id_marca, $nombre) {
        if (empty($id_marca) || !is_numeric($id_marca)) {
            throw new Exception('El ID de marca proporcionado no es valido para buscar modelos.', CodigoExcepcion::INFO);
        }
        if (empty(trim($nombre))) {
            throw new Exception('El nombre del modelo no puede estar vacio.', CodigoExcepcion::INFO);
        }

        try {
            $id_marca_seguro = Conexion::escapar($id_marca);
            $nombre_seguro = Conexion::escapar(trim($nombre));
            $sql = "SELECT * FROM modelos WHERE id_marca = $id_marca_seguro AND nombre_modelo = '$nombre_seguro' LIMIT 1";
            $resultado = Conexion::ejecutar($sql);

            if ($fila = mysqli_fetch_assoc($resultado)) {
                return new ModeloDispositivo($fila);
            }

            return null;
        } catch (\Throwable $e) {
            if ($e instanceof Exception && $e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al buscar el modelo por nombre: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Registra un nuevo modelo de dispositivo asociado a una marca.
    public static function crear(ModeloDispositivo $modelo) {
        if (empty($modelo->id_marca) || !is_numeric($modelo->id_marca)) {
            throw new Exception('Debe indicar una marca valida para crear el modelo.', CodigoExcepcion::INFO);
        }
        if (empty(trim($modelo->nombre_modelo))) {
            throw new Exception('El nombre del modelo no puede estar vacio.', CodigoExcepcion::INFO);
        }

        try {
            $existente = self::obtenerPorNombreExacto($modelo->id_marca, $modelo->nombre_modelo);
            if ($existente !== null) {
                return $existente;
            }

            $id_marca = Conexion::escapar($modelo->id_marca);
            $nombre = Conexion::escapar(trim($modelo->nombre_modelo));
            $sql = "INSERT INTO modelos (id_marca, nombre_modelo) VALUES ($id_marca, '$nombre')";
            Conexion::ejecutar($sql);

            return new ModeloDispositivo([
                'id_modelo' => mysqli_insert_id(Conexion::conectar()),
                'id_marca' => $modelo->id_marca,
                'nombre_modelo' => trim($modelo->nombre_modelo),
            ]);
        } catch (\Throwable $e) {
            if ($e instanceof Exception && $e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al crear el modelo: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Devuelve un modelo existente o lo crea si no se encuentra registrado.
    public static function obtenerOCrear($id_marca, $nombre) {
        return self::crear(new ModeloDispositivo([
            'id_marca' => $id_marca,
            'nombre_modelo' => $nombre,
        ]));
    }
}
