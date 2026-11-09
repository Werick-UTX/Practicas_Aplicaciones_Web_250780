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
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    const digitos = (v) => v.replace(/\D/g, '');

    const rules = {
        Nombre: (v) => !soloLetras.test(v) ? 'Solo se permiten letras.' : v.trim().length < 2 ? 'Mínimo 2 caracteres.' : '',
        apPaterno: (v) => !soloLetras.test(v) ? 'Solo se permiten letras.' : '',
        apMaterno: (v) => v && !soloLetras.test(v) ? 'Solo se permiten letras.' : '',
        fechaNac: (v) => {
            const hoy = new Date();
            const nac = new Date(v);
            if (nac > hoy) return 'La fecha no puede ser futura.';
            let edad = hoy.getFullYear() - nac.getFullYear();
            const m = hoy.getMonth() - nac.getMonth();
            if (m < 0 || (m === 0 && hoy.getDate() < nac.getDate())) edad--;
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
    ['chkFacebook', 'chkLinkedin', 'chkWhatsapp'].forEach((id) => {
        document.getElementById(id).addEventListener('change', () => {
            const target = { chkFacebook: 'urlFacebook', chkLinkedin: 'urlLinkedin', chkWhatsapp: 'whatsAppQR' }[id];
            validateField(document.getElementById(target));
        });
    });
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
            showStep(0);
        }, 0);
    });

    showStep(0);
});