<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;
use App\Modelo\OrdenServicio;
use Exception;

class DaoOrdenServicio {
    // Obtiene un listado completo de todas las órdenes de servicio.
    public static function obtenerTodas() {
        try {
            $sql = "SELECT * FROM ordenes_servicio";
            $resultado = Conexion::ejecutar($sql);

            $ordenes = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $ordenes[] = new OrdenServicio($fila);
            }

            return $ordenes;
        } catch (\Throwable $e) {
            throw new Exception('Error al obtener el listado de ordenes de servicio: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Busca y devuelve una orden de servicio específica según su ID.
    public static function obtenerPorId($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('El ID de orden proporcionado no es valido.', CodigoExcepcion::INFO);
        }

        try {
            $id_seguro = Conexion::escapar($id);
            $sql = "SELECT * FROM ordenes_servicio WHERE id_orden = $id_seguro";
            $resultado = Conexion::ejecutar($sql);

            if ($fila = mysqli_fetch_assoc($resultado)) {
                return new OrdenServicio($fila);
            }

            return null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar la orden de servicio ID {$id}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Registra una nueva orden de servicio vinculando a un cliente y su dispositivo.
    public static function crear(OrdenServicio $orden) {
        if (empty($orden->id_cliente) || empty($orden->id_dispositivo)) {
            throw new Exception('Faltan datos de vinculacion: la orden debe tener un cliente y un dispositivo asociados.', CodigoExcepcion::INFO);
        }
        if (empty($orden->falla_reportada)) {
            throw new Exception('Debe ingresar la falla reportada para abrir la orden.', CodigoExcepcion::INFO);
        }

        try {
            $id_cliente = Conexion::escapar($orden->id_cliente);
            $id_dispositivo = Conexion::escapar($orden->id_dispositivo);
            $id_tecnico = empty($orden->id_tecnico) ? 'NULL' : "'" . Conexion::escapar($orden->id_tecnico) . "'";
            $id_estado = Conexion::escapar($orden->id_estado);
            $falla_reportada = Conexion::escapar($orden->falla_reportada);
            $accesorios = Conexion::escapar($orden->accesorios);

            $sql = "INSERT INTO ordenes_servicio (id_cliente, id_dispositivo, id_tecnico, id_estado, falla_reportada, accesorios)
                    VALUES ('$id_cliente', '$id_dispositivo', $id_tecnico, '$id_estado', '$falla_reportada', '$accesorios')";

            $resultado = Conexion::ejecutar($sql);
            Logger::registrar("Se genero una nueva orden de servicio para el dispositivo ID: $id_dispositivo", CodigoExcepcion::DEBUG);

            return $resultado;
        } catch (\Throwable $e) {
            throw new Exception('Error critico al crear la orden de servicio: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Actualiza el estado, diagnóstico o presupuesto de una orden existente.
    public static function actualizar(OrdenServicio $orden) {
        if (empty($orden->id_orden)) {
            throw new Exception('No se especifico la orden a actualizar.', CodigoExcepcion::INFO);
        }
        if (empty($orden->id_estado)) {
            throw new Exception('El estado de la orden es obligatorio para la actualizacion.', CodigoExcepcion::INFO);
        }

        try {
            $id = Conexion::escapar($orden->id_orden);
            $id_tecnico = empty($orden->id_tecnico) ? 'NULL' : "'" . Conexion::escapar($orden->id_tecnico) . "'";
            $id_estado = Conexion::escapar($orden->id_estado);
            $diagnostico = Conexion::escapar($orden->diagnostico);
            $presupuesto_val = trim($orden->presupuesto ?? '');
            $presupuesto = ($presupuesto_val === '') ? 'NULL' : "'" . Conexion::escapar($presupuesto_val) . "'";
            $reparacion = Conexion::escapar($orden->reparacion_realizada);
            $fecha_fin = empty($orden->fecha_finalizacion) ? 'NULL' : "'" . Conexion::escapar($orden->fecha_finalizacion) . "'";

            $sql = "UPDATE ordenes_servicio
                    SET id_tecnico = $id_tecnico,
                        id_estado = '$id_estado',
                        diagnostico = '$diagnostico',
                        presupuesto = $presupuesto,
                        reparacion_realizada = '$reparacion',
                        fecha_finalizacion = $fecha_fin
                    WHERE id_orden = $id";

            $resultado = Conexion::ejecutar($sql);
            Logger::registrar("Actualizacion de orden ID: $id. Nuevo estado ID: $id_estado.", CodigoExcepcion::DEBUG);

            return $resultado;
        } catch (\Throwable $e) {
            throw new Exception('Error al actualizar la orden de servicio en la base de datos: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Busca todas las órdenes que aún no han sido asignadas a un técnico.
    public static function obtenerSinAsignar() {
        try {
            $sql = "SELECT * FROM ordenes_servicio WHERE id_tecnico IS NULL AND id_estado != 5 ORDER BY fecha_ingreso ASC";
            $resultado = Conexion::ejecutar($sql);

            $ordenes = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $ordenes[] = new OrdenServicio($fila);
            }
            return $ordenes;
        } catch (\Throwable $e) {
            throw new Exception('Error al obtener ordenes sin asignar: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Obtiene las órdenes activas que están asignadas a un técnico específico.
    public static function obtenerPorTecnico($id_tecnico) {
        if (empty($id_tecnico) || !is_numeric($id_tecnico)) {
            throw new Exception('ID de técnico no válido.', CodigoExcepcion::INFO);
        }

        try {
            $id_seguro = Conexion::escapar($id_tecnico);
            // Traemos las que no estén retiradas/finalizadas
            // Para el dashboard es mejor solo las activas:
            $sql = "SELECT * FROM ordenes_servicio WHERE id_tecnico = $id_seguro AND id_estado NOT IN (4, 5) ORDER BY fecha_ingreso ASC";
            $resultado = Conexion::ejecutar($sql);

            $ordenes = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $ordenes[] = new OrdenServicio($fila);
            }
            return $ordenes;
        } catch (\Throwable $e) {
            throw new Exception('Error al obtener ordenes por tecnico: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Devuelve todas las órdenes que ya tienen un técnico asignado y están activas.
    public static function obtenerTodasAsignadas() {
        try {
            $sql = "SELECT * FROM ordenes_servicio WHERE id_tecnico IS NOT NULL AND id_estado NOT IN (4, 5) ORDER BY fecha_ingreso ASC";
            $resultado = Conexion::ejecutar($sql);

            $ordenes = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $ordenes[] = new OrdenServicio($fila);
            }
            return $ordenes;
        } catch (\Throwable $e) {
            throw new Exception("Error al obtener todas las ordenes asignadas: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Verifica si un cliente tiene alguna orden de servicio asociada.
    public static function tieneOrdenes($id_cliente) {
        if (empty($id_cliente) || !is_numeric($id_cliente)) {
            return false;
        }

        try {
            $id_seguro = Conexion::escapar($id_cliente);
            $sql = "SELECT 1 FROM ordenes_servicio WHERE id_cliente = $id_seguro LIMIT 1";
            $resultado = Conexion::ejecutar($sql);

            return mysqli_num_rows($resultado) > 0;
        } catch (\Throwable $e) {
            throw new Exception("Error al verificar órdenes del cliente: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Busca equipos que llevan más de 90 días en el taller sin ser retirados.
    public static function obtenerAbandonadas() {
        try {
            // Se asume estado 5 = Retirado/Entregado
            // DATEDIFF(NOW(), fecha_ingreso) > 90
            $sql = "SELECT * FROM ordenes_servicio WHERE DATEDIFF(NOW(), fecha_ingreso) > 90 AND id_estado != 5 ORDER BY fecha_ingreso ASC";
            $resultado = Conexion::ejecutar($sql);

            $ordenes = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $ordenes[] = new OrdenServicio($fila);
            }
            return $ordenes;
        } catch (\Throwable $e) {
            throw new Exception("Error al obtener las órdenes abandonadas: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Obtiene órdenes de servicio filtradas por múltiples estados a la vez.
    public static function obtenerPorEstados(array $estados) {
        if (empty($estados)) return [];
        
        try {
            // Convertir el array a una lista de enteros seguros
            $estados_seguros = array_map(function($est) {
                return intval($est);
            }, $estados);
            
            $lista_in = implode(',', $estados_seguros);
            $sql = "SELECT * FROM ordenes_servicio WHERE id_estado IN ($lista_in) ORDER BY fecha_ingreso DESC";
            $resultado = Conexion::ejecutar($sql);

            $ordenes = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $ordenes[] = new OrdenServicio($fila);
            }
            return $ordenes;
        } catch (\Throwable $e) {
            throw new Exception("Error al obtener las órdenes por estado: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }
}
