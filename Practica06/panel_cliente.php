<?php
// MecaGest - Practica 06: panel del cliente (SOLO LECTURA, salvo citas).
// El cliente ve el catalogo de refacciones y herramientas con su
// disponibilidad. No puede agregar ni descontar refacciones, ni pedir
// ni devolver herramientas: los prestamos son exclusivos de empleados.
// Lo unico que el cliente si puede hacer es pedir citas para su carro
// (ver citas.php).
require "conexion.php";
require "funciones.php";
requerir_rol('cliente');

$res_refacciones = mysqli_query($con,
    "SELECT nombre, categoria, stock, unidad FROM refacciones ORDER BY categoria, nombre");
$res_herramientas = mysqli_query($con,
    "SELECT nombre, categoria, stock_total, stock_disponible, unidad FROM herramientas ORDER BY categoria, nombre");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Cliente - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Panel de Cliente</h2>
        <p>MecaGest · Consulta de catálogo y préstamos</p>
    </header>

    <main class="ancho">
        <div class="barra">
            Sesión iniciada como: <b><?php echo esc($_SESSION['usuario']); ?></b>
            <span class="badge">Cliente</span>
            <a href="citas.php">Mis citas</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>

        <?php mostrar_mensaje(); ?>

        <p class="solo-lectura">Vista de solo lectura: para solicitar o devolver una herramienta, o para
        consultar el uso de una refacción, acude con un empleado del taller.
        Para tu carro, puedes pedir una cita en <a href="citas.php">Mis citas</a>.</p>

        <h2>Catálogo de refacciones</h2>
        <div class="tabla-scroll">
        <table>
            <tr><th>Refacción</th><th>Categoría</th><th>Existencias</th><th>Unidad</th></tr>
            <?php while ($r = mysqli_fetch_assoc($res_refacciones)) { ?>
            <tr>
                <td><?php echo esc($r['nombre']); ?></td>
                <td><?php echo esc($r['categoria']); ?></td>
                <td><?php echo (int)$r['stock']; ?></td>
                <td><?php echo esc($r['unidad']); ?></td>
            </tr>
            <?php } ?>
        </table>
        </div>

        <h2>Catálogo de herramientas</h2>
        <div class="tabla-scroll">
        <table>
            <tr><th>Herramienta</th><th>Categoría</th><th>Disponibles</th><th>Total del taller</th><th>Unidad</th></tr>
            <?php while ($h = mysqli_fetch_assoc($res_herramientas)) { ?>
            <tr>
                <td><?php echo esc($h['nombre']); ?></td>
                <td><?php echo esc($h['categoria']); ?></td>
                <td><b><?php echo (int)$h['stock_disponible']; ?></b></td>
                <td><?php echo (int)$h['stock_total']; ?></td>
                <td><?php echo esc($h['unidad']); ?></td>
            </tr>
            <?php } ?>
        </table>
        </div>
    </main>
</body>
</html>
