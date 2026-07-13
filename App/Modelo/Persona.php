<?php
namespace App\Modelo;

// Clase base que representa a una persona en el sistema.
abstract class Persona {
    public $id_tipo_doc;
    public $nro_documento;
    public $nombre;
    public $apellido;
    public $email;
    public $activo;

    public function __construct($datos = []) {
        $this->id_tipo_doc = $datos['id_tipo_doc'] ?? null;
        $this->nro_documento = $datos['nro_documento'] ?? '';
        $this->nombre = $datos['nombre'] ?? '';
        $this->apellido = $datos['apellido'] ?? '';
        $this->email = $datos['email'] ?? '';
        $this->activo = $datos['activo'] ?? 1;
    }
}