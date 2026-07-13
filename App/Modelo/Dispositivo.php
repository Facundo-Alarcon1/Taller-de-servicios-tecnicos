<?php
namespace App\Modelo;

// Entidad que representa un dispositivo en el sistema.
class Dispositivo {
    public $id_dispositivo;
    public $id_cliente;
    public $id_tipo;
    public $id_modelo;
    public $nro_serie_imei;
    public $estado_ingreso;
    public $tags;
    public $fecha_registro;
    public $ultima_modificacion;

    public function __construct($datos = []) {
        $this->id_dispositivo = $datos['id_dispositivo'] ?? null;
        $this->id_cliente = $datos['id_cliente'] ?? null;
        $this->id_tipo = $datos['id_tipo'] ?? null;
        $this->id_modelo = $datos['id_modelo'] ?? null;
        $this->nro_serie_imei = $datos['nro_serie_imei'] ?? null;
        $this->estado_ingreso = $datos['estado_ingreso'] ?? '';
        $this->tags = $datos['tags'] ?? null;
        $this->fecha_registro = $datos['fecha_registro'] ?? null;
        $this->ultima_modificacion = $datos['ultima_modificacion'] ?? null;
    }
}