<?php
// Vista donde el usuario autenticado puede ver y modificar sus datos personales o contraseña.
use App\Dao\DaoUsuario;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

// Validación: Solo usuarios logueados
$id_usuario = $_SESSION['id_usuario'] ?? null;
if (!$id_usuario) {
    header("Location: ?p=login");
    exit;
}

$mensajeError = "";
$mensajeExito = "";

// Procesamiento de formulario de cambio de clave
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'cambiar_clave') {
    $clave_actual = $_POST['clave_actual'] ?? '';
    $nueva_clave = $_POST['nueva_clave'] ?? '';
    $confirmar_clave = $_POST['confirmar_clave'] ?? '';

    try {
        if (empty($clave_actual) || empty($nueva_clave) || empty($confirmar_clave)) {
            throw new Exception("Todos los campos de la contraseña son obligatorios.", CodigoExcepcion::INFO);
        }

        if ($nueva_clave !== $confirmar_clave) {
            throw new Exception("Las nuevas contraseñas no coinciden.", CodigoExcepcion::INFO);
        }

        // Re-autenticar al usuario para asegurar que la clave actual es correcta
        $auth = DaoUsuario::autenticar($_SESSION['username'], $clave_actual);
        if (!$auth) {
            throw new Exception("La contraseña actual es incorrecta.", CodigoExcepcion::INFO);
        }

        // Cambiar la clave
        DaoUsuario::cambiarPassword($id_usuario, $nueva_clave);
        $mensajeExito = "Contraseña cambiada exitosamente.";
    } catch (Exception $e) {
        if ($e->getCode() === CodigoExcepcion::INFO) {
            $mensajeError = $e->getMessage();
        } else {
            Logger::registrar($e->getMessage(), $e->getCode());
            $mensajeError = "Ocurrió un error al intentar cambiar la contraseña.";
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'actualizar_perfil') {
    $nombre = $_POST['nombre'] ?? '';
    $apellido = $_POST['apellido'] ?? '';
    $nro_documento = $_POST['nro_documento'] ?? '';

    try {
        if (empty($nombre) || empty($apellido) || empty($nro_documento)) {
            throw new Exception("Todos los campos de datos personales son obligatorios.", CodigoExcepcion::INFO);
        }

        $usuarioEditar = DaoUsuario::obtenerPorId($id_usuario);
        // Verificar si el documento ya existe en otro usuario
        $existente = DaoUsuario::obtenerPorNroDocumento($nro_documento);
        if ($existente && $existente->id_usuario !== $id_usuario) {
            throw new Exception("El número de documento ya está registrado en otro usuario.", CodigoExcepcion::INFO);
        }

        $usuarioEditar->nombre = $nombre;
        $usuarioEditar->apellido = $apellido;
        $usuarioEditar->nro_documento = $nro_documento;

        DaoUsuario::actualizar($usuarioEditar);
        $mensajeExito = "Datos personales actualizados exitosamente.";
    } catch (Exception $e) {
        $mensajeError = $e->getMessage();
    }
}

try {
    $usuario = DaoUsuario::obtenerPorId($id_usuario);
    if (!$usuario) {
        throw new Exception("Usuario no encontrado.");
    }
} catch (Exception $e) {
    echo "<div class='p-8 text-center text-red-400'>Error: No se pudo cargar la información del perfil.</div>";
    exit;
}
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden max-w-2xl mx-auto">
    <div class="absolute -top-20 -left-20 w-64 h-64 bg-pink-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    <div class="absolute -bottom-20 -right-20 w-64 h-64 bg-purple-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-pink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    <span>Mi Perfil</span>
                </h2>
                <p class="text-gray-400 mt-2">Información de su cuenta de usuario.</p>
            </div>
            
            <a href="?p=inicio" class="mt-4 md:mt-0 inline-flex items-center space-x-2 bg-dark-800 hover:bg-dark-700 text-gray-300 px-4 py-2 rounded-lg border border-gray-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                <span>Volver al Inicio</span>
            </a>
        </div>

        <?php if ($mensajeError): ?>
            <div class="mb-6 bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg flex items-center space-x-3 text-sm">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span><?php echo htmlspecialchars($mensajeError); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($mensajeExito): ?>
            <div class="mb-6 bg-green-500/10 border border-green-500/30 text-green-400 px-4 py-3 rounded-lg flex items-center space-x-3 text-sm">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span><?php echo htmlspecialchars($mensajeExito); ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-dark-800/50 p-6 md:p-8 rounded-xl border border-gray-700 shadow-inner mb-6">
            <div class="space-y-6">
                
                <div class="flex items-center justify-center mb-8">
                    <div class="w-24 h-24 bg-dark-900 rounded-full border-4 border-pink-500/30 flex items-center justify-center text-3xl font-bold text-pink-400">
                        <?php echo strtoupper(substr($usuario->nombre, 0, 1) . substr($usuario->apellido, 0, 1)); ?>
                    </div>
                </div>

                <?php if ($usuario->id_rol == 1): ?>
                <form action="?p=mi_perfil" method="POST" class="mb-6">
                    <input type="hidden" name="accion" value="actualizar_perfil">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-1">Nombre Completo <span class="text-xs text-brand-400">(Editable)</span></label>
                            <div class="flex space-x-2">
                                <input type="text" name="nombre" value="<?php echo htmlspecialchars($usuario->nombre); ?>" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg focus:ring-brand-500 focus:border-brand-500 block p-2 transition-colors">
                                <input type="text" name="apellido" value="<?php echo htmlspecialchars($usuario->apellido); ?>" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg focus:ring-brand-500 focus:border-brand-500 block p-2 transition-colors">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-1">Usuario (Login)</label>
                            <div class="text-lg text-brand-400 font-medium bg-dark-900/50 px-4 py-2 rounded-lg border border-gray-700">
                                @<?php echo htmlspecialchars($usuario->username); ?>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-1">Documento <span class="text-xs text-brand-400">(Editable)</span></label>
                            <input type="text" name="nro_documento" value="<?php echo htmlspecialchars($usuario->nro_documento); ?>" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg focus:ring-brand-500 focus:border-brand-500 block p-2 transition-colors">
                        </div>

                        <div class="flex items-end">
                            <button type="submit" class="bg-brand-600 hover:bg-brand-500 text-white font-semibold py-2 px-6 rounded-lg transition-colors shadow-lg shadow-brand-500/20 w-full sm:w-auto">
                                Guardar Cambios Personales
                            </button>
                        </div>
                    </div>
                </form>
                <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-400 mb-1">Nombre Completo</label>
                        <div class="text-lg text-white font-medium bg-dark-900/50 px-4 py-3 rounded-lg border border-gray-700">
                            <?php echo htmlspecialchars($usuario->nombre . ' ' . $usuario->apellido); ?>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-400 mb-1">Usuario (Login)</label>
                        <div class="text-lg text-brand-400 font-medium bg-dark-900/50 px-4 py-3 rounded-lg border border-gray-700">
                            @<?php echo htmlspecialchars($usuario->username); ?>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-400 mb-1">Documento</label>
                        <div class="text-lg text-white font-medium bg-dark-900/50 px-4 py-3 rounded-lg border border-gray-700">
                            <?php echo htmlspecialchars($usuario->nro_documento); ?>
                        </div>
                    </div>
                <?php endif; ?>

                    <div>
                        <label class="block text-sm font-medium text-gray-400 mb-1">Rol en el Sistema</label>
                        <div class="text-lg text-white font-medium bg-dark-900/50 px-4 py-3 rounded-lg border border-gray-700">
                            <?php 
                                if ($usuario->id_rol == 1) echo "Administrador";
                                elseif ($usuario->id_rol == 2) echo "Recepcionista";
                                elseif ($usuario->id_rol == 3) echo "Técnico";
                                else echo "Desconocido";
                            ?>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-400 mb-1">Email</label>
                    <div class="text-lg text-white font-medium bg-dark-900/50 px-4 py-3 rounded-lg border border-gray-700">
                        <?php echo htmlspecialchars($usuario->email ?: 'No especificado'); ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-dark-800/50 p-6 md:p-8 rounded-xl border border-gray-700 shadow-inner">
            <h3 class="text-xl font-bold text-white mb-4 flex items-center space-x-2">
                <svg class="w-6 h-6 text-pink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                <span>Cambiar Contraseña</span>
            </h3>
            <form action="?p=mi_perfil" method="POST" class="space-y-4">
                <input type="hidden" name="accion" value="cambiar_clave">
                
                <div>
                    <label for="clave_actual" class="block text-sm font-medium text-gray-400 mb-1">Contraseña Actual</label>
                    <input type="password" name="clave_actual" id="clave_actual" required 
                           class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg focus:ring-pink-500 focus:border-pink-500 block p-2.5 transition-colors">
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="nueva_clave" class="block text-sm font-medium text-gray-400 mb-1">Nueva Contraseña</label>
                        <input type="password" name="nueva_clave" id="nueva_clave" required minlength="4"
                               class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg focus:ring-pink-500 focus:border-pink-500 block p-2.5 transition-colors">
                    </div>
                    <div>
                        <label for="confirmar_clave" class="block text-sm font-medium text-gray-400 mb-1">Confirmar Nueva Contraseña</label>
                        <input type="password" name="confirmar_clave" id="confirmar_clave" required minlength="4"
                               class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg focus:ring-pink-500 focus:border-pink-500 block p-2.5 transition-colors">
                    </div>
                </div>
                <div class="pt-2">
                    <button type="submit" class="bg-pink-600 hover:bg-pink-500 text-white font-semibold py-2 px-6 rounded-lg transition-colors shadow-lg shadow-pink-500/20">
                        Actualizar Contraseña
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
