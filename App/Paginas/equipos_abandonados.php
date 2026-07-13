<?php
// Vista que muestra la lista de dispositivos que llevan mucho tiempo sin ser retirados por el cliente.
use App\Dao\DaoOrdenServicio;
use App\Dao\DaoCliente;
use App\Dao\DaoDispositivo;
use App\Herramientas\CodigoExcepcion;

// Accesible por Admin (1) y Recepcionista (2)
$rol = $_SESSION['id_rol'] ?? 0;
if ($rol != 1 && $rol != 2) {
    header("Location: ?p=inicio");
    exit;
}

$mensajeError = "";
$abandonadas = [];

try {
    $abandonadas = DaoOrdenServicio::obtenerAbandonadas();
} catch (Exception $e) {
    $mensajeError = "No se pudieron cargar las órdenes abandonadas: " . $e->getMessage();
}

// Estados hardcodeados o traidos de DB
$estadosDisponibles = [
    1 => 'Ingresado',
    2 => 'En Presupuesto',
    3 => 'En Reparación',
    4 => 'Finalizado',
    5 => 'Retirado / Entregado',
    6 => 'Esperando Repuestos'
];
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden">
    <div class="absolute -top-20 -left-20 w-64 h-64 bg-red-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <span>Equipos Abandonados (> 90 Días)</span>
                </h2>
                <p class="text-gray-400 mt-2">Órdenes que llevan más de 90 días desde su ingreso y aún no han sido retiradas.</p>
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

        <div class="bg-dark-800/50 rounded-xl border border-gray-700 overflow-hidden shadow-inner">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-dark-900/80 text-gray-400 text-sm uppercase tracking-wider border-b border-gray-700">
                            <th class="px-6 py-4 font-semibold"># Orden</th>
                            <th class="px-6 py-4 font-semibold">Fecha Ingreso</th>
                            <th class="px-6 py-4 font-semibold">Cliente</th>
                            <th class="px-6 py-4 font-semibold">Dispositivo (S/N)</th>
                            <th class="px-6 py-4 font-semibold text-center">Estado Actual</th>
                            <th class="px-6 py-4 font-semibold text-center">Días en Taller</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700/50 text-gray-300">
                        <?php if (empty($abandonadas)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                    <svg class="w-12 h-12 mx-auto text-gray-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    No hay equipos abandonados registrados en este momento.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($abandonadas as $ord): 
                                try {
                                    $cliente = DaoCliente::obtenerPorId($ord->id_cliente);
                                    $clienteNombre = $cliente ? ($cliente->nombre . ' ' . $cliente->apellido) : 'Desconocido';
                                    
                                    $dispositivo = DaoDispositivo::obtenerPorId($ord->id_dispositivo);
                                    $dispInfo = $dispositivo ? $dispositivo->nro_serie_imei : 'Desconocido';
                                    
                                    $fecha_ingreso = new DateTime($ord->fecha_ingreso);
                                    $ahora = new DateTime();
                                    $dias = $ahora->diff($fecha_ingreso)->days;

                                } catch (Exception $e) {
                                    $clienteNombre = 'Error de carga';
                                    $dispInfo = 'Error de carga';
                                    $dias = '?';
                                }
                            ?>
                                <tr class="hover:bg-dark-700/30 transition-colors group">
                                    <td class="px-6 py-4 whitespace-nowrap text-white font-medium">#<?php echo $ord->id_orden; ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-red-400 font-medium"><?php echo date('d/m/Y', strtotime($ord->fecha_ingreso)); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($clienteNombre); ?></td>
                                    <td class="px-6 py-4 font-mono text-sm text-gray-400"><?php echo htmlspecialchars($dispInfo); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-800 text-gray-300 border border-gray-600">
                                            <?php echo isset($estadosDisponibles[$ord->id_estado]) ? $estadosDisponibles[$ord->id_estado] : "Estado ID: {$ord->id_estado}"; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-red-500/20 text-red-400 border border-red-500/30 group-hover:bg-red-500/30 transition-colors">
                                            <?php echo $dias; ?> días
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
