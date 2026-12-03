<?php
require "conexion.php";
require "funciones.php";

$errores = array();
$datos = datos_vacios();

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $datos = datos_desde_post();
    $errores = validar_usuario($datos, true);

    if (count($errores) == 0) {
        $hash = password_hash($datos['password'], PASSWORD_DEFAULT);
        $sql = "INSERT INTO usuarios (nombre, ap_paterno, ap_materno, fecha_nac, genero, correo, telefono, usuario, password, activo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "sssssssss",
            $datos['nombre'], $datos['ap_paterno'], $datos['ap_materno'], $datos['fecha_nac'],
            $datos['genero'], $datos['correo'], $datos['telefono'], $datos['usuario'], $hash);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            poner_mensaje("Usuario registrado correctamente. Ya puedes iniciar sesion.");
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
    <title>Registro de usuario</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <header>
        <h2>Registro de Nuevos Usuarios</h2>
        <p>Complete los campos para crear una cuenta en el sistema</p>
    </header>

    <main>
        <?php foreach ($errores as $err) { echo '<p class="error-msg">' . esc($err) . '</p>'; } ?>

        <form method="post" action="registro.php">
            <?php campos_usuario($datos, false); ?>
            <input type="submit" value="Registrar">
        </form>

        <p><a href="login.php">Ya tengo cuenta (Iniciar sesión)</a></p>
    </main>
</body>
</html>
