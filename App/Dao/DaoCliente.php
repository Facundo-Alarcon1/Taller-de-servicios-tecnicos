<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;
use App\Modelo\Cliente;
use Exception;

class DaoCliente {
    // Devuelve una lista de todos los clientes activos registrados.
    public static function obtenerTodos() {
        try {
            $sql = "SELECT * FROM clientes WHERE activo = 1";
            $resultado = Conexion::ejecutar($sql);

            $clientes = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $clientes[] = new Cliente($fila);
            }

            return $clientes;
        } catch (\Throwable $e) {
            throw new Exception('Error al obtener la lista de clientes: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Busca y devuelve un cliente específico según su ID.
    public static function obtenerPorId($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('El ID proporcionado no es valido para buscar un cliente.', CodigoExcepcion::INFO);
        }

        try {
            $id_seguro = Conexion::escapar($id);
            $sql = "SELECT * FROM clientes WHERE id_cliente = $id_seguro AND activo = 1";
            $resultado = Conexion::ejecutar($sql);

            if ($fila = mysqli_fetch_assoc($resultado)) {
                return new Cliente($fila);
            }

            return null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar el cliente con ID {$id}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Busca y devuelve un cliente según su número de documento.
    public static function obtenerPorNroDocumento($nro) {
        if (empty($nro)) {
            return null;
        }

        try {
            $nro_seguro = Conexion::escapar($nro);
            $sql = "SELECT * FROM clientes WHERE nro_documento = '$nro_seguro' AND activo = 1";
            $resultado = Conexion::ejecutar($sql);

            if ($fila = mysqli_fetch_assoc($resultado)) {
                return new Cliente($fila);
            }

            return null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar el cliente con documento {$nro}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Registra un nuevo cliente en la base de datos.
    public static function crear(Cliente $cliente) {
        if (empty($cliente->nro_documento) || empty($cliente->nombre) || empty($cliente->apellido) || empty($cliente->id_tipo_doc)) {
            throw new Exception('Faltan datos obligatorios para registrar al cliente (Documento, Nombre o Apellido).', CodigoExcepcion::INFO);
        }

        try {
            $id_tipo_doc = Conexion::escapar($cliente->id_tipo_doc);
            $nro_doc = Conexion::escapar($cliente->nro_documento);
            $nombre = Conexion::escapar($cliente->nombre);
            $apellido = Conexion::escapar($cliente->apellido);
            $fecha_nac = Conexion::escapar($cliente->fecha_nacimiento);
            $telefono = Conexion::escapar($cliente->telefono);
            $email = Conexion::escapar($cliente->email);
            $id_ciudad = Conexion::escapar($cliente->id_ciudad);
            $calle = Conexion::escapar($cliente->calle);
            $altura = Conexion::escapar($cliente->altura);

            $sql = "INSERT INTO clientes (id_tipo_doc, nro_documento, nombre, apellido, fecha_nacimiento, telefono, email, id_ciudad, calle, altura, activo)
                    VALUES ('$id_tipo_doc', '$nro_doc', '$nombre', '$apellido', '$fecha_nac', '$telefono', '$email', '$id_ciudad', '$calle', '$altura', 1)";

            $resultado = Conexion::ejecutar($sql);
            $idInsertado = mysqli_insert_id(Conexion::conectar());
            Logger::registrar("Se registro exitosamente el cliente DNI: {$cliente->nro_documento}", CodigoExcepcion::DEBUG);

            return $idInsertado;
        } catch (\Throwable $e) {
            throw new Exception('Error al registrar el nuevo cliente en la base de datos: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Modifica los datos personales o de contacto de un cliente existente.
    public static function actualizar(Cliente $cliente) {
        if (empty($cliente->id_cliente)) {
            throw new Exception('No se especifico que cliente actualizar.', CodigoExcepcion::INFO);
        }
        if (empty($cliente->nombre) || empty($cliente->apellido)) {
            throw new Exception('El nombre y apellido no pueden quedar vacios al actualizar.', CodigoExcepcion::INFO);
        }

        try {
            $id = Conexion::escapar($cliente->id_cliente);
            $nombre = Conexion::escapar($cliente->nombre);
            $apellido = Conexion::escapar($cliente->apellido);
            $telefono = Conexion::escapar($cliente->telefono);
            $email = Conexion::escapar($cliente->email);
            $calle = Conexion::escapar($cliente->calle);
            $altura = Conexion::escapar($cliente->altura);

            $sql = "UPDATE clientes
                    SET nombre = '$nombre',
                        apellido = '$apellido',
                        telefono = '$telefono',
                        email = '$email',
                        calle = '$calle',
                        altura = '$altura'
                    WHERE id_cliente = $id";

            $resultado = Conexion::ejecutar($sql);
            Logger::registrar("Se actualizaron los datos del cliente ID: {$cliente->id_cliente}", CodigoExcepcion::DEBUG);

            return $resultado;
        } catch (\Throwable $e) {
            throw new Exception('Error al actualizar los datos del cliente: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Realiza una baja lógica del cliente si no tiene órdenes asociadas.
    public static function eliminar($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('ID de cliente invalido para la eliminacion.', CodigoExcepcion::INFO);
        }

        try {
            // Verificar si tiene órdenes
            if (\App\Dao\DaoOrdenServicio::tieneOrdenes($id)) {
                throw new Exception('No se puede eliminar el cliente porque tiene órdenes de servicio asociadas (históricas o activas).', CodigoExcepcion::INFO);
            }

            $id_seguro = Conexion::escapar($id);
            $sql = "UPDATE clientes SET activo = 0, fecha_baja = NOW() WHERE id_cliente = $id_seguro";

            $resultado = Conexion::ejecutar($sql);
            Logger::registrar("Se dio de baja al cliente ID: {$id}", CodigoExcepcion::DEBUG);

            return $resultado;
        } catch (\Throwable $e) {
            if ($e->getCode() === CodigoExcepcion::INFO) {
                throw $e;
            }
            throw new Exception('Error al intentar dar de baja al cliente: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }
}
