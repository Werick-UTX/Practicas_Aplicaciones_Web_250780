document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formRegistro');
    if (!form) return;

    const steps = [...form.querySelectorAll('.step')];
    const indicators = [...document.querySelectorAll('#stepper li')];
    const btnPrev = document.getElementById('btnAnterior');
    const btnNext = document.getElementById('btnSiguiente');
    const finalActions = document.getElementById('accionesFinales');
    const successMsg = document.getElementById('mensajeExito');
    const submitBtn = form.querySelector('input[type="submit"]');
    let current = 0;

    /* ---------- Reglas de validación ---------- */
    const soloLetras = /^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s'.-]+$/;
    const emailRegex = /^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/;
    const digitos = (v) => v.replace(/\D/g, '');
    const EDAD_MAX = 120;

    // Convierte 'YYYY-MM-DD' a fecha local (evita desfase por zona horaria)
    function parseFecha(v) {
        const [y, m, d] = v.split('-').map(Number);
        return new Date(y, m - 1, d);
    }

    function calcularEdad(nac) {
        const hoy = new Date();
        let edad = hoy.getFullYear() - nac.getFullYear();
        const m = hoy.getMonth() - nac.getMonth();
        if (m < 0 || (m === 0 && hoy.getDate() < nac.getDate())) edad--;
        return edad;
    }

    const rules = {
        Nombre: (v) => !soloLetras.test(v) ? 'Solo se permiten letras.' : v.trim().length < 2 ? 'Mínimo 2 caracteres.' : '',
        apPaterno: (v) => !soloLetras.test(v) ? 'Solo se permiten letras.' : '',
        apMaterno: (v) => v && !soloLetras.test(v) ? 'Solo se permiten letras.' : '',
        fechaNac: (v) => {
            const nac = parseFecha(v);
            if (nac > new Date()) return 'La fecha no puede ser futura.';
            const edad = calcularEdad(nac);
            if (edad > EDAD_MAX) return `La edad no puede ser mayor a ${EDAD_MAX} años.`;
            return edad < 18 ? 'Debes ser mayor de 18 años.' : '';
        },
        correo: (v) => !emailRegex.test(v) ? 'Ingresa un correo válido (ej: nombre@dominio.com).' : '',
        telefonoMovil: (v) => digitos(v).length !== 10 ? 'El teléfono debe tener 10 dígitos.' : '',
        telefonoFijo: (v) => v && digitos(v).length !== 10 ? 'El teléfono fijo debe tener 10 dígitos.' : '',
        horarioContactoFin: (v, el) => {
            const ini = document.getElementById('horarioContactoInicio').value;
            return v && ini && v <= ini ? 'La hora final debe ser posterior a la inicial.' : '';
        },
        urlFacebook: (v) => socialRule('chkFacebook', v, /^https?:\/\/(www\.)?facebook\.com\/.+/i, 'Facebook'),
        urlLinkedin: (v) => socialRule('chkLinkedin', v, /^https?:\/\/(www\.)?linkedin\.com\/.+/i, 'Linkedin'),
        whatsAppQR: (v, el) => document.getElementById('chkWhatsapp').checked && !el.files.length
            ? 'Carga la imagen del código QR de Whatsapp.' : '',
        codigoPostal: (v) => !/^\d{5}$/.test(v) ? 'El código postal debe tener 5 dígitos.' : '',
        usuario: (v) => v.length < 4 ? 'Mínimo 4 caracteres.' : /\s/.test(v) ? 'No puede contener espacios.' : '',
        password: (v) => v.length < 8 ? 'Mínimo 8 caracteres.'
            : !/[A-Z]/.test(v) ? 'Debe incluir al menos una mayúscula.'
            : !/\d/.test(v) ? 'Debe incluir al menos un número.' : '',
        confirmarPassword: (v) => v !== document.getElementById('password').value ? 'Las contraseñas no coinciden.' : ''
    };

    function socialRule(chkId, value, regex, nombre) {
        if (!document.getElementById(chkId).checked) return '';
        if (!value.trim()) return `Ingresa la URL de tu ${nombre}.`;
        return !regex.test(value) ? `La URL de ${nombre} no es válida.` : '';
    }

    /* ---------- Mostrar / quitar errores ---------- */
    function setError(el, msg) {
        clearError(el);
        el.classList.add('invalid');
        const span = document.createElement('span');
        span.className = 'error-msg';
        span.dataset.for = el.id;
        span.textContent = msg;
        el.insertAdjacentElement('afterend', span);
    }

    function clearError(el) {
        el.classList.remove('invalid');
        const prev = el.nextElementSibling;
        if (prev && prev.classList.contains('error-msg') && prev.dataset.for === el.id) prev.remove();
    }

    function validateField(el) {
        const value = el.type === 'file' ? el.value : el.value.trim();
        let msg = '';
        const isSocial = ['urlFacebook', 'urlLinkedin', 'whatsAppQR'].includes(el.id);

        if (el.required && !value) {
            msg = 'Este campo es obligatorio.';
        } else if (rules[el.id] && (value || isSocial || el.id === 'confirmarPassword')) {
            msg = rules[el.id](value, el);
        }
        msg ? setError(el, msg) : clearError(el);
        return !msg;
    }

    function getFields(step) {
        return [...step.querySelectorAll('input:not([type="checkbox"]), select')];
    }

    function validateStep(i) {
        let firstInvalid = null;
        getFields(steps[i]).forEach((el) => {
            if (!validateField(el) && !firstInvalid) firstInvalid = el;
        });
        if (firstInvalid) firstInvalid.focus();
        return !firstInvalid;
    }

    /* ---------- Navegación entre pasos ---------- */
    function showStep(i) {
        current = i;
        steps.forEach((s, idx) => s.classList.toggle('active', idx === i));
        indicators.forEach((li, idx) => {
            li.classList.toggle('active', idx === i);
            li.classList.toggle('done', idx < i);
        });
        btnPrev.style.visibility = i === 0 ? 'hidden' : 'visible';
        const last = i === steps.length - 1;
        btnNext.hidden = last;
        finalActions.hidden = !last;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    btnNext.addEventListener('click', () => {
        if (validateStep(current)) showStep(current + 1);
    });
    btnPrev.addEventListener('click', () => showStep(current - 1));

    /* ---------- Validación en vivo ---------- */
    form.addEventListener('focusout', (e) => {
        if (e.target.matches('input:not([type="checkbox"]), select')) validateField(e.target);
    });
    form.addEventListener('input', (e) => {
        if (e.target.classList.contains('invalid')) validateField(e.target);
    });
    /* ---------- Redes sociales: el campo solo se habilita si se marca la casilla ---------- */
    const socialMap = { chkFacebook: 'urlFacebook', chkLinkedin: 'urlLinkedin', chkWhatsapp: 'whatsAppQR' };

    function syncSocial(chkId, focus = false) {
        const chk = document.getElementById(chkId);
        const field = document.getElementById(socialMap[chkId]);
        field.disabled = !chk.checked;
        if (chk.checked) {
            clearError(field);
            if (focus) field.focus();
        } else {
            field.value = '';
            clearError(field);
        }
    }

    Object.keys(socialMap).forEach((id) => {
        document.getElementById(id).addEventListener('change', () => syncSocial(id, true));
    });

    /* ---------- Contraseña: ver / ocultar ---------- */
    form.querySelectorAll('.pw-toggle').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.target);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.classList.toggle('shown', show);
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
    });

    /* ---------- Edad según la fecha de nacimiento ---------- */
    const fechaNac = document.getElementById('fechaNac');
    const edadInfo = document.getElementById('edadInfo');

    function fmt(d) {
        const p = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
    }
    const hoy = new Date();
    fechaNac.max = fmt(hoy);
    fechaNac.min = fmt(new Date(hoy.getFullYear() - EDAD_MAX, hoy.getMonth(), hoy.getDate()));

    function actualizarEdad() {
        edadInfo.className = 'age-info';
        edadInfo.textContent = '';
        if (!fechaNac.value) return;
        const nac = parseFecha(fechaNac.value);
        if (nac > new Date()) return;
        const edad = calcularEdad(nac);
        if (edad > EDAD_MAX) return;
        const mayor = edad >= 18;
        edadInfo.textContent = `Edad: ${edad} ${edad === 1 ? 'año' : 'años'} — ${mayor ? 'Mayor de edad' : 'Menor de edad'}`;
        edadInfo.classList.add(mayor ? 'adult' : 'minor');
    }
    fechaNac.addEventListener('input', actualizarEdad);
    fechaNac.addEventListener('change', actualizarEdad);

    /* ---------- Citas: filtro por mes o por semana ---------- */
    const filtros = document.querySelectorAll('input[name="appoimentFilter"]');
    const inputMes = document.getElementById('citasMes');
    const inputSemana = document.getElementById('citasSemana');
    const tituloCitas = document.getElementById('tituloCitas');
    const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    function actualizarFiltroCitas() {
        const porMes = document.querySelector('input[name="appoimentFilter"]:checked').value === 'month';
        inputMes.disabled = !porMes;
        inputSemana.disabled = porMes;

        if (porMes) {
            const [y, m] = inputMes.value ? inputMes.value.split('-').map(Number) : [];
            tituloCitas.textContent = y
                ? `Las citas programadas para el mes de ${MESES[m - 1]} de ${y} son:`
                : 'Las citas programadas para el mes elegido son:';
        } else {
            const match = /^(\d{4})-W(\d{2})$/.exec(inputSemana.value);
            tituloCitas.textContent = match
                ? `Las citas programadas para la semana ${Number(match[2])} de ${match[1]} son:`
                : 'Las citas programadas para la semana elegida son:';
        }
    }
    filtros.forEach((r) => r.addEventListener('change', actualizarFiltroCitas));
    inputMes.addEventListener('input', actualizarFiltroCitas);
    inputSemana.addEventListener('input', actualizarFiltroCitas);
    actualizarFiltroCitas();

    document.getElementById('password').addEventListener('input', () => {
        const c = document.getElementById('confirmarPassword');
        if (c.value) validateField(c);
    });
    document.getElementById('horarioContactoInicio').addEventListener('input', () => {
        validateField(document.getElementById('horarioContactoFin'));
    });
    document.getElementById('telefonoMovil').addEventListener('input', (e) => {
        e.target.value = e.target.value.replace(/[^\d\s()-]/g, '');
    });
    document.getElementById('codigoPostal').addEventListener('input', (e) => {
        e.target.value = e.target.value.replace(/\D/g, '');
    });

    /* ---------- Envío simulado ---------- */
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        successMsg.hidden = true;

        // Revalidar todos los pasos; si alguno falla, regresar a él
        for (let i = 0; i < steps.length; i++) {
            if (!validateStep(i)) {
                showStep(i);
                validateStep(i);
                return;
            }
        }

        // Términos y condiciones
        const terminos = document.getElementById('terminos');
        const labelTerm = form.querySelector('label[for="terminos"]');
        const oldErr = labelTerm.nextElementSibling;
        if (oldErr && oldErr.classList.contains('error-msg')) oldErr.remove();
        if (!terminos.checked) {
            const span = document.createElement('span');
            span.className = 'error-msg';
            span.textContent = 'Debes aceptar los términos y condiciones.';
            labelTerm.insertAdjacentElement('afterend', span);
            return;
        }

        // Simulación de envío al servidor
        submitBtn.disabled = true;
        submitBtn.value = 'Enviando...';

        setTimeout(() => {
            form.reset();
            form.querySelectorAll('.error-msg').forEach((s) => s.remove());
            form.querySelectorAll('.invalid').forEach((el) => el.classList.remove('invalid'));
            submitBtn.disabled = false;
            submitBtn.value = 'Enviar Solicitud';
            showStep(0);
            successMsg.hidden = false;
            successMsg.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => (successMsg.hidden = true), 8000);
        }, 1500);
    });

    form.addEventListener('reset', () => {
        setTimeout(() => {
            form.querySelectorAll('.error-msg').forEach((s) => s.remove());
            form.querySelectorAll('.invalid').forEach((el) => el.classList.remove('invalid'));
            Object.keys(socialMap).forEach((id) => syncSocial(id));
            actualizarEdad();
            delete document.getElementById('codigoPostal').dataset.auto;
            actualizarListasDomicilio();
            form.querySelectorAll('.pw-toggle').forEach((btn) => {
                document.getElementById(btn.dataset.target).type = 'password';
                btn.classList.remove('shown');
                btn.setAttribute('aria-pressed', 'false');
                btn.setAttribute('aria-label', 'Mostrar contraseña');
            });
            showStep(0);
        }, 0);
    });

        /* ---------- Domicilio: opciones desde assets/data/domicilios.json ---------- */
    let domicilios = { paises: [], estadosMexico: [], ejemplosMexico: [] };
    const inPais = document.getElementById('pais');
    const inEstado = document.getElementById('estado');
    const inCiudad = document.getElementById('ciudad');
    const inCP = document.getElementById('codigoPostal');
    const dlPaises = document.getElementById('listaPaises');
    const dlEstados = document.getElementById('listaEstados');
    const dlCiudades = document.getElementById('listaCiudades');

    const norm = (s) => s.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const esMexico = () => norm(inPais.value) === 'mexico';

    function llenarLista(datalist, valores) {
        datalist.replaceChildren(...valores.map((v) => {
            const o = document.createElement('option');
            o.value = v;
            return o;
        }));
    }

    function actualizarListasDomicilio() {
        llenarLista(dlEstados, esMexico() ? domicilios.estadosMexico : []);
        const est = norm(inEstado.value);
        const ciudades = esMexico()
            ? domicilios.ejemplosMexico.filter((e) => !est || norm(e.estado) === est).map((e) => e.ciudad)
            : [];
        llenarLista(dlCiudades, [...new Set(ciudades)]);
    }

    // Si la ciudad está en el catálogo, sugiere estado y código postal (siguen siendo editables)
    function autocompletarDesdeCiudad() {
        if (!esMexico() || !inCiudad.value.trim()) return;
        const est = norm(inEstado.value);
        const coincidencias = domicilios.ejemplosMexico.filter(
            (e) => norm(e.ciudad) === norm(inCiudad.value) && (!est || norm(e.estado) === est)
        );
        if (coincidencias.length !== 1) return;
        const m = coincidencias[0];
        if (!inEstado.value.trim()) {
            inEstado.value = m.estado;
            clearError(inEstado);
        }
        if (!inCP.value || inCP.dataset.auto === '1') {
            inCP.value = m.cp;
            inCP.dataset.auto = '1';
            clearError(inCP);
        }
    }

    inPais.addEventListener('input', actualizarListasDomicilio);
    inEstado.addEventListener('input', actualizarListasDomicilio);
    inCiudad.addEventListener('input', autocompletarDesdeCiudad);
    inEstado.addEventListener('change', autocompletarDesdeCiudad);
    inCP.addEventListener('input', () => delete inCP.dataset.auto);

    fetch('assets/data/domicilios.json')
        .then((r) => {
            if (!r.ok) throw new Error(r.status);
            return r.json();
        })
        .then((data) => {
            domicilios = data;
            llenarLista(dlPaises, data.paises || []);
            actualizarListasDomicilio();
        })
        .catch((err) => console.warn('No se pudo cargar domicilios.json (captura manual disponible):', err));

    showStep(0);
});
