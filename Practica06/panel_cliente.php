<?php
// MecaGest - Practica 06: panel del cliente.
// Bienvenido + citas. El cliente NO ve el catalogo de refacciones ni
// de herramientas: aqui solo estan su bienvenida y sus citas para su
// carro. Las citas solo las puede pedir el cliente (ver citas.php);
// el empleado unicamente las gestiona.
require "conexion.php";
require "funciones.php";
requerir_rol('cliente');

$id_cliente = (int)$_SESSION['id'];

// Nombre del cliente para el bienvenido
$stmt = mysqli_prepare($con, "SELECT nombre, ap_paterno FROM usuarios WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id_cliente);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$yo = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

// Resumen de citas
function contar($con, $sql, $id) {
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $total);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    return (int)$total;
}
$citas_programadas = contar($con,
    "SELECT COUNT(*) FROM citas WHERE cliente_id = ? AND estatus = 'Programada'", $id_cliente);
$citas_totales = contar($con,
    "SELECT COUNT(*) FROM citas WHERE cliente_id = ?", $id_cliente);

// Proxima cita programada
$stmt = mysqli_prepare($con,
    "SELECT vehiculo_marca, vehiculo_modelo, vehiculo_anio, servicio, fecha_cita
     FROM citas WHERE cliente_id = ? AND estatus = 'Programada'
     ORDER BY fecha_cita ASC LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id_cliente);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$proxima = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

// Ultimas citas del cliente
$res_citas = mysqli_query($con,
    "SELECT id, vehiculo_marca, vehiculo_modelo, vehiculo_anio, servicio,
            descripcion, fecha_cita, estatus
     FROM citas WHERE cliente_id = " . $id_cliente . "
     ORDER BY fecha_cita DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenido - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Bienvenido a MecaGest</h2>
        <p>Tu taller mecánico de confianza</p>
    </header>

    <main class="ancho">
        <div class="barra">
            Sesión iniciada como: <b><?php echo esc($_SESSION['usuario']); ?></b>
            <span class="badge">Cliente</span>
            <a href="citas.php">Mis citas</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>

        <?php mostrar_mensaje(); ?>

        <h2>¡Hola, <?php echo esc($yo ? $yo['nombre'] . " " . $yo['ap_paterno'] : $_SESSION['usuario']); ?>!</h2>
        <p>Desde aquí puedes pedir una cita para tu carro y revisar el estado
        de las que ya tienes. El taller se encarga del resto.</p>

        <div class="tarjetas">
            <div class="tarjeta"><span class="numero"><?php echo $citas_programadas; ?></span>Citas programadas</div>
            <div class="tarjeta"><span class="numero"><?php echo $citas_totales; ?></span>Citas en total</div>
            <?php if ($proxima) { ?>
            <div class="tarjeta"><span class="numero">Próxima cita</span><?php echo esc($proxima['vehiculo_marca'] . " " . $proxima['vehiculo_modelo'] . " " . $proxima['vehiculo_anio']); ?><br><?php echo esc($proxima['servicio']); ?><br><?php echo esc($proxima['fecha_cita']); ?></div>
            <?php } else { ?>
            <div class="tarjeta"><span class="numero">Sin citas</span>Aún no tienes una cita programada.</div>
            <?php } ?>
        </div>

        <p><a href="citas.php"><b>Pedir una cita para mi carro</b></a></p>

        <h2>Mis citas</h2>
        <?php if ($res_citas && mysqli_num_rows($res_citas) > 0) { ?>
        <div class="tabla-scroll">
        <table>
            <tr><th>Vehículo</th><th>Servicio</th><th>Fecha de la cita</th><th>Estatus</th><th>Acción</th></tr>
            <?php while ($c = mysqli_fetch_assoc($res_citas)) { ?>
            <tr>
                <td><?php echo esc($c['vehiculo_marca'] . " " . $c['vehiculo_modelo'] . " " . $c['vehiculo_anio']); ?></td>
                <td><?php echo esc($c['servicio']); ?></td>
                <td><?php echo esc($c['fecha_cita']); ?></td>
                <td><?php echo esc($c['estatus']); ?></td>
                <td>
                    <?php if ($c['estatus'] === 'Programada') { ?>
                    <form method="post" action="citas.php" onsubmit="return confirm('¿Cancelar esta cita?');">
                        <input type="hidden" name="accion" value="cancelar">
                        <input type="hidden" name="cita_id" value="<?php echo (int)$c['id']; ?>">
                        <input type="submit" class="btn-peligro" value="Cancelar cita">
                    </form>
                    <?php } else { ?>—<?php } ?>
                </td>
            </tr>
            <?php } ?>
        </table>
        </div>
        <p><a href="citas.php">Ver todas mis citas</a></p>
        <?php } else { ?>
        <p>Todavía no tienes citas. <a href="citas.php">Pide tu primera cita</a>.</p>
        <?php } ?>
    </main>
</body>
</html>
