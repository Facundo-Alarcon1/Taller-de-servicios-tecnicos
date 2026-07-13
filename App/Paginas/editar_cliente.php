<?php
// Controlador/Vista que permite modificar los datos personales y de contacto de un cliente existente.
use App\Dao\DaoCliente;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

$rol = $_SESSION['id_rol'] ?? 0;
if ($rol != 1 && $rol != 2) {
    header("Location: ?p=inicio");
    exit;
}

$mensajeExito = "";
$mensajeError = "";

$id_cliente = $_GET['id'] ?? null;
if (!$id_cliente) {
    header("Location: ?p=listado_clientes");
    exit;
}

try {
    $cliente = DaoCliente::obtenerPorId($id_cliente);
    if (!$cliente) {
        throw new Exception("Cliente no encontrado.", CodigoExcepcion::INFO);
    }
} catch (Exception $e) {
    $mensajeError = $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $cliente->nombre = trim($_POST['nombre'] ?? '');
        $cliente->apellido = trim($_POST['apellido'] ?? '');
        $cliente->telefono = trim($_POST['telefono'] ?? '');
        $cliente->email = trim($_POST['email'] ?? '');
        $cliente->calle = trim($_POST['calle'] ?? '');
        $cliente->altura = trim($_POST['altura'] ?? '');

        if ($cliente->nombre === '' || $cliente->apellido === '') {
            throw new Exception("El nombre y apellido no pueden estar vacíos o contener solo espacios.", CodigoExcepcion::INFO);
        }

        if (strlen($cliente->nombre) > 50 || strlen($cliente->apellido) > 50) throw new Exception("El nombre o apellido excede la longitud máxima permitida (50).", CodigoExcepcion::INFO);
        if (strlen($cliente->telefono) > 20) throw new Exception("El teléfono excede la longitud máxima permitida.", CodigoExcepcion::INFO);


        DaoCliente::actualizar($cliente);
        $mensajeExito = "¡Datos del cliente actualizados correctamente!";
    } catch (Exception $e) {
        if ($e->getCode() === CodigoExcepcion::INFO) {
            $mensajeError = $e->getMessage();
        } else {
            Logger::registrar($e->getMessage(), $e->getCode());
            $mensajeError = "Ocurrió un error inesperado al actualizar el cliente.";
        }
    }
}
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden max-w-3xl mx-auto">
    <div class="absolute -top-20 -left-20 w-64 h-64 bg-cyan-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    <div class="absolute -bottom-20 -right-20 w-64 h-64 bg-blue-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    <span>Editar Cliente</span>
                </h2>
                <p class="text-gray-400 mt-2">Actualice la información personal y de contacto del cliente.</p>
            </div>
            
            <a href="?p=listado_clientes" class="mt-4 md:mt-0 inline-flex items-center space-x-2 bg-dark-800 hover:bg-dark-700 text-gray-300 px-4 py-2 rounded-lg border border-gray-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                <span>Volver al Listado</span>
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

        <?php if (isset($cliente) && $cliente): ?>
            <div class="bg-dark-800/50 p-6 md:p-8 rounded-xl border border-cyan-500/30 shadow-inner">
                <form action="?p=editar_cliente&id=<?php echo $id_cliente; ?>" method="POST" class="space-y-6">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Nombre <span class="text-red-400">*</span></label>
                            <input type="text" name="nombre" value="<?php echo htmlspecialchars($cliente->nombre); ?>" required maxlength="50" pattern="^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$" title="Solo letras y espacios" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all placeholder-gray-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Apellido <span class="text-red-400">*</span></label>
                            <input type="text" name="apellido" value="<?php echo htmlspecialchars($cliente->apellido); ?>" required maxlength="50" pattern="^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$" title="Solo letras y espacios" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all placeholder-gray-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Teléfono (WhatsApp)</label>
                            <input type="text" name="telefono" value="<?php echo htmlspecialchars($cliente->telefono); ?>" maxlength="20" pattern="^\+?[0-9\s\-]+$" title="Puede incluir números, espacios, guiones y un + al inicio" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all placeholder-gray-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Email</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($cliente->email); ?>" maxlength="100" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all placeholder-gray-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-300 mb-1">Calle</label>
                            <input type="text" name="calle" value="<?php echo htmlspecialchars($cliente->calle); ?>" maxlength="100" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all placeholder-gray-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Altura</label>
                            <input type="text" name="altura" value="<?php echo htmlspecialchars($cliente->altura); ?>" maxlength="10" pattern="^[0-9a-zA-Z\s]+$" title="Letras y números" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all placeholder-gray-500">
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-gray-700/50">
                        <button type="submit" class="bg-cyan-600 hover:bg-cyan-500 text-white font-bold py-3 px-8 rounded-lg shadow-lg shadow-cyan-500/30 transition-all duration-200 transform hover:scale-[1.02] flex items-center space-x-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                            <span>Guardar Cambios</span>
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
