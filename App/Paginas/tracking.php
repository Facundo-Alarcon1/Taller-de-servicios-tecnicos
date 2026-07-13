<?php
// Vista pública para que el cliente consulte el estado de su orden utilizando su número de seguimiento.
use App\Dao\DaoOrdenServicio;
use App\Dao\DaoCliente;
use App\Dao\DaoHistorialEstado;
use App\Dao\DaoEstadoOrden;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

$mensajeError = "";
$historial = [];
$orden_encontrada = null;
$cliente_encontrado = null;

// Traemos los estados dinámicamente desde la base de datos
$estadosBD = DaoEstadoOrden::obtenerTodos();
$estadosDisponibles = [];
foreach ($estadosBD as $est) {
    $estadosDisponibles[$est->id_estado] = $est->nombre_estado;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nro_documento = trim($_POST['nro_documento'] ?? '');
    $id_orden = trim($_POST['id_orden'] ?? '');

    try {
        if (empty($nro_documento) || empty($id_orden)) {
            throw new Exception("Debe ingresar su número de documento y el número de orden.", CodigoExcepcion::INFO);
        }

        $orden = DaoOrdenServicio::obtenerPorId($id_orden);
        if (!$orden) {
            throw new Exception("No existe ninguna orden de servicio con ese número.", CodigoExcepcion::INFO);
        }

        $cliente = DaoCliente::obtenerPorId($orden->id_cliente);
        if (!$cliente || $cliente->nro_documento !== $nro_documento) {
            throw new Exception("El número de documento no coincide con el cliente asociado a esta orden.", CodigoExcepcion::INFO);
        }

        $orden_encontrada = $orden;
        $cliente_encontrado = $cliente;
        $historial = DaoHistorialEstado::obtenerPorOrden($id_orden);

    } catch (Exception $e) {
        $mensajeError = $e->getMessage();
    }
}
?>

<div class="max-w-2xl w-full mx-auto mt-10 glass rounded-2xl shadow-2xl p-8 border border-gray-700/50 relative overflow-hidden">
    <div class="absolute -top-20 -left-20 w-64 h-64 bg-emerald-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    <div class="relative z-10">
        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-white tracking-tight">Seguimiento de Reparación</h2>
            <p class="text-gray-400 mt-2">Consulte el estado actual de su equipo de manera rápida y segura.</p>
        </div>

        <?php if ($mensajeError): ?>
            <div class="mb-6 bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg flex items-center space-x-3 text-sm">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span><?php echo htmlspecialchars($mensajeError); ?></span>
            </div>
        <?php endif; ?>

        <form action="?p=tracking" method="POST" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="nro_documento" class="block text-sm font-medium text-gray-300 mb-1">Número de Documento (DNI)</label>
                    <input type="text" name="nro_documento" id="nro_documento" required 
                           class="w-full bg-dark-800/50 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all placeholder-gray-500"
                           placeholder="Ej: 12345678"
                           value="<?php echo htmlspecialchars($_POST['nro_documento'] ?? ''); ?>">
                </div>
                
                <div>
                    <label for="id_orden" class="block text-sm font-medium text-gray-300 mb-1">Nro. Orden de Servicio</label>
                    <input type="text" inputmode="numeric" pattern="\d*" name="id_orden" id="id_orden" required 
                           class="w-full bg-dark-800/50 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all placeholder-gray-500"
                           placeholder="Ej: 1042"
                           value="<?php echo htmlspecialchars($_POST['id_orden'] ?? ''); ?>">
                </div>
            </div>

            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-500 text-white font-semibold py-3 px-4 rounded-lg transition-all duration-200 transform hover:scale-[1.01] shadow-lg shadow-emerald-500/30">
                Consultar Estado
            </button>
        </form>

        <?php if ($orden_encontrada): ?>
            <div class="mt-10 pt-8 border-t border-gray-700/50">
                <h3 class="text-xl font-bold text-white mb-6 flex items-center space-x-2">
                    <svg class="w-6 h-6 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Resultados de la Búsqueda</span>
                </h3>
                
                <div class="bg-dark-800/80 rounded-xl p-6 border border-emerald-500/30 mb-8 shadow-inner">
                    <p class="text-lg text-white font-medium mb-4">Hola, <?php echo htmlspecialchars($cliente_encontrado->nombre); ?> 👋</p>
                    <div class="flex items-center justify-between bg-dark-900/50 rounded-lg p-4 mb-4 border border-gray-700">
                        <span class="text-gray-400">Estado actual:</span>
                        <span class="text-lg font-bold px-4 py-1 rounded-full bg-emerald-500/20 text-emerald-400 border border-emerald-500/50">
                            <?php echo isset($estadosDisponibles[$orden_encontrada->id_estado]) ? $estadosDisponibles[$orden_encontrada->id_estado] : "Estado ID: {$orden_encontrada->id_estado}"; ?>
                        </span>
                    </div>
                    
                    <div class="space-y-4">
                        <div>
                            <h4 class="text-sm font-semibold text-gray-400 uppercase tracking-wider">Falla Reportada Inicialmente</h4>
                            <p class="text-gray-200 mt-1"><?php echo nl2br(htmlspecialchars($orden_encontrada->falla_reportada)); ?></p>
                        </div>
                        
                        <?php if ($orden_encontrada->diagnostico): ?>
                            <div>
                                <h4 class="text-sm font-semibold text-gray-400 uppercase tracking-wider">Diagnóstico del Técnico</h4>
                                <p class="text-gray-200 mt-1"><?php echo nl2br(htmlspecialchars($orden_encontrada->diagnostico)); ?></p>
                            </div>
                        <?php endif; ?>

                        <?php if ($orden_encontrada->presupuesto): ?>
                            <div>
                                <h4 class="text-sm font-semibold text-gray-400 uppercase tracking-wider">Presupuesto / Costo</h4>
                                <p class="text-emerald-400 font-bold text-xl mt-1">$<?php echo htmlspecialchars($orden_encontrada->presupuesto); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="relative">
                    <h4 class="text-lg font-bold text-white mb-6">Línea de Tiempo (Historial)</h4>
                    <?php if (!empty($historial)): ?>
                        <div class="space-y-6 relative before:absolute before:inset-0 before:ml-5 before:-translate-x-px md:before:mx-auto md:before:translate-x-0 before:h-full before:w-0.5 before:bg-gradient-to-b before:from-transparent before:via-gray-600 before:to-transparent">
                            <?php foreach ($historial as $evento): ?>
                                <div class="relative flex items-center justify-between md:justify-normal md:odd:flex-row-reverse group is-active">
                                    <div class="flex items-center justify-center w-10 h-10 rounded-full border border-gray-600 bg-dark-800 text-gray-400 group-[.is-active]:text-emerald-400 group-[.is-active]:border-emerald-500/50 group-[.is-active]:bg-emerald-500/10 shrink-0 md:order-1 md:group-odd:-translate-x-1/2 md:group-even:translate-x-1/2 shadow">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                    </div>
                                    <div class="w-[calc(100%-4rem)] md:w-[calc(50%-2.5rem)] p-4 rounded-lg bg-dark-800/50 border border-gray-700 shadow-sm">
                                        <div class="flex items-center justify-between mb-1">
                                            <div class="font-bold text-gray-200"><?php echo isset($estadosDisponibles[$evento['id_estado']]) ? $estadosDisponibles[$evento['id_estado']] : "Estado {$evento['id_estado']}"; ?></div>
                                            <time class="text-xs font-medium text-emerald-400/80"><?php echo date('d/m/Y H:i', strtotime($evento['fecha_hora'])); ?></time>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-6 bg-dark-800/50 rounded-lg border border-gray-700 border-dashed">
                            <p class="text-gray-400">No hay historial registrado aún.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Enlace discreto al login para el personal -->
        <div class="mt-8 pt-4 border-t border-gray-700/30 text-center">
            <a href="?p=login" class="text-xs text-gray-600 hover:text-gray-400 transition-colors">Acceso Restringido</a>
        </div>
    </div>
</div>
