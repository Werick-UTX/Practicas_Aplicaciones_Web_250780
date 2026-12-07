<?php
// MecaGest - Practica 06: punto de entrada.
// Con sesion -> panel segun el rol; sin sesion -> login.
require "conexion.php";
if (isset($_SESSION['id'])) {
    header("Location: " . (isset($_SESSION['rol']) && $_SESSION['rol'] === 'empleado'
        ? "panel_empleado.php" : "panel_cliente.php"));
} else {
    header("Location: login.php");
}
exit;
