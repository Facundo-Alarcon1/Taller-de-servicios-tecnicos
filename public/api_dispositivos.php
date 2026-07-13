<?php
require_once __DIR__ . '/../App/autoload.php';
spl_autoload_register('autoloadAppClasses');

use App\Dao\DaoDispositivo;
use App\Dao\DaoModelo;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

header('Content-Type: application/json; charset=utf-8');

try {
    $accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

    if ($accion === 'get_por_cliente') {
        $id_cliente = $_GET['id_cliente'] ?? $_POST['id_cliente'] ?? null;
        if (!$id_cliente) {
            throw new Exception("Falta el parámetro id_cliente", CodigoExcepcion::INFO);
        }
        
        $dispositivos = DaoDispositivo::obtenerPorCliente($id_cliente);
        
        // Formatear la salida para incluir nombres de modelo y marca si es necesario
        $datos = [];
        foreach ($dispositivos as $disp) {
            $modelo = DaoModelo::obtenerPorId($disp->id_modelo);
            $nombre_modelo = $modelo ? $modelo->nombre_modelo : 'Modelo Desconocido';
            
            $datos[] = [
                'id_dispositivo' => $disp->id_dispositivo,
                'nro_serie_imei' => $disp->nro_serie_imei,
                'nombre_modelo' => $nombre_modelo,
                // Agregamos una etiqueta amigable
                'etiqueta' => "{$nombre_modelo} (S/N: {$disp->nro_serie_imei})"
            ];
        }

        echo json_encode(['estado' => 'ok', 'datos' => $datos]);
    } else {
        throw new Exception("Acción no válida", CodigoExcepcion::INFO);
    }

} catch (Exception $e) {
    if ($e->getCode() !== CodigoExcepcion::INFO) {
        Logger::registrar($e->getMessage(), $e->getCode());
    }
    echo json_encode(['estado' => 'error', 'mensaje' => $e->getMessage()]);
}
