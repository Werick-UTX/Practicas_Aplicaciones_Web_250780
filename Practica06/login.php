<?php
// MecaGest - Practica 06: inicio de sesion con roles.
// Basado en login.php de la Practica 05; agrega el rol a la sesion y
// redirige a cada panel: admin -> panel_admin.php,
// empleado -> panel_empleado.php, cliente -> panel_cliente.php.
// Desde aqui tambien se crea una cuenta nueva (registro de clientes).
require "conexion.php";
require "funciones.php";

if (isset($_SESSION['id'])) {
    header("Location: " . panel_por_rol($_SESSION['rol']));
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $usuario = post('usuario');
    $password = isset($_POST['password']) ? $_POST['password'] : "";

    $stmt = mysqli_prepare($con, "SELECT id, usuario, password, rol, activo FROM usuarios WHERE usuario = ?");
    mysqli_stmt_bind_param($stmt, "s", $usuario);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $fila = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$fila || !password_verify($password, $fila['password'])) {
        $error = "Usuario o contrasena incorrectos.";
    } elseif ($fila['activo'] != 1) {
        $error = "Tu cuenta esta desactivada. Contacta a un administrador.";
    } else {
        session_regenerate_id(true);
        $_SESSION['id'] = $fila['id'];
        $_SESSION['usuario'] = $fila['usuario'];
        $_SESSION['rol'] = $fila['rol'];
        header("Location: " . panel_por_rol($fila['rol']));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>MecaGest</h2>
        <p>Inicia sesión para entrar al sistema</p>
    </header>

    <main class="angosto">
        <?php mostrar_mensaje(); ?>
        <?php if ($error != "") { echo '<p class="error-msg">' . esc($error) . '</p>'; } ?>

        <form method="post" action="login.php">
            <fieldset>
                <legend>Acceso</legend>

                <label for="usuario">Usuario:</label><br>
                <input type="text" name="usuario" id="usuario" value="<?php echo isset($usuario) ? esc($usuario) : ""; ?>"><br>

                <label for="password">Contraseña:</label><br>
                <input type="password" name="password" id="password"><br>

                <input type="submit" value="Entrar">
            </fieldset>
        </form>

        <p>¿No tienes cuenta? <a href="registro.php"><b>Crear cuenta nueva</b></a> (se crea como cliente).</p>

        <fieldset>
            <legend>Cuentas de prueba</legend>
            <p>Admin: <b>admin</b> / Prueba123 (manager: crea empleados y los borra).</p>
            <p>Empleado: <b>empleado</b> / Prueba123 (gestiona refacciones, herramientas, préstamos y citas).</p>
            <p>Cliente: <b>cliente</b> / Prueba123 (bienvenida y sus citas).</p>
        </fieldset>
    </main>
</body>
</html>
