<?php
// MecaGest - Practica 06: crear un empleado (solo admin).
// El admin (manager) da de alta las cuentas de empleado con el mismo
// formulario de la Practica 04. Los clientes NO se crean aqui: se
// registran solos desde el login (registro.php).
require "conexion.php";
require "funciones.php";
requerir_rol('admin');

$errores = array();
$datos = datos_vacios();
$datos['rol'] = "empleado";

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $datos = datos_desde_post();
    $datos['rol'] = "empleado"; // aqui solo se crean empleados
    $errores = validar_usuario($datos, true);

    if (count($errores) == 0) {
        $hash = password_hash($datos['password'], PASSWORD_DEFAULT);
        $sql = "INSERT INTO usuarios
                (nombre, ap_paterno, ap_materno, fecha_nac, genero, correo, telefono,
                 telefono_fijo, direccion, pais, estado, ciudad, codigo_postal,
                 horario_inicio, horario_fin, usuario, password, rol, activo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'empleado', 1)";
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
            poner_mensaje("Empleado '" . $datos['usuario'] . "' creado correctamente.");
            header("Location: usuarios.php");
            exit;
        } elseif (mysqli_stmt_errno($stmt) == 1062) {
            $errores[] = "El usuario o el correo ya están registrados.";
        } else {
            $errores[] = "Error al crear el empleado: " . mysqli_stmt_error($stmt);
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
    <title>Crear empleado - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Crear Empleado</h2>
        <p>Da de alta una cuenta de empleado del taller</p>
    </header>

    <main>
        <div class="barra">
            Sesión iniciada como: <b><?php echo esc($_SESSION['usuario']); ?></b>
            <span class="badge">Admin</span>
            <a href="panel_admin.php">Panel</a>
            <a href="usuarios.php">Usuarios</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>

        <?php mostrar_mensaje(); ?>
        <?php foreach ($errores as $err) { echo '<p class="error-msg">' . esc($err) . '</p>'; } ?>

        <p>La cuenta se crea con rol <b>Empleado</b>. Para crear un cliente no
        uses este formulario: el cliente se registra solo desde el login.</p>

        <form method="post" action="crear_empleado.php">
            <?php campos_usuario($datos, false, false); ?>
            <input type="submit" value="Crear empleado">
        </form>

        <p><a href="usuarios.php">Volver al listado</a></p>
    </main>
</body>
</html>
