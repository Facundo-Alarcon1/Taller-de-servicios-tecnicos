<?php
require_once __DIR__ . '/../App/autoload.php';

spl_autoload_register('autoloadAppClasses');

use App\Dao\DaoCliente;
use App\Modelo\Cliente;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

header('Content-Type: application/json; charset=utf-8');

try {
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, true) ?? [];

    $accion = $input['accion'] ?? $_POST['accion'] ?? '';

    if ($accion !== 'crear_cliente') {
        throw new Exception("Acción no válida", CodigoExcepcion::INFO);
    }

    $id_tipo_doc = $input['id_tipo_doc'] ?? $_POST['id_tipo_doc'] ?? null;
    $nro_documento = $input['nro_documento'] ?? $_POST['nro_documento'] ?? null;
    $nombre = trim($input['nombre'] ?? $_POST['nombre'] ?? '');
    $apellido = trim($input['apellido'] ?? $_POST['apellido'] ?? '');
    $email = trim($input['email'] ?? $_POST['email'] ?? '');
    $fecha_nacimiento = $input['fecha_nacimiento'] ?? $_POST['fecha_nacimiento'] ?? null;
    $telefono = trim($input['telefono'] ?? $_POST['telefono'] ?? '');
    $id_ciudad = $input['id_ciudad'] ?? $_POST['id_ciudad'] ?? null;
    $calle = trim($input['calle'] ?? $_POST['calle'] ?? '');
    $altura = trim($input['altura'] ?? $_POST['altura'] ?? '');

    if (!$id_tipo_doc || !$nro_documento || !$nombre || !$apellido || !$email || !$fecha_nacimiento || !$id_ciudad || !$calle || !$altura) {
        throw new Exception("Por favor complete todos los campos obligatorios.", CodigoExcepcion::INFO);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception("El formato del email no es válido.", CodigoExcepcion::INFO);
    }

    $nuevoCliente = new Cliente([
        'id_tipo_doc' => $id_tipo_doc,
        'nro_documento' => $nro_documento,
        'nombre' => $nombre,
        'apellido' => $apellido,
        'fecha_nacimiento' => $fecha_nacimiento,
        'telefono' => $telefono,
        'email' => $email,
        'id_ciudad' => $id_ciudad,
        'calle' => $calle,
        'altura' => $altura
    ]);

    $id_insertado = DaoCliente::crear($nuevoCliente);
    
    echo json_encode([
        'estado' => 'ok', 
        'id_cliente' => $id_insertado, 
        'nombre_completo' => $nombre . ' ' . $apellido . ' (DNI: ' . $nro_documento . ')'
    ]);

} catch (Exception $e) {
    if ($e->getCode() !== CodigoExcepcion::INFO) {
        Logger::registrar($e->getMessage(), $e->getCode());
    }
    echo json_encode(['estado' => 'error', 'mensaje' => $e->getMessage()]);
}
