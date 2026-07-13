<?php
// Script que destruye la sesión actual y redirige al usuario al inicio de sesión.

// Limpiar todas las variables de sesión
$_SESSION = array();

// Destruir la cookie de sesión del lado del cliente
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destruir la sesión en el servidor
session_destroy();

// Redirigir al login
header("Location: ?p=login");
exit;
