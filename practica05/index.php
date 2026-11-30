<?php
// Punto de entrada: manda al listado si hay sesion, o al login si no
require "conexion.php";
if (isset($_SESSION['id'])) {
    header("Location: usuarios.php");
} else {
    header("Location: login.php");
}
exit;
