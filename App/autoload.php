
<?php

function autoloadAppClasses(string $clase): void
{
   
    $rutaRelativa = str_replace('\\', '/', $clase) . '.php';


    $baseDir = realpath(__DIR__ . '/../');

    // Construye la ruta completa del archivo
    $archivo = $baseDir . '/' . $rutaRelativa;

    if (file_exists($archivo)) {
        require_once $archivo;
    } else {
        throw new Exception("No se pudo cargar la clase '$clase'. Archivo esperado: $archivo", INFO);
    }
}