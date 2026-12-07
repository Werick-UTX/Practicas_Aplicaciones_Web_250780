<?php
// MecaGest - Practica 06: citas para el carro del cliente.
// - El cliente pide su cita: vehiculo (marca, modelo, ano), servicio,
//   descripcion y fecha/hora. Solo ve y cancela sus propias citas.
// - El empleado ve todas las citas, puede registrar una cita para un
//   cliente, y gestiona cada cita: la marca Atendida, la Cancela o la
//   Reprograma (con nueva fecha). Estatus tomados de la Practica 04.
require "conexion.php";
require "funciones.php";
requerir_sesion();

$es_empleado = ($_SESSION['rol'] === 'empleado');
$errores = array();
$estatus_validos = array('Programada', 'Atendida', 'Cancelada', 'Reprogramada');

// --- Registrar una cita -----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == "POST" && post('accion') === "nueva") {
    // El empleado elige al cliente; el cliente siempre es el mismo
    $cliente_id = $es_empleado ? (int)post('cliente_id') : (int)$_SESSION['id'];
    $marca = post('vehiculo_marca');
    $modelo = post('vehiculo_modelo');
    $anio = (int)post('vehiculo_anio');
    $servicio = post('servicio');
    $descripcion = post('descripcion');
    $fecha_cita = str_replace("T", " ", post('fecha_cita')); // datetime-local -> MySQL

    if ($cliente_id <= 0) $errores[] = "Elige un cliente.";
    if ($marca === "") $errores[] = "La marca del vehículo es obligatoria.";
    if ($modelo === "") $errores[] = "El modelo del vehículo es obligatorio.";
    if ($anio < 1900 || $anio > (int)date("Y") + 1) $errores[] = "El año del vehículo no es válido.";
    if ($servicio === "") $errores[] = "Elige el servicio.";
    if ($fecha_cita === "") {
        $errores[] = "Elige la fecha y hora de la cita.";
    } elseif (strtotime($fecha_cita) === false || strtotime($fecha_cita) <= time()) {
        $errores[] = "La fecha de la cita debe ser futura.";
    }

    if (count($errores) == 0 && !$es_empleado) {
        // Un cliente no puede pedir citas para otro cliente
        $cliente_id = (int)$_SESSION['id'];
    }
    if (count($errores) == 0 && $es_empleado) {
        $stmt = mysqli_prepare($con,
            "SELECT COUNT(*) FROM usuarios WHERE id = ? AND rol = 'cliente' AND activo = 1");
        mysqli_stmt_bind_param($stmt, "i", $cliente_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $es_cliente);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
        if (!$es_cliente) $errores[] = "El cliente elegido no existe o no está activo.";
    }

    if (count($errores) == 0) {
        $stmt = mysqli_prepare($con,
            "INSERT INTO citas (cliente_id, vehiculo_marca, vehiculo_modelo, vehiculo_anio,
                                servicio, descripcion, fecha_cita, estatus)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'Programada')");
        mysqli_stmt_bind_param($stmt, "ississs",
            $cliente_id, $marca, $modelo, $anio, $servicio, $descripcion, $fecha_cita);
        if (mysqli_stmt_execute($stmt)) {
            poner_mensaje("Cita registrada para el " . $fecha_cita . " (" . $marca . " " . $modelo . " " . $anio . ").");
        } else {
            $errores[] = "Error al guardar la cita: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}

// --- Empleado: cambiar estatus (y reprogramar fecha) ------------------------
if ($_SERVER['REQUEST_METHOD'] == "POST" && post('accion') === "cambiar_estatus" && $es_empleado) {
    $cita_id = (int)post('cita_id');
    $estatus = post('estatus');
    $nueva_fecha = str_replace("T", " ", post('nueva_fecha'));

    if ($cita_id <= 0) $errores[] = "Cita no válida.";
    if (!in_array($estatus, $estatus_validos)) $errores[] = "Estatus no válido.";
    if ($estatus === "Reprogramada") {
        if ($nueva_fecha === "" || strtotime($nueva_fecha) === false || strtotime($nueva_fecha) <= time()) {
            $errores[] = "Para reprogramar elige una fecha futura.";
        }
    }

    if (count($errores) == 0) {
        if ($estatus === "Reprogramada") {
            $stmt = mysqli_prepare($con,
                "UPDATE citas SET estatus = ?, fecha_cita = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $estatus, $nueva_fecha, $cita_id);
        } else {
            $stmt = mysqli_prepare($con, "UPDATE citas SET estatus = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $estatus, $cita_id);
        }
        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) == 1) {
            poner_mensaje("Cita actualizada a '" . $estatus . "'.");
        } else {
            $errores[] = "No se pudo actualizar la cita: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}

// --- Cliente: cancelar su propia cita (solo si esta Programada) -------------
if ($_SERVER['REQUEST_METHOD'] == "POST" && post('accion') === "cancelar" && !$es_empleado) {
    $cita_id = (int)post('cita_id');
    $stmt = mysqli_prepare($con,
        "UPDATE citas SET estatus = 'Cancelada'
         WHERE id = ? AND cliente_id = ? AND estatus = 'Programada'");
    mysqli_stmt_bind_param($stmt, "ii", $cita_id, $_SESSION['id']);
    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) == 1) {
        poner_mensaje("Tu cita fue cancelada.");
    } else {
        $errores[] = "No se pudo cancelar la cita (ya no está programada).";
    }
    mysqli_stmt_close($stmt);
}

// --- Listas ------------------------------------------------------------------
$filtro = isset($_GET['estatus']) && in_array($_GET['estatus'], $estatus_validos) ? $_GET['estatus'] : "";
$sql_citas = "SELECT c.id, c.vehiculo_marca, c.vehiculo_modelo, c.vehiculo_anio,
                     c.servicio, c.descripcion, c.fecha_cita, c.estatus,
                     CONCAT(u.nombre, ' ', u.ap_paterno) AS cliente
              FROM citas c
              JOIN usuarios u ON u.id = c.cliente_id";
$condiciones = array();
$parametros = array();
$tipos = "";
if (!$es_empleado) {
    $condiciones[] = "c.cliente_id = ?";
    $parametros[] = (int)$_SESSION['id'];
    $tipos .= "i";
}
if ($filtro !== "") {
    $condiciones[] = "c.estatus = ?";
    $parametros[] = $filtro;
    $tipos .= "s";
}
if (count($condiciones) > 0) {
    $sql_citas .= " WHERE " . implode(" AND ", $condiciones);
}
$sql_citas .= " ORDER BY c.fecha_cita ASC";
$stmt = mysqli_prepare($con, $sql_citas);
if (count($parametros) > 0) {
    mysqli_stmt_bind_param($stmt, $tipos, ...$parametros);
}
mysqli_stmt_execute($stmt);
$res_citas = mysqli_stmt_get_result($stmt);

$res_clientes = null;
if ($es_empleado) {
    $res_clientes = mysqli_query($con,
        "SELECT id, nombre, ap_paterno, usuario FROM usuarios
         WHERE rol = 'cliente' AND activo = 1 ORDER BY nombre, ap_paterno");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Citas - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Citas para tu carro</h2>
        <p>Agenda y gestión de citas del taller</p>
    </header>

    <main class="ancho">
        <div class="barra">
            Sesión iniciada como: <b><?php echo esc($_SESSION['usuario']); ?></b>
            <span class="badge"><?php echo $es_empleado ? "Empleado" : "Cliente"; ?></span>
            <a href="<?php echo $es_empleado ? "panel_empleado.php" : "panel_cliente.php"; ?>">Panel</a>
            <?php if ($es_empleado) { ?>
            <a href="refacciones.php">Refacciones</a>
            <a href="herramientas.php">Herramientas</a>
            <a href="prestamos.php">Préstamos</a>
            <a href="usuarios.php">Usuarios</a>
            <?php } ?>
            <a href="logout.php">Cerrar sesión</a>
        </div>

        <?php mostrar_mensaje(); ?>
        <?php foreach ($errores as $err) { echo '<p class="error-msg">' . esc($err) . '</p>'; } ?>

        <h2><?php echo $es_empleado ? "Registrar cita para un cliente" : "Pedir una cita para mi carro"; ?></h2>
        <form method="post" action="citas.php">
            <input type="hidden" name="accion" value="nueva">
            <fieldset>
                <legend>Nueva cita</legend>
                <?php if ($es_empleado) { ?>
                <label for="cliente_id">Cliente:</label><br>
                <select name="cliente_id" id="cliente_id" required>
                    <option value="">-- Elige un cliente --</option>
                    <?php while ($c = mysqli_fetch_assoc($res_clientes)) { ?>
                    <option value="<?php echo (int)$c['id']; ?>">
                        <?php echo esc($c['nombre'] . " " . $c['ap_paterno'] . " (" . $c['usuario'] . ")"); ?>
                    </option>
                    <?php } ?>
                </select><br>
                <?php } ?>
                <label for="vehiculo_marca">Marca del vehículo:</label><br>
                <input type="text" name="vehiculo_marca" id="vehiculo_marca" placeholder="ej: Volkswagen" required><br>
                <label for="vehiculo_modelo">Modelo:</label><br>
                <input type="text" name="vehiculo_modelo" id="vehiculo_modelo" placeholder="ej: Jetta" required><br>
                <label for="vehiculo_anio">Año:</label><br>
                <input type="number" name="vehiculo_anio" id="vehiculo_anio" min="1900" max="<?php echo (int)date("Y") + 1; ?>" value="<?php echo (int)date("Y"); ?>" required><br>
                <label for="servicio">Servicio:</label><br>
                <select name="servicio" id="servicio" required>
                    <option value="">-- Elige un servicio --</option>
                    <option>Revisión general</option>
                    <option>Mantenimiento correctivo</option>
                    <option>Cambio de refacción</option>
                    <option>Diagnóstico</option>
                    <option>Afinación</option>
                    <option>Entrega de unidad reparada</option>
                    <option>Otro</option>
                </select><br>
                <label for="descripcion">Descripción (opcional):</label><br>
                <input type="text" name="descripcion" id="descripcion" placeholder="ej: cambio de bujías, suena raro al frenar"><br>
                <label for="fecha_cita">Fecha y hora de la cita:</label><br>
                <input type="datetime-local" name="fecha_cita" id="fecha_cita" required><br>
                <input type="submit" value="Registrar cita">
            </fieldset>
        </form>

        <h2><?php echo $es_empleado ? "Todas las citas" : "Mis citas"; ?></h2>
        <form method="get" action="citas.php" class="form-linea">
            <label for="estatus">Filtrar por estatus:</label>
            <select name="estatus" id="estatus">
                <option value="">Todas</option>
                <?php foreach ($estatus_validos as $e) { ?>
                <option value="<?php echo $e; ?>" <?php if ($filtro === $e) echo "selected"; ?>><?php echo $e; ?></option>
                <?php } ?>
            </select>
            <input type="submit" value="Filtrar">
        </form>

        <?php if ($res_citas && mysqli_num_rows($res_citas) > 0) { ?>
        <div class="tabla-scroll">
        <table>
            <tr>
                <?php if ($es_empleado) { ?><th>Cliente</th><?php } ?>
                <th>Vehículo</th><th>Servicio</th><th>Descripción</th>
                <th>Fecha de la cita</th><th>Estatus</th><th>Acción</th>
            </tr>
            <?php while ($c = mysqli_fetch_assoc($res_citas)) { ?>
            <tr>
                <?php if ($es_empleado) { ?><td><?php echo esc($c['cliente']); ?></td><?php } ?>
                <td><?php echo esc($c['vehiculo_marca'] . " " . $c['vehiculo_modelo'] . " " . $c['vehiculo_anio']); ?></td>
                <td><?php echo esc($c['servicio']); ?></td>
                <td><?php echo esc($c['descripcion']); ?></td>
                <td><?php echo esc($c['fecha_cita']); ?></td>
                <td><?php echo esc($c['estatus']); ?></td>
                <td>
                    <?php if ($es_empleado) { ?>
                    <form method="post" action="citas.php" class="form-linea">
                        <input type="hidden" name="accion" value="cambiar_estatus">
                        <input type="hidden" name="cita_id" value="<?php echo (int)$c['id']; ?>">
                        <select name="estatus">
                            <?php foreach ($estatus_validos as $e) { ?>
                            <option value="<?php echo $e; ?>" <?php if ($c['estatus'] === $e) echo "selected"; ?>><?php echo $e; ?></option>
                            <?php } ?>
                        </select>
                        <input type="datetime-local" name="nueva_fecha" title="Nueva fecha (solo si reprogramas)">
                        <input type="submit" value="Guardar">
                    </form>
                    <?php } elseif ($c['estatus'] === 'Programada') { ?>
                    <form method="post" action="citas.php" onsubmit="return confirm('¿Cancelar esta cita?');">
                        <input type="hidden" name="accion" value="cancelar">
                        <input type="hidden" name="cita_id" value="<?php echo (int)$c['id']; ?>">
                        <input type="submit" class="btn-peligro" value="Cancelar cita">
                    </form>
                    <?php } else { ?>
                    —
                    <?php } ?>
                </td>
            </tr>
            <?php } ?>
        </table>
        </div>
        <?php } else { ?>
        <p>No hay citas<?php echo $filtro !== "" ? " con estatus '" . esc($filtro) . "'" : ""; ?>.</p>
        <?php } ?>
    </main>
</body>
</html>
