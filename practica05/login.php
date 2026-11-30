<?php
require "conexion.php";
require "funciones.php";

if (isset($_SESSION['id'])) {
    header("Location: usuarios.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $usuario = post('usuario');
    $password = isset($_POST['password']) ? $_POST['password'] : "";

    $stmt = mysqli_prepare($con, "SELECT id, usuario, password, activo FROM usuarios WHERE usuario = ?");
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
        header("Location: usuarios.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Iniciar sesion</title>
</head>
<body>
    <h2>Iniciar sesion</h2>

    <?php mostrar_mensaje(); ?>
    <?php if ($error != "") { echo "<p><b>" . esc($error) . "</b></p>"; } ?>

    <form method="post" action="login.php">
        <p>Usuario:<br>
        <input type="text" name="usuario" value="<?php echo isset($usuario) ? esc($usuario) : ""; ?>"></p>

        <p>Contrasena:<br>
        <input type="password" name="password"></p>

        <input type="submit" value="Entrar">
    </form>

    <p><a href="registro.php">Registrarse</a></p>
</body>
</html>
