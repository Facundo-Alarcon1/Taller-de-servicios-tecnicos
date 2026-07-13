<?php
namespace App\Modelo;

// Entidad que representa un país en el sistema.
class Pais {
    public $id;
    public $nombre;

    public function __construct($datos = []) {
        $this->id = $datos['id'] ?? null;
        $this->nombre = $datos['nombre'] ?? '';
    }
}