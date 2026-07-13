<?php
// Vista que muestra una tabla con todos los dispositivos registrados en el sistema.
use App\Dao\DaoDispositivo;
use App\Herramientas\CodigoExcepcion;

// Solo Administrador (1) y Recepcionista (2)
$rol = $_SESSION['id_rol'] ?? 0;
if ($rol != 1 && $rol != 2) {
    header("Location: ?p=inicio");
    exit;
}

$mensajeError = "";

try {
    $dispositivos = DaoDispositivo::obtenerTodosConDatos();
} catch (Exception $e) {
    $dispositivos = [];
    $mensajeError = "No se pudo cargar la lista de dispositivos: " . $e->getMessage();
}
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden">
    <div class="absolute -top-20 -left-20 w-64 h-64 bg-emerald-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    <span>Gestión de Dispositivos</span>
                </h2>
                <p class="text-gray-400 mt-2">Busca y edita los datos técnicos de cualquier dispositivo ingresado al taller.</p>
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
                            <th class="px-6 py-4 font-semibold">ID</th>
                            <th class="px-6 py-4 font-semibold">Nro Serie / IMEI</th>
                            <th class="px-6 py-4 font-semibold">Cliente</th>
                            <th class="px-6 py-4 font-semibold">Tags</th>
                            <th class="px-6 py-4 font-semibold">Estado Ingreso</th>
                            <th class="px-6 py-4 font-semibold text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700/50 text-gray-300">
                        <?php if (empty($dispositivos)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                    <svg class="w-12 h-12 mx-auto text-gray-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                    No hay dispositivos registrados.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dispositivos as $disp): ?>
                                <tr class="hover:bg-dark-700/30 transition-colors group">
                                    <td class="px-6 py-4 whitespace-nowrap text-white font-medium">#<?php echo $disp->id_dispositivo; ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap font-mono text-emerald-400 font-medium"><?php echo htmlspecialchars($disp->nro_serie_imei); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($disp->cliente_nombre_completo ?? 'Desconocido'); ?></td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-dark-900 text-gray-400 border border-gray-700">
                                            <?php echo htmlspecialchars($disp->tags); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars($disp->estado_ingreso); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <a href="?p=editar_dispositivo&id=<?php echo $disp->id_dispositivo; ?>" class="inline-flex items-center space-x-1 bg-amber-500/10 text-amber-500 hover:bg-amber-500 hover:text-dark-900 px-3 py-1.5 rounded-lg text-sm font-medium transition-colors border border-amber-500/20">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            <span>Editar</span>
                                        </a>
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
