<?php
// MecaGest - Practica 06: refacciones (solo empleado).
// - Agregar una refaccion nueva al catalogo.
// - Entrada (+): agrega existencias (compra / devolucion de proveedor).
// - Salida (-): descuenta existencias cuando se usa en un servicio.
// Cada entrada/salida se hace en transaccion (UPDATE de stock + INSERT
// en movimientos_refacciones) para que el stock nunca quede a medias.
// Una salida nunca puede dejar el stock en negativo.
require "conexion.php";
require "funciones.php";
requerir_rol('empleado');

$errores = array();

// --- Nueva refaccion -------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == "POST" && post('accion') === "nueva") {
    $nombre = post('nombre');
    $categoria = post('categoria');
    $descripcion = post('descripcion');
    $stock = (int)post('stock');
    $unidad = post('unidad') !== "" ? post('unidad') : "Piezas";
    $precio = post('precio') !== "" ? (float)post('precio') : null;

    if ($nombre === "") $errores[] = "El nombre de la refacción es obligatorio.";
    if ($stock < 0) $errores[] = "El stock inicial no puede ser negativo.";
    if ($precio !== null && $precio < 0) $errores[] = "El precio no puede ser negativo.";

    if (count($errores) == 0) {
        $stmt = mysqli_prepare($con,
            "INSERT INTO refacciones (nombre, categoria, descripcion, stock, unidad, precio)
             VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssiss", $nombre, $categoria, $descripcion, $stock, $unidad, $precio);
        if (mysqli_stmt_execute($stmt)) {
            poner_mensaje("Refacción '" . $nombre . "' agregada con stock " . $stock . ".");
        } else {
            $errores[] = "Error al guardar: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}

// --- Eliminar refaccion -----------------------------------------------------
// Solo se puede borrar si nunca tuvo movimientos: si ya se uso en el
// taller, su historial debe conservarse.
if ($_SERVER['REQUEST_METHOD'] == "POST" && post('accion') === "eliminar") {
    $refaccion_id = (int)post('refaccion_id');
    $stmt = mysqli_prepare($con, "SELECT COUNT(*) FROM movimientos_refacciones WHERE refaccion_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $refaccion_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $total_mov);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    if ($total_mov > 0) {
        $errores[] = "No se puede eliminar: esta refacción ya tiene movimientos registrados.";
    } else {
        $stmt = mysqli_prepare($con, "DELETE FROM refacciones WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $refaccion_id);
        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) == 1) {
            poner_mensaje("Refacción eliminada.");
            header("Location: refacciones.php");
            exit;
        } else {
            $errores[] = "No se pudo eliminar: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}

// --- Movimiento de stock (entrada / salida) --------------------------------
if ($_SERVER['REQUEST_METHOD'] == "POST" && post('accion') === "movimiento") {
    $refaccion_id = (int)post('refaccion_id');
    $tipo = post('tipo') === "salida" ? "salida" : "entrada";
    $cantidad = (int)post('cantidad');
    $motivo = post('motivo') !== "" ? post('motivo') : ($tipo === "entrada" ? "Entrada de inventario" : "Uso en servicio");

    if ($refaccion_id <= 0) $errores[] = "Refacción no válida.";
    if ($cantidad <= 0) $errores[] = "La cantidad debe ser mayor a 0.";

    if (count($errores) == 0) {
        mysqli_begin_transaction($con);
        // Bloquea la fila para que dos empleados no descuenten a la vez
        $stmt = mysqli_prepare($con, "SELECT stock, nombre FROM refacciones WHERE id = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmt, "i", $refaccion_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $ref = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if (!$ref) {
            mysqli_rollback($con);
            $errores[] = "La refacción no existe.";
        } elseif ($tipo === "salida" && $cantidad > (int)$ref['stock']) {
            mysqli_rollback($con);
            $errores[] = "No hay suficiente stock de '" . $ref['nombre'] . "'. Disponible: " . (int)$ref['stock'] . ".";
        } else {
            $cambio = $tipo === "entrada" ? $cantidad : -$cantidad;
            $stmt = mysqli_prepare($con, "UPDATE refacciones SET stock = stock + ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $cambio, $refaccion_id);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($con,
                "INSERT INTO movimientos_refacciones (refaccion_id, empleado_id, tipo, cantidad, motivo)
                 VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iisis", $refaccion_id, $_SESSION['id'], $tipo, $cantidad, $motivo);
            $ok = $ok && mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($ok) {
                mysqli_commit($con);
                $nuevo_stock = (int)$ref['stock'] + $cambio;
                poner_mensaje(($tipo === "entrada" ? "Entrada" : "Salida") . " registrada: "
                    . $cantidad . " × '" . $ref['nombre'] . "'. Stock actual: " . $nuevo_stock . ".");
                header("Location: refacciones.php");
                exit;
            } else {
                mysqli_rollback($con);
                $errores[] = "Error al registrar el movimiento: " . mysqli_error($con);
            }
        }
    }
}

$res_refacciones = mysqli_query($con,
    "SELECT id, nombre, categoria, stock, unidad, precio FROM refacciones ORDER BY categoria, nombre");
$res_movimientos = mysqli_query($con,
    "SELECT m.id, r.nombre AS refaccion, m.tipo, m.cantidad, m.motivo, m.fecha,
            CONCAT(u.nombre, ' ', u.ap_paterno) AS empleado
     FROM movimientos_refacciones m
     JOIN refacciones r ON r.id = m.refaccion_id
     JOIN usuarios u ON u.id = m.empleado_id
     ORDER BY m.fecha DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Refacciones - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Refacciones</h2>
        <p>Inventario de piezas · Agregar y descontar existencias</p>
    </header>

    <main class="ancho">
        <div class="barra">
            Sesión iniciada como: <b><?php echo esc($_SESSION['usuario']); ?></b>
            <span class="badge">Empleado</span>
            <a href="panel_empleado.php">Panel</a>
            <a href="herramientas.php">Herramientas</a>
            <a href="prestamos.php">Préstamos</a>
            <a href="citas.php">Citas</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>

        <?php mostrar_mensaje(); ?>
        <?php foreach ($errores as $err) { echo '<p class="error-msg">' . esc($err) . '</p>'; } ?>

        <h2>Inventario</h2>
        <div class="tabla-scroll">
        <table>
            <tr><th>Refacción</th><th>Categoría</th><th>Stock</th><th>Unidad</th><th>Precio</th><th>Entrada / Salida</th><th>Acciones</th></tr>
            <?php while ($r = mysqli_fetch_assoc($res_refacciones)) { ?>
            <tr>
                <td><?php echo esc($r['nombre']); ?></td>
                <td><?php echo esc($r['categoria']); ?></td>
                <td><b><?php echo (int)$r['stock']; ?></b></td>
                <td><?php echo esc($r['unidad']); ?></td>
                <td><?php echo $r['precio'] !== null ? "$" . number_format((float)$r['precio'], 2) : "—"; ?></td>
                <td>
                    <form method="post" action="refacciones.php" class="form-linea">
                        <input type="hidden" name="accion" value="movimiento">
                        <input type="hidden" name="refaccion_id" value="<?php echo (int)$r['id']; ?>">
                        <select name="tipo">
                            <option value="entrada">+ Entrada</option>
                            <option value="salida">− Salida (uso)</option>
                        </select>
                        <input type="number" name="cantidad" min="1" value="1" required>
                        <input type="text" name="motivo" placeholder="Motivo (ej: servicio Jetta 2020)">
                        <input type="submit" value="Aplicar">
                    </form>
                </td>
                <td>
                    <a href="editar_refaccion.php?id=<?php echo (int)$r['id']; ?>">Editar</a><br>
                    <form method="post" action="refacciones.php" onsubmit="return confirm('¿Eliminar esta refacción?');">
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="refaccion_id" value="<?php echo (int)$r['id']; ?>">
                        <input type="submit" class="btn-peligro" value="Eliminar">
                    </form>
                </td>
            </tr>
            <?php } ?>
        </table>
        </div>

        <h2>Agregar refacción nueva</h2>
        <form method="post" action="refacciones.php">
            <input type="hidden" name="accion" value="nueva">
            <fieldset>
                <legend>Nueva refacción</legend>
                <label for="nombre">Nombre:</label><br>
                <input type="text" name="nombre" id="nombre" required><br>
                <label for="categoria">Categoría:</label><br>
                <select name="categoria" id="categoria">
                    <option>Motor</option>
                    <option>Transmisión</option>
                    <option>Suspensión</option>
                    <option>Eléctrico</option>
                    <option>Frenos</option>
                    <option>General</option>
                </select><br>
                <label for="descripcion">Descripción:</label><br>
                <input type="text" name="descripcion" id="descripcion"><br>
                <label for="stock">Stock inicial:</label><br>
                <input type="number" name="stock" id="stock" min="0" value="0" required><br>
                <label for="unidad">Unidad:</label><br>
                <input type="text" name="unidad" id="unidad" value="Piezas"><br>
                <label for="precio">Precio (opcional):</label><br>
                <input type="number" name="precio" id="precio" min="0" step="0.01"><br>
                <input type="submit" value="Agregar refacción">
            </fieldset>
        </form>

        <h2>Últimos movimientos</h2>
        <?php if ($res_movimientos && mysqli_num_rows($res_movimientos) > 0) { ?>
        <div class="tabla-scroll">
        <table>
            <tr><th>Fecha</th><th>Refacción</th><th>Tipo</th><th>Cantidad</th><th>Motivo</th><th>Empleado</th></tr>
            <?php while ($m = mysqli_fetch_assoc($res_movimientos)) { ?>
            <tr>
                <td><?php echo esc($m['fecha']); ?></td>
                <td><?php echo esc($m['refaccion']); ?></td>
                <td><?php echo $m['tipo'] === 'entrada' ? '+ Entrada' : '− Salida'; ?></td>
                <td><?php echo (int)$m['cantidad']; ?></td>
                <td><?php echo esc($m['motivo']); ?></td>
                <td><?php echo esc($m['empleado']); ?></td>
            </tr>
            <?php } ?>
        </table>
        </div>
        <?php } else { ?>
        <p>Todavía no hay movimientos registrados.</p>
        <?php } ?>
    </main>
</body>
</html>
