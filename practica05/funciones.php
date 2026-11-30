<?php
// Funciones comunes (procedurales)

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

// Guarda un mensaje para mostrarlo en la siguiente pagina
function poner_mensaje($texto) {
    $_SESSION['mensaje'] = $texto;
}



// Valor de un campo POST (o cadena vacia)
function post($campo) {
    return isset($_POST[$campo]) ? trim($_POST[$campo]) : "";
}

// Valida los datos del usuario. Regresa un arreglo de errores (vacio = todo bien)
function validar_usuario($d, $password_obligatoria) {
    $e = array();

    if (strlen($d['nombre']) < 2) {
        $e[] = "El nombre debe tener al menos 2 caracteres.";
    }
    if ($d['ap_paterno'] === "") {
        $e[] = "El apellido paterno es obligatorio.";
    }

    $f = explode("-", $d['fecha_nac']);
    if (count($f) != 3 || !checkdate((int)$f[1], (int)$f[2], (int)$f[0])) {
        $e[] = "La fecha de nacimiento no es valida.";
    } elseif ($d['fecha_nac'] > date("Y-m-d")) {
        $e[] = "La fecha de nacimiento no puede ser futura.";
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
    if (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $d['usuario'])) {
        $e[] = "El usuario debe tener de 4 a 30 caracteres (letras, numeros o guion bajo, sin espacios).";
    }

    if ($password_obligatoria || $d['password'] !== "") {
        if (strlen($d['password']) < 6) {
            $e[] = "La contrasena debe tener al menos 6 caracteres.";
        }
        if ($d['password'] !== $d['password2']) {
            $e[] = "Las contrasenas no coinciden.";
        }
    }
    return $e;
}

// Muestra (y borra) el mensaje guardado
function mostrar_mensaje() {
    if (isset($_SESSION['mensaje'])) {
        echo '<div class="alerta">' . esc($_SESSION['mensaje']) . '</div>';
        unset($_SESSION['mensaje']);
    }
}

// Imprime los campos del formulario de usuario (registro y edicion)
function campos_usuario($d, $es_edicion) {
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

        <label for="telefono">Teléfono (10 dígitos):</label><br>
        <input type="text" name="telefono" id="telefono" value="<?php echo esc($d['telefono']); ?>">
    </fieldset>

    <fieldset>
        <legend>Datos de Acceso</legend>

        <label for="usuario">Usuario:</label><br>
        <input type="text" name="usuario" id="usuario" value="<?php echo esc($d['usuario']); ?>"><br>

        <label for="password">Contraseña<?php if ($es_edicion) echo " (déjala vacía para no cambiarla)"; ?>:</label><br>
        <input type="password" name="password" id="password"><br>

        <label for="password2">Confirmar contraseña:</label><br>
        <input type="password" name="password2" id="password2">
    </fieldset>
    <?php
}

// Lee los datos del usuario desde $_POST
function datos_desde_post() {
    return array(
        'nombre'     => post('nombre'),
        'ap_paterno' => post('ap_paterno'),
        'ap_materno' => post('ap_materno'),
        'fecha_nac'  => post('fecha_nac'),
        'genero'     => post('genero'),
        'correo'     => post('correo'),
        'telefono'   => post('telefono'),
        'usuario'    => post('usuario'),
        'password'   => isset($_POST['password']) ? $_POST['password'] : "",
        'password2'  => isset($_POST['password2']) ? $_POST['password2'] : ""
    );
}

// Datos vacios para formulario nuevo
function datos_vacios() {
    return array(
        'nombre' => "", 'ap_paterno' => "", 'ap_materno' => "", 'fecha_nac' => "",
        'genero' => "", 'correo' => "", 'telefono' => "", 'usuario' => "",
        'password' => "", 'password2' => ""
    );
}
