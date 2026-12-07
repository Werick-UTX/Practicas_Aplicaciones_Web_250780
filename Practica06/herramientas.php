<?php
// MecaGest - Practica 06: herramientas (solo empleado).
// - Agregar una herramienta nueva al catalogo.
// - Agregar existencias: sube stock_total Y stock_disponible.
// El stock_disponible baja solo con un prestamo (prestamos.php) y se
// repone solo con una devolucion. Aqui nunca se descuenta.
require "conexion.php";
require "funciones.php";
requerir_rol('empleado');

$errores = array();

// --- Nueva herramienta ------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == "POST" && post('accion') === "nueva") {
    $nombre = post('nombre');
    $categoria = post('categoria');
    $descripcion = post('descripcion');
    $stock = (int)post('stock');
    $unidad = post('unidad') !== "" ? post('unidad') : "Piezas";

    if ($nombre === "") $errores[] = "El nombre de la herramienta es obligatorio.";
    if ($stock < 0) $errores[] = "El stock inicial no puede ser negativo.";

    if (count($errores) == 0) {
        $stmt = mysqli_prepare($con,
            "INSERT INTO herramientas (nombre, categoria, descripcion, stock_total, stock_disponible, unidad)
             VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssiss", $nombre, $categoria, $descripcion, $stock, $stock, $unidad);
        if (mysqli_stmt_execute($stmt)) {
            poner_mensaje("Herramienta '" . $nombre . "' agregada con " . $stock . " en inventario.");
        } else {
            $errores[] = "Error al guardar: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}

// --- Eliminar herramienta ---------------------------------------------------
// Solo se puede borrar si nunca se presto: si tiene prestamos, su
// historial debe conservarse.
if ($_SERVER['REQUEST_METHOD'] == "POST" && post('accion') === "eliminar") {
    $herramienta_id = (int)post('herramienta_id');
    $stmt = mysqli_prepare($con, "SELECT COUNT(*) FROM prestamos WHERE herramienta_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $herramienta_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $total_pres);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    if ($total_pres > 0) {
        $errores[] = "No se puede eliminar: esta herramienta ya tiene préstamos registrados.";
    } else {
        $stmt = mysqli_prepare($con, "DELETE FROM herramientas WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $herramienta_id);
        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) == 1) {
            poner_mensaje("Herramienta eliminada.");
            header("Location: herramientas.php");
            exit;
        } else {
            $errores[] = "No se pudo eliminar: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}

// --- Agregar existencias ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == "POST" && post('accion') === "agregar") {
    $herramienta_id = (int)post('herramienta_id');
    $cantidad = (int)post('cantidad');

    if ($herramienta_id <= 0) $errores[] = "Herramienta no válida.";
    if ($cantidad <= 0) $errores[] = "La cantidad debe ser mayor a 0.";

    if (count($errores) == 0) {
        $stmt = mysqli_prepare($con,
            "UPDATE herramientas
             SET stock_total = stock_total + ?, stock_disponible = stock_disponible + ?
             WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "iii", $cantidad, $cantidad, $herramienta_id);
        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) == 1) {
            poner_mensaje("Se agregaron " . $cantidad . " unidades al inventario.");
            header("Location: herramientas.php");
            exit;
        } else {
            $errores[] = "No se pudo actualizar: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}

$res_herramientas = mysqli_query($con,
    "SELECT id, nombre, categoria, stock_total, stock_disponible, unidad
     FROM herramientas ORDER BY categoria, nombre");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Herramientas - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Herramientas</h2>
        <p>Inventario de herramientas · Agregar existencias</p>
    </header>

    <main class="ancho">
        <div class="barra">
            Sesión iniciada como: <b><?php echo esc($_SESSION['usuario']); ?></b>
            <span class="badge">Empleado</span>
            <a href="panel_empleado.php">Panel</a>
            <a href="refacciones.php">Refacciones</a>
            <a href="prestamos.php">Préstamos</a>
            <a href="citas.php">Citas</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>

        <?php mostrar_mensaje(); ?>
        <?php foreach ($errores as $err) { echo '<p class="error-msg">' . esc($err) . '</p>'; } ?>

        <p>El disponible baja solo cuando se presta una herramienta y se repone
        solo cuando se devuelve (ver <a href="prestamos.php">Préstamos</a>).</p>

        <h2>Inventario</h2>
        <div class="tabla-scroll">
        <table>
            <tr><th>Herramienta</th><th>Categoría</th><th>Total del taller</th><th>Disponibles</th><th>Prestadas</th><th>Unidad</th><th>Agregar existencias</th><th>Acciones</th></tr>
            <?php while ($h = mysqli_fetch_assoc($res_herramientas)) { ?>
            <tr>
                <td><?php echo esc($h['nombre']); ?></td>
                <td><?php echo esc($h['categoria']); ?></td>
                <td><?php echo (int)$h['stock_total']; ?></td>
                <td><b><?php echo (int)$h['stock_disponible']; ?></b></td>
                <td><?php echo (int)$h['stock_total'] - (int)$h['stock_disponible']; ?></td>
                <td><?php echo esc($h['unidad']); ?></td>
                <td>
                    <form method="post" action="herramientas.php" class="form-linea">
                        <input type="hidden" name="accion" value="agregar">
                        <input type="hidden" name="herramienta_id" value="<?php echo (int)$h['id']; ?>">
                        <input type="number" name="cantidad" min="1" value="1" required>
                        <input type="submit" value="Agregar">
                    </form>
                </td>
                <td>
                    <a href="editar_herramienta.php?id=<?php echo (int)$h['id']; ?>">Editar</a><br>
                    <form method="post" action="herramientas.php" onsubmit="return confirm('¿Eliminar esta herramienta?');">
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="herramienta_id" value="<?php echo (int)$h['id']; ?>">
                        <input type="submit" class="btn-peligro" value="Eliminar">
                    </form>
                </td>
            </tr>
            <?php } ?>
        </table>
        </div>

        <h2>Agregar herramienta nueva</h2>
        <form method="post" action="herramientas.php">
            <input type="hidden" name="accion" value="nueva">
            <fieldset>
                <legend>Nueva herramienta</legend>
                <label for="nombre">Nombre:</label><br>
                <input type="text" name="nombre" id="nombre" required><br>
                <label for="categoria">Categoría:</label><br>
                <select name="categoria" id="categoria">
                    <option>Herramienta manual</option>
                    <option>Herramienta especializada</option>
                    <option>Eléctrica</option>
                    <option>Medición</option>
                    <option>General</option>
                </select><br>
                <label for="descripcion">Descripción:</label><br>
                <input type="text" name="descripcion" id="descripcion"><br>
                <label for="stock">Cantidad inicial:</label><br>
                <input type="number" name="stock" id="stock" min="0" value="0" required><br>
                <label for="unidad">Unidad:</label><br>
                <input type="text" name="unidad" id="unidad" value="Piezas"><br>
                <input type="submit" value="Agregar herramienta">
            </fieldset>
        </form>
    </main>
</body>
</html>
