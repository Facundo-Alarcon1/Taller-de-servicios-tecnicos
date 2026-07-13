<?php
namespace App\Modelo;

// Entidad que representa un modelo de dispositivo en el sistema.
class ModeloDispositivo {
    public $id_modelo;
    public $id_marca;
    public $nombre_modelo;

    public function __construct($datos = []) {
        $this->id_modelo = $datos['id_modelo'] ?? null;
        $this->id_marca = $datos['id_marca'] ?? null;
        $this->nombre_modelo = $datos['nombre_modelo'] ?? '';
    }
}
