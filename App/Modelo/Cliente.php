<?php
namespace App\Modelo;

// Entidad que representa un cliente en el sistema.
class Cliente extends Persona {
    public $id_cliente;
    public $fecha_nacimiento;
    public $telefono;
    public $id_ciudad;
    public $calle;
    public $altura;
    public $fecha_alta;
    public $fecha_baja;

    public function __construct($datos = []) {
        parent::__construct($datos); 
        
        $this->id_cliente = $datos['id_cliente'] ?? null;
        $this->fecha_nacimiento = $datos['fecha_nacimiento'] ?? null;
        $this->telefono = $datos['telefono'] ?? '';
        $this->id_ciudad = $datos['id_ciudad'] ?? null;
        $this->calle = $datos['calle'] ?? '';
        $this->altura = $datos['altura'] ?? null;
        $this->fecha_alta = $datos['fecha_alta'] ?? null;
        $this->fecha_baja = $datos['fecha_baja'] ?? null;
    }
}