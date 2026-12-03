<?php
// Conexion MySQLi (estilo procedural) + sesion
// Ajusta estos datos si tu XAMPP es diferente.
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "dblogin";   // Base de datos que tu creas en phpMyAdmin

// Los errores de MySQL los manejamos nosotros con if(), no con excepciones
mysqli_report(MYSQLI_REPORT_OFF);

$con = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$con) {
    die("Error de conexion: " . mysqli_connect_error() .
        ". Verifica que MySQL este encendido en XAMPP y que exista la base de datos '" . $db_name . "'.");
}
mysqli_set_charset($con, "utf8mb4");

// Crea la tabla automaticamente si todavia no existe
$sql_tabla = "CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    ap_paterno VARCHAR(50) NOT NULL,
    ap_materno VARCHAR(50) NOT NULL DEFAULT '',
    fecha_nac DATE NOT NULL,
    genero CHAR(1) NOT NULL,
    correo VARCHAR(100) NOT NULL UNIQUE,
    telefono VARCHAR(20) NOT NULL,
    usuario VARCHAR(30) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($con, $sql_tabla)) {
    die("No se pudo crear la tabla usuarios: " . mysqli_error($con));
}

session_start();
