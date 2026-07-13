<?php
// Vista que muestra una tabla con todas las órdenes de servicio y su estado actual.
// App/Paginas/listado_ordenes.php

use App\Dao\DaoOrdenServicio;
use App\Dao\DaoEstadoOrden;
use App\Dao\DaoDispositivo;
use App\Dao\DaoCliente;

// Solo pueden acceder Administradores (1) y Recepcionistas (2), o tal vez Técnicos (3).
// Como es un listado general, dejamos que accedan todos.
$rol = $_SESSION['id_rol'] ?? 0;
if ($rol != 1 && $rol != 2 && $rol != 3) {
    header("Location: ?p=inicio");
    exit;
}

$searchParams = $_GET['search'] ?? '';

try {
    $ordenes = DaoOrdenServicio::obtenerTodas();
    
    // Obtener todos los estados para mapear ID -> Nombre
    $todosLosEstados = DaoEstadoOrden::obtenerTodos();
    $mapaEstados = [];
    foreach ($todosLosEstados as $estado) {
        $mapaEstados[$estado->id_estado] = $estado->nombre_estado;
    }

    // Obtener todos los clientes para mapear ID -> Nombre Completo
    $todosLosClientes = DaoCliente::obtenerTodos();
    $mapaClientes = [];
    foreach ($todosLosClientes as $cli) {
        $mapaClientes[$cli->id_cliente] = $cli->nombre . ' ' . $cli->apellido;
    }

} catch (Exception $e) {
    $ordenes = [];
    $mapaEstados = [];
    $mapaClientes = [];
    $mensajeError = "No se pudo cargar el listado de órdenes.";
}
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden">
    <div class="absolute -top-20 -right-20 w-64 h-64 bg-purple-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    <div class="absolute -bottom-20 -left-20 w-64 h-64 bg-blue-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                    <span>Listado de Órdenes</span>
                </h2>
                <p class="text-gray-400 mt-2">Consulte el historial y estado de todas las reparaciones registradas.</p>
            </div>
            
            <div class="mt-4 md:mt-0 flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-4">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input type="text" id="buscadorOrdenes" placeholder="Buscar orden o cliente..." class="bg-dark-900 border border-gray-600 text-white text-sm rounded-lg focus:ring-purple-500 focus:border-purple-500 block w-full pl-10 p-2.5 transition-colors placeholder-gray-500">
                </div>

                <?php if ($rol == 1 || $rol == 2): ?>
                <a href="?p=cargar_orden" class="inline-flex items-center justify-center space-x-2 bg-purple-600 hover:bg-purple-500 text-white font-semibold px-5 py-2.5 rounded-lg shadow-lg shadow-purple-500/20 transition-all duration-200 transform hover:scale-[1.02]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    <span>Nueva Orden</span>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($mensajeError)): ?>
            <div class="mb-6 bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg flex items-center space-x-3 text-sm">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span><?php echo htmlspecialchars($mensajeError); ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-dark-800/50 rounded-xl border border-gray-700 shadow-inner overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse" id="tablaOrdenes">
                    <thead>
                        <tr class="bg-dark-900/80 border-b border-gray-700 text-gray-400 text-sm uppercase tracking-wider">
                            <th class="p-4 font-semibold text-center w-24"># Orden</th>
                            <th class="p-4 font-semibold text-center">Fecha Ingreso</th>
                            <th class="p-4 font-semibold">Cliente</th>
                            <th class="p-4 font-semibold">Falla Reportada</th>
                            <th class="p-4 font-semibold text-center">Estado</th>
                            <th class="p-4 font-semibold text-center w-28">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700/50 text-gray-300">
                        <?php if (empty($ordenes)): ?>
                            <tr id="filaVacia">
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                    <svg class="w-12 h-12 mx-auto text-gray-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                    No hay órdenes registradas.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ordenes as $ord): 
                                $nombreCliente = $mapaClientes[$ord->id_cliente] ?? 'Cliente Desconocido';
                                $nombreEstado = $mapaEstados[$ord->id_estado] ?? 'Estado ' . $ord->id_estado;
                                // Atributo para buscar fácilmente en minúsculas
                                $terminosBusqueda = strtolower($ord->id_orden . ' ' . $nombreCliente . ' ' . $ord->falla_reportada . ' ' . $nombreEstado);
                            ?>
                                <tr class="hover:bg-dark-700/30 transition-colors group fila-orden" data-search="<?php echo htmlspecialchars($terminosBusqueda); ?>">
                                    <td class="p-4 text-center">
                                        <span class="px-2 py-1 bg-dark-900 text-purple-400 rounded text-xs font-bold border border-purple-500/30">#<?php echo $ord->id_orden; ?></span>
                                    </td>
                                    <td class="p-4 text-center whitespace-nowrap text-sm text-gray-400">
                                        <?php echo date('d/m/Y H:i', strtotime($ord->fecha_ingreso)); ?>
                                    </td>
                                    <td class="p-4 text-sm font-medium text-gray-200">
                                        <?php echo htmlspecialchars($nombreCliente); ?>
                                    </td>
                                    <td class="p-4 text-sm">
                                        <p class="text-white font-medium line-clamp-2" title="<?php echo htmlspecialchars($ord->falla_reportada); ?>">
                                            <?php echo htmlspecialchars($ord->falla_reportada); ?>
                                        </p>
                                    </td>
                                    <td class="p-4 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-500/10 text-purple-400 border border-purple-500/20 whitespace-nowrap">
                                            <?php echo htmlspecialchars($nombreEstado); ?>
                                        </span>
                                    </td>
                                    <td class="p-4 text-center">
                                        <a href="?p=ver_orden&id=<?php echo $ord->id_orden; ?>" class="inline-flex items-center justify-center bg-purple-500/10 text-purple-400 hover:bg-purple-500/20 hover:text-purple-300 px-3 py-1.5 rounded-lg text-sm font-medium transition-colors border border-purple-500/20">
                                            <span>Ver</span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="filaSinResultados" class="hidden">
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                    No se encontraron órdenes que coincidan con la búsqueda.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputBuscador = document.getElementById('buscadorOrdenes');
    if (!inputBuscador) return;

    function filtrarFilas(texto) {
        const terminos = texto.toLowerCase().split('|').map(t => t.trim()).filter(t => t.length > 0);
        const filas = document.querySelectorAll('.fila-orden');
        let coincidencias = 0;

        filas.forEach(fila => {
            const contenido = fila.getAttribute('data-search');
            let coincide = false;
            
            if (terminos.length === 0) {
                coincide = true;
            } else {
                coincide = terminos.some(term => contenido.includes(term));
            }

            if (coincide) {
                fila.style.display = '';
                coincidencias++;
            } else {
                fila.style.display = 'none';
            }
        });

        const filaSinResultados = document.getElementById('filaSinResultados');
        if (filaSinResultados) {
            if (coincidencias === 0 && textoBusqueda !== '') {
                filaSinResultados.classList.remove('hidden');
            } else {
                filaSinResultados.classList.add('hidden');
            }
        }
    }

    inputBuscador.addEventListener('input', function(e) {
        filtrarFilas(e.target.value);
    });

    // Auto-completar desde los parametros GET si existe
    <?php if (!empty($searchParams)): ?>
        inputBuscador.value = <?php echo json_encode($searchParams); ?>;
        filtrarFilas(inputBuscador.value);
    <?php endif; ?>
});
</script>
