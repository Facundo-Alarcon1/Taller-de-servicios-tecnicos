<?php
namespace App\Dao;

use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;
use App\Modelo\Usuario;
use Exception;

class DaoUsuario {
    // Obtiene una lista de todos los usuarios activos en el sistema.
    public static function obtenerTodos() {
        try {
            $sql = "SELECT * FROM usuarios WHERE activo = 1";
            $resultado = Conexion::ejecutar($sql);

            $usuarios = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $usuarios[] = new Usuario($fila);
            }

            return $usuarios;
        } catch (\Throwable $e) {
            throw new Exception('Error al obtener la lista de usuarios: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Obtiene una lista de todos los usuarios activos que tienen el rol de técnico.
    public static function obtenerTecnicos() {
        try {
            $sql = "SELECT u.* FROM usuarios u 
                    INNER JOIN roles r ON u.id_rol = r.id_rol 
                    WHERE u.activo = 1 AND r.nombre_rol LIKE '%tecnico%'";
            $resultado = Conexion::ejecutar($sql);

            $tecnicos = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $tecnicos[] = new Usuario($fila);
            }

            return $tecnicos;
        } catch (\Throwable $e) {
            throw new Exception('Error al obtener la lista de tecnicos: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Busca y retorna un usuario específico utilizando su ID.
    public static function obtenerPorId($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('El ID proporcionado no es valido para buscar un usuario.', CodigoExcepcion::INFO);
        }

        try {
            $id_seguro = Conexion::escapar($id);
            $sql = "SELECT * FROM usuarios WHERE id_usuario = $id_seguro AND activo = 1";
            $resultado = Conexion::ejecutar($sql);

            if ($fila = mysqli_fetch_assoc($resultado)) {
                return new Usuario($fila);
            }

            return null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar el usuario con ID {$id}: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Busca un usuario utilizando su nombre de usuario (login).
    public static function obtenerPorUsername($username) {
        if (empty($username)) {
            return null;
        }
        try {
            $username_seguro = Conexion::escapar($username);
            $sql = "SELECT * FROM usuarios WHERE username = '$username_seguro' AND activo = 1";
            $resultado = Conexion::ejecutar($sql);
            if ($fila = mysqli_fetch_assoc($resultado)) {
                return new Usuario($fila);
            }
            return null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar el usuario: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Busca un usuario por su número de documento para evitar registros duplicados.
    public static function obtenerPorNroDocumento($nro_documento) {
        if (empty($nro_documento)) {
            return null;
        }
        try {
            $nro_doc_seguro = Conexion::escapar($nro_documento);
            $sql = "SELECT * FROM usuarios WHERE nro_documento = '$nro_doc_seguro' AND activo = 1";
            $resultado = Conexion::ejecutar($sql);
            if ($fila = mysqli_fetch_assoc($resultado)) {
                return new Usuario($fila);
            }
            return null;
        } catch (\Throwable $e) {
            throw new Exception("Error al buscar el documento: " . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Registra un nuevo usuario en la base de datos con contraseña encriptada.
    public static function crear(Usuario $usuario) {
        if (empty($usuario->username) || empty($usuario->password)) {
            throw new Exception('El nombre de usuario y la contrasena son obligatorios.', CodigoExcepcion::INFO);
        }
        if (empty($usuario->nombre) || empty($usuario->apellido) || empty($usuario->id_rol)) {
            throw new Exception('Faltan datos obligatorios para el usuario (Nombre, Apellido o Rol).', CodigoExcepcion::INFO);
        }

        try {
            $username = Conexion::escapar($usuario->username);
            $passwordHash = password_hash($usuario->password, PASSWORD_DEFAULT);
            $password = Conexion::escapar($passwordHash);
            $id_tipo_doc = Conexion::escapar($usuario->id_tipo_doc);
            $nro_doc = Conexion::escapar($usuario->nro_documento);
            $nombre = Conexion::escapar($usuario->nombre);
            $apellido = Conexion::escapar($usuario->apellido);
            $email = Conexion::escapar($usuario->email);
            $id_rol = Conexion::escapar($usuario->id_rol);

            $sql = "INSERT INTO usuarios (username, password, id_tipo_doc, nro_documento, nombre, apellido, email, id_rol, activo)
                    VALUES ('$username', '$password', '$id_tipo_doc', '$nro_doc', '$nombre', '$apellido', '$email', '$id_rol', 1)";

            $resultado = Conexion::ejecutar($sql);
            Logger::registrar("Se registro exitosamente el usuario: {$usuario->username} con Rol ID: {$usuario->id_rol}", CodigoExcepcion::DEBUG);

            return $resultado;
        } catch (\Throwable $e) {
            throw new Exception('Error al registrar el nuevo usuario en la base de datos: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Actualiza los datos personales y el rol de un usuario existente.
    public static function actualizar(Usuario $usuario) {
        if (empty($usuario->id_usuario)) {
            throw new Exception('No se especifico que usuario actualizar.', CodigoExcepcion::INFO);
        }
        if (empty($usuario->nombre) || empty($usuario->apellido) || empty($usuario->id_rol)) {
            throw new Exception('El nombre, apellido y rol no pueden quedar vacios al actualizar un usuario.', CodigoExcepcion::INFO);
        }

        try {
            $id = Conexion::escapar($usuario->id_usuario);
            $nombre = Conexion::escapar($usuario->nombre);
            $apellido = Conexion::escapar($usuario->apellido);
            $email = Conexion::escapar($usuario->email);
            $id_rol = Conexion::escapar($usuario->id_rol);
            $username = Conexion::escapar($usuario->username ?? '');
            $nro_documento = Conexion::escapar($usuario->nro_documento ?? '');

            $sql = "UPDATE usuarios SET 
                    nombre = '$nombre',
                    apellido = '$apellido',
                    email = '$email',
                    id_rol = '$id_rol'";

            if (!empty($username)) {
                $sql .= ", username = '$username'";
            }
            if (!empty($nro_documento)) {
                $sql .= ", nro_documento = '$nro_documento'";
            }

            $sql .= " WHERE id_usuario = $id";

            $resultado = Conexion::ejecutar($sql);
            Logger::registrar("Se actualizaron los datos del usuario ID: {$usuario->id_usuario}", CodigoExcepcion::DEBUG);

            return $resultado;
        } catch (\Throwable $e) {
            throw new Exception('Error al actualizar los datos del usuario: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Realiza una baja lógica del usuario cambiando su estado a inactivo.
    public static function eliminar($id) {
        if (empty($id) || !is_numeric($id)) {
            throw new Exception('ID de usuario invalido para la eliminacion.', CodigoExcepcion::INFO);
        }

        try {
            $id_seguro = Conexion::escapar($id);
            $sql = "UPDATE usuarios SET activo = 0 WHERE id_usuario = $id_seguro";

            $resultado = Conexion::ejecutar($sql);
            Logger::registrar("Se dio de baja al usuario ID: {$id}", CodigoExcepcion::DEBUG);

            return $resultado;
        } catch (\Throwable $e) {
            throw new Exception('Error al intentar dar de baja al usuario: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Verifica las credenciales de un usuario para el inicio de sesión.
    public static function autenticar($username, $password) {
        if (empty($username) || empty($password)) {
            throw new Exception('El usuario y la contrasena son obligatorios.', CodigoExcepcion::INFO);
        }

        try {
            $user_seguro = Conexion::escapar($username);
            $sql = "SELECT * FROM usuarios WHERE username = '$user_seguro' AND activo = 1";
            $resultado = Conexion::ejecutar($sql);

            if ($fila = mysqli_fetch_assoc($resultado)) {
                // Verificar la contraseña usando password_verify
                if (password_verify($password, $fila['password'])) {
                    Logger::registrar("Autenticacion exitosa para el usuario: {$username}", CodigoExcepcion::DEBUG);
                    return new Usuario($fila);
                } else {
                    Logger::registrar("Intento de login fallido (contraseña incorrecta) para: {$username}", CodigoExcepcion::INFO);
                }
            } else {
                Logger::registrar("Intento de login fallido (usuario no encontrado o inactivo): {$username}", CodigoExcepcion::INFO);
            }

            return null;
        } catch (\Throwable $e) {
            throw new Exception('Error al autenticar: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }

    // Actualiza la contraseña de un usuario encriptándola previamente.
    public static function cambiarPassword($id_usuario, $nuevo_password) {
        if (empty($id_usuario) || empty($nuevo_password)) {
            throw new Exception('Faltan datos para cambiar la contraseña.', CodigoExcepcion::INFO);
        }

        try {
            $id = Conexion::escapar($id_usuario);
            $passwordHash = password_hash($nuevo_password, PASSWORD_DEFAULT);
            $password = Conexion::escapar($passwordHash);

            $sql = "UPDATE usuarios SET password = '$password' WHERE id_usuario = $id";
            $resultado = Conexion::ejecutar($sql);

            Logger::registrar("Se cambió la contraseña del usuario ID: {$id}", CodigoExcepcion::DEBUG);

            return $resultado;
        } catch (\Throwable $e) {
            throw new Exception('Error al cambiar la contraseña: ' . $e->getMessage(), CodigoExcepcion::ERROR);
        }
    }
}
