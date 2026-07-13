<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;

class Conexion {
    private static $conexion = null;

    // Establece y devuelve una conexión única (Singleton) a la base de datos MySQL.
    public static function conectar() {
        if (self::$conexion === null) {
            try {
                // Leer las variables de entorno desde el archivo .env
                $envFile = __DIR__ . '/../../.env';
                if (!file_exists($envFile)) {
                    throw new \Exception('Falta el archivo .env de configuracion.');
                }
                $env = parse_ini_file($envFile);

                self::$conexion = mysqli_connect($env['DB_HOST'], $env['DB_USER'], $env['DB_PASS'], $env['DB_NAME']);
                mysqli_set_charset(self::$conexion, 'utf8mb4');
            } catch (\mysqli_sql_exception $e) {
                throw new \Exception('Fallo en la conexion a la base de datos: ' . $e->getMessage(), CodigoExcepcion::ERROR);
            }
        }

        return self::$conexion;
    }

    // Ejecuta una consulta SQL genérica y devuelve su resultado.
    public static function ejecutar($sql) {
        try {
            $con = self::conectar();
            return mysqli_query($con, $sql);
        } catch (\mysqli_sql_exception $e) {
            throw new \Exception('Error en consulta SQL: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Escapa caracteres especiales en una cadena para prevenir inyecciones SQL.
    public static function escapar($cadena) {
        return mysqli_real_escape_string(self::conectar(), $cadena);
    }
}
