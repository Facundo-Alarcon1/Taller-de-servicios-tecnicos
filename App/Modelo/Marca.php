<?php
namespace App\Modelo;

// Entidad que representa una marca de dispositivo en el sistema.
class Marca {
    public $id_marca;
    public $nombre_marca;

    public function __construct($datos = []) {
        $this->id_marca = $datos['id_marca'] ?? null;
        $this->nombre_marca = $datos['nombre_marca'] ?? '';
    }
}