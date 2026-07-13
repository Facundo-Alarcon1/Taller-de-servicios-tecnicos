document.addEventListener("DOMContentLoaded", function() {
    const selectCliente = document.getElementById("id_cliente");
    const selectDispositivo = document.getElementById("id_dispositivo_existente");
    
    const radioExistente = document.getElementById("radioExistente");
    const radioNuevo = document.getElementById("radioNuevo");
    const divExistente = document.getElementById("divDispositivoExistente");
    const divNuevo = document.getElementById("divDispositivoNuevo");

    const selectMarca = document.getElementById("nuevo_id_marca");
    const selectModelo = document.getElementById("nuevo_id_modelo");

    // Lógica mostrar/ocultar Dispositivo Nuevo o Existente
    function toggleDispositivo() {
        if (radioExistente.checked) {
            divExistente.style.display = "block";
            divNuevo.style.display = "none";
            selectDispositivo.required = true;
            
            // Quitar required de nuevo
            document.getElementById("nuevo_id_tipo").required = false;
            document.getElementById("nuevo_marca_texto").required = false;
            document.getElementById("nuevo_modelo_texto").required = false;
            document.getElementById("nuevo_nro_serie_imei").required = false;
            document.getElementById("nuevo_estado_ingreso").required = false;
        } else {
            divExistente.style.display = "none";
            divNuevo.style.display = "block";
            selectDispositivo.required = false;

            // Poner required a nuevo
            document.getElementById("nuevo_id_tipo").required = true;
            document.getElementById("nuevo_marca_texto").required = true;
            document.getElementById("nuevo_modelo_texto").required = true;
            document.getElementById("nuevo_nro_serie_imei").required = true;
            document.getElementById("nuevo_estado_ingreso").required = true;
        }
    }

    radioExistente.addEventListener("change", toggleDispositivo);
    radioNuevo.addEventListener("change", toggleDispositivo);
    
    // Inicializar required
    toggleDispositivo();

    // Lógica Fetch Dispositivos por Cliente
    selectCliente.addEventListener("change", function() {
        const idCliente = this.value;
        selectDispositivo.innerHTML = '<option value="">Cargando dispositivos...</option>';
        
        if (idCliente) {
            fetch(`api_dispositivos.php?accion=get_por_cliente&id_cliente=${idCliente}`)
                .then(r => r.json())
                .then(data => {
                    selectDispositivo.innerHTML = '<option value="">-- Seleccione un Dispositivo --</option>';
                    if (data.estado === 'ok' && data.datos.length > 0) {
                        data.datos.forEach(d => {
                            const opt = document.createElement('option');
                            opt.value = d.id_dispositivo;
                            opt.textContent = d.etiqueta;
                            selectDispositivo.appendChild(opt);
                        });
                    } else if (data.estado === 'ok') {
                        selectDispositivo.innerHTML = '<option value="">El cliente no tiene dispositivos registrados</option>';
                        // Automáticamente cambiar a registrar nuevo si no tiene
                        radioNuevo.click();
                    } else {
                        alert("Error: " + data.mensaje);
                    }
                })
                .catch(err => {
                    console.error(err);
                    selectDispositivo.innerHTML = '<option value="">Error de conexión</option>';
                });
        } else {
            selectDispositivo.innerHTML = '<option value="">-- Primero seleccione un Cliente --</option>';
        }
    });

    // Lógica para Modal de Nuevo Cliente
    const btnNuevoClienteModal = document.getElementById("btnNuevoClienteModal");
    const btnCerrarModalCliente = document.getElementById("btnCerrarModalCliente");
    const modalAltaCliente = document.getElementById("modalAltaCliente");
    const formAltaClienteAJAX = document.getElementById("formAltaClienteAJAX");

    if (btnNuevoClienteModal) {
        btnNuevoClienteModal.addEventListener("click", () => {
            modalAltaCliente.classList.remove("hidden");
        });
    }

    if (btnCerrarModalCliente) {
        btnCerrarModalCliente.addEventListener("click", () => {
            modalAltaCliente.classList.add("hidden");
        });
    }

    if (formAltaClienteAJAX) {
        formAltaClienteAJAX.addEventListener("submit", async function(e) {
            e.preventDefault();
            
            const btnSubmit = document.getElementById("btnSubmitModalCliente");
            const originalText = btnSubmit.innerHTML;
            
            // Validate date
            const fechaNacInput = document.getElementById('fecha_nacimiento');
            if (fechaNacInput && typeof validarFechaLogica === 'function') {
                const errorFecha = validarFechaLogica(fechaNacInput.value);
                if (errorFecha) {
                    if (typeof mostrarModalValidacion === 'function') {
                        mostrarModalValidacion('Fecha Inválida', errorFecha);
                    } else {
                        alert(errorFecha);
                    }
                    return;
                }
            }

            // Check DNI duplication first using validaciones.js
            const docInput = document.getElementById('nro_documento');
            if (docInput && typeof chequearUnicoAsync === 'function') {
                const doc = docInput.value.trim();
                btnSubmit.innerHTML = 'Verificando...';
                btnSubmit.disabled = true;
                
                const res = await chequearUnicoAsync('nro_documento', doc);
                if (res.existe) {
                    if (typeof mostrarModalValidacion === 'function') {
                        mostrarModalValidacion('Documento Duplicado', res.mensaje);
                    } else {
                        alert("Documento Duplicado: " + res.mensaje);
                    }
                    btnSubmit.innerHTML = originalText;
                    btnSubmit.disabled = false;
                    return; // Stop execution
                }
            }

            const formData = new FormData(this);
            const dataObj = {};
            formData.forEach((value, key) => dataObj[key] = value);
            dataObj['accion'] = 'crear_cliente';

            // Change button to loading state
            btnSubmit.innerHTML = 'Guardando...';
            btnSubmit.disabled = true;

            fetch('api_cliente.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(dataObj)
            })
            .then(res => res.json())
            .then(data => {
                btnSubmit.innerHTML = originalText;
                btnSubmit.disabled = false;
                if (data.estado === 'ok') {
                    // Agregar el nuevo cliente al select
                    const opt = document.createElement('option');
                    opt.value = data.id_cliente;
                    opt.textContent = data.nombre_completo;
                    selectCliente.appendChild(opt);
                    
                    // Seleccionarlo y disparar el evento change
                    selectCliente.value = data.id_cliente;
                    selectCliente.dispatchEvent(new Event('change'));
                    
                    // Cerrar el modal y limpiar el form
                    modalAltaCliente.classList.add("hidden");
                    formAltaClienteAJAX.reset();
                    
                    // Trigger radio change to "nuevo" as new clients don't have devices
                    radioNuevo.click();
                    
                } else {
                    alert("Error al crear cliente: " + data.mensaje);
                }
            })
            .catch(err => {
                console.error(err);
                btnSubmit.innerHTML = originalText;
                btnSubmit.disabled = false;
                alert("Ocurrió un error en la conexión.");
            });
        });
    }

});
