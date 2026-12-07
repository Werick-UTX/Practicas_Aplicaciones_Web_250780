<?php
// MecaGest - Practica 06: registro de clientes.
// Diseno: formulario por pasos de la Practica 04 (assets/styles/styles.css
// y assets/scripts/registro.js). Logica: la de registro.php de la
// Practica 05, ampliada con domicilio. El registro siempre crea cuentas
// con rol "cliente": las cuentas de empleado solo las crea otro empleado
// desde "Editar usuario".
require "conexion.php";
require "funciones.php";

if (isset($_SESSION['id'])) {
    header("Location: " . ($_SESSION['rol'] === 'empleado' ? "panel_empleado.php" : "panel_cliente.php"));
    exit;
}

$errores = array();
$datos = datos_vacios();

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $datos = datos_desde_post();
    $datos['rol'] = "cliente"; // el registro publico nunca crea empleados
    $errores = validar_usuario($datos, true);

    if (count($errores) == 0) {
        $hash = password_hash($datos['password'], PASSWORD_DEFAULT);
        $sql = "INSERT INTO usuarios
                (nombre, ap_paterno, ap_materno, fecha_nac, genero, correo, telefono,
                 telefono_fijo, direccion, pais, estado, ciudad, codigo_postal,
                 horario_inicio, horario_fin, usuario, password, rol, activo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'cliente', 1)";
        $stmt = mysqli_prepare($con, $sql);
        $horario_inicio = $datos['horario_inicio'] !== "" ? $datos['horario_inicio'] : null;
        $horario_fin = $datos['horario_fin'] !== "" ? $datos['horario_fin'] : null;
        mysqli_stmt_bind_param($stmt, "sssssssssssssssss",
            $datos['nombre'], $datos['ap_paterno'], $datos['ap_materno'], $datos['fecha_nac'],
            $datos['genero'], $datos['correo'], $datos['telefono'],
            $datos['telefono_fijo'], $datos['direccion'], $datos['pais'], $datos['estado'],
            $datos['ciudad'], $datos['codigo_postal'],
            $horario_inicio, $horario_fin, $datos['usuario'], $hash);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            poner_mensaje("Cuenta de cliente creada correctamente. Ya puedes iniciar sesion.");
            header("Location: login.php");
            exit;
        } elseif (mysqli_stmt_errno($stmt) == 1062) {
            $errores[] = "El usuario o el correo ya estan registrados.";
        } else {
            $errores[] = "Error al guardar: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Nuevos Usuarios - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Registro de Nuevos Usuarios</h2>
        <p>Complete los campos para solicitar una cuenta en el sistema</p>
    </header>
    <main>
        <ol id="stepper" class="stepper">
            <li class="active">Personales</li>
            <li>Contacto</li>
            <li>Ubicación</li>
            <li>Acceso</li>
        </ol>

        <?php foreach ($errores as $err) { echo '<p class="error-msg">' . esc($err) . '</p>'; } ?>

        <div id="mensajeExito" class="alert-success" role="status" hidden>
            ✔ ¡Solicitud enviada correctamente! Revisaremos tus datos y te contactaremos pronto.
        </div>

        <form action="registro.php" method="post" id="formRegistro" novalidate>
            <fieldset class="step">
                <legend>Datos Personales</legend>

                <label for="Nombre">Nombre:</label><br>
                <input type="text" name="nombre" id="Nombre" placeholder="ej: Erick" value="<?php echo esc($datos['nombre']); ?>" required><br>

                <label for="apPaterno">Apellido Paterno:</label><br>
                <input type="text" name="ap_paterno" id="apPaterno" placeholder="ej: Cruz" value="<?php echo esc($datos['ap_paterno']); ?>" required><br>

                <label for="apMaterno">Apellido Materno:</label><br>
                <input type="text" name="ap_materno" id="apMaterno" placeholder="Opcional" value="<?php echo esc($datos['ap_materno']); ?>"><br>

                <label for="fechaNac">Fecha de Nacimiento:</label><br>
                <input type="date" name="fecha_nac" id="fechaNac" value="<?php echo esc($datos['fecha_nac']); ?>" required><br>
                <span id="edadInfo" class="age-info" aria-live="polite"></span><br>

                <label for="genero">Género:</label><br>
                <select name="genero" id="genero" required>
                    <option value="" disabled <?php if ($datos['genero'] == "") echo "selected"; ?>>Selecciona una opción</option>
                    <option value="M" <?php if ($datos['genero'] == "M") echo "selected"; ?>>Masculino</option>
                    <option value="F" <?php if ($datos['genero'] == "F") echo "selected"; ?>>Femenino</option>
                    <option value="X" <?php if ($datos['genero'] == "X") echo "selected"; ?>>Prefiero no decirlo</option>
                </select><br>
            </fieldset>

            <fieldset class="step">
                <legend>Datos de Contacto</legend>

                <label for="correo">Correo electrónico:</label><br>
                <input type="email" name="correo" id="correo" placeholder="ej: estoyloco@gmail.com" value="<?php echo esc($datos['correo']); ?>" required autocomplete="email"><br>

                <label for="telefonoMovil">Teléfono móvil</label><br>
                <input type="text" name="telefono" id="telefonoMovil" placeholder="ej: (55) 123-567-1234" value="<?php echo esc($datos['telefono']); ?>" required><br>

                <label for="telefonoFijo">Teléfono fijo</label><br>
                <input type="text" name="telefono_fijo" id="telefonoFijo" placeholder="Opcional" value="<?php echo esc($datos['telefono_fijo']); ?>"><br>

                <label for="horarioContactoInicio">Favor de contactar en el horario:</label>
                <input type="time" name="horario_inicio" id="horarioContactoInicio" value="<?php echo esc($datos['horario_inicio']); ?>">
                <input type="time" name="horario_fin" id="horarioContactoFin" value="<?php echo esc($datos['horario_fin']); ?>"><br>

                <h4>Redes Sociales</h4>
                <input type="checkbox" name="socialNetworks" id="chkFacebook">
                <label for="urlFacebook">Facebook:</label>
                <input type="url" name="urlFacebook" id="urlFacebook" placeholder="https://www.facebook.com/userName" disabled>
                <br>
                <input type="checkbox" name="socialNetworks" id="chkLinkedin">
                <label for="urlLinkedin">Linkedin:</label>
                <input type="url" name="urlLinkedin" id="urlLinkedin" placeholder="https://www.linkedin.com/in/userName" disabled>
                <br>
                <input type="checkbox" name="socialNetworks" id="chkWhatsapp">
                <label for="whatsAppQR">Whatsapp: (Cargar QR)</label>
                <input type="file" name="whatsAppQR" id="whatsAppQR" accept="image/*" disabled>
            </fieldset>

            <fieldset class="step">
                <legend>Datos de Ubicación</legend>

                <label for="direccion">Dirección:</label><br>
                <input type="text" name="direccion" id="direccion" placeholder="Calle, Número, Colonia" value="<?php echo esc($datos['direccion']); ?>" required><br>

                <label for="pais">País:</label><br>
                <input type="text" name="pais" id="pais" placeholder="México" list="listaPaises" autocomplete="off" value="<?php echo esc($datos['pais']); ?>" required><br>

                <label for="estado">Estado:</label><br>
                <input type="text" name="estado" id="estado" placeholder="Ciudad de México" list="listaEstados" autocomplete="off" value="<?php echo esc($datos['estado']); ?>" required><br>

                <label for="ciudad">Ciudad:</label><br>
                <input type="text" name="ciudad" id="ciudad" placeholder="Ciudad de México" list="listaCiudades" autocomplete="off" value="<?php echo esc($datos['ciudad']); ?>" required><br>

                <label for="codigoPostal">Código Postal:</label><br>
                <input type="text" name="codigo_postal" id="codigoPostal" placeholder="01234" maxlength="5" value="<?php echo esc($datos['codigo_postal']); ?>" required><br>

                <datalist id="listaPaises"></datalist>
                <datalist id="listaEstados"></datalist>
                <datalist id="listaCiudades"></datalist>
            </fieldset>

            <fieldset class="step">
                <legend>Datos de Acceso</legend>
                <label for="usuario">Usuario:</label><br>
                <input type="text" name="usuario" id="usuario" placeholder="estoyLocoWueric" value="<?php echo esc($datos['usuario']); ?>" required><br>

                <label for="password">Contraseña:</label><br>
                <div class="pw-wrap">
                    <input type="password" name="password" id="password" placeholder="********" required>
                    <button type="button" class="pw-toggle" data-target="password" aria-label="Mostrar contraseña" aria-pressed="false">👁</button>
                </div>

                <label for="confirmarPassword">Confirmar Contraseña:</label><br>
                <div class="pw-wrap">
                    <input type="password" name="password2" id="confirmarPassword" placeholder="********" required>
                    <button type="button" class="pw-toggle" data-target="confirmarPassword" aria-label="Mostrar contraseña" aria-pressed="false">👁</button>
                </div>

                <br>
                <input type="checkbox" id="terminos" value="validado">
                <label for="terminos">Acepto los términos y condiciones del uso de la plataforma MecaGest.</label>
                <p>Tu cuenta se crea con rol <b>Cliente</b> (panel de solo lectura).</p>
            </fieldset>

            <div class="form-nav">
                <button type="button" id="btnAnterior" class="btn-secondary">← Anterior</button>
                <button type="button" id="btnSiguiente">Siguiente →</button>
                <span id="accionesFinales" hidden>
                    <input type="submit" value="Enviar Solicitud">
                    <input type="reset" value="Limpiar Formulario">
                </span>
            </div>
        </form>

        <p><a href="login.php">Ya tengo cuenta (Iniciar sesión)</a></p>
    </main>
</body>
</html>
<script src="assets/scripts/registro.js"></script>
