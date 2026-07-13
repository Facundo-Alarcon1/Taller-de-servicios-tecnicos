<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use Exception;

class DaoNotificacion {
    
    // Inserta una nueva notificación para un usuario en la base de datos.
    public static function crear($id_usuario, $mensaje) {
        if (empty($id_usuario) || empty($mensaje)) {
            throw new Exception("Datos incompletos para crear notificación.", CodigoExcepcion::INFO);
        }

        try {
            $id_usr = Conexion::escapar($id_usuario);
            $msg = Conexion::escapar($mensaje);

            $sql = "INSERT INTO notificaciones (id_usuario, mensaje, leida, fecha) 
                    VALUES ($id_usr, '$msg', 0, NOW())";
            
            return Conexion::ejecutar($sql);
        } catch (\Throwable $e) {
            throw new Exception("Error al crear notificación: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Obtiene todas las notificaciones pendientes de lectura de un usuario.
    public static function obtenerNoLeidas($id_usuario) {
        if (empty($id_usuario)) {
            return [];
        }

        try {
            $id_usr = Conexion::escapar($id_usuario);
            $sql = "SELECT * FROM notificaciones 
                    WHERE id_usuario = $id_usr AND leida = 0 
                    ORDER BY fecha DESC";
            
            $res = Conexion::ejecutar($sql);
            $notificaciones = [];
            while ($fila = mysqli_fetch_assoc($res)) {
                $notificaciones[] = $fila;
            }
            return $notificaciones;
        } catch (\Throwable $e) {
            throw new Exception("Error al obtener notificaciones: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Cambia el estado de una notificación a "leída".
    public static function marcarComoLeida($id_notificacion, $id_usuario) {
        try {
            $id_not = Conexion::escapar($id_notificacion);
            $id_usr = Conexion::escapar($id_usuario);
            
            $sql = "UPDATE notificaciones SET leida = 1 
                    WHERE id_notificacion = $id_not AND id_usuario = $id_usr";
            
            return Conexion::ejecutar($sql);
        } catch (\Throwable $e) {
            throw new Exception("Error al marcar notificación como leída: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }
}
