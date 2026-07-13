<?php
// 1. Ajustamos la ruta para que busque en la carpeta 'App'
require_once __DIR__ . '/../App/autoload.php';

spl_autoload_register('autoloadAppClasses');

use App\Dao\DaoPais;
use App\Dao\DaoProvincia;
use App\Dao\DaoCiudad;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

header('Content-Type: application/json; charset=utf-8');

try {
    // Leer datos del cuerpo de la petición (JSON)
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, true) ?? [];

    // Aceptamos peticiones JSON o GET/POST como respaldo
    $accion = $input['accion'] ?? $_GET['accion'] ?? $_POST['accion'] ?? '';

    switch ($accion) {
        case 'get_provincias':
            $id_pais = $input['id_pais'] ?? $_GET['id_pais'] ?? $_POST['id_pais'] ?? null;
            if (!$id_pais) {
                throw new Exception("Falta el parámetro id_pais", CodigoExcepcion::INFO);
            }
            $provincias = DaoProvincia::get_provincias(['pais' => $id_pais]);
            echo json_encode(['estado' => 'ok', 'datos' => $provincias]);
            break;

        case 'get_ciudades':
            $id_provincia = $input['id_provincia'] ?? $_GET['id_provincia'] ?? $_POST['id_provincia'] ?? null;
            if (!$id_provincia) {
                throw new Exception("Falta el parámetro id_provincia", CodigoExcepcion::INFO);
            }
            $ciudades = DaoCiudad::get_ciudades(['provincia' => $id_provincia]);
            echo json_encode(['estado' => 'ok', 'datos' => $ciudades]);
            break;

        default:
            throw new Exception("Acción no válida", CodigoExcepcion::INFO);
    }

} catch (Exception $e) {
    if ($e->getCode() !== CodigoExcepcion::INFO) {
        Logger::registrar($e->getMessage(), $e->getCode());
    }
    echo json_encode(['estado' => 'error', 'mensaje' => $e->getMessage()]);
}
