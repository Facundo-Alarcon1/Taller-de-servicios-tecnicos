<?php
namespace App\Modelo;

// Entidad que representa un tipo de dispositivo en el sistema.
class TipoDispositivo {
    public $id_tipo;
    public $nombre_tipo;

    public function __construct($datos = []) {
        $this->id_tipo = $datos['id_tipo'] ?? null;
        $this->nombre_tipo = $datos['nombre_tipo'] ?? '';
    }
}
