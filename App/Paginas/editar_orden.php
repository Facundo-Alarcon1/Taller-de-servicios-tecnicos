<?php
// Controlador/Vista que gestiona el progreso de una orden (asignación, diagnóstico, presupuesto y reparación).
use App\Dao\DaoOrdenServicio;
use App\Dao\DaoHistorialEstado;
use App\Dao\DaoCliente;
use App\Dao\DaoDispositivo;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

// Validación de Perfil Funcional: Solo Admin (1) o Técnico (3)
$rol = $_SESSION['id_rol'] ?? 0;
if ($rol != 1 && $rol != 3) {
    header("Location: ?p=inicio");
    exit;
}

$id_usuario_actual = $_SESSION['id_usuario'] ?? 0;

$mensajeExito = "";
$mensajeError = "";

$id_orden = $_GET['id'] ?? null;
if (!$id_orden) {
    // Redirigir según el rol si no hay orden
    if ($rol == 3) header("Location: ?p=panel_tecnico");
    else header("Location: ?p=listado_ordenes");
    exit;
}

// Cargar la orden
try {
    $orden = DaoOrdenServicio::obtenerPorId($id_orden);
    if (!$orden) {
        throw new Exception("Orden no encontrada.", CodigoExcepcion::INFO);
    }

    // Seguridad: Si es técnico, validar que la orden le pertenece
    if ($rol == 3 && $orden->id_tecnico != $id_usuario_actual) {
        throw new Exception("No tienes permiso para editar una orden que no te pertenece.", CodigoExcepcion::INFO);
    }

    $cliente = DaoCliente::obtenerPorId($orden->id_cliente);
    $dispositivo = DaoDispositivo::obtenerPorId($orden->id_dispositivo);

    // Cargar todos los estados desde la DB para el select
    $todosLosEstados = \App\Dao\DaoEstadoOrden::obtenerTodos();
    $estadosDisponibles = [];
    foreach ($todosLosEstados as $est) {
        // El técnico no puede mover a Retirado (5) ni a Presupuesto Rechazado (7)
        if ($rol == 3 && in_array($est->id_estado, [5, 7])) continue;
        
        $estadosDisponibles[$est->id_estado] = $est->nombre_estado;
    }

    // Cargar lista de técnicos para reasignación (solo Admin)
    $tecnicos = [];
    if ($rol == 1) {
        $tecnicos = \App\Dao\DaoUsuario::obtenerTecnicos();
    }

} catch (Exception $e) {
    $mensajeError = $e->getMessage();
}

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'actualizar') {
    try {
        $estado_anterior = $orden->id_estado;

        $orden->diagnostico = $_POST['diagnostico'] ?? '';
        $orden->presupuesto = $_POST['presupuesto'] ?? '';
        $orden->reparacion_realizada = $_POST['reparacion_realizada'] ?? '';
        $nuevo_estado = $_POST['id_estado'] ?? $estado_anterior;

        // Validación: Si pasa a "En Presupuesto" (2), debe tener presupuesto > 0
        if ($nuevo_estado == 2) {
            if (empty($orden->presupuesto) || !is_numeric($orden->presupuesto) || $orden->presupuesto <= 0) {
                throw new Exception("Cuando el equipo pasa a 'En Presupuesto', debe asignar un valor de presupuesto válido y mayor a cero.", CodigoExcepcion::INFO);
            }
        }
        
        if ($rol == 1 && isset($_POST['id_tecnico'])) {
            $orden->id_tecnico = $_POST['id_tecnico'] !== '' ? $_POST['id_tecnico'] : null;
        }

        $orden->id_estado = $nuevo_estado;

        DaoOrdenServicio::actualizar($orden);

        if ($estado_anterior != $nuevo_estado) {
            DaoHistorialEstado::registrarCambio($orden->id_orden, $nuevo_estado, $id_usuario_actual);
        }

        $mensajeExito = "¡Orden guardada correctamente!";
    } catch (Exception $e) {
        $mensajeError = "Error al actualizar la orden: " . $e->getMessage();
    }
}
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden">
    <div class="absolute -top-20 -left-20 w-64 h-64 bg-blue-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    <div class="absolute -bottom-20 -right-20 w-64 h-64 bg-purple-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    <span>Editar Orden de Servicio <span class="text-blue-400 font-mono">#<?php echo htmlspecialchars($id_orden); ?></span></span>
                </h2>
                <p class="text-gray-400 mt-2">Actualice el diagnóstico, presupuesto y estado de esta reparación.</p>
            </div>
            
            <a href="?p=panel_tecnico" class="mt-4 md:mt-0 inline-flex items-center space-x-2 bg-dark-800 hover:bg-dark-700 text-gray-300 px-4 py-2 rounded-lg border border-gray-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                <span>Volver al Panel</span>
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

        <?php if (isset($orden) && $orden): ?>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                
                <!-- Información del Cliente y Equipo (Solo Lectura) -->
                <div class="bg-dark-800/50 p-6 rounded-xl border border-gray-700 shadow-inner h-full">
                    <h3 class="text-xl font-bold text-white flex items-center space-x-2 border-b border-gray-700 pb-3 mb-4">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>Datos del Cliente y Equipo</span>
                    </h3>
                    
                    <div class="space-y-4 text-sm">
                        <div class="flex flex-col">
                            <span class="text-gray-500 uppercase tracking-wider font-semibold text-xs">Cliente</span>
                            <span class="text-gray-200 text-base font-medium"><?php echo htmlspecialchars($cliente ? $cliente->nombre . ' ' . $cliente->apellido : 'Desconocido'); ?></span>
                        </div>
                        
                        <div class="flex flex-col">
                            <span class="text-gray-500 uppercase tracking-wider font-semibold text-xs mb-1">Contacto Directo</span>
                            <?php if ($cliente && $cliente->telefono): ?>
                                <a href="https://wa.me/<?php echo htmlspecialchars(preg_replace('/[^0-9]/', '', $cliente->telefono)); ?>?text=Hola%20<?php echo urlencode($cliente->nombre); ?>,%20te%20escribimos%20por%20la%20orden%20Nro%20<?php echo $id_orden; ?>." target="_blank" class="inline-flex items-center space-x-2 text-[#25D366] hover:text-[#1ebe5d] font-medium transition-colors bg-[#25D366]/10 px-3 py-1.5 rounded-lg border border-[#25D366]/20 w-fit">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                                    <span>WhatsApp (<?php echo htmlspecialchars($cliente->telefono); ?>)</span>
                                </a>
                            <?php else: ?>
                                <span class="text-gray-500 italic">No registrado</span>
                            <?php endif; ?>
                        </div>

                        <div class="w-full h-px bg-gray-700/50 my-2"></div>

                        <div class="flex flex-col">
                            <span class="text-gray-500 uppercase tracking-wider font-semibold text-xs">Dispositivo (Nro. Serie / IMEI)</span>
                            <span class="text-gray-200 font-mono mt-1 bg-dark-900 px-3 py-1.5 rounded border border-gray-700 w-fit"><?php echo htmlspecialchars($dispositivo ? $dispositivo->nro_serie_imei : 'Desconocido'); ?></span>
                        </div>
                        
                        <div class="flex flex-col">
                            <span class="text-gray-500 uppercase tracking-wider font-semibold text-xs">Falla Reportada</span>
                            <p class="text-gray-200 mt-1 bg-dark-900/50 p-3 rounded-lg border border-gray-700 border-dashed"><?php echo nl2br(htmlspecialchars($orden->falla_reportada)); ?></p>
                        </div>
                        
                        <div class="flex flex-col">
                            <span class="text-gray-500 uppercase tracking-wider font-semibold text-xs">Accesorios recibidos</span>
                            <span class="text-gray-300 mt-1"><?php echo htmlspecialchars($orden->accesorios ?: 'Ninguno'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Formulario de Edición Técnica -->
                <div class="bg-dark-800/50 p-6 rounded-xl border border-blue-500/30 shadow-inner h-full">
                    <h3 class="text-xl font-bold text-blue-400 flex items-center space-x-2 border-b border-blue-500/20 pb-3 mb-6">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        <span>Diagnóstico y Trabajo</span>
                    </h3>
                    
                    <form action="?p=editar_orden&id=<?php echo $id_orden; ?>" method="POST" class="space-y-5 flex flex-col h-[calc(100%-3rem)]">
                        <input type="hidden" name="accion" value="actualizar">
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Estado Actual de la Orden</label>
                            <select name="id_estado" class="w-full bg-dark-900 border border-blue-500/30 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                                <?php foreach ($estadosDisponibles as $id_est => $nom_est): ?>
                                    <option value="<?php echo $id_est; ?>" <?php echo $id_est == $orden->id_estado ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($nom_est); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if ($rol == 1): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Técnico Asignado</label>
                            <select name="id_tecnico" class="w-full bg-dark-900 border border-blue-500/30 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                                <option value="">-- Sin asignar --</option>
                                <?php foreach ($tecnicos as $tecnico): ?>
                                    <option value="<?php echo htmlspecialchars($tecnico->id_usuario); ?>" <?php echo $tecnico->id_usuario == $orden->id_tecnico ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($tecnico->nombre . " " . $tecnico->apellido . " (" . $tecnico->username . ")"); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Diagnóstico Técnico</label>
                            <textarea name="diagnostico" rows="3" <?php echo $rol == 2 ? 'readonly' : ''; ?> class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all placeholder-gray-500 <?php echo $rol == 2 ? 'opacity-70 cursor-not-allowed' : ''; ?>" placeholder="Detalle el diagnóstico..."><?php echo htmlspecialchars($orden->diagnostico ?? ''); ?></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Presupuesto Estimado / Costo (Opcional)</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <span class="text-gray-500 sm:text-sm">$</span>
                                </div>
                                <input type="text" name="presupuesto" <?php echo $rol == 2 ? 'readonly' : ''; ?> value="<?php echo htmlspecialchars($orden->presupuesto ?? ''); ?>" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg pl-8 pr-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all placeholder-gray-500 <?php echo $rol == 2 ? 'opacity-70 cursor-not-allowed' : ''; ?>" placeholder="0.00">
                            </div>
                        </div>

                        <div class="flex-grow">
                            <label class="block text-sm font-medium text-gray-300 mb-1">Reparación Realizada (Comentarios)</label>
                            <textarea name="reparacion_realizada" rows="3" <?php echo $rol == 2 ? 'readonly' : ''; ?> class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all placeholder-gray-500 <?php echo $rol == 2 ? 'opacity-70 cursor-not-allowed' : ''; ?>" placeholder="Detalle las tareas realizadas..."><?php echo htmlspecialchars($orden->reparacion_realizada ?? ''); ?></textarea>
                        </div>

                        <div class="pt-4 mt-auto">
                            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-500 text-white font-bold py-3 px-4 rounded-lg shadow-lg shadow-blue-500/30 transition-all duration-200 transform hover:scale-[1.02] flex items-center justify-center space-x-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                                <span>Guardar Cambios</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Error Presupuesto -->
<div id="modalErrorPresupuesto" class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity" aria-hidden="true" onclick="closeErrorModal()">
            <div class="absolute inset-0 bg-gray-900 opacity-75 backdrop-blur-sm"></div>
        </div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-dark-800 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-red-500/30">
            <div class="bg-dark-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4 relative overflow-hidden">
                <div class="absolute -top-10 -right-10 w-32 h-32 bg-red-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>
                <div class="sm:flex sm:items-start relative z-10">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-500/20 sm:mx-0 sm:h-10 sm:w-10">
                        <svg class="h-6 w-6 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                        <h3 class="text-lg leading-6 font-medium text-white" id="modal-title">
                            Presupuesto Inválido
                        </h3>
                        <div class="mt-2">
                            <p class="text-sm text-gray-400">
                                Para cambiar el estado a <strong class="text-white">"En Presupuesto"</strong>, debe indicar un valor de presupuesto mayor a 0.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-dark-900 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-gray-700">
                <button type="button" onclick="closeErrorModal()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                    Entendido
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function closeErrorModal() {
    document.getElementById('modalErrorPresupuesto').classList.add('hidden');
    const inputPresupuesto = document.querySelector('input[name="presupuesto"]');
    if (inputPresupuesto) {
        inputPresupuesto.focus();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    const selectEstado = document.querySelector('select[name="id_estado"]');
    const inputPresupuesto = document.querySelector('input[name="presupuesto"]');
    
    if (form && selectEstado && inputPresupuesto) {
        form.addEventListener('submit', function(e) {
            if (selectEstado.value === '2') {
                const pres = parseFloat(inputPresupuesto.value);
                if (isNaN(pres) || pres <= 0) {
                    e.preventDefault();
                    document.getElementById('modalErrorPresupuesto').classList.remove('hidden');
                    
                    inputPresupuesto.classList.add('border-red-500');
                    inputPresupuesto.classList.add('ring-red-500');
                    setTimeout(() => {
                        inputPresupuesto.classList.remove('border-red-500');
                        inputPresupuesto.classList.remove('ring-red-500');
                    }, 3000);
                }
            }
        });
    }
});
</script>
