<?php
// Vista de detalle completo (solo lectura o impresión) de una orden de servicio.
use App\Dao\DaoOrdenServicio;
use App\Dao\DaoCliente;
use App\Dao\DaoDispositivo;
use App\Dao\DaoEstadoOrden;
use App\Dao\DaoHistorialEstado;
use App\Dao\DaoNotificacion;
use App\Herramientas\CodigoExcepcion;

// Esta vista es pública para cualquier rol logueado (Admin, Recepcionista, Técnico)
$rol = $_SESSION['id_rol'] ?? 0;
if (!$rol) {
    header("Location: ?p=login");
    exit;
}

$id_orden = $_GET['id'] ?? null;
if (!$id_orden) {
    header("Location: ?p=listado_ordenes");
    exit;
}

$mensajeError = "";
$mensajeExito = "";

// Procesar formulario de Aceptar/Rechazar Presupuesto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    if ($rol == 1 || $rol == 2) {
        $nuevo_estado = null;
        if ($_POST['accion'] === 'aceptar_presupuesto') {
            $nuevo_estado = 3; // En Reparación
        } elseif ($_POST['accion'] === 'rechazar_presupuesto') {
            $nuevo_estado = 7; // Presupuesto Rechazado
        } elseif ($_POST['accion'] === 'entregar_equipo') {
            $nuevo_estado = 5; // Retirado/Entregado
        }

        if ($nuevo_estado) {
            try {
                $ordenActualizar = DaoOrdenServicio::obtenerPorId($id_orden);
                if ($ordenActualizar) {
                    $valido = false;
                    if (in_array($_POST['accion'], ['aceptar_presupuesto', 'rechazar_presupuesto']) && $ordenActualizar->id_estado == 2) {
                        $valido = true;
                    } elseif ($_POST['accion'] === 'entregar_equipo' && in_array($ordenActualizar->id_estado, [4, 7])) {
                        $valido = true;
                    }
                    
                    if ($valido) {
                        $estadoAnterior = $ordenActualizar->id_estado;
                        $ordenActualizar->id_estado = $nuevo_estado;
                        
                        DaoOrdenServicio::actualizar($ordenActualizar);
                        DaoHistorialEstado::registrarCambio($id_orden, $nuevo_estado, $_SESSION['id_usuario']);
                        
                        if ($ordenActualizar->id_tecnico && in_array($_POST['accion'], ['aceptar_presupuesto', 'rechazar_presupuesto'])) {
                            $accion = $nuevo_estado == 3 ? "ACEPTADO" : "RECHAZADO";
                            $mensaje = "El presupuesto de la Orden #{$id_orden} ha sido {$accion}.";
                            DaoNotificacion::crear($ordenActualizar->id_tecnico, $mensaje);
                        }
                        
                        $mensajeExito = "El estado de la orden ha sido actualizado exitosamente.";
                    } else {
                        $mensajeError = "Acción no válida o el estado actual no permite esta operación. (Estado actual: {$ordenActualizar->id_estado})";
                    }
                }
            } catch (Exception $e) {
                $mensajeError = "Error al actualizar presupuesto: " . $e->getMessage();
            }
        }
    }
}

try {
    $orden = DaoOrdenServicio::obtenerPorId($id_orden);
    if (!$orden) {
        throw new Exception("Orden no encontrada.", CodigoExcepcion::INFO);
    }

    $cliente = DaoCliente::obtenerPorId($orden->id_cliente);
    $dispositivo = DaoDispositivo::obtenerPorId($orden->id_dispositivo);
    
    // Obtener estado actual
    $estado_actual = DaoEstadoOrden::obtenerPorId($orden->id_estado);
    $nombre_estado = $estado_actual ? $estado_actual->nombre_estado : 'Desconocido';

} catch (Exception $e) {
    $mensajeError = $e->getMessage();
}
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden">
    <div class="absolute -top-20 -left-20 w-64 h-64 bg-cyan-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    <div class="absolute -bottom-20 -right-20 w-64 h-64 bg-purple-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>Detalle de Orden <span class="text-cyan-400 font-mono">#<?php echo htmlspecialchars($id_orden); ?></span></span>
                </h2>
                <p class="text-gray-400 mt-2">Vista detallada de solo lectura para atención al cliente.</p>
            </div>
            
            <div class="mt-4 md:mt-0 flex space-x-3">
                <?php if ($rol == 1 || $rol == 3): ?>
                <a href="?p=editar_orden&id=<?php echo $id_orden; ?>" class="inline-flex items-center space-x-2 bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-lg border border-transparent shadow-lg shadow-blue-500/20 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    <span>Editar Orden</span>
                </a>
                <?php endif; ?>
                
                <a href="?p=listado_ordenes" class="inline-flex items-center space-x-2 bg-dark-800 hover:bg-dark-700 text-gray-300 px-4 py-2 rounded-lg border border-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    <span>Volver</span>
                </a>
            </div>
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

        <?php if (isset($orden) && $orden): ?>
            
            <div class="mb-8 flex items-center justify-center">
                <div class="bg-dark-900/80 border border-cyan-500/30 rounded-xl px-8 py-4 flex flex-col items-center shadow-lg shadow-cyan-500/10">
                    <span class="text-sm font-semibold text-gray-400 uppercase tracking-widest mb-1">Estado Actual</span>
                    <span class="text-2xl font-bold text-cyan-400"><?php echo htmlspecialchars($nombre_estado); ?></span>
                </div>
            </div>

            <?php if ($orden->id_estado == 2 && ($rol == 1 || $rol == 2)): ?>
            <div class="mb-8 bg-dark-800/80 border border-brand-500/30 p-6 rounded-xl shadow-lg relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-brand-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
                <h3 class="text-xl font-bold text-white mb-2 flex items-center space-x-2">
                    <svg class="w-6 h-6 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Decisión del Cliente</span>
                </h3>
                <p class="text-gray-400 text-sm mb-6">
                    El equipo se encuentra presupuestado por el técnico. Contacte al cliente vía WhatsApp o teléfono. Si el cliente acepta el presupuesto de <strong class="text-white">$<?php echo number_format($orden->presupuesto, 2); ?></strong>, la orden pasará a "En Reparación". Si lo rechaza, pasará a "Presupuesto Rechazado".
                </p>
                <div class="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-4">
                    <button type="button" onclick="document.getElementById('modalAceptar').classList.remove('hidden')" class="flex-1 bg-green-600 hover:bg-green-500 text-white font-semibold py-3 px-4 rounded-lg transition-all shadow-lg shadow-green-500/20 flex justify-center items-center space-x-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Aceptar Presupuesto</span>
                    </button>
                    <button type="button" onclick="document.getElementById('modalRechazar').classList.remove('hidden')" class="flex-1 bg-red-600 hover:bg-red-500 text-white font-semibold py-3 px-4 rounded-lg transition-all shadow-lg shadow-red-500/20 flex justify-center items-center space-x-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        <span>Rechazar Presupuesto</span>
                    </button>
                </div>
                
                <!-- Modal Aceptar -->
                <div id="modalAceptar" class="hidden fixed inset-0 z-50 overflow-y-auto">
                    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                            <div class="absolute inset-0 bg-gray-900 opacity-75"></div>
                        </div>
                        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                        <div class="inline-block align-bottom bg-dark-800 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-green-500/30">
                            <form action="?p=ver_orden&id=<?php echo $id_orden; ?>" method="POST">
                                <div class="bg-dark-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4 relative overflow-hidden">
                                    <div class="absolute -top-10 -right-10 w-32 h-32 bg-green-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>
                                    <div class="sm:flex sm:items-start relative z-10">
                                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-green-500/20 sm:mx-0 sm:h-10 sm:w-10">
                                            <svg class="h-6 w-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        </div>
                                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                            <h3 class="text-lg leading-6 font-medium text-white" id="modal-title">
                                                Confirmar Aceptación
                                            </h3>
                                            <div class="mt-2">
                                                <p class="text-sm text-gray-400">
                                                    ¿Está seguro que el cliente ha <strong class="text-green-400">ACEPTADO</strong> el presupuesto de $<?php echo number_format($orden->presupuesto, 2); ?>? La orden pasará a "En Reparación" y se notificará al técnico.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="bg-dark-900 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-gray-700">
                                    <button type="submit" name="accion" value="aceptar_presupuesto" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-green-600 text-base font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 sm:ml-3 sm:w-auto sm:text-sm">
                                        Sí, aceptar presupuesto
                                    </button>
                                    <button type="button" onclick="document.getElementById('modalAceptar').classList.add('hidden')" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-600 shadow-sm px-4 py-2 bg-dark-800 text-base font-medium text-gray-300 hover:bg-dark-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                        Cancelar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Modal Rechazar -->
                <div id="modalRechazar" class="hidden fixed inset-0 z-50 overflow-y-auto">
                    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                            <div class="absolute inset-0 bg-gray-900 opacity-75"></div>
                        </div>
                        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                        <div class="inline-block align-bottom bg-dark-800 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-red-500/30">
                            <form action="?p=ver_orden&id=<?php echo $id_orden; ?>" method="POST">
                                <div class="bg-dark-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4 relative overflow-hidden">
                                    <div class="absolute -top-10 -right-10 w-32 h-32 bg-red-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>
                                    <div class="sm:flex sm:items-start relative z-10">
                                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-500/20 sm:mx-0 sm:h-10 sm:w-10">
                                            <svg class="h-6 w-6 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                        </div>
                                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                            <h3 class="text-lg leading-6 font-medium text-white" id="modal-title">
                                                Confirmar Rechazo
                                            </h3>
                                            <div class="mt-2">
                                                <p class="text-sm text-gray-400">
                                                    ¿Está seguro que el cliente ha <strong class="text-red-400">RECHAZADO</strong> el presupuesto? La orden pasará a "Presupuesto Rechazado" y se notificará al técnico.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="bg-dark-900 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-gray-700">
                                    <button type="submit" name="accion" value="rechazar_presupuesto" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                                        Sí, rechazar presupuesto
                                    </button>
                                    <button type="button" onclick="document.getElementById('modalRechazar').classList.add('hidden')" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-600 shadow-sm px-4 py-2 bg-dark-800 text-base font-medium text-gray-300 hover:bg-dark-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                        Cancelar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
            <?php elseif (in_array($orden->id_estado, [4, 7]) && ($rol == 1 || $rol == 2)): ?>
            <div class="mb-8 bg-dark-800/80 border border-brand-500/30 p-6 rounded-xl shadow-lg relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-brand-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
                <h3 class="text-xl font-bold text-white mb-2 flex items-center space-x-2">
                    <svg class="w-6 h-6 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <span>Entrega de Equipo</span>
                </h3>
                <p class="text-gray-400 text-sm mb-6">
                    El equipo se encuentra <?php echo $orden->id_estado == 7 ? '<strong class="text-red-400">RECHAZADO</strong>' : '<strong class="text-white">FINALIZADO</strong>'; ?> y listo para entregar. Una vez que el cliente retire el dispositivo, confirme la entrega para cerrar el ciclo.
                </p>
                <div class="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-4">
                    <button type="button" onclick="document.getElementById('modalEntregar').classList.remove('hidden')" class="flex-1 bg-brand-600 hover:bg-brand-500 text-white font-semibold py-3 px-4 rounded-lg transition-all shadow-lg shadow-brand-500/20 flex justify-center items-center space-x-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Marcar como Entregado / Retirado</span>
                    </button>
                </div>
            </div>

            <!-- Modal Entregar -->
                <div id="modalEntregar" class="hidden fixed inset-0 z-50 overflow-y-auto">
                    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                        <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                            <div class="absolute inset-0 bg-gray-900 opacity-75"></div>
                        </div>
                        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                        <div class="inline-block align-bottom bg-dark-800 rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-brand-500/30">
                            <form action="?p=ver_orden&id=<?php echo $id_orden; ?>" method="POST">
                                <div class="bg-dark-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4 relative overflow-hidden">
                                    <div class="absolute -top-10 -right-10 w-32 h-32 bg-brand-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>
                                    <div class="sm:flex sm:items-start relative z-10">
                                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-brand-500/20 sm:mx-0 sm:h-10 sm:w-10">
                                            <svg class="h-6 w-6 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        </div>
                                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                            <h3 class="text-lg leading-6 font-medium text-white">
                                                Confirmar Entrega
                                            </h3>
                                            <div class="mt-2">
                                                <p class="text-sm text-gray-400">
                                                    ¿Está seguro de marcar este equipo como <strong class="text-brand-400">ENTREGADO/RETIRADO</strong> por el cliente?
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="bg-dark-900 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-gray-700">
                                    <button type="submit" name="accion" value="entregar_equipo" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-brand-600 text-base font-medium text-white hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 sm:ml-3 sm:w-auto sm:text-sm">
                                        Sí, entregar equipo
                                    </button>
                                    <button type="button" onclick="document.getElementById('modalEntregar').classList.add('hidden')" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-600 shadow-sm px-4 py-2 bg-dark-800 text-base font-medium text-gray-300 hover:bg-dark-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                        Cancelar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                
                <!-- Datos Cliente y Equipo -->
                <div class="bg-dark-800/50 p-6 rounded-xl border border-gray-700 shadow-inner h-full">
                    <h3 class="text-xl font-bold text-white flex items-center space-x-2 border-b border-gray-700 pb-3 mb-4">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        <span>Cliente y Dispositivo</span>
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

                <!-- Informe Técnico y Costos -->
                <div class="bg-dark-800/50 p-6 rounded-xl border border-gray-700 shadow-inner h-full flex flex-col space-y-6">
                    <h3 class="text-xl font-bold text-white flex items-center space-x-2 border-b border-gray-700 pb-3">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                        <span>Diagnóstico y Trabajo</span>
                    </h3>
                    
                    <div class="flex flex-col flex-grow space-y-4 text-sm">
                        <div class="flex flex-col">
                            <span class="text-gray-500 uppercase tracking-wider font-semibold text-xs">Diagnóstico Técnico</span>
                            <div class="mt-1 bg-dark-900 px-4 py-3 rounded-lg border border-gray-700 text-gray-300 min-h-[4rem]">
                                <?php echo $orden->diagnostico ? nl2br(htmlspecialchars($orden->diagnostico)) : '<span class="text-gray-600 italic">No diagnosticado aún.</span>'; ?>
                            </div>
                        </div>

                        <div class="flex flex-col">
                            <span class="text-gray-500 uppercase tracking-wider font-semibold text-xs">Reparación Realizada</span>
                            <div class="mt-1 bg-dark-900 px-4 py-3 rounded-lg border border-gray-700 text-gray-300 min-h-[4rem]">
                                <?php echo $orden->reparacion_realizada ? nl2br(htmlspecialchars($orden->reparacion_realizada)) : '<span class="text-gray-600 italic">Sin registros de trabajo.</span>'; ?>
                            </div>
                        </div>
                        
                        <div class="flex-grow"></div>
                        
                        <div class="flex flex-col bg-dark-900 p-4 rounded-xl border border-gray-700">
                            <span class="text-gray-500 uppercase tracking-wider font-semibold text-xs text-center mb-1">Presupuesto / Costo</span>
                            <span class="text-2xl text-center font-bold text-emerald-400">
                                <?php echo $orden->presupuesto ? '$' . number_format((float)$orden->presupuesto, 2) : '<span class="text-gray-600 italic text-lg">Pendiente</span>'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
