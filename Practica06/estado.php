<?php
// MecaGest - Practica 06: activa o desactiva una cuenta (solo empleado).
// Igual que estado.php de la Practica 05, con control de rol.
require "conexion.php";
require "funciones.php";
requerir_rol('empleado');

if ($_SERVER['REQUEST_METHOD'] != "POST") {
    header("Location: usuarios.php");
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$activo = (isset($_POST['activo']) && $_POST['activo'] == 1) ? 1 : 0;

if ($id == $_SESSION['id']) {
    poner_mensaje("No puedes cambiar el estado de tu propia cuenta.");
    header("Location: usuarios.php");
    exit;
}

$stmt = mysqli_prepare($con, "UPDATE usuarios SET activo = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "ii", $activo, $id);

if (mysqli_stmt_execute($stmt)) {
    poner_mensaje($activo == 1 ? "Cuenta activada." : "Cuenta desactivada.");
} else {
    poner_mensaje("Error al cambiar el estado: " . mysqli_stmt_error($stmt));
}
mysqli_stmt_close($stmt);

header("Location: usuarios.php");
exit;
