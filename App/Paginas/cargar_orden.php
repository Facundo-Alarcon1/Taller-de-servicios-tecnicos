<?php
// Controlador/Vista que permite registrar una nueva orden de servicio vinculando cliente y dispositivo.
use App\Dao\DaoCliente;
use App\Dao\DaoOrdenServicio;
use App\Dao\DaoUsuario;
use App\Dao\DaoTipoDispositivo;
use App\Dao\DaoMarca;
use App\Dao\DaoModelo;
use App\Dao\DaoDispositivo;
use App\Dao\DaoPais;
use App\Dao\DaoTipoDocumento;
use App\Modelo\OrdenServicio;
use App\Modelo\Dispositivo;
use App\Dao\DaoHistorialEstado;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

// Validación de Perfil Funcional: Solo Admin (1) o Recepcionista (2)
$rol = $_SESSION['id_rol'] ?? 0;
if ($rol != 1 && $rol != 2) {
    header("Location: ?p=inicio");
    exit;
}

$id_usuario_actual = $_SESSION['id_usuario'] ?? null;

$mensajeExito = "";
$mensajeError = "";

// 1. PROCESAMIENTO DEL FORMULARIO A SÍ MISMO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id_cliente = $_POST['id_cliente'] ?? null;
        $opcion_dispositivo = $_POST['opcion_dispositivo'] ?? null;
        $falla_reportada = $_POST['falla_reportada'] ?? null;
        $id_tecnico = $_POST['id_tecnico'] ?? null;

        // Validaciones base
        if (!$id_cliente || !$opcion_dispositivo || !$falla_reportada) {
            throw new Exception("Por favor complete los campos obligatorios del cliente y la falla.", CodigoExcepcion::INFO);
        }

        $id_dispositivo_final = null;

        if ($opcion_dispositivo === 'existente') {
            $id_dispositivo_final = $_POST['id_dispositivo_existente'] ?? null;
            if (!$id_dispositivo_final) {
                throw new Exception("Debe seleccionar un dispositivo existente.", CodigoExcepcion::INFO);
            }
        } elseif ($opcion_dispositivo === 'nuevo') {
            // Alta dinámica de dispositivo
            $id_tipo = $_POST['nuevo_id_tipo'] ?? null;
            $marca_texto = isset($_POST['nuevo_marca_texto']) ? ucfirst(strtolower(trim($_POST['nuevo_marca_texto']))) : '';
            $modelo_texto = isset($_POST['nuevo_modelo_texto']) ? ucfirst(strtolower(trim($_POST['nuevo_modelo_texto']))) : '';
            
            $nro_serie_imei = trim($_POST['nuevo_nro_serie_imei'] ?? '');
            $estado_ingreso = trim($_POST['nuevo_estado_ingreso'] ?? '');
            $tags = trim($_POST['nuevo_tags'] ?? '');

            if (!$id_tipo || empty($marca_texto) || empty($modelo_texto) || !$nro_serie_imei || !$estado_ingreso) {
                throw new Exception("Faltan datos obligatorios para registrar el nuevo dispositivo.", CodigoExcepcion::INFO);
            }

            // Obtener o crear Marca y Modelo
            $objMarca = DaoMarca::obtenerOCrear($marca_texto);
            $objModelo = DaoModelo::obtenerOCrear($objMarca->id_marca, $modelo_texto);
            $id_modelo = $objModelo->id_modelo;

            $nuevoDispositivo = new Dispositivo([
                'id_cliente' => $id_cliente,
                'id_tipo' => $id_tipo,
                'id_modelo' => $id_modelo,
                'nro_serie_imei' => $nro_serie_imei,
                'estado_ingreso' => $estado_ingreso,
                'tags' => $tags
            ]);

            $id_dispositivo_final = DaoDispositivo::crear($nuevoDispositivo);
        } else {
            throw new Exception("Opción de dispositivo no válida.", CodigoExcepcion::INFO);
        }

        // Crear la Orden
        $nuevaOrden = new OrdenServicio([
            'id_cliente' => $id_cliente,
            'id_dispositivo' => $id_dispositivo_final,
            'falla_reportada' => $falla_reportada,
            'id_tecnico' => $id_tecnico, // puede ser nulo o vacío
            'id_estado' => 1, // 1 = Ingresado
            'accesorios' => $_POST['accesorios'] ?? ''
        ]);

        $resultadoInsert = DaoOrdenServicio::crear($nuevaOrden);
        
        // Registrar en historial_estados
        if ($resultadoInsert) {
            $sqlLastId = "SELECT id_orden FROM ordenes_servicio WHERE id_dispositivo = {$id_dispositivo_final} ORDER BY id_orden DESC LIMIT 1";
            $res = \App\Dao\Conexion::ejecutar($sqlLastId);
            if ($row = mysqli_fetch_assoc($res)) {
                $id_orden_creada = $row['id_orden'];
                DaoHistorialEstado::registrarCambio($id_orden_creada, 1, $id_usuario_actual);
                $id_nueva_orden = $id_orden_creada;
            }
        }
        
        if (isset($id_nueva_orden)) {
            $mensajeExito = "¡La orden fue registrada satisfactoriamente! Entregue el siguiente número al cliente para el seguimiento: ORDEN #" . $id_nueva_orden;
        } else {
            $mensajeExito = "¡La consulta/orden fue registrada satisfactoriamente!";
        }
        
    } catch (Exception $e) {
        if ($e->getCode() === CodigoExcepcion::INFO) {
            $mensajeError = $e->getMessage();
        } else {
            Logger::registrar($e->getMessage(), $e->getCode());
            $mensajeError = "Ocurrió un error inesperado al intentar guardar. Intente nuevamente.";
        }
    }
}

// 2. OBTENER DATOS PARA LOS SELECTS
try {
    $clientes = DaoCliente::obtenerTodos();
    $tecnicos = DaoUsuario::obtenerTecnicos();
    
    // Para el alta de nuevo dispositivo
    $tipos_dispositivo = DaoTipoDispositivo::obtenerTodos();
    $marcas = DaoMarca::obtenerTodos();
    $modelos = DaoModelo::obtenerTodos();
    
    // Para el alta de nuevo cliente en modal
    $tiposDocumento = DaoTipoDocumento::obtenerTodas();
    $paises = DaoPais::obtenerTodas();
} catch (Exception $e) {
    $clientes = [];
    $tecnicos = [];
    $tipos_dispositivo = [];
    $marcas = [];
    $modelos = [];
    $mensajeError = "No se pudieron cargar los datos dinámicos disponibles.";
}
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden">
    <div class="absolute -top-20 -right-20 w-64 h-64 bg-brand-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    <div class="absolute -bottom-20 -left-20 w-64 h-64 bg-emerald-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>Registrar Orden de Servicio</span>
                </h2>
                <p class="text-gray-400 mt-2">Ingrese una nueva orden al taller, asociando cliente y dispositivo.</p>
            </div>
            
            <a href="?p=inicio" class="mt-4 md:mt-0 inline-flex items-center space-x-2 bg-dark-800 hover:bg-dark-700 text-gray-300 px-4 py-2 rounded-lg border border-gray-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                <span>Volver al Inicio</span>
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

        <form id="formOrden" action="?p=cargar_orden" method="POST" class="space-y-8">
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Sección Cliente y Técnico -->
                <div class="bg-dark-800/50 p-6 rounded-xl border border-gray-700 shadow-inner space-y-6">
                    <h3 class="text-xl font-bold text-white flex items-center space-x-2 border-b border-gray-700 pb-3">
                        <svg class="w-5 h-5 text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        <span>Recepción</span>
                    </h3>
                    
                    <div>
                        <div class="flex justify-between items-end mb-1">
                            <label for="id_cliente" class="block text-sm font-medium text-gray-300">Seleccionar Cliente <span class="text-red-400">*</span></label>
                            <button type="button" id="btnNuevoClienteModal" class="text-xs bg-emerald-600 hover:bg-emerald-500 text-white px-2 py-1 rounded transition-colors flex items-center space-x-1">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                                <span>Nuevo</span>
                            </button>
                        </div>
                        <select name="id_cliente" id="id_cliente" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all">
                            <option value="">-- Seleccione un Cliente --</option>
                            <?php foreach ($clientes as $cliente): ?>
                                <option value="<?php echo htmlspecialchars($cliente->id_cliente); ?>">
                                    <?php echo htmlspecialchars($cliente->nombre . " " . $cliente->apellido . " (DNI: " . $cliente->nro_documento . ")"); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="id_tecnico" class="block text-sm font-medium text-gray-300 mb-1">Técnico Asignado (Opcional)</label>
                        <select name="id_tecnico" id="id_tecnico" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all">
                            <option value="">-- Dejar en bandeja común (Sin asignar) --</option>
                            <?php foreach ($tecnicos as $tecnico): ?>
                                <option value="<?php echo htmlspecialchars($tecnico->id_usuario); ?>">
                                    <?php echo htmlspecialchars($tecnico->nombre . " " . $tecnico->apellido . " (" . $tecnico->username . ")"); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Sección Falla / Orden -->
                <div class="bg-dark-800/50 p-6 rounded-xl border border-gray-700 shadow-inner space-y-6">
                    <h3 class="text-xl font-bold text-white flex items-center space-x-2 border-b border-gray-700 pb-3">
                        <svg class="w-5 h-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        <span>Problema Reportado</span>
                    </h3>

                    <div>
                        <label for="falla_reportada" class="block text-sm font-medium text-gray-300 mb-1">Falla Reportada por el Cliente <span class="text-red-400">*</span></label>
                        <textarea name="falla_reportada" id="falla_reportada" rows="4" required maxlength="1000" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all placeholder-gray-500" placeholder="Describa el problema..."></textarea>
                    </div>

                    <div>
                        <label for="accesorios" class="block text-sm font-medium text-gray-300 mb-1">Accesorios adjuntos (Opcional)</label>
                        <input type="text" name="accesorios" id="accesorios" maxlength="255" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all placeholder-gray-500" placeholder="Ej. Cargador, funda protectora">
                    </div>
                </div>
            </div>

            <!-- Sección Dispositivo -->
            <div class="bg-dark-800/50 p-6 rounded-xl border border-gray-700 shadow-inner space-y-6">
                <h3 class="text-xl font-bold text-white flex items-center space-x-2 border-b border-gray-700 pb-3">
                    <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    <span>Dispositivo</span>
                </h3>

                <div class="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-6 p-4 bg-dark-900/50 rounded-lg border border-gray-700">
                    <label class="flex items-center space-x-3 cursor-pointer group">
                        <input type="radio" name="opcion_dispositivo" value="existente" checked id="radioExistente" class="form-radio text-brand-500 bg-dark-800 border-gray-600 focus:ring-brand-500">
                        <span class="text-gray-300 group-hover:text-white transition-colors">Elegir dispositivo existente del cliente</span>
                    </label>
                    <label class="flex items-center space-x-3 cursor-pointer group">
                        <input type="radio" name="opcion_dispositivo" value="nuevo" id="radioNuevo" class="form-radio text-brand-500 bg-dark-800 border-gray-600 focus:ring-brand-500">
                        <span class="text-gray-300 group-hover:text-white transition-colors">Registrar un nuevo dispositivo</span>
                    </label>
                </div>

                <!-- DIV Dispositivo Existente -->
                <div id="divDispositivoExistente" class="space-y-2">
                    <label for="id_dispositivo_existente" class="block text-sm font-medium text-gray-300 mb-1">Seleccionar Dispositivo <span class="text-red-400">*</span></label>
                    <select name="id_dispositivo_existente" id="id_dispositivo_existente" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all">
                        <option value="">-- Primero seleccione un Cliente --</option>
                    </select>
                </div>

                <!-- DIV Nuevo Dispositivo -->
                <div id="divDispositivoNuevo" style="display: none;" class="p-6 bg-dark-900/50 rounded-xl border border-gray-700 space-y-6">
                    <div class="flex items-center space-x-2 text-brand-400 mb-4">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                        <h4 class="font-bold">Alta rápida de dispositivo</h4>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Tipo <span class="text-red-400">*</span></label>
                            <select name="nuevo_id_tipo" id="nuevo_id_tipo" class="w-full bg-dark-800 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all">
                                <option value="">Seleccione...</option>
                                <?php foreach ($tipos_dispositivo as $tipo): ?>
                                    <option value="<?php echo $tipo->id_tipo; ?>"><?php echo htmlspecialchars($tipo->nombre_tipo); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Marca <span class="text-red-400">*</span></label>
                            <input type="text" name="nuevo_marca_texto" id="nuevo_marca_texto" list="listaMarcas" autocomplete="off" placeholder="Ej. Samsung" class="w-full bg-dark-800 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all placeholder-gray-500">
                            <datalist id="listaMarcas">
                                <?php foreach ($marcas as $marca): ?>
                                    <option value="<?php echo htmlspecialchars($marca->nombre_marca); ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Modelo <span class="text-red-400">*</span></label>
                            <input type="text" name="nuevo_modelo_texto" id="nuevo_modelo_texto" list="listaModelos" autocomplete="off" maxlength="100" placeholder="Ej. Galaxy S21" class="w-full bg-dark-800 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all placeholder-gray-500">
                            <datalist id="listaModelos">
                                <?php foreach ($modelos as $modelo): ?>
                                    <option value="<?php echo htmlspecialchars($modelo->nombre_modelo); ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Nro Serie / IMEI <span class="text-red-400">*</span></label>
                            <input type="text" name="nuevo_nro_serie_imei" id="nuevo_nro_serie_imei" maxlength="50" pattern="^[a-zA-Z0-9]+$" title="Solo letras y números" class="w-full bg-dark-800 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all placeholder-gray-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Condiciones estéticas al ingreso <span class="text-red-400">*</span></label>
                            <input type="text" name="nuevo_estado_ingreso" id="nuevo_estado_ingreso" placeholder="Ej. Pantalla rayada, sin funda" class="w-full bg-dark-800 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all placeholder-gray-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Tags (Opcional)</label>
                            <input type="text" name="nuevo_tags" placeholder="Ej. pantalla, modulo" class="w-full bg-dark-800 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all placeholder-gray-500">
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-4">
                <button type="submit" class="bg-brand-600 hover:bg-brand-500 text-white font-bold py-3 px-8 rounded-lg shadow-lg shadow-brand-500/30 transition-all duration-200 transform hover:scale-[1.02] flex items-center space-x-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>

                    <span>Guardar Orden</span>
                </button>
            </div>

        </form>

        <!-- MODAL ALTA CLIENTE -->
        <div id="modalAltaCliente" class="fixed inset-0 z-50 hidden bg-black/60 flex items-center justify-center p-4">
            <div class="bg-dark-800 border border-gray-700 rounded-xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-700 flex justify-between items-center sticky top-0 bg-dark-800 z-10">
                    <h3 class="text-xl font-bold text-white flex items-center space-x-2">
                        <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                        <span>Alta Rápida de Cliente</span>
                    </h3>
                    <button type="button" id="btnCerrarModalCliente" class="text-gray-400 hover:text-white transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <div class="p-6">
                    <form id="formAltaClienteAJAX" class="space-y-6">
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

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="fecha_nacimiento" class="block text-sm font-medium text-gray-300 mb-1">Fecha de Nacimiento <span class="text-red-400">*</span></label>
                                <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all" style="color-scheme: dark;">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-300 mb-1">Email <span class="text-red-400">*</span></label>
                                <input type="email" name="email" id="email" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all placeholder-gray-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label for="id_pais" class="block text-sm font-medium text-gray-300 mb-1">País <span class="text-red-400">*</span></label>
                                <select id="id_pais" name="id_pais" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                                    <option value="">Seleccione País...</option>
                                    <?php foreach ($paises as $pais): ?>
                                        <option value="<?php echo $pais->id; ?>"><?php echo htmlspecialchars($pais->nombre); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="id_provincia" class="block text-sm font-medium text-gray-300 mb-1">Provincia <span class="text-red-400">*</span></label>
                                <select id="id_provincia" name="id_provincia" required disabled class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                                    <option value="">Seleccione Provincia...</option>
                                </select>
                            </div>
                            <div>
                                <label for="id_ciudad" class="block text-sm font-medium text-gray-300 mb-1">Ciudad <span class="text-red-400">*</span></label>
                                <select id="id_ciudad" name="id_ciudad" required disabled class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                                    <option value="">Seleccione Ciudad...</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                            <div class="md:col-span-2">
                                <label for="calle" class="block text-sm font-medium text-gray-300 mb-1">Calle <span class="text-red-400">*</span></label>
                                <input type="text" name="calle" id="calle" required maxlength="100" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all placeholder-gray-500">
                            </div>
                            <div class="md:col-span-1">
                                <label for="altura" class="block text-sm font-medium text-gray-300 mb-1">Altura <span class="text-red-400">*</span></label>
                                <input type="text" name="altura" id="altura" required maxlength="10" pattern="^[0-9a-zA-Z\s]+$" title="Letras y números" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all placeholder-gray-500">
                            </div>
                            <div class="md:col-span-1">
                                <label for="telefono" class="block text-sm font-medium text-gray-300 mb-1">Teléfono</label>
                                <input type="text" name="telefono" id="telefono" maxlength="20" pattern="^\+?[0-9\s\-]+$" title="Puede incluir números, espacios, guiones y un + al inicio" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all placeholder-gray-500">
                            </div>
                        </div>
                        
                        <div class="flex justify-end pt-4 border-t border-gray-700">
                            <button type="submit" id="btnSubmitModalCliente" class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-2 px-6 rounded-lg transition-colors flex items-center space-x-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <span>Registrar Cliente</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>
<script src="js/alta_cliente.js"></script>
<script src="js/cargar_orden.js"></script>
