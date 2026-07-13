<?php
namespace App\Modelo;

// Entidad que representa una ciudad en el sistema.
class Ciudad {
    public $id;
    public $nombre;
    public $provincia;

    public function __construct($datos = []) {
        $this->id = $datos['id'] ?? null;
        $this->nombre = $datos['nombre'] ?? '';
        $this->provincia = $datos['provincia'] ?? null;
    }
}