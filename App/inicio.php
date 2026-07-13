<?php
// App/inicio.php
use App\Dao\DaoOrdenServicio;

$rol = $_SESSION['id_rol'] ?? 0;
$cant_abandonadas = 0;
$ordenes_presupuesto = [];
$ordenes_finalizadas = [];

if ($rol == 1 || $rol == 2) {
    try {
        $abandonadas = DaoOrdenServicio::obtenerAbandonadas();
        $cant_abandonadas = count($abandonadas);
        
        // 2: En Presupuesto
        $ordenes_presupuesto = DaoOrdenServicio::obtenerPorEstados([2]);
        // 4: Finalizado, 7: Presupuesto Rechazado
        $ordenes_finalizadas = DaoOrdenServicio::obtenerPorEstados([4, 7]);
    } catch (Exception $e) {
        $cant_abandonadas = 0;
        $ordenes_presupuesto = [];
        $ordenes_finalizadas = [];
    }
}
?>

<div class="glass p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden">
    <!-- Decorative background glow -->
    <div class="absolute -top-10 -right-10 w-40 h-40 bg-blue-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20"></div>

    <div class="relative z-10">
        <h2 class="text-3xl font-bold text-white tracking-tight mb-2">Panel de Control</h2>
        <p class="text-gray-400">Bienvenido al Sistema SAT de gestión de reparaciones.</p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-8">
            <?php if ($rol == 1 || $rol == 2): ?>
                <!-- Tarjeta: Presupuestos a Informar -->
                <div class="bg-indigo-500/10 border border-indigo-500/30 rounded-xl p-6 relative overflow-hidden group">
                    <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-indigo-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20 group-hover:opacity-40 transition-opacity"></div>
                    <div class="relative z-10 flex flex-col h-full justify-between">
                        <div>
                            <h3 class="text-xl font-bold text-indigo-400 flex items-center space-x-2">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span>Avisar Presupuesto</span>
                            </h3>
                            <p class="text-indigo-100/80 mt-2">
                                Hay <strong class="text-white bg-indigo-500/20 px-2 py-0.5 rounded"><?php echo count($ordenes_presupuesto); ?> órdenes</strong> esperando que se le informe el presupuesto al cliente.
                            </p>
                        </div>
                        <div class="mt-4">
                            <a href="?p=listado_ordenes&search=En Presupuesto" class="inline-flex items-center space-x-2 bg-indigo-500/20 hover:bg-indigo-500/30 text-indigo-300 font-medium py-2 px-4 rounded-lg transition-all border border-indigo-500/20">
                                <span>Ver Órdenes</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Tarjeta: Equipos Listos para Retirar -->
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-xl p-6 relative overflow-hidden group">
                    <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-emerald-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20 group-hover:opacity-40 transition-opacity"></div>
                    <div class="relative z-10 flex flex-col h-full justify-between">
                        <div>
                            <h3 class="text-xl font-bold text-emerald-400 flex items-center space-x-2">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <span>Avisar Retiro</span>
                            </h3>
                            <p class="text-emerald-100/80 mt-2">
                                Hay <strong class="text-white bg-emerald-500/20 px-2 py-0.5 rounded"><?php echo count($ordenes_finalizadas); ?> equipos</strong> finalizados listos para ser entregados.
                            </p>
                        </div>
                        <div class="mt-4">
                            <a href="?p=listado_ordenes&search=Finalizado|Rechazado" class="inline-flex items-center space-x-2 bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 font-medium py-2 px-4 rounded-lg transition-all border border-emerald-500/20">
                                <span>Ver Órdenes</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($cant_abandonadas > 0 && ($rol == 1 || $rol == 2)): ?>
            <div class="mt-6 bg-amber-500/10 border border-amber-500/30 rounded-xl p-6 relative overflow-hidden group">
                <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-amber-500 rounded-full mix-blend-multiply filter blur-3xl opacity-20 group-hover:opacity-40 transition-opacity"></div>
                
                <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between">
                    <div>
                        <h3 class="text-xl font-bold text-amber-400 flex items-center space-x-2">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            <span>Alerta de Gestión: Equipos Abandonados</span>
                        </h3>
                        <p class="text-amber-100/80 mt-2">
                            Hay <strong class="text-white bg-amber-500/20 px-2 py-0.5 rounded"><?php echo $cant_abandonadas; ?> equipos</strong> que llevan más de 90 días en el taller sin ser retirados.
                        </p>
                    </div>
                    <div class="mt-4 md:mt-0">
                        <a href="?p=equipos_abandonados" class="inline-flex items-center space-x-2 bg-amber-500 hover:bg-amber-400 text-dark-900 font-bold py-2.5 px-6 rounded-lg transition-all duration-200 transform hover:scale-[1.02] shadow-lg shadow-amber-500/30">
                            <span>Ver Equipos Abandonados</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>