<?php
// MecaGest - Practica 06: panel del empleado.
// Solo rol empleado. Resumen del taller + prestamos activos + refacciones
// con stock bajo. Desde aqui se llega a refacciones, herramientas,
// prestamos y usuarios.
require "conexion.php";
require "funciones.php";
requerir_rol('empleado');

function contar($con, $sql) {
    $res = mysqli_query($con, $sql);
    $fila = $res ? mysqli_fetch_assoc($res) : array('total' => 0);
    return (int)$fila['total'];
}

$total_clientes = contar($con, "SELECT COUNT(*) AS total FROM usuarios WHERE rol = 'cliente' AND activo = 1");
$total_empleados = contar($con, "SELECT COUNT(*) AS total FROM usuarios WHERE rol = 'empleado' AND activo = 1");
$prestamos_activos = contar($con, "SELECT COUNT(*) AS total FROM prestamos WHERE estado = 'activo'");
$refacciones_bajo_stock = contar($con, "SELECT COUNT(*) AS total FROM refacciones WHERE stock <= 5");
$herramientas_disponibles = contar($con, "SELECT COALESCE(SUM(stock_disponible), 0) AS total FROM herramientas");

// Prestamos activos con cliente, herramienta y empleado que lo registro
$res_prestamos = mysqli_query($con,
    "SELECT p.id, h.nombre AS herramienta, p.cantidad, p.fecha_prestamo,
            p.fecha_devolucion_prevista,
            CONCAT(e.nombre, ' ', e.ap_paterno) AS empleado
     FROM prestamos p
     JOIN herramientas h ON h.id = p.herramienta_id
     JOIN usuarios e ON e.id = p.empleado_id
     WHERE p.estado = 'activo'
     ORDER BY p.fecha_prestamo DESC");

// Refacciones con stock bajo (5 o menos)
$res_bajo_stock = mysqli_query($con,
    "SELECT id, nombre, categoria, stock FROM refacciones WHERE stock <= 5 ORDER BY stock ASC, nombre ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Empleado - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Panel de Empleado</h2>
        <p>MecaGest · Gestión de taller mecánico</p>
    </header>

    <main class="ancho">
        <div class="barra">
            Sesión iniciada como: <b><?php echo esc($_SESSION['usuario']); ?></b>
            <span class="badge">Empleado</span>
            <a href="refacciones.php">Refacciones</a>
            <a href="herramientas.php">Herramientas</a>
            <a href="prestamos.php">Préstamos</a>
            <a href="citas.php">Citas</a>
            <a href="usuarios.php">Usuarios</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>

        <?php mostrar_mensaje(); ?>

        <div class="tarjetas">
            <div class="tarjeta"><span class="numero"><?php echo $total_clientes; ?></span>Clientes activos</div>
            <div class="tarjeta"><span class="numero"><?php echo $total_empleados; ?></span>Empleados activos</div>
            <div class="tarjeta"><span class="numero"><?php echo $prestamos_activos; ?></span>Préstamos activos</div>
            <div class="tarjeta"><span class="numero"><?php echo $herramientas_disponibles; ?></span>Herramientas disponibles</div>
            <div class="tarjeta alerta-tarjeta"><span class="numero"><?php echo $refacciones_bajo_stock; ?></span>Refacciones con stock bajo (≤ 5)</div>
        </div>

        <h2>Préstamos activos</h2>
        <?php if ($res_prestamos && mysqli_num_rows($res_prestamos) > 0) { ?>
        <div class="tabla-scroll">
        <table>
            <tr><th>Herramienta</th><th>Cantidad</th><th>La agarró</th><th>Fecha de préstamo</th><th>Devolución prevista</th></tr>
            <?php while ($p = mysqli_fetch_assoc($res_prestamos)) { ?>
            <tr>
                <td><?php echo esc($p['herramienta']); ?></td>
                <td><?php echo (int)$p['cantidad']; ?></td>
                <td><?php echo esc($p['empleado']); ?></td>
                <td><?php echo esc($p['fecha_prestamo']); ?></td>
                <td><?php echo esc($p['fecha_devolucion_prevista'] ?: "Sin fecha"); ?></td>
            </tr>
            <?php } ?>
        </table>
        </div>
        <p><a href="prestamos.php">Ir a Préstamos (devolver o registrar uno nuevo)</a></p>
        <?php } else { ?>
        <p>No hay préstamos activos.</p>
        <?php } ?>

        <h2>Refacciones con stock bajo</h2>
        <?php if ($res_bajo_stock && mysqli_num_rows($res_bajo_stock) > 0) { ?>
        <div class="tabla-scroll">
        <table>
            <tr><th>Refacción</th><th>Categoría</th><th>Stock</th></tr>
            <?php while ($r = mysqli_fetch_assoc($res_bajo_stock)) { ?>
            <tr>
                <td><?php echo esc($r['nombre']); ?></td>
                <td><?php echo esc($r['categoria']); ?></td>
                <td><b><?php echo (int)$r['stock']; ?></b></td>
            </tr>
            <?php } ?>
        </table>
        </div>
        <?php } else { ?>
        <p>Ninguna refacción tiene stock bajo.</p>
        <?php } ?>
        <p><a href="refacciones.php">Ir a Refacciones (agregar o descontar stock)</a></p>
    </main>
</body>
</html>
