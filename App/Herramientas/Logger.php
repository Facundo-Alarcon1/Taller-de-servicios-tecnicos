<?php
namespace App\Herramientas;

class Logger {
    public static function registrar($mensaje, $codigo) {
        if ($codigo !== CodigoExcepcion::ERROR && $codigo !== CodigoExcepcion::DEBUG) {
            return;
        }

        $etiqueta = ($codigo === CodigoExcepcion::ERROR) ? '[ERROR]' : '[DEBUG]';
        $fechaHora = date('Y-m-d H:i:s');
        $linea = "{$fechaHora} {$etiqueta} - Cod: {$codigo} - {$mensaje}" . PHP_EOL;

        file_put_contents(__DIR__ . '/../../SistemaSAT.log', $linea, FILE_APPEND);
    }
}
