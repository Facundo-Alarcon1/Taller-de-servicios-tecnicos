<?php
require_once __DIR__ . '/../App/autoload.php';

spl_autoload_register('autoloadAppClasses');

use App\Dao\DaoUsuario;
use App\Dao\DaoCliente;
use App\Herramientas\CodigoExcepcion;

header('Content-Type: application/json; charset=utf-8');

try {
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, true) ?? [];

    $accion = $input['accion'] ?? '';

    if ($accion !== 'verificar_unico') {
        throw new Exception("Acción no válida", CodigoExcepcion::INFO);
    }

    $campo = $input['campo'] ?? '';
    $valor = $input['valor'] ?? '';
    $id_excluir = $input['id_excluir'] ?? null;

    if (empty($campo) || empty($valor)) {
        throw new Exception("Parámetros insuficientes", CodigoExcepcion::INFO);
    }

    $existe = false;
    $mensaje = "";

    if ($campo === 'nro_documento') {
        // Verificar en clientes
        $clienteExistente = DaoCliente::obtenerPorNroDocumento($valor);
        if ($clienteExistente && ($id_excluir === null || $clienteExistente->id_cliente != $id_excluir)) {
            $existe = true;
            $mensaje = "Ya existe un cliente registrado con ese DNI/Documento.";
        }
    } elseif ($campo === 'username') {
        // Verificar en usuarios
        $usuarioExistente = DaoUsuario::obtenerPorUsername($valor);
        if ($usuarioExistente && ($id_excluir === null || $usuarioExistente->id_usuario != $id_excluir)) {
            $existe = true;
            $mensaje = "El nombre de usuario ya se encuentra en uso.";
        }
    } elseif ($campo === 'nro_documento_usuario') {
        // Verificar DNI pero en la tabla usuarios (si existiera un cruce)
        $usuarioExistente = DaoUsuario::obtenerPorNroDocumento($valor);
        if ($usuarioExistente && ($id_excluir === null || $usuarioExistente->id_usuario != $id_excluir)) {
            $existe = true;
            $mensaje = "Ya existe un personal/usuario registrado con ese DNI.";
        }
    }

    echo json_encode([
        'estado' => 'ok', 
        'existe' => $existe,
        'mensaje' => $mensaje
    ]);

} catch (Exception $e) {
    echo json_encode(['estado' => 'error', 'mensaje' => $e->getMessage()]);
}
