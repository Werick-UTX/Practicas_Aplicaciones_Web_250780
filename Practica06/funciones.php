<?php
// MecaGest - Practica 06
// Funciones comunes (procedurales). Basadas en la Practica 05, ampliadas
// con roles, domicilio y helpers de inventario.

// Escapa texto para imprimirlo de forma segura en HTML
function esc($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

// Obliga a tener sesion iniciada
function requerir_sesion() {
    if (!isset($_SESSION['id'])) {
        header("Location: login.php");
        exit;
    }
}

// Panel principal segun el rol
function panel_por_rol($rol) {
    if ($rol === 'admin') return "panel_admin.php";
    if ($rol === 'empleado') return "panel_empleado.php";
    if ($rol === 'cliente') return "panel_cliente.php";
    return "login.php";
}

// Obliga a tener sesion y uno de los roles dados ('admin', 'empleado'
// o 'cliente'). $rol puede ser un string o un arreglo de roles.
function requerir_rol($rol) {
    requerir_sesion();
    $permitidos = is_array($rol) ? $rol : array($rol);
    if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $permitidos)) {
        poner_mensaje("No tienes permiso para ver esa pagina.");
        header("Location: " . panel_por_rol(isset($_SESSION['rol']) ? $_SESSION['rol'] : ""));
        exit;
    }
}

// Guarda un mensaje para mostrarlo en la siguiente pagina
function poner_mensaje($texto) {
    $_SESSION['mensaje'] = $texto;
}

// Muestra (y borra) el mensaje guardado
function mostrar_mensaje() {
    if (isset($_SESSION['mensaje'])) {
        echo '<div class="alerta">' . esc($_SESSION['mensaje']) . '</div>';
        unset($_SESSION['mensaje']);
    }
}

// Valor de un campo POST (o cadena vacia)
function post($campo) {
    return isset($_POST[$campo]) ? trim($_POST[$campo]) : "";
}

// Valida los datos del usuario. Regresa un arreglo de errores (vacio = todo bien)
// $password_obligatoria: true al registrar, false al editar (vacia = no cambia)
function validar_usuario($d, $password_obligatoria) {
    $e = array();

    if (strlen($d['nombre']) < 2) {
        $e[] = "El nombre debe tener al menos 2 caracteres.";
    }
    if ($d['ap_paterno'] === "") {
        $e[] = "El apellido paterno es obligatorio.";
    }
    if ($d['ap_materno'] !== "" && !preg_match('/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s\'.-]+$/u', $d['ap_materno'])) {
        $e[] = "El apellido materno solo admite letras.";
    }

    $f = explode("-", $d['fecha_nac']);
    if (count($f) != 3 || !checkdate((int)$f[1], (int)$f[2], (int)$f[0])) {
        $e[] = "La fecha de nacimiento no es valida.";
    } elseif ($d['fecha_nac'] > date("Y-m-d")) {
        $e[] = "La fecha de nacimiento no puede ser futura.";
    } else {
        $nac = new DateTime($d['fecha_nac']);
        $edad = (new DateTime())->diff($nac)->y;
        if ($edad < 18) {
            $e[] = "Debes ser mayor de 18 años.";
        }
        if ($edad > 120) {
            $e[] = "La edad no puede ser mayor a 120 años.";
        }
    }

    if (!in_array($d['genero'], array("M", "F", "X"))) {
        $e[] = "Selecciona un genero.";
    }
    if (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) {
        $e[] = "El correo no es valido.";
    }
    if (strlen(preg_replace('/\D/', '', $d['telefono'])) != 10) {
        $e[] = "El telefono debe tener 10 digitos.";
    }
    if ($d['telefono_fijo'] !== "" && strlen(preg_replace('/\D/', '', $d['telefono_fijo'])) != 10) {
        $e[] = "El telefono fijo debe tener 10 digitos.";
    }
    if ($d['codigo_postal'] !== "" && !preg_match('/^\d{5}$/', $d['codigo_postal'])) {
        $e[] = "El codigo postal debe tener 5 digitos.";
    }
    if ($d['horario_inicio'] !== "" && $d['horario_fin'] !== "" && $d['horario_fin'] <= $d['horario_inicio']) {
        $e[] = "La hora final de contacto debe ser posterior a la inicial.";
    }
    if (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $d['usuario'])) {
        $e[] = "El usuario debe tener de 4 a 30 caracteres (letras, numeros o guion bajo, sin espacios).";
    }
    if (!in_array($d['rol'], array("admin", "empleado", "cliente"))) {
        $e[] = "El rol debe ser admin, empleado o cliente.";
    }

    // Misma regla que el formulario de la Practica 04: 8+, mayuscula y numero
    if ($password_obligatoria || $d['password'] !== "") {
        if (strlen($d['password']) < 8) {
            $e[] = "La contrasena debe tener al menos 8 caracteres.";
        } elseif (!preg_match('/[A-Z]/', $d['password'])) {
            $e[] = "La contrasena debe incluir al menos una mayuscula.";
        } elseif (!preg_match('/\d/', $d['password'])) {
            $e[] = "La contrasena debe incluir al menos un numero.";
        }
        if ($d['password'] !== $d['password2']) {
            $e[] = "Las contrasenas no coinciden.";
        }
    }
    return $e;
}

// Imprime los campos del formulario de usuario (registro y edicion)
function campos_usuario($d, $es_edicion, $permitir_rol = true) {
    ?>
    <fieldset>
        <legend>Datos Personales</legend>

        <label for="nombre">Nombre:</label><br>
        <input type="text" name="nombre" id="nombre" value="<?php echo esc($d['nombre']); ?>"><br>

        <label for="ap_paterno">Apellido paterno:</label><br>
        <input type="text" name="ap_paterno" id="ap_paterno" value="<?php echo esc($d['ap_paterno']); ?>"><br>

        <label for="ap_materno">Apellido materno (opcional):</label><br>
        <input type="text" name="ap_materno" id="ap_materno" value="<?php echo esc($d['ap_materno']); ?>"><br>

        <label for="fecha_nac">Fecha de nacimiento:</label><br>
        <input type="date" name="fecha_nac" id="fecha_nac" value="<?php echo esc($d['fecha_nac']); ?>"><br>

        <label for="genero">Género:</label><br>
        <select name="genero" id="genero">
            <option value="">-- Selecciona --</option>
            <option value="M" <?php if ($d['genero'] == "M") echo "selected"; ?>>Masculino</option>
            <option value="F" <?php if ($d['genero'] == "F") echo "selected"; ?>>Femenino</option>
            <option value="X" <?php if ($d['genero'] == "X") echo "selected"; ?>>Prefiero no decirlo</option>
        </select>
    </fieldset>

    <fieldset>
        <legend>Datos de Contacto</legend>

        <label for="correo">Correo electrónico:</label><br>
        <input type="text" name="correo" id="correo" value="<?php echo esc($d['correo']); ?>"><br>

        <label for="telefono">Teléfono móvil (10 dígitos):</label><br>
        <input type="text" name="telefono" id="telefono" value="<?php echo esc($d['telefono']); ?>"><br>

        <label for="telefono_fijo">Teléfono fijo (opcional):</label><br>
        <input type="text" name="telefono_fijo" id="telefono_fijo" value="<?php echo esc($d['telefono_fijo']); ?>"><br>

        <label for="horario_inicio">Favor de contactar en el horario (opcional):</label><br>
        <input type="time" name="horario_inicio" id="horario_inicio" value="<?php echo esc($d['horario_inicio']); ?>">
        <input type="time" name="horario_fin" id="horario_fin" value="<?php echo esc($d['horario_fin']); ?>">
    </fieldset>

    <fieldset>
        <legend>Datos de Ubicación</legend>

        <label for="direccion">Dirección:</label><br>
        <input type="text" name="direccion" id="direccion" value="<?php echo esc($d['direccion']); ?>" placeholder="Calle, Número, Colonia"><br>

        <label for="pais">País:</label><br>
        <input type="text" name="pais" id="pais" value="<?php echo esc($d['pais']); ?>" placeholder="México"><br>

        <label for="estado">Estado:</label><br>
        <input type="text" name="estado" id="estado" value="<?php echo esc($d['estado']); ?>"><br>

        <label for="ciudad">Ciudad:</label><br>
        <input type="text" name="ciudad" id="ciudad" value="<?php echo esc($d['ciudad']); ?>"><br>

        <label for="codigo_postal">Código Postal (5 dígitos, opcional):</label><br>
        <input type="text" name="codigo_postal" id="codigo_postal" maxlength="5" value="<?php echo esc($d['codigo_postal']); ?>">
    </fieldset>

    <fieldset>
        <legend>Datos de Acceso</legend>

        <label for="usuario">Usuario:</label><br>
        <input type="text" name="usuario" id="usuario" value="<?php echo esc($d['usuario']); ?>"><br>

        <label for="password">Contraseña<?php if ($es_edicion) echo " (déjala vacía para no cambiarla)"; ?>:</label><br>
        <input type="password" name="password" id="password"><br>

        <label for="password2">Confirmar contraseña:</label><br>
        <input type="password" name="password2" id="password2"><br>

        <?php if ($permitir_rol) { ?>
        <label for="rol">Rol:</label><br>
        <select name="rol" id="rol">
            <option value="cliente" <?php if ($d['rol'] == "cliente") echo "selected"; ?>>Cliente</option>
            <option value="empleado" <?php if ($d['rol'] == "empleado") echo "selected"; ?>>Empleado</option>
            <option value="admin" <?php if ($d['rol'] == "admin") echo "selected"; ?>>Admin (manager)</option>
        </select>
        <?php } else { ?>
        <input type="hidden" name="rol" value="<?php echo esc($d['rol']); ?>">
        <?php } ?>
    </fieldset>
    <?php
}

// Lee los datos del usuario desde $_POST
function datos_desde_post() {
    return array(
        'nombre'         => post('nombre'),
        'ap_paterno'     => post('ap_paterno'),
        'ap_materno'     => post('ap_materno'),
        'fecha_nac'      => post('fecha_nac'),
        'genero'         => post('genero'),
        'correo'         => post('correo'),
        'telefono'       => post('telefono'),
        'telefono_fijo'  => post('telefono_fijo'),
        'direccion'      => post('direccion'),
        'pais'           => post('pais'),
        'estado'         => post('estado'),
        'ciudad'         => post('ciudad'),
        'codigo_postal'  => post('codigo_postal'),
        'horario_inicio' => post('horario_inicio'),
        'horario_fin'    => post('horario_fin'),
        'usuario'        => post('usuario'),
        'password'       => isset($_POST['password']) ? $_POST['password'] : "",
        'password2'      => isset($_POST['password2']) ? $_POST['password2'] : "",
        'rol'            => in_array(post('rol'), array("admin", "empleado", "cliente")) ? post('rol') : "cliente",
    );
}

// Datos vacios para formulario nuevo
function datos_vacios() {
    return array(
        'nombre' => "", 'ap_paterno' => "", 'ap_materno' => "", 'fecha_nac' => "",
        'genero' => "", 'correo' => "", 'telefono' => "", 'telefono_fijo' => "",
        'direccion' => "", 'pais' => "", 'estado' => "", 'ciudad' => "",
        'codigo_postal' => "", 'horario_inicio' => "", 'horario_fin' => "",
        'usuario' => "", 'password' => "", 'password2' => "", 'rol' => "cliente",
    );
}

// Nombre completo de un usuario (para mostrarlo en prestamos y movimientos)
function nombre_completo($u) {
    return trim($u['nombre'] . " " . $u['ap_paterno'] . " " . $u['ap_materno']);
}
