/**
 * Funciones Globales de Validación y UI
 */

function mostrarModalValidacion(titulo, mensaje) {
    const modal = document.getElementById('modalValidacionGlobal');
    const content = document.getElementById('modalValidacionGlobalContent');
    const titleEl = document.getElementById('modalValidacionTitulo');
    const msgEl = document.getElementById('modalValidacionMensaje');

    if (!modal) return;

    titleEl.textContent = titulo;
    msgEl.textContent = mensaje;

    modal.classList.remove('hidden');
    // Forzar reflow para que la transición de animación funcione
    void modal.offsetWidth;
    
    content.classList.remove('scale-95', 'opacity-0');
    content.classList.add('scale-100', 'opacity-100');
}

function cerrarModalValidacion() {
    const modal = document.getElementById('modalValidacionGlobal');
    const content = document.getElementById('modalValidacionGlobalContent');

    if (!modal) return;

    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-95', 'opacity-0');

    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300); // Wait for transition
}

/**
 * Validar fuerza de contraseña (Mínimo 8 caracteres, 1 mayúscula, 1 número)
 */
function validarFuerzaPassword(password) {
    const minLength = 8;
    const hasUpper = /[A-Z]/.test(password);
    const hasNumber = /\d/.test(password);

    if (password.length < minLength) return "La contraseña debe tener al menos 8 caracteres.";
    if (!hasUpper) return "La contraseña debe contener al menos una letra mayúscula.";
    if (!hasNumber) return "La contraseña debe contener al menos un número.";
    
    return null; // Es válida
}

/**
 * Valida que una fecha (YYYY-MM-DD) sea lógica (no futura, no mayor a 120 años)
 */
function validarFechaLogica(fechaString) {
    if (!fechaString) return "La fecha es requerida.";
    
    // Al usar YYYY-MM-DD, JS lo parsea en UTC. Para evitar desfases, extraemos partes.
    const partes = fechaString.split('-');
    if (partes.length !== 3) return "Formato de fecha inválido.";
    
    const fecha = new Date(partes[0], partes[1] - 1, partes[2]);
    if (isNaN(fecha.getTime())) return "La fecha ingresada no es válida.";
    
    const hoy = new Date();
    hoy.setHours(0, 0, 0, 0);
    
    if (fecha > hoy) {
        return "La fecha de nacimiento no puede estar en el futuro.";
    }
    
    const minDate = new Date();
    minDate.setFullYear(hoy.getFullYear() - 120);
    minDate.setHours(0, 0, 0, 0);
    
    if (fecha < minDate) {
        return "La fecha de nacimiento no parece ser correcta.";
    }
    
    return null; // Válida
}

/**
 * Función asíncrona para chequear si un DNI o Username ya existe en BD
 * @param {string} campo - 'nro_documento' o 'username'
 * @param {string} valor - el valor a verificar
 * @param {number|null} id_excluir - ID del registro actual si es edición, para no chocar consigo mismo
 * @returns {Promise<object>} - {existe: boolean, mensaje: string}
 */
async function chequearUnicoAsync(campo, valor, id_excluir = null) {
    try {
        const response = await fetch('api_validaciones.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                accion: 'verificar_unico',
                campo: campo,
                valor: valor,
                id_excluir: id_excluir
            })
        });

        if (!response.ok) {
            throw new Error('Error de red al consultar validación');
        }

        return await response.json();
    } catch (error) {
        console.error(error);
        return { existe: false, error: true }; // En caso de error, dejamos pasar para que el backend maneje, o bloqueamos? Mejor dejar pasar al backend.
    }
}
