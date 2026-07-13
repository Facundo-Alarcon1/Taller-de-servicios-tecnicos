<?php
// Controlador/Vista que maneja el formulario para registrar un nuevo cliente.
use App\Dao\DaoCliente;
use App\Dao\DaoPais;
use App\Dao\DaoTipoDocumento;
use App\Modelo\Cliente;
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

// 1. PROCESAMIENTO DEL FORMULARIO A SÍ MISMO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id_tipo_doc = $_POST['id_tipo_doc'] ?? null;
        $nro_documento = $_POST['nro_documento'] ?? null;
        $nombre = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? null;
        $telefono = trim($_POST['telefono'] ?? '');
        $id_ciudad = $_POST['id_ciudad'] ?? null;
        $calle = trim($_POST['calle'] ?? '');
        $altura = trim($_POST['altura'] ?? '');

        // Validaciones en servidor
        if (!$id_tipo_doc || !$nro_documento || !$nombre || !$apellido || !$email || !$fecha_nacimiento || !$id_ciudad || !$calle || !$altura) {
            throw new Exception("Por favor complete todos los campos obligatorios.", CodigoExcepcion::INFO);
        }

        if (strlen($nro_documento) < 6 || strlen($nro_documento) > 20) throw new Exception("El número de documento debe tener entre 6 y 20 caracteres.", CodigoExcepcion::INFO);
        if (strlen($nombre) > 50 || strlen($apellido) > 50) throw new Exception("El nombre o apellido excede la longitud máxima permitida (50).", CodigoExcepcion::INFO);
        if (strlen($telefono) > 20) throw new Exception("El teléfono excede la longitud máxima permitida.", CodigoExcepcion::INFO);
        
        $clienteExistente = DaoCliente::obtenerPorNroDocumento($nro_documento);
        if ($clienteExistente) {
            throw new Exception("Ya existe un cliente con ese número de documento.", CodigoExcepcion::INFO);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("El formato del email no es válido.", CodigoExcepcion::INFO);
        }

        $nuevoCliente = new Cliente([
            'id_tipo_doc' => $id_tipo_doc,
            'nro_documento' => $nro_documento,
            'nombre' => $nombre,
            'apellido' => $apellido,
            'fecha_nacimiento' => $fecha_nacimiento,
            'telefono' => $telefono,
            'email' => $email,
            'id_ciudad' => $id_ciudad,
            'calle' => $calle,
            'altura' => $altura
        ]);

        DaoCliente::crear($nuevoCliente);
        
        $mensajeExito = "¡El cliente fue registrado satisfactoriamente!";
        
    } catch (Exception $e) {
        if ($e->getCode() === CodigoExcepcion::INFO) {
            $mensajeError = $e->getMessage();
        } else {
            Logger::registrar($e->getMessage(), $e->getCode());
            $mensajeError = "Ocurrió un error inesperado al intentar guardar el cliente. Intente nuevamente.";
        }
    }
}

// 2. CARGAR SELECTS ESTÁTICOS Y PAÍSES
try {
    $tiposDocumento = DaoTipoDocumento::obtenerTodas();
    $paises = DaoPais::obtenerTodas();
} catch (Exception $e) {
    $tiposDocumento = [];
    $paises = [];
    $mensajeError = "Error al cargar los datos iniciales.";
}
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden">
    <div class="absolute -top-20 -left-20 w-64 h-64 bg-emerald-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    <div class="absolute -bottom-20 -right-20 w-64 h-64 bg-teal-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                    <span>Alta de Nuevo Cliente</span>
                </h2>
                <p class="text-gray-400 mt-2">Registre un nuevo cliente en el sistema para asociarle órdenes de servicio.</p>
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

        <form id="formAltaCliente" action="?p=alta_cliente" method="POST" class="space-y-8">
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Datos Personales -->
                <div class="bg-dark-800/50 p-6 rounded-xl border border-gray-700 shadow-inner space-y-6">
                    <h3 class="text-xl font-bold text-white flex items-center space-x-2 border-b border-gray-700 pb-3">
                        <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        <span>Datos Personales</span>
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="nombre" class="block text-sm font-medium text-gray-300 mb-1">Nombre <span class="text-red-400">*</span></label>
                            <input type="text" name="nombre" id="nombre" required maxlength="50" pattern="^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$" title="Solo letras y espacios" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all placeholder-gray-500">
                        </div>
                        <div>
                            <label for="apellido" class="block text-sm font-medium text-gray-300 mb-1">Apellido <span class="text-red-400">*</span></label>
                            <input type="text" name="apellido" id="apellido" required maxlength="50" pattern="^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$" title="Solo letras y espacios" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all placeholder-gray-500">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="md:col-span-1">
                            <label for="id_tipo_doc" class="block text-sm font-medium text-gray-300 mb-1">Tipo Doc <span class="text-red-400">*</span></label>
                            <select name="id_tipo_doc" id="id_tipo_doc" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                                <option value="">Seleccione...</option>
                                <?php foreach ($tiposDocumento as $tipo): ?>
                                    <option value="<?php echo $tipo->id_tipo_doc; ?>"><?php echo htmlspecialchars($tipo->nombre_tipo); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label for="nro_documento" class="block text-sm font-medium text-gray-300 mb-1">Número Documento <span class="text-red-400">*</span></label>
                            <input type="text" name="nro_documento" id="nro_documento" required minlength="6" maxlength="20" pattern="^[a-zA-Z0-9]+$" title="Ingrese un documento válido sin espacios ni símbolos" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all placeholder-gray-500">
                        </div>
                    </div>

                    <div>
                        <label for="fecha_nacimiento" class="block text-sm font-medium text-gray-300 mb-1">Fecha de Nacimiento <span class="text-red-400">*</span></label>
                        <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all" style="color-scheme: dark;">
                    </div>
                </div>

                <!-- Datos de Contacto y Ubicación -->
                <div class="space-y-8">
                    <!-- Contacto -->
                    <div class="bg-dark-800/50 p-6 rounded-xl border border-gray-700 shadow-inner space-y-6">
                        <h3 class="text-xl font-bold text-white flex items-center space-x-2 border-b border-gray-700 pb-3">
                            <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            <span>Contacto</span>
                        </h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-300 mb-1">Email <span class="text-red-400">*</span></label>
                                <input type="email" name="email" id="email" required maxlength="100" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all placeholder-gray-500" placeholder="ejemplo@correo.com">
                            </div>
                            <div>
                                <label for="telefono" class="block text-sm font-medium text-gray-300 mb-1">Teléfono</label>
                                <input type="text" name="telefono" id="telefono" maxlength="20" pattern="^\+?[0-9\s\-]+$" title="Puede incluir números, espacios, guiones y un + al inicio" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all placeholder-gray-500" placeholder="+54...">
                            </div>
                        </div>
                    </div>

                    <!-- Ubicación -->
                    <div class="bg-dark-800/50 p-6 rounded-xl border border-gray-700 shadow-inner space-y-6">
                        <h3 class="text-xl font-bold text-white flex items-center space-x-2 border-b border-gray-700 pb-3">
                            <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            <span>Ubicación</span>
                        </h3>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label for="id_pais" class="block text-sm font-medium text-gray-300 mb-1">País <span class="text-red-400">*</span></label>
                                <select id="id_pais" name="id_pais" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                                    <option value="">Seleccione País...</option>
                                    <?php foreach ($paises as $pais): ?>
                                        <option value="<?php echo $pais->id; ?>"><?php echo htmlspecialchars($pais->nombre); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="id_provincia" class="block text-sm font-medium text-gray-300 mb-1">Provincia <span class="text-red-400">*</span></label>
                                <select id="id_provincia" name="id_provincia" required disabled class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                                    <option value="">Seleccione Provincia...</option>
                                </select>
                            </div>
                            <div>
                                <label for="id_ciudad" class="block text-sm font-medium text-gray-300 mb-1">Ciudad <span class="text-red-400">*</span></label>
                                <select id="id_ciudad" name="id_ciudad" required disabled class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                                    <option value="">Seleccione Ciudad...</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                            <div class="md:col-span-3">
                                <label for="calle" class="block text-sm font-medium text-gray-300 mb-1">Calle <span class="text-red-400">*</span></label>
                                <input type="text" name="calle" id="calle" required maxlength="100" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all placeholder-gray-500">
                            </div>
                            <div class="md:col-span-1">
                                <label for="altura" class="block text-sm font-medium text-gray-300 mb-1">Altura <span class="text-red-400">*</span></label>
                                <input type="text" name="altura" id="altura" required maxlength="10" pattern="^[0-9a-zA-Z\s]+$" title="Letras y números" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all placeholder-gray-500">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-4">
                <button type="submit" id="btnSubmit" class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-3 px-8 rounded-lg shadow-lg shadow-emerald-500/30 transition-all duration-200 transform hover:scale-[1.02] flex items-center space-x-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span>Registrar Cliente</span>
                </button>
            </div>

        </form>
    </div>
</div>

<script src="js/alta_cliente.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('formAltaCliente');
    if(form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btnSubmit = document.getElementById('btnSubmit');
            const originalText = btnSubmit.innerHTML;
            
            // Validacion manual si hay vacios tras el trim
            const nombre = document.getElementById('nombre').value.trim();
            const apellido = document.getElementById('apellido').value.trim();
            if(nombre === '' || apellido === '') {
                mostrarModalValidacion('Error en el formulario', 'El nombre y apellido no pueden estar formados solo por espacios.');
                return;
            }

            const fechaNac = document.getElementById('fecha_nacimiento').value;
            if (typeof validarFechaLogica === 'function') {
                const errorFecha = validarFechaLogica(fechaNac);
                if (errorFecha) {
                    mostrarModalValidacion('Fecha Inválida', errorFecha);
                    return;
                }
            }

            const doc = document.getElementById('nro_documento').value.trim();
            btnSubmit.innerHTML = 'Verificando...';
            btnSubmit.disabled = true;

            const res = await chequearUnicoAsync('nro_documento', doc);
            if(res.existe) {
                mostrarModalValidacion('Documento Duplicado', res.mensaje);
                btnSubmit.innerHTML = originalText;
                btnSubmit.disabled = false;
                return;
            }
            
            // Si todo ok, enviar form
            form.submit();
        });
    }
});
</script>
