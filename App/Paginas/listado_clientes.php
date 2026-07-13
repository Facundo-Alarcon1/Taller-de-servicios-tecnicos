<?php
// Vista que muestra una tabla con todos los clientes registrados y permite buscar o filtrarlos.
use App\Dao\DaoCliente;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

// Validación de Perfil Funcional: Solo Admin (1) o Recepcionista (2)
$rol = $_SESSION['id_rol'] ?? 0;
if ($rol != 1 && $rol != 2) {
    header("Location: ?p=inicio");
    exit;
}

$mensajeExito = "";
$mensajeError = "";

// Procesar eliminación lógica
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar') {
    try {
        $id_cliente = $_POST['id_cliente'] ?? null;
        if (!$id_cliente) {
            throw new Exception("No se especificó el cliente a eliminar.", CodigoExcepcion::INFO);
        }

        DaoCliente::eliminar($id_cliente);
        $mensajeExito = "Cliente dado de baja exitosamente.";
    } catch (Exception $e) {
        if ($e->getCode() === CodigoExcepcion::INFO) {
            $mensajeError = $e->getMessage();
        } else {
            Logger::registrar($e->getMessage(), $e->getCode());
            $mensajeError = "Ocurrió un error inesperado al intentar dar de baja el cliente.";
        }
    }
}

// Cargar clientes
try {
    $clientes = DaoCliente::obtenerTodos();
} catch (Exception $e) {
    $clientes = [];
    $mensajeError = "No se pudo cargar la lista de clientes: " . $e->getMessage();
}
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden">
    <div class="absolute -top-20 -right-20 w-64 h-64 bg-indigo-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    <div class="absolute -bottom-20 -left-20 w-64 h-64 bg-purple-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <span>Gestión de Clientes</span>
                </h2>
                <p class="text-gray-400 mt-2">Administre la base de datos de clientes del sistema.</p>
            </div>
            
            <a href="?p=alta_cliente" class="mt-4 md:mt-0 inline-flex items-center space-x-2 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold px-5 py-2.5 rounded-lg shadow-lg shadow-emerald-500/20 transition-all duration-200 transform hover:scale-[1.02]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                <span>Nuevo Cliente</span>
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
                        <th class="p-4 font-semibold text-center">ID</th>
                        <th class="p-4 font-semibold">Documento</th>
                        <th class="p-4 font-semibold">Nombre y Apellido</th>
                        <th class="p-4 font-semibold">Teléfono</th>
                        <th class="p-4 font-semibold">Email</th>
                        <th class="p-4 font-semibold text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/50">
                    <?php if (empty($clientes)): ?>
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-400">
                                <div class="flex flex-col items-center justify-center space-y-3">
                                    <svg class="w-12 h-12 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                    <span class="text-lg font-medium">No hay clientes activos en este momento.</span>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clientes as $cli): ?>
                            <tr class="hover:bg-dark-700/30 transition-colors group">
                                <td class="p-4 text-center">
                                    <span class="px-2 py-1 bg-dark-900 text-gray-400 rounded text-xs font-mono border border-gray-700"><?php echo $cli->id_cliente; ?></span>
                                </td>
                                <td class="p-4 text-gray-300 font-medium">
                                    <?php echo htmlspecialchars($cli->nro_documento); ?>
                                </td>
                                <td class="p-4 text-white font-medium">
                                    <?php echo htmlspecialchars($cli->nombre . ' ' . $cli->apellido); ?>
                                </td>
                                <td class="p-4 text-gray-300">
                                    <?php echo htmlspecialchars($cli->telefono); ?>
                                </td>
                                <td class="p-4 text-gray-400 text-sm">
                                    <?php echo htmlspecialchars($cli->email); ?>
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center justify-center space-x-2 opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity">
                                        <a href="?p=editar_cliente&id=<?php echo $cli->id_cliente; ?>" class="p-2 bg-blue-500/10 text-blue-400 hover:bg-blue-500/20 hover:text-blue-300 rounded-lg transition-colors" title="Editar">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        </a>
                                        
                                        <form action="?p=listado_clientes" method="POST" class="m-0" onsubmit="return confirm('¿Estás seguro de que quieres eliminar a este cliente? Esta acción es irreversible si no tiene órdenes.');">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id_cliente" value="<?php echo $cli->id_cliente; ?>">
                                            <button type="submit" class="p-2 bg-red-500/10 text-red-400 hover:bg-red-500/20 hover:text-red-300 rounded-lg transition-colors" title="Eliminar">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </form>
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
