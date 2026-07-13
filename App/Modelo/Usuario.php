<?php
namespace App\Modelo;

// Entidad que representa un usuario en el sistema.
class Usuario extends Persona {
    public $id_usuario;
    public $username;
    public $password;
    public $id_rol;

    public function __construct($datos = []) {
        parent::__construct($datos);
        
        $this->id_usuario = $datos['id_usuario'] ?? null;
        $this->username = $datos['username'] ?? '';
        $this->password = $datos['password'] ?? '';
        $this->id_rol = $datos['id_rol'] ?? null;
    }
}