(() => {
    const modal = document.getElementById('modalUbicacionRapida');
    const form = document.getElementById('form-ubicacion-rapida');
    if (!modal || !form) return;

    const aviso = document.getElementById('ubicacion-rapida-aviso');
    const botonGuardar = document.getElementById('btnGuardarUbicacionRapida');
    const selectorParroquia = document.getElementById('ubicacion-rapida-parroquia');
    const campoNombre = document.getElementById('ubicacion-rapida-nombre');
    const tipoRadios = Array.from(form.querySelectorAll('input[name="tipo_nueva_ubicacion"]'));
    let selectorDestino = null;
    let enviando = false;

    window.seleccionarRangoParticipantes = (select, cantidad) => {
        if (!select) return;
        if (cantidad === '' || cantidad == null) {
            select.value = '';
            return;
        }
        const valor = Number(cantidad);
        if (!Number.isFinite(valor) || valor < 2) {
            select.value = '';
            return;
        }
        select.value = valor <= 50 ? '25' : (valor < 100 ? '75' : '100');
    };

    function tipoSeleccionado() {
        const radio = tipoRadios.find(item => item.checked);
        return radio ? radio.value : 'espacio';
    }

    function actualizarCamposTipo() {
        const tipo = tipoSeleccionado();
        campoNombre.maxLength = tipo === 'biblioteca' ? 50 : 30;
        form.querySelectorAll('.ubicacion-rapida-espacio').forEach(campo => {
            campo.classList.toggle('hidden', tipo !== 'espacio');
        });
        form.querySelectorAll('.ubicacion-rapida-biblioteca').forEach(campo => {
            campo.classList.toggle('hidden', tipo !== 'biblioteca');
        });
        document.getElementById('ubicacion-rapida-capacidad').disabled = tipo !== 'espacio';
        document.getElementById('ubicacion-rapida-contacto').disabled = tipo !== 'espacio';
        document.getElementById('ubicacion-rapida-correo').disabled = tipo !== 'biblioteca';
        document.getElementById('ubicacion-rapida-redes').disabled = tipo !== 'biblioteca';
    }

    function mostrarAviso(mensaje, error) {
        aviso.textContent = mensaje;
        aviso.classList.toggle('form-aviso--error', Boolean(error));
        aviso.hidden = false;
    }

    function cerrarModal() {
        modal.style.display = 'none';
        selectorParroquia.disabled = false;
        selectorDestino = null;
    }

    function abrirModal(boton) {
        const destinos = {
            plan: {
                ubicacion: 'plan-ubicacion',
                municipio: 'planificacion-municipios',
                parroquia: 'plan-parroquia',
            },
            editar: {
                ubicacion: 'editar-ubicacion',
                municipio: 'editar-municipio',
                parroquia: 'editar-parroquia',
            },
            solicitud: {
                ubicacion: 'campo_ubicacion',
                municipio: null,
                parroquia: null,
            },
        };
        const destino = destinos[boton.dataset.addLocation];
        selectorDestino = destino ? document.getElementById(destino.ubicacion) : null;
        if (!selectorDestino) return;

        form.reset();
        aviso.hidden = true;
        aviso.textContent = '';
        tipoRadios.forEach(radio => {
            radio.checked = radio.value === 'espacio';
        });
        actualizarCamposTipo();

        const idParroquiaActual = destino.parroquia ? document.getElementById(destino.parroquia) : null;
        const parroquiaElegida = idParroquiaActual && idParroquiaActual.selectedOptions[0]
            ? idParroquiaActual.selectedOptions[0].dataset.id
            : '';
        const municipioActual = destino.municipio ? document.getElementById(destino.municipio) : null;
        const municipioId = municipioActual && municipioActual.value
            ? municipioActual.value
            : (boton.dataset.municipio || '');
        Array.from(selectorParroquia.options).slice(1).forEach(opcion => {
            opcion.disabled = Boolean(municipioId) && opcion.dataset.municipio !== municipioId;
        });
        if (parroquiaElegida) {
            selectorParroquia.value = parroquiaElegida;
            selectorParroquia.disabled = true;
        }
        modal.style.display = 'flex';
        campoNombre.focus();
    }

    document.querySelectorAll('[data-add-location]').forEach(boton => {
        boton.addEventListener('click', () => abrirModal(boton));
    });
    document.querySelectorAll('.close-button-ubicacion').forEach(boton => {
        boton.addEventListener('click', cerrarModal);
    });
    modal.addEventListener('click', evento => {
        if (evento.target === modal) cerrarModal();
    });
    document.addEventListener('keydown', evento => {
        if (evento.key === 'Escape' && modal.style.display === 'flex') {
            evento.preventDefault();
            evento.stopImmediatePropagation();
            cerrarModal();
        }
    }, true);
    tipoRadios.forEach(radio => radio.addEventListener('change', actualizarCamposTipo));

    form.addEventListener('submit', async evento => {
        evento.preventDefault();
        if (enviando || !selectorDestino) return;
        if (!form.reportValidity()) return;

        enviando = true;
        botonGuardar.disabled = true;
        aviso.hidden = true;

        const tipo = tipoSeleccionado();
        const nombre = campoNombre.value.trim();
        const idParroquia = selectorParroquia.value;
        const endpoint = tipo === 'biblioteca'
            ? '../controladores/biblioteca_contr.php'
            : '../controladores/espacio_contr.php';
        const datos = new FormData(form);
        datos.set('action', 'crear');
        datos.set('id_parroquia', idParroquia);

        try {
            const respuesta = await fetch(endpoint, { method: 'POST', body: datos });
            const resultado = await respuesta.json();
            if (!respuesta.ok || !resultado.success) {
                throw new Error(resultado.message || 'No se pudo guardar la ubicación.');
            }

            const listaRespuesta = await fetch(endpoint + '?action=listar', { cache: 'no-store' });
            const lista = await listaRespuesta.json();
            if (!listaRespuesta.ok || !lista.success || !Array.isArray(lista.data)) {
                throw new Error('La ubicación se guardó, pero no se pudo cargar para seleccionarla. Cierra y vuelve a abrir el formulario.');
            }
            const registro = lista.data.find(item =>
                String(item.id_parroquia) === String(idParroquia) &&
                String(item.nombre).trim().toLocaleLowerCase() === nombre.toLocaleLowerCase()
            );
            if (!registro) {
                throw new Error('La ubicación se guardó, pero no se pudo identificar para seleccionarla. Cierra y vuelve a abrir el formulario.');
            }

            const parroquia = selectorParroquia.selectedOptions[0];
            const agregarUbicacion = window.agregarUbicacionCreada;
            if (typeof agregarUbicacion !== 'function') {
                throw new Error('La ubicación se guardó, pero no se pudo actualizar la lista. Recarga la página para usarla.');
            }
            agregarUbicacion({
                tipo,
                id: registro.id,
                nombre: registro.nombre,
                id_parroquia: idParroquia,
                id_municipio: parroquia ? parroquia.dataset.municipio : '',
            });
            cerrarModal();
        } catch (error) {
            mostrarAviso(error.message || 'Ocurrió un error al guardar la ubicación.', true);
        } finally {
            enviando = false;
            botonGuardar.disabled = false;
        }
    });
})();
