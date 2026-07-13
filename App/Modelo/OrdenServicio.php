<?php
namespace App\Modelo;

// Entidad que representa una orden de servicio en el sistema.
class OrdenServicio {
    public $id_orden;
    public $id_cliente;
    public $id_dispositivo;
    public $id_tecnico;
    public $id_estado;
    public $accesorios;
    public $falla_reportada;
    public $diagnostico;
    public $presupuesto;
    public $reparacion_realizada;
    public $fecha_ingreso;
    public $fecha_finalizacion;

    public function __construct($datos = []) {
        $this->id_orden = $datos['id_orden'] ?? null;
        $this->id_cliente = $datos['id_cliente'] ?? null;
        $this->id_dispositivo = $datos['id_dispositivo'] ?? null;
        $this->id_tecnico = $datos['id_tecnico'] ?? null;
        $this->id_estado = $datos['id_estado'] ?? null;
        $this->accesorios = $datos['accesorios'] ?? null;
        $this->falla_reportada = $datos['falla_reportada'] ?? '';
        $this->diagnostico = $datos['diagnostico'] ?? null;
        $this->presupuesto = $datos['presupuesto'] ?? null;
        $this->reparacion_realizada = $datos['reparacion_realizada'] ?? null;
        $this->fecha_ingreso = $datos['fecha_ingreso'] ?? null;
        $this->fecha_finalizacion = $datos['fecha_finalizacion'] ?? null;
    }
}