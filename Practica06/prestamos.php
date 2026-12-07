<?php
// MecaGest - Practica 06: prestamos de herramientas (solo empleado).
// El prestamo es EXCLUSIVO de empleados: el empleado que inicia sesion
// es quien agarra la herramienta y quien despues marca que la devolvio.
// - Prestar: se elige la herramienta y la cantidad (no puede pasar el
//   stock_disponible). En transaccion: INSERT en prestamos + UPDATE que
//   baja el disponible. La devolucion prevista es opcional.
// - Devolver: marca el prestamo como devuelto, guarda la fecha real y
//   repone el disponible. Solo se puede devolver un prestamo activo.
require "conexion.php";
require "funciones.php";
requerir_rol('empleado');

$errores = array();

// --- Registrar un prestamo ---------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == "POST" && post('accion') === "prestar") {
    $herramienta_id = (int)post('herramienta_id');
    $cantidad = (int)post('cantidad');
    $fecha_prevista = post('fecha_devolucion_prevista') !== "" ? post('fecha_devolucion_prevista') : null;
    $notas = post('notas');

    if ($herramienta_id <= 0) $errores[] = "Elige una herramienta.";
    if ($cantidad <= 0) $errores[] = "La cantidad debe ser mayor a 0.";
    if ($fecha_prevista !== null && $fecha_prevista < date("Y-m-d")) {
        $errores[] = "La fecha de devolución prevista no puede ser pasada.";
    }

    if (count($errores) == 0) {
        mysqli_begin_transaction($con);
        $stmt = mysqli_prepare($con,
            "SELECT nombre, stock_disponible FROM herramientas WHERE id = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmt, "i", $herramienta_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $herr = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if (!$herr) {
            mysqli_rollback($con);
            $errores[] = "La herramienta no existe.";
        } elseif ($cantidad > (int)$herr['stock_disponible']) {
            mysqli_rollback($con);
            $errores[] = "No hay suficientes '" . $herr['nombre'] . "' disponibles. Disponibles: "
                . (int)$herr['stock_disponible'] . ".";
        } else {
            // Quien agarra la herramienta es el empleado de la sesion
            $stmt = mysqli_prepare($con,
                "INSERT INTO prestamos
                 (herramienta_id, empleado_id, cantidad, fecha_devolucion_prevista, notas)
                 VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iiiss",
                $herramienta_id, $_SESSION['id'], $cantidad, $fecha_prevista, $notas);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($con,
                "UPDATE herramientas SET stock_disponible = stock_disponible - ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $cantidad, $herramienta_id);
            $ok = $ok && mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($ok) {
                mysqli_commit($con);
                poner_mensaje("Préstamo registrado: " . $cantidad . " × '" . $herr['nombre']
                    . "'. Disponibles ahora: " . ((int)$herr['stock_disponible'] - $cantidad) . ".");
                header("Location: prestamos.php");
                exit;
            } else {
                mysqli_rollback($con);
                $errores[] = "Error al registrar el préstamo: " . mysqli_error($con);
            }
        }
    }
}

// --- Devolver un prestamo -----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == "POST" && post('accion') === "devolver") {
    $prestamo_id = (int)post('prestamo_id');
    if ($prestamo_id <= 0) {
        $errores[] = "Préstamo no válido.";
    } else {
        mysqli_begin_transaction($con);
        $stmt = mysqli_prepare($con,
            "SELECT herramienta_id, cantidad FROM prestamos WHERE id = ? AND estado = 'activo' FOR UPDATE");
        mysqli_stmt_bind_param($stmt, "i", $prestamo_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $pres = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if (!$pres) {
            mysqli_rollback($con);
            $errores[] = "El préstamo no existe o ya fue devuelto.";
        } else {
            $stmt = mysqli_prepare($con,
                "UPDATE prestamos SET estado = 'devuelto', fecha_devolucion_real = NOW() WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $prestamo_id);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($con,
                "UPDATE herramientas SET stock_disponible = stock_disponible + ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $pres['cantidad'], $pres['herramienta_id']);
            $ok = $ok && mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($ok) {
                mysqli_commit($con);
                poner_mensaje("Préstamo devuelto. Se repusieron " . (int)$pres['cantidad'] . " unidades al disponible.");
                header("Location: prestamos.php");
                exit;
            } else {
                mysqli_rollback($con);
                $errores[] = "Error al devolver el préstamo: " . mysqli_error($con);
            }
        }
    }
}

// Listas para los formularios y las tablas
$res_herramientas = mysqli_query($con,
    "SELECT id, nombre, stock_disponible FROM herramientas ORDER BY nombre");

$res_activos = mysqli_query($con,
    "SELECT p.id, h.nombre AS herramienta, p.cantidad, p.fecha_prestamo,
            p.fecha_devolucion_prevista, p.notas,
            CONCAT(e.nombre, ' ', e.ap_paterno) AS empleado
     FROM prestamos p
     JOIN herramientas h ON h.id = p.herramienta_id
     JOIN usuarios e ON e.id = p.empleado_id
     WHERE p.estado = 'activo'
     ORDER BY p.fecha_prestamo DESC");

$res_historial = mysqli_query($con,
    "SELECT p.id, h.nombre AS herramienta, p.cantidad, p.fecha_prestamo,
            p.fecha_devolucion_prevista, p.fecha_devolucion_real,
            CONCAT(e.nombre, ' ', e.ap_paterno) AS empleado
     FROM prestamos p
     JOIN herramientas h ON h.id = p.herramienta_id
     JOIN usuarios e ON e.id = p.empleado_id
     WHERE p.estado = 'devuelto'
     ORDER BY p.fecha_devolucion_real DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Préstamos - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Préstamos de Herramientas</h2>
        <p>Registrar préstamos y devoluciones</p>
    </header>

    <main class="ancho">
        <div class="barra">
            Sesión iniciada como: <b><?php echo esc($_SESSION['usuario']); ?></b>
            <span class="badge">Empleado</span>
            <a href="panel_empleado.php">Panel</a>
            <a href="refacciones.php">Refacciones</a>
            <a href="herramientas.php">Herramientas</a>
            <a href="citas.php">Citas</a>
            <a href="usuarios.php">Usuarios</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>

        <?php mostrar_mensaje(); ?>
        <?php foreach ($errores as $err) { echo '<p class="error-msg">' . esc($err) . '</p>'; } ?>

        <h2>Registrar préstamo</h2>
        <form method="post" action="prestamos.php">
            <input type="hidden" name="accion" value="prestar">
            <fieldset>
                <legend>Nuevo préstamo</legend>
                <label for="herramienta_id">Herramienta:</label><br>
                <select name="herramienta_id" id="herramienta_id" required>
                    <option value="">-- Elige una herramienta --</option>
                    <?php while ($h = mysqli_fetch_assoc($res_herramientas)) { ?>
                    <option value="<?php echo (int)$h['id']; ?>">
                        <?php echo esc($h['nombre']); ?> (disponibles: <?php echo (int)$h['stock_disponible']; ?>)
                    </option>
                    <?php } ?>
                </select><br>
                <p>La herramienta queda registrada a tu nombre
                (<b><?php echo esc($_SESSION['usuario']); ?></b>): eres quien la agarra
                y quien después marca que la devolvió.</p>
                <label for="cantidad">Cantidad:</label><br>
                <input type="number" name="cantidad" id="cantidad" min="1" value="1" required><br>
                <label for="fecha_devolucion_prevista">Devolución prevista (opcional):</label><br>
                <input type="date" name="fecha_devolucion_prevista" id="fecha_devolucion_prevista"><br>
                <label for="notas">Notas (opcional):</label><br>
                <input type="text" name="notas" id="notas" placeholder="ej: servicio de frenos, Jetta 2020"><br>
                <input type="submit" value="Registrar préstamo">
            </fieldset>
        </form>

        <h2>Préstamos activos</h2>
        <?php if ($res_activos && mysqli_num_rows($res_activos) > 0) { ?>
        <div class="tabla-scroll">
        <table>
            <tr><th>Herramienta</th><th>Cantidad</th><th>La agarró</th><th>Fecha de préstamo</th><th>Devolución prevista</th><th>Notas</th><th>Acción</th></tr>
            <?php while ($p = mysqli_fetch_assoc($res_activos)) { ?>
            <tr>
                <td><?php echo esc($p['herramienta']); ?></td>
                <td><?php echo (int)$p['cantidad']; ?></td>
                <td><?php echo esc($p['empleado']); ?></td>
                <td><?php echo esc($p['fecha_prestamo']); ?></td>
                <td><?php echo esc($p['fecha_devolucion_prevista'] ?: "Sin fecha"); ?></td>
                <td><?php echo esc($p['notas']); ?></td>
                <td>
                    <form method="post" action="prestamos.php" onsubmit="return confirm('¿Marcar este préstamo como devuelto?');">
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

        <h2>Historial de devoluciones</h2>
        <?php if ($res_historial && mysqli_num_rows($res_historial) > 0) { ?>
        <div class="tabla-scroll">
        <table>
            <tr><th>Herramienta</th><th>Cantidad</th><th>La agarró</th><th>Fecha de préstamo</th><th>Devolución prevista</th><th>Devolución real</th></tr>
            <?php while ($p = mysqli_fetch_assoc($res_historial)) { ?>
            <tr>
                <td><?php echo esc($p['herramienta']); ?></td>
                <td><?php echo (int)$p['cantidad']; ?></td>
                <td><?php echo esc($p['empleado']); ?></td>
                <td><?php echo esc($p['fecha_prestamo']); ?></td>
                <td><?php echo esc($p['fecha_devolucion_prevista'] ?: "Sin fecha"); ?></td>
                <td><?php echo esc($p['fecha_devolucion_real']); ?></td>
            </tr>
            <?php } ?>
        </table>
        </div>
        <?php } else { ?>
        <p>Todavía no hay devoluciones registradas.</p>
        <?php } ?>
    </main>
</body>
</html>
