<?php
// MecaGest - Practica 06: cierre de sesion (igual que la Practica 05).
session_start();
$_SESSION = array();
session_destroy();
header("Location: login.php");
exit;
