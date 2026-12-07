<?php
// MecaGest - Practica 06: editar una herramienta (solo empleado).
// Se edita nombre, categoria, descripcion y unidad. El stock NO se
// edita aqui: el total cambia solo con "Agregar existencias" y el
// disponible solo con prestamos y devoluciones.
require "conexion.php";
require "funciones.php";
requerir_rol('empleado');

$id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
$errores = array();

$stmt = mysqli_prepare($con,
    "SELECT nombre, categoria, descripcion, unidad FROM herramientas WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$datos = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$datos) {
    poner_mensaje("La herramienta no existe.");
    header("Location: herramientas.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $nombre = post('nombre');
    $categoria = post('categoria');
    $descripcion = post('descripcion');
    $unidad = post('unidad') !== "" ? post('unidad') : "Piezas";

    if ($nombre === "") $errores[] = "El nombre de la herramienta es obligatorio.";

    if (count($errores) == 0) {
        $stmt = mysqli_prepare($con,
            "UPDATE herramientas SET nombre = ?, categoria = ?, descripcion = ?, unidad = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssssi", $nombre, $categoria, $descripcion, $unidad, $id);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            poner_mensaje("Herramienta '" . $nombre . "' actualizada.");
            header("Location: herramientas.php");
            exit;
        } else {
            $errores[] = "Error al actualizar: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
    $datos = array('nombre' => $nombre, 'categoria' => $categoria,
        'descripcion' => $descripcion, 'unidad' => $unidad);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar herramienta - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Editar Herramienta</h2>
        <p>Modificando la herramienta con ID <?php echo $id; ?></p>
    </header>

    <main>
        <div class="barra">
            Sesión iniciada como: <b><?php echo esc($_SESSION['usuario']); ?></b>
            <span class="badge">Empleado</span>
            <a href="panel_empleado.php">Panel</a>
            <a href="herramientas.php">Herramientas</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>

        <?php mostrar_mensaje(); ?>
        <?php foreach ($errores as $err) { echo '<p class="error-msg">' . esc($err) . '</p>'; } ?>

        <p>El stock no se edita aquí: el total cambia con "Agregar existencias"
        y el disponible con los préstamos y devoluciones.</p>

        <form method="post" action="editar_herramienta.php">
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <fieldset>
                <legend>Datos de la herramienta</legend>
                <label for="nombre">Nombre:</label><br>
                <input type="text" name="nombre" id="nombre" value="<?php echo esc($datos['nombre']); ?>" required><br>
                <label for="categoria">Categoría:</label><br>
                <select name="categoria" id="categoria">
                    <?php foreach (array("Herramienta manual", "Herramienta especializada", "Eléctrica", "Medición", "General") as $cat) { ?>
                    <option <?php if ($datos['categoria'] === $cat) echo "selected"; ?>><?php echo $cat; ?></option>
                    <?php } ?>
                </select><br>
                <label for="descripcion">Descripción:</label><br>
                <input type="text" name="descripcion" id="descripcion" value="<?php echo esc($datos['descripcion']); ?>"><br>
                <label for="unidad">Unidad:</label><br>
                <input type="text" name="unidad" id="unidad" value="<?php echo esc($datos['unidad']); ?>"><br>
                <input type="submit" value="Guardar cambios">
            </fieldset>
        </form>

        <p><a href="herramientas.php">Volver al inventario</a></p>
    </main>
</body>
</html>
