<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;
use Exception;

class DaoHistorialEstado {
    // Guarda un registro cada vez que una orden de servicio cambia de estado.
    public static function registrarCambio($id_orden, $id_estado, $id_usuario) {
        if (empty($id_orden) || empty($id_estado) || empty($id_usuario)) {
            throw new Exception("Faltan parámetros obligatorios para registrar el historial de estado.", CodigoExcepcion::INFO);
        }

        try {
            $id_orden_seguro = Conexion::escapar($id_orden);
            $id_estado_seguro = Conexion::escapar($id_estado);
            $id_usuario_seguro = Conexion::escapar($id_usuario);

            $sql = "INSERT INTO historial_estados (id_orden, id_estado, id_usuario, fecha_hora)
                    VALUES ($id_orden_seguro, $id_estado_seguro, $id_usuario_seguro, NOW())";

            $resultado = Conexion::ejecutar($sql);
            Logger::registrar("Historial guardado: Orden $id_orden pasó al estado $id_estado por el usuario $id_usuario.", CodigoExcepcion::DEBUG);

            return $resultado;
        } catch (\Throwable $e) {
            throw new Exception("Error al guardar en historial_estados: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Obtiene todo el historial de cambios de estado de una orden específica.
    public static function obtenerPorOrden($id_orden) {
        if (empty($id_orden) || !is_numeric($id_orden)) {
            throw new Exception("ID de orden no válido para obtener el historial.", CodigoExcepcion::INFO);
        }

        try {
            $id_orden_seguro = Conexion::escapar($id_orden);
            $sql = "SELECT * FROM historial_estados WHERE id_orden = $id_orden_seguro ORDER BY fecha_hora DESC";
            $resultado = Conexion::ejecutar($sql);

            $historial = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $historial[] = $fila;
            }

            return $historial;
        } catch (\Throwable $e) {
            throw new Exception("Error al obtener el historial de estados: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }
}
