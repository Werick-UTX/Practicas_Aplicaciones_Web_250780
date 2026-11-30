<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once "conexion.php";
require_once "funciones.php";

requerir_sesion();

$id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
$errores = array();

// Cargar el usuario actual
$stmt = mysqli_prepare($con, "SELECT nombre, ap_paterno, ap_materno, fecha_nac, genero, correo, telefono, usuario FROM usuarios WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$datos = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$datos) {
    poner_mensaje("El usuario no existe.");
    header("Location: usuarios.php");
    exit;
}
$datos['password'] = "";
$datos['password2'] = "";

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $datos = datos_desde_post();
    $errores = validar_usuario($datos, false);

    if (count($errores) == 0) {
        if ($datos['password'] !== "") {
            // Cambia tambien la contrasena
            $hash = password_hash($datos['password'], PASSWORD_DEFAULT);
            $sql = "UPDATE usuarios SET nombre=?, ap_paterno=?, ap_materno=?, fecha_nac=?, genero=?, correo=?, telefono=?, usuario=?, password=? WHERE id=?";
            $stmt = mysqli_prepare($con, $sql);
            mysqli_stmt_bind_param($stmt, "sssssssssi",
                $datos['nombre'], $datos['ap_paterno'], $datos['ap_materno'], $datos['fecha_nac'],
                $datos['genero'], $datos['correo'], $datos['telefono'], $datos['usuario'], $hash, $id);
        } else {
            $sql = "UPDATE usuarios SET nombre=?, ap_paterno=?, ap_materno=?, fecha_nac=?, genero=?, correo=?, telefono=?, usuario=? WHERE id=?";
            $stmt = mysqli_prepare($con, $sql);
            mysqli_stmt_bind_param($stmt, "ssssssssi",
                $datos['nombre'], $datos['ap_paterno'], $datos['ap_materno'], $datos['fecha_nac'],
                $datos['genero'], $datos['correo'], $datos['telefono'], $datos['usuario'], $id);
        }

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            // Si edito su propia cuenta, actualiza el nombre de usuario en la sesion
            if ($id == $_SESSION['id']) {
                $_SESSION['usuario'] = $datos['usuario'];
            }
            poner_mensaje("Usuario actualizado correctamente.");
            header("Location: usuarios.php");
            exit;
        } elseif (mysqli_stmt_errno($stmt) == 1062) {
            $errores[] = "El usuario o el correo ya pertenecen a otra cuenta.";
        } else {
            $errores[] = "Error al actualizar: " . mysqli_stmt_error($stmt);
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
    <title>Editar usuario</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <header>
        <h2>Editar Usuario</h2>
        <p>Modificando la cuenta con ID <?php echo $id; ?></p>
    </header>

    <main>
        <?php foreach ($errores as $err) { echo '<p class="error-msg">' . esc($err) . '</p>'; } ?>

        <form method="post" action="editar.php">
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <?php campos_usuario($datos, true); ?>
            <input type="submit" value="Guardar cambios">
        </form>

        <p><a href="usuarios.php">Volver al listado</a></p>
    </main>
</body>
</html>
