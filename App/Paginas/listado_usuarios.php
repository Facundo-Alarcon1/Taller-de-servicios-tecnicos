<?php
// Vista que muestra una tabla con todos los usuarios registrados y permite administrar sus permisos.
use App\Dao\DaoUsuario;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

// Solo Administrador (Rol 1)
$rol = $_SESSION['id_rol'] ?? 0;
if ($rol != 1) {
    header("Location: ?p=inicio");
    exit;
}

$mensajeExito = "";
$mensajeError = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar') {
    try {
        $id_usuario = $_POST['id_usuario'] ?? null;
        if (!$id_usuario) {
            throw new Exception("No se especificó el usuario a eliminar.", CodigoExcepcion::INFO);
        }
        if ($id_usuario == $_SESSION['id_usuario']) {
            throw new Exception("No puedes eliminarte a ti mismo.", CodigoExcepcion::INFO);
        }

        DaoUsuario::eliminar($id_usuario);
        $mensajeExito = "Usuario dado de baja exitosamente.";
    } catch (Exception $e) {
        $mensajeError = $e->getMessage();
    }
}

try {
    $usuarios = DaoUsuario::obtenerTodos();
} catch (Exception $e) {
    $usuarios = [];
    $mensajeError = "No se pudo cargar la lista de usuarios: " . $e->getMessage();
}
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden">
    <div class="absolute -top-20 -left-20 w-64 h-64 bg-orange-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    <div class="absolute -bottom-20 -right-20 w-64 h-64 bg-red-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <span>Gestión de Personal</span>
                </h2>
                <p class="text-gray-400 mt-2">Administre los usuarios del sistema, sus roles y accesos.</p>
            </div>
            
            <a href="?p=editar_usuario" class="mt-4 md:mt-0 inline-flex items-center space-x-2 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold px-5 py-2.5 rounded-lg shadow-lg shadow-emerald-500/20 transition-all duration-200 transform hover:scale-[1.02]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                <span>Nuevo Usuario</span>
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

        <div class="overflow-x-auto bg-dark-800/50 rounded-xl border border-gray-700 shadow-inner">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-dark-900/80 border-b border-gray-700 text-gray-400 text-sm uppercase tracking-wider">
                        <th class="p-4 font-semibold text-center w-16">ID</th>
                        <th class="p-4 font-semibold">Usuario (Login)</th>
                        <th class="p-4 font-semibold">Nombre y Apellido</th>
                        <th class="p-4 font-semibold">Rol</th>
                        <th class="p-4 font-semibold text-center w-32">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/50">
                    <?php if (empty($usuarios)): ?>
                        <tr>
                            <td colspan="5" class="p-8 text-center text-gray-400">
                                <div class="flex flex-col items-center justify-center space-y-3">
                                    <svg class="w-12 h-12 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                    <span class="text-lg font-medium">No hay usuarios activos.</span>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($usuarios as $usr): ?>
                            <tr class="hover:bg-dark-700/30 transition-colors group">
                                <td class="p-4 text-center">
                                    <span class="px-2 py-1 bg-dark-900 text-gray-400 rounded text-xs font-mono border border-gray-700"><?php echo $usr->id_usuario; ?></span>
                                </td>
                                <td class="p-4">
                                    <span class="text-orange-400 font-medium bg-orange-500/10 px-3 py-1 rounded-full border border-orange-500/20">@<?php echo htmlspecialchars($usr->username); ?></span>
                                </td>
                                <td class="p-4 text-white font-medium">
                                    <?php echo htmlspecialchars($usr->nombre . ' ' . $usr->apellido); ?>
                                </td>
                                <td class="p-4">
                                    <?php 
                                        if ($usr->id_rol == 1) {
                                            echo '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">Administrador</span>';
                                        } elseif ($usr->id_rol == 2) {
                                            echo '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">Recepcionista</span>';
                                        } elseif ($usr->id_rol == 3) {
                                            echo '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">Técnico</span>';
                                        } else {
                                            echo '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">Desconocido</span>';
                                        }
                                    ?>
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center justify-center space-x-2 opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity">
                                        <a href="?p=editar_usuario&id=<?php echo $usr->id_usuario; ?>" class="p-2 bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 hover:text-blue-300 rounded-lg transition-colors" title="Editar / Blanquear Clave">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </a>
                                        
                                        <?php if ($usr->id_usuario != $_SESSION['id_usuario']): ?>
                                        <button type="button" onclick="openDeleteModal(<?php echo $usr->id_usuario; ?>, '<?php echo htmlspecialchars($usr->username); ?>')" class="p-2 bg-red-500/10 text-red-400 hover:bg-red-500/20 hover:text-red-300 rounded-lg transition-colors" title="Eliminar">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal de Eliminación -->
<div id="deleteModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <!-- Background overlay -->
        <div class="fixed inset-0 bg-dark-900/80 backdrop-blur-sm transition-opacity" aria-hidden="true" onclick="closeDeleteModal()"></div>

        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <!-- Modal panel -->
        <div class="inline-block align-bottom glass rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-gray-700/50 relative">
            <div class="absolute -top-10 -right-10 w-32 h-32 bg-red-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>
            <div class="bg-dark-800/50 px-4 pt-5 pb-4 sm:p-6 sm:pb-4 relative z-10">
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-500/10 border border-red-500/20 sm:mx-0 sm:h-10 sm:w-10">
                        <svg class="h-6 w-6 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                        <h3 class="text-lg leading-6 font-medium text-white" id="modal-title">Eliminar Usuario</h3>
                        <div class="mt-2">
                            <p class="text-sm text-gray-400">¿Estás seguro que deseas eliminar al usuario <strong id="deleteUserName" class="text-white"></strong>? Esta acción lo desactivará del sistema y no podrá iniciar sesión.</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-dark-900/50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse relative z-10">
                <form id="deleteForm" action="?p=listado_usuarios" method="POST" class="m-0">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id_usuario" id="deleteUserId" value="">
                    <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 focus:ring-offset-dark-900 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                        Confirmar Eliminación
                    </button>
                </form>
                <button type="button" onclick="closeDeleteModal()" class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-600 shadow-sm px-4 py-2 bg-transparent text-base font-medium text-gray-300 hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 focus:ring-offset-dark-900 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                    Cancelar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function openDeleteModal(id, username) {
        document.getElementById('deleteUserId').value = id;
        document.getElementById('deleteUserName').textContent = '@' + username;
        document.getElementById('deleteModal').classList.remove('hidden');
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.add('hidden');
    }
</script>
