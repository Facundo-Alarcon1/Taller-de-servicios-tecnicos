<?php
// Controlador/Vista que permite a un administrador modificar los datos y el rol de un usuario.
use App\Dao\DaoUsuario;
use App\Modelo\Usuario;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

$rol = $_SESSION['id_rol'] ?? 0;
if ($rol != 1) {
    header("Location: ?p=inicio");
    exit;
}

$mensajeExito = "";
$mensajeError = "";

$id_usuario = $_GET['id'] ?? null;
$esEdicion = !empty($id_usuario);
$usuario = null;

if ($esEdicion) {
    try {
        $usuario = DaoUsuario::obtenerPorId($id_usuario);
        if (!$usuario) {
            throw new Exception("Usuario no encontrado.", CodigoExcepcion::INFO);
        }
    } catch (Exception $e) {
        $mensajeError = $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $accion = $_POST['accion'] ?? '';

        if ($accion === 'guardar') {
            if ($esEdicion) {
                // Actualizar
                $nuevo_username = trim($_POST['username'] ?? '');
                $nuevo_documento = trim($_POST['nro_documento'] ?? '');
                
                if ($nuevo_username === '' || $nuevo_documento === '') {
                    throw new Exception("El nombre de usuario y documento no pueden estar vacíos.", CodigoExcepcion::INFO);
                }
                
                if (strlen($nuevo_username) > 50 || strlen($nuevo_documento) > 20) throw new Exception("Longitud de campos excedida.", CodigoExcepcion::INFO);

                if ($nuevo_username !== $usuario->username) {
                    $existenteU = DaoUsuario::obtenerPorUsername($nuevo_username);
                    if ($existenteU) throw new Exception("El nombre de usuario ya está en uso.", CodigoExcepcion::INFO);
                    $usuario->username = $nuevo_username;
                }
                
                if ($nuevo_documento !== $usuario->nro_documento) {
                    $existenteD = DaoUsuario::obtenerPorNroDocumento($nuevo_documento);
                    if ($existenteD) throw new Exception("El número de documento ya está en uso.", CodigoExcepcion::INFO);
                    $usuario->nro_documento = $nuevo_documento;
                }

                $usuario->nombre = $_POST['nombre'] ?? '';
                $usuario->apellido = $_POST['apellido'] ?? '';
                $usuario->email = $_POST['email'] ?? '';
                $usuario->id_rol = $_POST['id_rol'] ?? null;

                DaoUsuario::actualizar($usuario);
                $mensajeExito = "¡Usuario actualizado correctamente!";
            } else {
                // Crear nuevo
                // Crear nuevo
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';
                $nro_documento = trim($_POST['nro_documento'] ?? '');
                $nombre = trim($_POST['nombre'] ?? '');
                $apellido = trim($_POST['apellido'] ?? '');

                if ($username === '' || $password === '' || $nro_documento === '' || $nombre === '' || $apellido === '') {
                    throw new Exception("Por favor complete todos los campos obligatorios.", CodigoExcepcion::INFO);
                }

                if (strlen($username) > 50 || strlen($nombre) > 50 || strlen($apellido) > 50) throw new Exception("Longitud de campos excedida.", CodigoExcepcion::INFO);
                if (strlen($nro_documento) < 6 || strlen($nro_documento) > 20) throw new Exception("El número de documento es inválido.", CodigoExcepcion::INFO);

                $datos = [
                    'username' => $username,
                    'password' => $password,
                    'id_tipo_doc' => 1, // Por defecto DNI
                    'nro_documento' => $nro_documento,
                    'nombre' => $nombre,
                    'apellido' => $apellido,
                    'email' => trim($_POST['email'] ?? ''),
                    'id_rol' => $_POST['id_rol'] ?? null
                ];
                $nuevo_usuario = new Usuario($datos);
                DaoUsuario::crear($nuevo_usuario);
                $mensajeExito = "¡Usuario creado correctamente!";
                $usuario = $nuevo_usuario; // Para mantener los datos en el form
            }
        } elseif ($accion === 'blanquear_clave' && $esEdicion) {
            // Blanquear clave (solo Admin)
            $nueva_clave = trim($_POST['nueva_clave'] ?? '');
            if (empty($nueva_clave)) {
                throw new Exception("Debes ingresar una nueva contraseña.", CodigoExcepcion::INFO);
            }
            DaoUsuario::cambiarPassword($id_usuario, $nueva_clave);
            $mensajeExito = "Contraseña blanqueada exitosamente.";
        }

    } catch (Exception $e) {
        if ($e->getCode() === CodigoExcepcion::INFO) {
            $mensajeError = $e->getMessage();
        } else {
            Logger::registrar($e->getMessage(), $e->getCode());
            $mensajeError = "Ocurrió un error inesperado al procesar la solicitud.";
        }
    }
}
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden">
    <div class="absolute -top-20 -left-20 w-64 h-64 bg-emerald-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    <div class="absolute -bottom-20 -right-20 w-64 h-64 bg-teal-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <span><?php echo $esEdicion ? "Editar Usuario" : "Nuevo Usuario"; ?></span>
                </h2>
                <p class="text-gray-400 mt-2"><?php echo $esEdicion ? "Modifique los datos o reestablezca la contraseña del usuario." : "Registre un nuevo integrante en el sistema y asígnele un rol."; ?></p>
            </div>
            
            <a href="?p=listado_usuarios" class="mt-4 md:mt-0 inline-flex items-center space-x-2 bg-dark-800 hover:bg-dark-700 text-gray-300 px-4 py-2 rounded-lg border border-gray-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                <span>Volver al Listado</span>
            </a>
        </div>

        <?php if ($mensajeExito): ?>
            <div class="mb-6 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 px-4 py-3 rounded-lg flex items-center space-x-3 text-sm">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span><?php echo htmlspecialchars($mensajeExito); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($mensajeError): ?>
            <div class="mb-6 bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg flex items-center space-x-3 text-sm">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span><?php echo htmlspecialchars($mensajeError); ?></span>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 <?php echo $esEdicion ? 'lg:grid-cols-3' : 'lg:grid-cols-2'; ?> gap-8">
            <div class="<?php echo $esEdicion ? 'lg:col-span-2' : 'lg:col-span-2'; ?> bg-dark-800/50 p-6 md:p-8 rounded-xl border border-emerald-500/30 shadow-inner">
                <h3 class="text-xl font-bold text-white flex items-center space-x-2 border-b border-gray-700 pb-3 mb-6">
                    <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    <span>Datos del Usuario</span>
                </h3>
                <form action="?p=editar_usuario<?php echo $esEdicion ? '&id='.$id_usuario : ''; ?>" method="POST" class="space-y-6">
                    <input type="hidden" name="accion" value="guardar">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Nombre de Usuario (Login) <span class="text-red-400">*</span></label>
                            <input type="text" name="username" id="username" value="<?php echo htmlspecialchars($usuario ? $usuario->username : ''); ?>" required maxlength="50" pattern="^[a-zA-Z0-9_.-]+$" title="Letras, números, guiones y puntos permitidos" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                        </div>

                        <?php if (!$esEdicion): ?>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1">Contraseña <span class="text-red-400">*</span></label>
                                <input type="password" name="password" id="password" required minlength="8" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all placeholder-gray-500">
                                <p class="text-xs text-gray-400 mt-1">Mínimo 8 caracteres, al menos 1 mayúscula y 1 número.</p>
                            </div>
                        <?php else: ?>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1">Nro. Documento <span class="text-red-400">*</span></label>
                                <input type="text" name="nro_documento" id="nro_documento" value="<?php echo htmlspecialchars($usuario ? $usuario->nro_documento : ''); ?>" required minlength="6" maxlength="20" pattern="^[a-zA-Z0-9]+$" title="Documento válido sin espacios ni símbolos" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                            </div>
                            <!-- placeholder for grid alignment -->
                            <div class="hidden md:block"></div>
                        </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Nombre <span class="text-red-400">*</span></label>
                            <input type="text" name="nombre" id="nombre" value="<?php echo htmlspecialchars($usuario ? $usuario->nombre : ''); ?>" required maxlength="50" pattern="^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$" title="Solo letras y espacios" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Apellido <span class="text-red-400">*</span></label>
                            <input type="text" name="apellido" id="apellido" value="<?php echo htmlspecialchars($usuario ? $usuario->apellido : ''); ?>" required maxlength="50" pattern="^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$" title="Solo letras y espacios" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Email</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($usuario ? $usuario->email : ''); ?>" maxlength="100" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Rol Funcional <span class="text-red-400">*</span></label>
                            <select name="id_rol" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                                <option value="">Seleccione un rol...</option>
                                <option value="1" <?php echo ($usuario && $usuario->id_rol == 1) ? 'selected' : ''; ?>>Administrador</option>
                                <option value="2" <?php echo ($usuario && $usuario->id_rol == 2) ? 'selected' : ''; ?>>Recepcionista</option>
                                <option value="3" <?php echo ($usuario && $usuario->id_rol == 3) ? 'selected' : ''; ?>>Técnico</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-gray-700/50">
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-3 px-8 rounded-lg shadow-lg shadow-emerald-500/30 transition-all duration-200 transform hover:scale-[1.02] flex items-center space-x-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span>Guardar Datos</span>
                        </button>
                    </div>
                </form>
            </div>

            <?php if ($esEdicion): ?>
            <div class="bg-dark-800/50 p-6 md:p-8 rounded-xl border border-red-500/30 shadow-inner">
                <h3 class="text-xl font-bold text-red-400 flex items-center space-x-2 border-b border-red-500/30 pb-3 mb-6">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    <span>Blanquear Contraseña</span>
                </h3>
                <p class="text-gray-400 text-sm mb-6">Permite asignar una nueva contraseña manualmente en caso de olvido. El usuario podrá cambiarla luego desde su perfil.</p>
                <form id="resetPasswordForm" action="?p=editar_usuario&id=<?php echo $id_usuario; ?>" method="POST" class="space-y-6">
                    <input type="hidden" name="accion" value="blanquear_clave">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Nueva Contraseña <span class="text-red-400">*</span></label>
                        <input type="password" name="nueva_clave" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent transition-all placeholder-gray-500" placeholder="••••••••">
                    </div>
                    <div class="flex justify-end">
                        <button type="button" onclick="openResetModal()" class="w-full bg-red-600 hover:bg-red-500 text-white font-bold py-3 px-4 rounded-lg shadow-lg shadow-red-500/30 transition-all duration-200 transform hover:scale-[1.02] flex items-center justify-center space-x-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            <span>Actualizar Contraseña</span>
                        </button>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal de Blanqueo de Contraseña -->
<div id="resetModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-dark-900/80 backdrop-blur-sm transition-opacity" aria-hidden="true" onclick="closeResetModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom glass rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-gray-700/50 relative">
            <div class="absolute -top-10 -right-10 w-32 h-32 bg-red-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>
            <div class="bg-dark-800/50 px-4 pt-5 pb-4 sm:p-6 sm:pb-4 relative z-10">
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-500/10 border border-red-500/20 sm:mx-0 sm:h-10 sm:w-10">
                        <svg class="h-6 w-6 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                        <h3 class="text-lg leading-6 font-medium text-white" id="modal-title">Confirmar Blanqueo</h3>
                        <div class="mt-2">
                            <p class="text-sm text-gray-400">¿Estás seguro que deseas sobreescribir la contraseña actual de este usuario? Esta acción es inmediata.</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-dark-900/50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse relative z-10">
                <button type="button" onclick="document.getElementById('resetPasswordForm').submit();" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 focus:ring-offset-dark-900 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                    Confirmar Cambio
                </button>
                <button type="button" onclick="closeResetModal()" class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-600 shadow-sm px-4 py-2 bg-transparent text-base font-medium text-gray-300 hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 focus:ring-offset-dark-900 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                    Cancelar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function openResetModal() {
        document.getElementById('resetModal').classList.remove('hidden');
    }
    function closeResetModal() {
        document.getElementById('resetModal').classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form[action^="?p=editar_usuario"]');
        if (form && !form.id.includes('reset')) {
            form.id = 'formEditarUsuario';
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                const btnSubmit = form.querySelector('button[type="submit"]');
                const originalText = btnSubmit.innerHTML;

                // Validate empty strings
                const nombre = document.getElementById('nombre').value.trim();
                const apellido = document.getElementById('apellido').value.trim();
                if(nombre === '' || apellido === '') {
                    mostrarModalValidacion('Error', 'El nombre y apellido no pueden estar vacíos.');
                    return;
                }

                // Password strength validation
                const passField = document.getElementById('password');
                if (passField) {
                    const error = validarFuerzaPassword(passField.value);
                    if(error) {
                        mostrarModalValidacion('Contraseña Insegura', error);
                        return;
                    }
                }

                btnSubmit.innerHTML = 'Verificando...';
                btnSubmit.disabled = true;

                const username = document.getElementById('username').value.trim();
                const nro_documento = document.getElementById('nro_documento').value.trim();
                const id_usuario = <?php echo $id_usuario ? $id_usuario : 'null'; ?>;

                const resUsr = await chequearUnicoAsync('username', username, id_usuario);
                if(resUsr.existe) {
                    mostrarModalValidacion('Usuario Duplicado', resUsr.mensaje);
                    btnSubmit.innerHTML = originalText;
                    btnSubmit.disabled = false;
                    return;
                }

                const resDoc = await chequearUnicoAsync('nro_documento_usuario', nro_documento, id_usuario);
                if(resDoc.existe) {
                    mostrarModalValidacion('Documento Duplicado', resDoc.mensaje);
                    btnSubmit.innerHTML = originalText;
                    btnSubmit.disabled = false;
                    return;
                }
                
                form.submit();
            });
        }
    });
</script>
