<?php
ob_start();
// Configuración de la sesión (Debe ir antes de cualquier salida HTTP)
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => false, // Cambiar a true si se usa HTTPS
    'httponly' => true,
    'samesite' => 'Strict'
]);
session_start();

// 1. Ajustamos la ruta para que busque en la carpeta 'app'
require_once __DIR__ . '/../App/autoload.php';

// 2. Registramos la función del profesor para que funcione el autoload
spl_autoload_register('autoloadAppClasses');

use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

// Verificar sesión activa
$usuarioLogueado = isset($_SESSION['id_usuario']);

// 3. Capturamos lo que el usuario quiere ver (gracias al .htaccess)
// Aplicamos basename para prevenir Local File Inclusion (LFI)
$pagina_solicitada = isset($_GET['p']) && !empty($_GET['p']) ? basename($_GET['p']) : 'tracking';

// 4. Redirigir al tracking si no está logueado y no pide login explícitamente
if (!$usuarioLogueado && $pagina_solicitada !== 'login' && $pagina_solicitada !== 'tracking') {
    $pagina_solicitada = 'tracking';
}

?>
<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema SAT</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Tailwind Configuration -->
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        dark: { 900: '#0f172a', 800: '#1e293b', 700: '#334155' },
                        brand: { 500: '#3b82f6', 600: '#2563eb' }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .glass {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body class="bg-dark-900 text-gray-200 min-h-screen flex flex-col antialiased selection:bg-brand-500 selection:text-white">
    
    <header class="sticky top-0 z-50 glass shadow-lg border-b border-gray-700">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex-shrink-0 flex items-center">
                    <h1 class="text-2xl font-bold text-white tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-blue-400 to-emerald-400">
                        Sistema SAT
                    </h1>
                </div>
                <?php 
                if ($usuarioLogueado): 
                    $rol = $_SESSION['id_rol'] ?? 0;
                ?>
                <nav class="hidden md:flex space-x-4 items-center">
                    <a href="?p=inicio" class="text-gray-300 hover:text-white px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 hover:bg-gray-800">Inicio</a>
                    
                    <?php if ($rol == 1): ?>
                        <a href="?p=listado_usuarios" class="text-red-400 hover:text-red-300 px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 hover:bg-gray-800">Personal</a>
                    <?php endif; ?>

                    <?php if ($rol == 1 || $rol == 2): ?>
                        <a href="?p=cargar_orden" class="text-blue-400 hover:text-blue-300 px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 hover:bg-gray-800">Cargar Orden</a>
                        <a href="?p=listado_ordenes" class="text-purple-400 hover:text-purple-300 px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 hover:bg-gray-800">Órdenes</a>
                        <a href="?p=listado_clientes" class="text-blue-400 hover:text-blue-300 px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 hover:bg-gray-800">Clientes</a>
                    <?php endif; ?>

                    <?php if ($rol == 1 || $rol == 3): ?>
                        <a href="?p=panel_tecnico" class="text-yellow-400 hover:text-yellow-300 px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 hover:bg-gray-800">Panel Técnico</a>
                    <?php endif; ?>
                </nav>
                <div class="flex items-center space-x-4">
                    <a href="?p=mi_perfil" class="text-gray-400 hover:text-white transition-colors duration-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    </a>
                    <a href="?p=logout" class="bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white px-3 py-1.5 rounded-md text-sm font-medium transition-all duration-200 border border-red-500/20">
                        Salir (<?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?>)
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="flex-grow w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?php
        try {
            // Armamos las posibles rutas (ahora busca en App/Paginas/ y en App/)
            $ruta_archivo_paginas = __DIR__ . "/../App/Paginas/{$pagina_solicitada}.php";
            $ruta_archivo_app = __DIR__ . "/../App/{$pagina_solicitada}.php";

            // Si el archivo existe en Paginas, lo incluimos
            if (file_exists($ruta_archivo_paginas)) {
                require_once $ruta_archivo_paginas;
            // Si no está en Paginas pero está en App, lo incluimos (para compatibilidad con inicio.php)
            } elseif (file_exists($ruta_archivo_app)) {
                require_once $ruta_archivo_app;
            // Si no existe en ningún lado, cargamos inicio por defecto
            } else {
                require_once __DIR__ . "/../App/inicio.php";
            }

        } catch (Exception $e) {
            $codigo = $e->getCode();
            $mensaje = $e->getMessage();
            Logger::registrar($mensaje, $codigo);

            if ($codigo === CodigoExcepcion::INFO) {
                echo "<div class='mb-6 p-4 rounded-lg bg-blue-500/10 border border-blue-500/30 text-blue-400 flex items-center space-x-3'><svg class='w-6 h-6' fill='none' stroke='currentColor' viewBox='0 0 24 24'><path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'></path></svg><span>{$mensaje}</span></div>";
            } elseif ($codigo === CodigoExcepcion::ERROR) {
                echo "<div class='mb-6 p-4 rounded-lg bg-red-500/10 border border-red-500/30 text-red-400 flex items-center space-x-3'><svg class='w-6 h-6' fill='none' stroke='currentColor' viewBox='0 0 24 24'><path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'></path></svg><span>Error crítico: Disculpe las molestias.</span></div>";
            } elseif ($codigo === CodigoExcepcion::DEBUG) {
                echo "<div class='mb-6 p-4 rounded-lg bg-orange-500/10 border border-orange-500/30 text-orange-400'>Debug Mode: {$mensaje}</div>";
            } else {
                echo "<div class='mb-6 p-4 rounded-lg bg-red-500/10 border border-red-500/30 text-red-400'>Error inesperado.</div>";
            }
        }
        ?>
    </main>

    <footer class="mt-auto border-t border-gray-800 bg-dark-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-center text-sm text-gray-500">
            &copy; <?php echo date('Y'); ?> - Sistema de Reparaciones SAT
        </div>
    </footer>

    <!-- Modal Global de Validaciones -->
    <div id="modalValidacionGlobal" class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-dark-900/80 backdrop-blur-sm transition-opacity" onclick="cerrarModalValidacion()"></div>
        <!-- Modal Content -->
        <div class="relative glass rounded-xl shadow-2xl border border-red-500/30 w-full max-w-md p-6 transform scale-95 opacity-0 transition-all duration-300 overflow-hidden" id="modalValidacionGlobalContent">
            <!-- Glow effect -->
            <div class="absolute -top-20 -right-20 w-40 h-40 bg-red-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>
            
            <div class="flex items-start space-x-4">
                <div class="flex-shrink-0 bg-red-500/20 p-2 rounded-full border border-red-500/30">
                    <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <div class="flex-1 pt-1">
                    <h3 class="text-lg font-bold text-white mb-2" id="modalValidacionTitulo">Error de Validación</h3>
                    <p class="text-sm text-gray-300" id="modalValidacionMensaje">Por favor revise los campos del formulario.</p>
                </div>
            </div>
            
            <div class="mt-6 flex justify-end">
                <button type="button" onclick="cerrarModalValidacion()" class="bg-dark-800 hover:bg-dark-700 text-white font-medium py-2 px-4 rounded-lg border border-gray-600 transition-colors focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 focus:ring-offset-dark-900">
                    Entendido
                </button>
            </div>
        </div>
    </div>

    <!-- Scripts Globales -->
    <script src="js/validaciones.js"></script>
</body>
</html>