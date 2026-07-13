<?php
// Controlador/Vista para actualizar las características y estado de ingreso de un dispositivo.
use App\Dao\DaoDispositivo;
use App\Dao\DaoTipoDispositivo;
use App\Dao\DaoMarca;
use App\Dao\DaoModelo;
use App\Herramientas\CodigoExcepcion;
use App\Herramientas\Logger;

$rol = $_SESSION['id_rol'] ?? 0;
if ($rol != 1 && $rol != 2) {
    header("Location: ?p=inicio");
    exit;
}

$mensajeExito = "";
$mensajeError = "";

$id_dispositivo = $_GET['id'] ?? null;
if (!$id_dispositivo) {
    header("Location: ?p=listado_dispositivos");
    exit;
}

try {
    $dispositivo = DaoDispositivo::obtenerPorId($id_dispositivo);
    if (!$dispositivo) {
        throw new Exception("Dispositivo no encontrado.", CodigoExcepcion::INFO);
    }

    if ($rol == 2) {
        $fecha_registro = new \DateTime($dispositivo->fecha_registro);
        $ahora = new \DateTime();
        $diferencia_minutos = ($ahora->getTimestamp() - $fecha_registro->getTimestamp()) / 60;
        
        if ($diferencia_minutos > 60) {
            $dispositivo = null;
            throw new Exception("Han pasado más de 60 minutos desde el registro. Solo un Administrador puede modificar este dispositivo.", CodigoExcepcion::INFO);
        }
    }

    $tipos_dispositivo = DaoTipoDispositivo::obtenerTodos();
    $marcas = DaoMarca::obtenerTodos();
    $modelos = DaoModelo::obtenerTodos();
    
    // Averiguar la marca del modelo actual
    $modeloActual = DaoModelo::obtenerPorId($dispositivo->id_modelo);
    $id_marca_actual = $modeloActual ? $modeloActual->id_marca : null;

} catch (Exception $e) {
    $mensajeError = $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $dispositivo->id_tipo = $_POST['id_tipo'] ?? $dispositivo->id_tipo;
        
        $marca_texto = isset($_POST['marca_texto']) ? ucfirst(strtolower(trim($_POST['marca_texto']))) : '';
        $modelo_texto = isset($_POST['modelo_texto']) ? ucfirst(strtolower(trim($_POST['modelo_texto']))) : '';
        
        if (!empty($marca_texto) && !empty($modelo_texto)) {
            $objMarca = DaoMarca::obtenerOCrear($marca_texto);
            $objModelo = DaoModelo::obtenerOCrear($objMarca->id_marca, $modelo_texto);
            $dispositivo->id_modelo = $objModelo->id_modelo;
        }
        
        $dispositivo->nro_serie_imei = trim($_POST['nro_serie_imei'] ?? $dispositivo->nro_serie_imei);
        $dispositivo->estado_ingreso = trim($_POST['estado_ingreso'] ?? $dispositivo->estado_ingreso);
        $dispositivo->tags = trim($_POST['tags'] ?? $dispositivo->tags);

        if (empty($dispositivo->nro_serie_imei) || empty($dispositivo->estado_ingreso)) {
            throw new Exception("Por favor complete los campos obligatorios.", CodigoExcepcion::INFO);
        }
        
        DaoDispositivo::actualizar($dispositivo);
        
        // Actualizar marca actual en memoria para que se pinte bien en el form
        $modeloActual = DaoModelo::obtenerPorId($dispositivo->id_modelo);
        $id_marca_actual = $modeloActual ? $modeloActual->id_marca : null;

        $mensajeExito = "¡Dispositivo corregido exitosamente!";
    } catch (Exception $e) {
        if ($e->getCode() === CodigoExcepcion::INFO) {
            $mensajeError = $e->getMessage();
        } else {
            Logger::registrar($e->getMessage(), $e->getCode());
            $mensajeError = "Ocurrió un error inesperado al actualizar el dispositivo.";
        }
    }
}
?>

<div class="glass p-6 md:p-8 rounded-2xl border border-gray-700/50 shadow-2xl relative overflow-hidden max-w-3xl mx-auto">
    <div class="absolute -top-20 -left-20 w-64 h-64 bg-amber-500 rounded-full mix-blend-multiply filter blur-3xl opacity-10"></div>
    
    <div class="relative z-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-white tracking-tight flex items-center space-x-3">
                    <svg class="w-8 h-8 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    <span>Editar Dispositivo <span class="text-amber-400 font-mono">#<?php echo $id_dispositivo; ?></span></span>
                </h2>
                <p class="text-gray-400 mt-2">Corrija o actualice la información técnica del equipo.</p>
            </div>
            
            <a href="?p=listado_dispositivos" class="mt-4 md:mt-0 inline-flex items-center space-x-2 bg-dark-800 hover:bg-dark-700 text-gray-300 px-4 py-2 rounded-lg border border-gray-700 transition-colors">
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

        <?php if (isset($dispositivo) && $dispositivo): ?>
            <div class="bg-dark-800/50 p-6 md:p-8 rounded-xl border border-amber-500/30 shadow-inner">
                <form action="?p=editar_dispositivo&id=<?php echo $id_dispositivo; ?>" method="POST" class="space-y-6">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Tipo <span class="text-red-400">*</span></label>
                            <select name="id_tipo" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all">
                                <?php foreach ($tipos_dispositivo as $tipo): ?>
                                    <option value="<?php echo $tipo->id_tipo; ?>" <?php echo $tipo->id_tipo == $dispositivo->id_tipo ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($tipo->nombre_tipo); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Marca <span class="text-red-400">*</span></label>
                            <input type="text" name="marca_texto" id="marca_texto" list="listaMarcas" autocomplete="off" required
                                value="<?php echo $id_marca_actual ? htmlspecialchars(DaoMarca::obtenerPorId($id_marca_actual)->nombre_marca) : ''; ?>"
                                class="w-full bg-dark-800 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all">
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
                            <input type="text" name="modelo_texto" id="modelo_texto" list="listaModelos" autocomplete="off" required
                                value="<?php echo htmlspecialchars($modeloActual ? $modeloActual->nombre_modelo : ''); ?>"
                                class="w-full bg-dark-800 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition-all">
                            <datalist id="listaModelos">
                                <?php foreach ($modelos as $modelo): ?>
                                    <option value="<?php echo htmlspecialchars($modelo->nombre_modelo); ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Nro Serie / IMEI <span class="text-red-400">*</span></label>
                            <input type="text" name="nro_serie_imei" value="<?php echo htmlspecialchars($dispositivo->nro_serie_imei); ?>" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all placeholder-gray-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Condiciones estéticas al ingreso <span class="text-red-400">*</span></label>
                        <input type="text" name="estado_ingreso" value="<?php echo htmlspecialchars($dispositivo->estado_ingreso); ?>" required class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all placeholder-gray-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Tags</label>
                        <input type="text" name="tags" value="<?php echo htmlspecialchars($dispositivo->tags); ?>" class="w-full bg-dark-900 border border-gray-600 text-white rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all placeholder-gray-500">
                    </div>

                    <div class="flex justify-end pt-4">
                        <button type="submit" class="bg-amber-600 hover:bg-amber-500 text-dark-900 font-bold py-3 px-8 rounded-lg shadow-lg shadow-amber-500/30 transition-all duration-200 transform hover:scale-[1.02] flex items-center space-x-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                            <span>Guardar Cambios</span>
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

