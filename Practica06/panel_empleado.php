<?php
// MecaGest - Practica 06: panel del empleado.
// Panel practico: 4 tarjetas de accion (una por modulo) y abajo lo
// pendiente de hoy: prestamos por devolver, citas de hoy y refacciones
// con stock bajo. La gestion de usuarios ya no esta aqui: la hace el
// admin (manager) desde su panel.
require "conexion.php";
require "funciones.php";
requerir_rol('empleado');

function contar($con, $sql) {
    $res = mysqli_query($con, $sql);
    $fila = $res ? mysqli_fetch_assoc($res) : array('total' => 0);
    return (int)$fila['total'];
}

$prestamos_activos = contar($con, "SELECT COUNT(*) AS total FROM prestamos WHERE estado = 'activo'");
$refacciones_bajo_stock = contar($con, "SELECT COUNT(*) AS total FROM refacciones WHERE stock <= 5");
$herramientas_disponibles = contar($con, "SELECT COALESCE(SUM(stock_disponible), 0) AS total FROM herramientas");
$citas_hoy = contar($con, "SELECT COUNT(*) AS total FROM citas
    WHERE estatus IN ('Programada', 'Reprogramada') AND DATE(fecha_cita) = CURDATE()");
$citas_programadas = contar($con, "SELECT COUNT(*) AS total FROM citas WHERE estatus = 'Programada'");

// Prestamos activos (para devolver rapido desde aqui)
$res_prestamos = mysqli_query($con,
    "SELECT p.id, h.nombre AS herramienta, p.cantidad, p.fecha_prestamo,
            p.fecha_devolucion_prevista,
            CONCAT(e.nombre, ' ', e.ap_paterno) AS empleado
     FROM prestamos p
     JOIN herramientas h ON h.id = p.herramienta_id
     JOIN usuarios e ON e.id = p.empleado_id
     WHERE p.estado = 'activo'
     ORDER BY p.fecha_prestamo DESC");

// Citas de hoy
$res_citas_hoy = mysqli_query($con,
    "SELECT c.id, c.vehiculo_marca, c.vehiculo_modelo, c.vehiculo_anio,
            c.servicio, c.fecha_cita, c.estatus,
            CONCAT(u.nombre, ' ', u.ap_paterno) AS cliente
     FROM citas c
     JOIN usuarios u ON u.id = c.cliente_id
     WHERE c.estatus IN ('Programada', 'Reprogramada') AND DATE(c.fecha_cita) = CURDATE()
     ORDER BY c.fecha_cita ASC");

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
            <a href="logout.php">Cerrar sesión</a>
        </div>

        <?php mostrar_mensaje(); ?>

        <h2>¿Qué quieres hacer?</h2>
        <div class="acciones">
            <div class="accion">
                <h3>Refacciones</h3>
                <p>Inventario de piezas: entradas, salidas y precios.</p>
                <p><b><?php echo $refacciones_bajo_stock; ?></b> con stock bajo (≤ 5)</p>
                <p><a href="refacciones.php"><b>Ver inventario</b></a></p>
            </div>
            <div class="accion">
                <h3>Herramientas</h3>
                <p>Inventario de herramientas del taller.</p>
                <p><b><?php echo $herramientas_disponibles; ?></b> disponibles</p>
                <p><a href="herramientas.php"><b>Ver herramientas</b></a></p>
            </div>
            <div class="accion">
                <h3>Préstamos</h3>
                <p>Agarra una herramienta y marca su devolución.</p>
                <p><b><?php echo $prestamos_activos; ?></b> activos (por devolver)</p>
                <p><a href="prestamos.php"><b>Registrar préstamo</b></a></p>
            </div>
            <div class="accion">
                <h3>Citas</h3>
                <p>Gestiona las citas que piden los clientes.</p>
                <p><b><?php echo $citas_hoy; ?></b> para hoy · <b><?php echo $citas_programadas; ?></b> programadas</p>
                <p><a href="citas.php"><b>Ver citas</b></a></p>
            </div>
        </div>

        <h2>Pendientes de hoy</h2>

        <h3>Préstamos por devolver</h3>
        <?php if ($res_prestamos && mysqli_num_rows($res_prestamos) > 0) { ?>
        <div class="tabla-scroll">
        <table>
            <tr><th>Herramienta</th><th>Cantidad</th><th>La agarró</th><th>Fecha de préstamo</th><th>Devolución prevista</th><th>Acción</th></tr>
            <?php while ($p = mysqli_fetch_assoc($res_prestamos)) { ?>
            <tr>
                <td><?php echo esc($p['herramienta']); ?></td>
                <td><?php echo (int)$p['cantidad']; ?></td>
                <td><?php echo esc($p['empleado']); ?></td>
                <td><?php echo esc($p['fecha_prestamo']); ?></td>
                <td><?php echo esc($p['fecha_devolucion_prevista'] ?: "Sin fecha"); ?></td>
                <td>
                    <form method="post" action="prestamos.php" onsubmit="return confirm('¿Marcar esta herramienta como devuelta?');">
                        <input type="hidden" name="accion" value="devolver">
                        <input type="hidden" name="prestamo_id" value="<?php echo (int)$p['id']; ?>">
                        <input type="submit" value="Devolver">
                    </form>
                </td>
            </tr>
            <?php } ?>
        </table>
        </div>
        <?php } else { ?>
        <p>No hay préstamos activos.</p>
        <?php } ?>

        <h3>Citas de hoy</h3>
        <?php if ($res_citas_hoy && mysqli_num_rows($res_citas_hoy) > 0) { ?>
        <div class="tabla-scroll">
        <table>
            <tr><th>Hora</th><th>Cliente</th><th>Vehículo</th><th>Servicio</th><th>Estatus</th></tr>
            <?php while ($c = mysqli_fetch_assoc($res_citas_hoy)) { ?>
            <tr>
                <td><?php echo esc(substr($c['fecha_cita'], 11, 5)); ?></td>
                <td><?php echo esc($c['cliente']); ?></td>
                <td><?php echo esc($c['vehiculo_marca'] . " " . $c['vehiculo_modelo'] . " " . $c['vehiculo_anio']); ?></td>
                <td><?php echo esc($c['servicio']); ?></td>
                <td><?php echo esc($c['estatus']); ?></td>
            </tr>
            <?php } ?>
        </table>
        </div>
        <p><a href="citas.php">Ir a Citas (atender o reprogramar)</a></p>
        <?php } else { ?>
        <p>No hay citas para hoy.</p>
        <?php } ?>

        <h3>Refacciones con stock bajo</h3>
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
        <p><a href="refacciones.php">Ir a Refacciones (registrar una entrada)</a></p>
        <?php } else { ?>
        <p>Ninguna refacción tiene stock bajo.</p>
        <?php } ?>
    </main>
</body>
</html>
