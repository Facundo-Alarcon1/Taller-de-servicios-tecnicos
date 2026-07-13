<?php
namespace App\Modelo;

// Entidad que representa un tipo de documento en el sistema.
class TipoDocumento {
    public $id_tipo_doc;
    public $nombre_tipo;

    public function __construct($datos = []) {
        $this->id_tipo_doc = $datos['id_tipo_doc'] ?? null;
        $this->nombre_tipo = $datos['nombre_tipo'] ?? '';
    }
}