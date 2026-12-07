<?php
// MecaGest - Practica 06: eliminacion FISICA de un usuario (solo empleado).
// Igual que eliminar.php de la Practica 05, con control de rol.
// OJO: si el usuario tiene prestamos o movimientos, MySQL rechaza el
// borrado por las llaves foraneas; primero desactiva la cuenta.
require "conexion.php";
require "funciones.php";
requerir_rol('empleado');

$id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;

if ($id == $_SESSION['id']) {
    poner_mensaje("No puedes eliminar tu propia cuenta mientras tienes la sesion iniciada.");
    header("Location: usuarios.php");
    exit;
}

$stmt = mysqli_prepare($con, "SELECT id, nombre, ap_paterno, usuario FROM usuarios WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$u = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$u) {
    poner_mensaje("El usuario no existe.");
    header("Location: usuarios.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['confirmar'])) {
    $stmt = mysqli_prepare($con, "DELETE FROM usuarios WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) == 1) {
        poner_mensaje("Usuario '" . $u['usuario'] . "' eliminado definitivamente de la base de datos.");
    } else {
        poner_mensaje("No se pudo eliminar el usuario: " . mysqli_stmt_error($stmt)
            . " Si tiene prestamos o movimientos, desactiva la cuenta en lugar de eliminarla.");
    }
    mysqli_stmt_close($stmt);
    header("Location: usuarios.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eliminar usuario - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Eliminar Usuario</h2>
        <p>Esta acción borra el registro de la base de datos</p>
    </header>

    <main class="angosto">
        <p class="error-msg">
            Vas a eliminar DEFINITIVAMENTE a
            <?php echo esc($u['nombre'] . " " . $u['ap_paterno']); ?>
            (usuario: <?php echo esc($u['usuario']); ?>). Esta acción no se puede deshacer.
        </p>

        <form method="post" action="eliminar.php">
            <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
            <input type="submit" class="btn-peligro" name="confirmar" value="Sí, eliminar">
        </form>

        <p><a href="usuarios.php">Cancelar</a></p>
    </main>
</body>
</html>
