document.addEventListener("DOMContentLoaded", function() {
    const form = document.getElementById("formAltaCliente");
    const selectPais = document.getElementById("id_pais");
    const selectProvincia = document.getElementById("id_provincia");
    const selectCiudad = document.getElementById("id_ciudad");

    // 1. Validaciones Frontend en el Submit
    if (form) {
        form.addEventListener("submit", function(event) {
            let isValid = true;
            let msg = "";

            const email = document.getElementById("email").value;
            const fecha = document.getElementById("fecha_nacimiento").value;

            // Validar Email
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                isValid = false;
                msg += "- El formato del email es incorrecto.\n";
            }

            // Validar Fecha (Básico: que no esté vacía y tenga formato YYYY-MM-DD, que input type date ya forza, pero por las dudas)
            if (!fecha) {
                isValid = false;
                msg += "- La fecha de nacimiento es requerida.\n";
            } else {
                const dateObj = new Date(fecha);
                if (isNaN(dateObj.getTime())) {
                    isValid = false;
                    msg += "- La fecha ingresada no es válida.\n";
                }
            }

            // Si hay errores, prevenimos el envío
            if (!isValid) {
                event.preventDefault();
                alert("Errores en el formulario:\n" + msg);
                console.error("Error de validación frontend:", msg);
            }
        });
    }

    // 2. AJAX para Provincias dependientes de País
    selectPais.addEventListener("change", function() {
        const idPais = this.value;
        
        // Resetear siguientes selects
        selectProvincia.innerHTML = '<option value="">Seleccione Provincia...</option>';
        selectProvincia.disabled = true;
        selectCiudad.innerHTML = '<option value="">Seleccione Ciudad...</option>';
        selectCiudad.disabled = true;

        if (idPais) {
            fetch('api_ubicacion.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ accion: 'get_provincias', id_pais: idPais })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.estado === 'ok') {
                        data.datos.forEach(provincia => {
                            const option = document.createElement('option');
                            option.value = provincia.id;
                            option.textContent = provincia.nombre;
                            selectProvincia.appendChild(option);
                        });
                        selectProvincia.disabled = false;
                    } else {
                        console.error('Error al cargar provincias:', data.mensaje);
                        alert('No se pudieron cargar las provincias.');
                    }
                })
                .catch(error => {
                    console.error('Error en fetch provincias:', error);
                });
        }
    });

    // 3. AJAX para Ciudades dependientes de Provincia
    selectProvincia.addEventListener("change", function() {
        const idProvincia = this.value;
        
        // Resetear ciudad
        selectCiudad.innerHTML = '<option value="">Seleccione Ciudad...</option>';
        selectCiudad.disabled = true;

        if (idProvincia) {
            fetch('api_ubicacion.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ accion: 'get_ciudades', id_provincia: idProvincia })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.estado === 'ok') {
                        data.datos.forEach(ciudad => {
                            const option = document.createElement('option');
                            option.value = ciudad.id;
                            option.textContent = ciudad.nombre;
                            selectCiudad.appendChild(option);
                        });
                        selectCiudad.disabled = false;
                    } else {
                        console.error('Error al cargar ciudades:', data.mensaje);
                        alert('No se pudieron cargar las ciudades.');
                    }
                })
                .catch(error => {
                    console.error('Error en fetch ciudades:', error);
                });
        }
    });
});
