<?php
// Panel de control específico para técnicos, mostrando sus órdenes asignadas y tareas pendientes.
use App\Dao\DaoOrdenServicio;
use App\Dao\DaoHistorialEstado;
use App\Dao\DaoEstadoOrden;
use App\Dao\DaoNotificacion;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

// Validación de Perfil Funcional: Solo Admin (1) o Técnico (3)
$rol = $_SESSION['id_rol'] ?? 0;
if ($rol != 1 && $rol != 3) {
    header("Location: ?p=inicio");
    exit;
}

$id_tecnico_actual = $_SESSION['id_usuario'] ?? 0;

$mensajeExito = "";
$mensajeError = "";

// PROCESAMIENTO DE ACCIONES (Auto-asignación o Cambio de estado)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $accion = $_POST['accion'] ?? '';

        if ($accion === 'marcar_leida') {
            $id_notificacion = $_POST['id_notificacion'] ?? null;
            if ($id_notificacion) {
                DaoNotificacion::marcarComoLeida($id_notificacion, $id_tecnico_actual);
                $mensajeExito = "Notificación marcada como leída y eliminada de la lista.";
            }
        } else {
            $id_orden = $_POST['id_orden'] ?? null;

            if (!$id_orden) {
                throw new Exception("No se especificó la orden.", CodigoExcepcion::INFO);
            }

            $orden = DaoOrdenServicio::obtenerPorId($id_orden);
            if (!$orden) {
                throw new Exception("La orden especificada no existe.", CodigoExcepcion::INFO);
            }

            if ($accion === 'asignar') {
                if ($rol == 1) {
                    throw new Exception("Los administradores no pueden auto-asignarse órdenes.", CodigoExcepcion::INFO);
                }
                if ($orden->id_tecnico !== null) {
                    throw new Exception("Esta orden ya fue asignada a otro técnico.", CodigoExcepcion::INFO);
                }
                
                // Asignar al técnico actual (el estado permanece igual, no se cambia a En Presupuesto automáticamente)
                $orden->id_tecnico = $id_tecnico_actual;
                
                DaoOrdenServicio::actualizar($orden);
                // Solo registramos el historial de que el técnico tomó la orden, manteniendo el estado actual
                DaoHistorialEstado::registrarCambio($orden->id_orden, $orden->id_estado, $id_tecnico_actual);
                
                $mensajeExito = "¡Te has asignado la orden #{$orden->id_orden} exitosamente!";

            } elseif ($accion === 'cambiar_estado') {
                $nuevo_estado = $_POST['id_estado'] ?? null;
                if (!$nuevo_estado) {
                    throw new Exception("Debe seleccionar un nuevo estado.", CodigoExcepcion::INFO);
                }
                if ($orden->id_tecnico != $id_tecnico_actual) {
                    throw new Exception("No tienes permiso para cambiar el estado de una orden que no te pertenece.", CodigoExcepcion::INFO);
                }

                $orden->id_estado = $nuevo_estado;
                DaoOrdenServicio::actualizar($orden);
                DaoHistorialEstado::registrarCambio($orden->id_orden, $orden->id_estado, $id_tecnico_actual);

                $mensajeExito = "¡Estado de la orden #{$orden->id_orden} actualizado!";
            }
        }
    } catch (Exception $e) {
        if ($e->getCode() === CodigoExcepcion::INFO) {
            $mensajeError = $e->getMessage();
        } else {
            Logger::registrar($e->getMessage(), $e->getCode());
            $mensajeError = "Ocurrió un error inesperado al procesar la acción.";
        }
    }
}

// CARGA DE DATOS PARA LAS TABLAS
try {
    $notificaciones = DaoNotificacion::obtenerNoLeidas($id_tecnico_actual);
    $ordenesSinAsignar = DaoOrdenServicio::obtenerSinAsignar();
    
    if ($rol == 1) {
        $misOrdenes = DaoOrdenServicio::obtenerTodasAsignadas();
    } else {
        $misOrdenes = DaoOrdenServicio::obtenerPorTecnico($id_tecnico_actual);
    }
    
    // Cargar nombres de técnicos para admin
    $tecnicosNombres = [];
    if ($rol == 1) {
        $todosTecnicos = \App\Dao\DaoUsuario::obtenerTecnicos();
        foreach ($todosTecnicos as $t) {
            $tecnicosNombres[$t->id_usuario] = $t->nombre . ' ' . $t->apellido;
        }
    }

    // Fetch all states for display labels
    $todosLosEstados = DaoEstadoOrden::obtenerTodos();
    $mapaEstados = [];
    foreach ($todosLosEstados as $estado) {
        $mapaEstados[$estado->id_estado] = $estado->nombre_estado;
    }

} catch (Exception $e) {
    $ordenesSinAsignar = [];
    $misOrdenes = [];
    $mensajeError = "Error al cargar las órdenes: " . $e->getMessage();
}
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden">
    <div class="absolute -top-20 -left-20 w-64 h-64 bg-emerald-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    <div class="absolute -bottom-20 -right-20 w-64 h-64 bg-cyan-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span>Panel de Técnico (Dashboard)</span>
                </h2>
                <p class="text-gray-400 mt-2">Bienvenido, Técnico ID: <span class="font-mono text-yellow-400 bg-yellow-500/10 px-2 py-0.5 rounded border border-yellow-500/20"><?php echo $id_tecnico_actual; ?></span></p>
            </div>
            
            <div class="mt-4 md:mt-0 flex items-center space-x-4">
                <div class="relative group">
                    <button class="flex items-center space-x-2 bg-dark-800 hover:bg-dark-700 text-gray-300 px-4 py-2 rounded-lg border border-gray-700 transition-colors relative">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                        <span>Notificaciones</span>
                        <?php if (count($notificaciones) > 0): ?>
                            <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full shadow-lg border border-dark-900"><?php echo count($notificaciones); ?></span>
                        <?php endif; ?>
                    </button>
                    
                    <!-- Notificaciones Dropdown -->
                    <div class="absolute right-0 mt-2 w-80 bg-dark-800 rounded-xl shadow-2xl border border-gray-700 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50">
                        <div class="p-4 border-b border-gray-700 bg-dark-900/50 rounded-t-xl flex justify-between items-center">
                            <h3 class="text-white font-semibold">Tus Notificaciones</h3>
                            <span class="text-xs text-gray-400"><?php echo count($notificaciones); ?> nuevas</span>
                        </div>
                        <div class="max-h-64 overflow-y-auto">
                            <?php if (count($notificaciones) === 0): ?>
                                <div class="p-6 text-center text-gray-500">
                                    <svg class="w-8 h-8 mx-auto mb-2 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                    <p>No tienes notificaciones nuevas.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($notificaciones as $notif): ?>
                                    <div class="p-4 border-b border-gray-700/50 hover:bg-dark-700/50 transition-colors">
                                        <div class="flex items-start justify-between">
                                            <p class="text-sm text-gray-300 pr-4"><?php echo htmlspecialchars($notif['mensaje']); ?></p>
                                            <form method="POST" action="?p=panel_tecnico" class="flex-shrink-0">
                                                <input type="hidden" name="accion" value="marcar_leida">
                                                <input type="hidden" name="id_notificacion" value="<?php echo $notif['id_notificacion']; ?>">
                                                <button type="submit" class="text-gray-500 hover:text-brand-400 transition-colors" title="Marcar como leída">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                </button>
                                            </form>
                                        </div>
                                        <span class="text-xs text-gray-500 mt-2 block"><?php echo date('d/m/Y H:i', strtotime($notif['fecha'])); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <a href="?p=inicio" class="inline-flex items-center space-x-2 bg-dark-800 hover:bg-dark-700 text-gray-300 px-4 py-2 rounded-lg border border-gray-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    <span>Volver al Inicio</span>
                </a>
            </div>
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

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- TABLA 1: BANDEJA COMÚN -->
            <div class="bg-dark-800/60 rounded-xl border border-blue-500/30 overflow-hidden shadow-lg flex flex-col">
                <div class="bg-blue-500/10 border-b border-blue-500/20 px-6 py-4">
                    <h3 class="text-lg font-bold text-blue-400 flex items-center space-x-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                        <span>Equipos en Espera (Bandeja Común)</span>
                    </h3>
                </div>
                
                <div class="p-0 flex-grow">
                    <?php if (empty($ordenesSinAsignar)): ?>
                        <div class="flex flex-col items-center justify-center p-8 text-gray-500 h-full">
                            <svg class="w-12 h-12 mb-3 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7"></path></svg>
                            <p>No hay equipos en espera en este momento.</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-dark-900/50 text-gray-400 text-xs uppercase tracking-wider border-b border-gray-700/50">
                                        <th class="px-4 py-3 font-semibold text-center"># Orden</th>
                                        <th class="px-4 py-3 font-semibold">Falla Reportada</th>
                                        <th class="px-4 py-3 font-semibold text-center">Ingreso</th>
                                        <th class="px-4 py-3 font-semibold text-center">Acción</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-700/30 text-sm text-gray-300">
                                    <?php foreach ($ordenesSinAsignar as $ord): ?>
                                        <tr class="hover:bg-blue-500/5 transition-colors group">
                                            <td class="px-4 py-3 text-center text-white font-medium">#<?php echo $ord->id_orden; ?></td>
                                            <td class="px-4 py-3 max-w-[200px] md:max-w-xs">
                                                <div class="line-clamp-2" title="<?php echo htmlspecialchars($ord->falla_reportada); ?>">
                                                    <?php echo htmlspecialchars($ord->falla_reportada); ?>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-center whitespace-nowrap text-gray-400"><?php echo date('d/m/y', strtotime($ord->fecha_ingreso)); ?></td>
                                            <td class="px-4 py-3 text-center">
                                                <?php if ($rol != 1): ?>
                                                <form action="?p=panel_tecnico" method="POST" class="m-0">
                                                    <input type="hidden" name="accion" value="asignar">
                                                    <input type="hidden" name="id_orden" value="<?php echo $ord->id_orden; ?>">
                                                    <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white px-3 py-1.5 rounded text-xs font-bold transition-colors shadow shadow-blue-500/20 whitespace-nowrap">
                                                        Asignarme
                                                    </button>
                                                </form>
                                                <?php else: ?>
                                                    <span class="text-gray-500 text-xs italic">Solo Técnicos</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TABLA 2: MIS TRABAJOS -->
            <div class="bg-dark-800/60 rounded-xl border border-emerald-500/30 overflow-hidden shadow-lg flex flex-col">
                <div class="bg-emerald-500/10 border-b border-emerald-500/20 px-6 py-4">
                    <h3 class="text-lg font-bold text-emerald-400 flex items-center space-x-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path></svg>
                        <span><?php echo $rol == 1 ? 'Equipos en Proceso (Todos los Técnicos)' : 'Mis Equipos (En Proceso)'; ?></span>
                    </h3>
                </div>
                
                <div class="p-0 flex-grow">
                    <?php if (empty($misOrdenes)): ?>
                        <div class="flex flex-col items-center justify-center p-8 text-gray-500 h-full">
                            <svg class="w-12 h-12 mb-3 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                            <p>No tienes equipos asignados actualmente.</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-dark-900/50 text-gray-400 text-xs uppercase tracking-wider border-b border-gray-700/50">
                                        <th class="px-4 py-3 font-semibold text-center"># Orden</th>
                                        <th class="px-4 py-3 font-semibold">Falla Reportada</th>
                                        <?php if ($rol == 1): ?>
                                            <th class="px-4 py-3 font-semibold text-center">Técnico</th>
                                        <?php endif; ?>
                                        <th class="px-4 py-3 font-semibold text-center">Estado Actual</th>
                                        <th class="px-4 py-3 font-semibold text-center">Acción</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-700/30 text-sm text-gray-300">
                                    <?php foreach ($misOrdenes as $miOrd): ?>
                                        <tr class="hover:bg-emerald-500/5 transition-colors group">
                                            <td class="px-4 py-3 text-center text-white font-medium">#<?php echo $miOrd->id_orden; ?></td>
                                            <td class="px-4 py-3 max-w-[200px] md:max-w-xs">
                                                <div class="line-clamp-2" title="<?php echo htmlspecialchars($miOrd->falla_reportada); ?>">
                                                    <?php echo htmlspecialchars($miOrd->falla_reportada); ?>
                                                </div>
                                            </td>
                                            <?php if ($rol == 1): ?>
                                                <td class="px-4 py-3 text-center text-emerald-300 font-medium whitespace-nowrap">
                                                    <?php echo isset($tecnicosNombres[$miOrd->id_tecnico]) ? htmlspecialchars($tecnicosNombres[$miOrd->id_tecnico]) : 'Desconocido'; ?>
                                                </td>
                                            <?php endif; ?>
                                            <td class="px-4 py-3 text-center">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 whitespace-nowrap">
                                                    <?php echo isset($mapaEstados[$miOrd->id_estado]) ? htmlspecialchars($mapaEstados[$miOrd->id_estado]) : "Estado ID: {$miOrd->id_estado}"; ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <a href="?p=editar_orden&id=<?php echo $miOrd->id_orden; ?>" class="inline-flex items-center space-x-1 bg-emerald-600 hover:bg-emerald-500 text-white px-3 py-1.5 rounded text-xs font-bold transition-colors shadow shadow-emerald-500/20 whitespace-nowrap">
                                                    <span>Abrir</span>
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
