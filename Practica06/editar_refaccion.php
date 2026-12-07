<?php
// MecaGest - Practica 06: editar una refaccion (solo empleado).
// Se edita nombre, categoria, descripcion, unidad y precio. El stock
// NO se edita aqui: cambia solo con entradas y salidas (ver
// refacciones.php), para que cada cambio quede en el historial.
require "conexion.php";
require "funciones.php";
requerir_rol('empleado');

$id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
$errores = array();

$stmt = mysqli_prepare($con,
    "SELECT nombre, categoria, descripcion, unidad, precio FROM refacciones WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$datos = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$datos) {
    poner_mensaje("La refacción no existe.");
    header("Location: refacciones.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $nombre = post('nombre');
    $categoria = post('categoria');
    $descripcion = post('descripcion');
    $unidad = post('unidad') !== "" ? post('unidad') : "Piezas";
    $precio = post('precio') !== "" ? (float)post('precio') : null;

    if ($nombre === "") $errores[] = "El nombre de la refacción es obligatorio.";
    if ($precio !== null && $precio < 0) $errores[] = "El precio no puede ser negativo.";

    if (count($errores) == 0) {
        $stmt = mysqli_prepare($con,
            "UPDATE refacciones SET nombre = ?, categoria = ?, descripcion = ?, unidad = ?, precio = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssssdi", $nombre, $categoria, $descripcion, $unidad, $precio, $id);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            poner_mensaje("Refacción '" . $nombre . "' actualizada.");
            header("Location: refacciones.php");
            exit;
        } else {
            $errores[] = "Error al actualizar: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
    $datos = array('nombre' => $nombre, 'categoria' => $categoria,
        'descripcion' => $descripcion, 'unidad' => $unidad, 'precio' => $precio);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar refacción - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Editar Refacción</h2>
        <p>Modificando la refacción con ID <?php echo $id; ?></p>
    </header>

    <main>
        <div class="barra">
            Sesión iniciada como: <b><?php echo esc($_SESSION['usuario']); ?></b>
            <span class="badge">Empleado</span>
            <a href="panel_empleado.php">Panel</a>
            <a href="refacciones.php">Refacciones</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>

        <?php mostrar_mensaje(); ?>
        <?php foreach ($errores as $err) { echo '<p class="error-msg">' . esc($err) . '</p>'; } ?>

        <p>El stock no se edita aquí: usa Entrada / Salida en Refacciones
        para que cada cambio quede registrado en el historial.</p>

        <form method="post" action="editar_refaccion.php">
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <fieldset>
                <legend>Datos de la refacción</legend>
                <label for="nombre">Nombre:</label><br>
                <input type="text" name="nombre" id="nombre" value="<?php echo esc($datos['nombre']); ?>" required><br>
                <label for="categoria">Categoría:</label><br>
                <select name="categoria" id="categoria">
                    <?php foreach (array("Motor", "Transmisión", "Suspensión", "Eléctrico", "Frenos", "General") as $cat) { ?>
                    <option <?php if ($datos['categoria'] === $cat) echo "selected"; ?>><?php echo $cat; ?></option>
                    <?php } ?>
                </select><br>
                <label for="descripcion">Descripción:</label><br>
                <input type="text" name="descripcion" id="descripcion" value="<?php echo esc($datos['descripcion']); ?>"><br>
                <label for="unidad">Unidad:</label><br>
                <input type="text" name="unidad" id="unidad" value="<?php echo esc($datos['unidad']); ?>"><br>
                <label for="precio">Precio (MXN):</label><br>
                <input type="number" name="precio" id="precio" min="0" step="0.01" value="<?php echo $datos['precio'] !== null ? esc($datos['precio']) : ""; ?>"><br>
                <input type="submit" value="Guardar cambios">
            </fieldset>
        </form>

        <p><a href="refacciones.php">Volver al inventario</a></p>
    </main>
</body>
</html>
