<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;
use App\Modelo\Dispositivo;
use Exception;

class DaoDispositivo {
    // Obtiene una lista de todos los dispositivos registrados en la base de datos.
    public static function obtenerTodos() {
        try {
            $sql = "SELECT * FROM dispositivos";
            $resultado = Conexion::ejecutar($sql);

            $dispositivos = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $dispositivos[] = new Dispositivo($fila);
            }

            return $dispositivos;
        } catch (\Throwable $e) {
            throw new Exception('Error al obtener la lista de dispositivos: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Obtiene todos los dispositivos incluyendo datos cruzados del cliente (JOIN).
    public static function obtenerTodosConDatos() {
        try {
            $sql = "SELECT d.*, c.nombre as cliente_nombre, c.apellido as cliente_apellido, c.nro_documento 
                    FROM dispositivos d 
                    INNER JOIN clientes c ON d.id_cliente = c.id_cliente 
                    ORDER BY d.fecha_registro DESC";
            $resultado = Conexion::ejecutar($sql);

            $dispositivos = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $disp = new Dispositivo($fila);
                $disp->cliente_nombre_completo = $fila['cliente_nombre'] . ' ' . $fila['cliente_apellido'] . ' (' . $fila['nro_documento'] . ')';
                $dispositivos[] = $disp;
            }

            return $dispositivos;
        } catch (\Throwable $e) {
            throw new Exception('Error al obtener la lista de dispositivos con datos: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Busca y devuelve un dispositivo específico según su ID.
    public static function obtenerPorId($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('El ID de dispositivo no es valido.', CodigoExcepcion::INFO);
        }

        try {
            $id_seguro = Conexion::escapar($id);
            $sql = "SELECT * FROM dispositivos WHERE id_dispositivo = $id_seguro";
            $resultado = Conexion::ejecutar($sql);

            if ($fila = mysqli_fetch_assoc($resultado)) {
                return new Dispositivo($fila);
            }

            return null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar el dispositivo ID {$id}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Registra un nuevo dispositivo asociándolo a un cliente existente.
    public static function crear(Dispositivo $dispositivo) {
        if (empty($dispositivo->id_cliente) || empty($dispositivo->id_tipo) || empty($dispositivo->id_modelo)) {
            throw new Exception('Faltan datos obligatorios: un dispositivo debe tener dueno, tipo y modelo.', CodigoExcepcion::INFO);
        }
        if (empty($dispositivo->nro_serie_imei)) {
            throw new Exception('El numero de serie o IMEI es obligatorio para el registro.', CodigoExcepcion::INFO);
        }

        try {
            $id_cliente = Conexion::escapar($dispositivo->id_cliente);
            $id_tipo = Conexion::escapar($dispositivo->id_tipo);
            $id_modelo = Conexion::escapar($dispositivo->id_modelo);
            $nro_serie_imei = Conexion::escapar($dispositivo->nro_serie_imei);
            $estado_ingreso = Conexion::escapar($dispositivo->estado_ingreso);
            $tags = Conexion::escapar($dispositivo->tags);

            $sql = "INSERT INTO dispositivos (id_cliente, id_tipo, id_modelo, nro_serie_imei, estado_ingreso, tags)
                    VALUES ('$id_cliente', '$id_tipo', '$id_modelo', '$nro_serie_imei', '$estado_ingreso', '$tags')";

            $resultado = Conexion::ejecutar($sql);
            $id_insertado = mysqli_insert_id(Conexion::conectar());
            Logger::registrar("Nuevo dispositivo registrado. ID: $id_insertado | Cliente ID: $id_cliente | S/N-IMEI: $nro_serie_imei", CodigoExcepcion::DEBUG);

            return $id_insertado;
        } catch (\Throwable $e) {
            throw new Exception('Error critico al insertar dispositivo en la base de datos: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Actualiza las características o el estado de un dispositivo existente.
    public static function actualizar(Dispositivo $dispositivo) {
        if (empty($dispositivo->id_dispositivo)) {
            throw new Exception('No se especifico el dispositivo a actualizar.', CodigoExcepcion::INFO);
        }

        try {
            $id = Conexion::escapar($dispositivo->id_dispositivo);
            $id_tipo = Conexion::escapar($dispositivo->id_tipo);
            $id_modelo = Conexion::escapar($dispositivo->id_modelo);
            $nro_serie_imei = Conexion::escapar($dispositivo->nro_serie_imei);
            $estado_ingreso = Conexion::escapar($dispositivo->estado_ingreso);
            $tags = Conexion::escapar($dispositivo->tags);

            $sql = "UPDATE dispositivos
                    SET id_tipo = '$id_tipo',
                        id_modelo = '$id_modelo',
                        nro_serie_imei = '$nro_serie_imei',
                        estado_ingreso = '$estado_ingreso',
                        tags = '$tags'
                    WHERE id_dispositivo = $id";

            $resultado = Conexion::ejecutar($sql);
            Logger::registrar("Se actualizaron los datos del dispositivo ID: $id (S/N: $nro_serie_imei)", CodigoExcepcion::DEBUG);

            return $resultado;
        } catch (\Throwable $e) {
            throw new Exception('Error al actualizar dispositivo en la base de datos: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Obtiene el historial de todos los dispositivos que pertenecen a un cliente.
    public static function obtenerPorCliente($id_cliente) {
        if (empty($id_cliente) || !is_numeric($id_cliente)) {
            throw new Exception('ID de cliente no válido para buscar dispositivos.', CodigoExcepcion::INFO);
        }

        try {
            $id_seguro = Conexion::escapar($id_cliente);
            $sql = "SELECT * FROM dispositivos WHERE id_cliente = $id_seguro ORDER BY fecha_registro DESC";
            $resultado = Conexion::ejecutar($sql);

            $dispositivos = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $dispositivos[] = new Dispositivo($fila);
            }

            return $dispositivos;
        } catch (\Throwable $e) {
            throw new Exception("Error al obtener los dispositivos del cliente {$id_cliente}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }
}
