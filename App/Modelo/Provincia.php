<?php
namespace App\Modelo;

// Entidad que representa una provincia en el sistema.
class Provincia {
    public $id;
    public $nombre;
    public $pais; 

    public function __construct($datos = []) {
        $this->id = $datos['id'] ?? null;
        $this->nombre = $datos['nombre'] ?? '';
        $this->pais = $datos['pais'] ?? null;
    }
}