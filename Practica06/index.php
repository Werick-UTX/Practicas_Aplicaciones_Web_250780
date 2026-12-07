<?php
// MecaGest - Practica 06: punto de entrada.
// Con sesion -> panel segun el rol; sin sesion -> login.
require "conexion.php";
require "funciones.php";
if (isset($_SESSION['id'])) {
    header("Location: " . panel_por_rol($_SESSION['rol']));
} else {
    header("Location: login.php");
}
exit;
