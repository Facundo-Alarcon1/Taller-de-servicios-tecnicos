<?php
// Pantalla inicial de autenticación para que los usuarios ingresen al sistema.
use App\Dao\DaoUsuario;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

// Si ya está logueado, lo redirigimos al inicio
if (isset($_SESSION['id_usuario'])) {
    header("Location: ?p=inicio");
    exit;
}

$mensajeError = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $usuario = DaoUsuario::autenticar($username, $password);

        if ($usuario) {
            // Guardamos datos en la sesión
            $_SESSION['id_usuario'] = $usuario->id_usuario;
            $_SESSION['username'] = $usuario->username;
            $_SESSION['nombre'] = $usuario->nombre;
            $_SESSION['apellido'] = $usuario->apellido;
            $_SESSION['id_rol'] = $usuario->id_rol;

            // Redirigimos al inicio
            header("Location: ?p=inicio");
            exit;
        } else {
            $mensajeError = "Usuario o contraseña incorrectos.";
        }
    } catch (Exception $e) {
        if ($e->getCode() === CodigoExcepcion::INFO) {
            $mensajeError = $e->getMessage();
        } else {
            Logger::registrar($e->getMessage(), $e->getCode());
            $mensajeError = "Ocurrió un error inesperado al intentar iniciar sesión.";
        }
    }
}
?>

<div class="max-w-md w-full mx-auto mt-20 glass rounded-2xl shadow-2xl p-8 border border-gray-700/50 relative overflow-hidden">
    <!-- Decorative background glow -->
    <div class="absolute -top-10 -right-10 w-40 h-40 bg-brand-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>
    <div class="absolute -bottom-10 -left-10 w-40 h-40 bg-emerald-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>

    <div class="relative z-10">
        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-white tracking-tight">Iniciar Sesión</h2>
            <p class="text-gray-400 mt-2 text-sm">Ingresa tus credenciales para acceder</p>
        </div>

        <?php if ($mensajeError): ?>
            <div class="mb-6 bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg flex items-center space-x-3 text-sm">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span><?php echo htmlspecialchars($mensajeError); ?></span>
            </div>
        <?php endif; ?>

        <form action="?p=login" method="POST" class="space-y-6">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-300 mb-1">Usuario</label>
                <input type="text" name="username" id="username" required maxlength="50"
                       class="w-full bg-dark-800/50 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all placeholder-gray-500"
                       placeholder="tu_usuario"
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-gray-300 mb-1">Contraseña</label>
                <input type="password" name="password" id="password" required maxlength="255"
                       class="w-full bg-dark-800/50 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all placeholder-gray-500"
                       placeholder="••••••••">
            </div>

            <button type="submit" class="w-full bg-brand-600 hover:bg-brand-500 text-white font-semibold py-3 px-4 rounded-lg transition-all duration-200 transform hover:scale-[1.02] shadow-lg shadow-brand-500/30">
                Ingresar al Sistema
            </button>
        </form>
        
    </div>
</div>

