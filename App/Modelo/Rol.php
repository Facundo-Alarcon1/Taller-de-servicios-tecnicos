<?php
namespace App\Modelo;

// Entidad que representa un rol de usuario en el sistema.
class Rol {
    public $id_rol;
    public $nombre_rol;

    public function __construct($datos = []) {
        $this->id_rol = $datos['id_rol'] ?? null;
        $this->nombre_rol = $datos['nombre_rol'] ?? '';
    }
}