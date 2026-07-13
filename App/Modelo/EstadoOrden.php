<?php
namespace App\Modelo;

// Entidad que representa un estado de orden en el sistema.
class EstadoOrden {
    public $id_estado;
    public $nombre_estado;

    public function __construct($datos = []) {
        $this->id_estado = $datos['id_estado'] ?? null;
        $this->nombre_estado = $datos['nombre_estado'] ?? '';
    }
}