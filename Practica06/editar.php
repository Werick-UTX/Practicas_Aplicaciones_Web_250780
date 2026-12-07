<?php
// MecaGest - Practica 06: editar usuario (solo admin).
// Basado en editar.php de la Practica 05; agrega domicilio y rol.
// El admin no puede cambiar su propio rol (para no quedarse sin
// acceso de admin por accidente).
require "conexion.php";
require "funciones.php";
requerir_rol('admin');

$id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
$errores = array();

// Cargar el usuario actual
$stmt = mysqli_prepare($con,
    "SELECT nombre, ap_paterno, ap_materno, fecha_nac, genero, correo, telefono,
            telefono_fijo, direccion, pais, estado, ciudad, codigo_postal,
            horario_inicio, horario_fin, usuario, rol
     FROM usuarios WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$datos = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$datos) {
    poner_mensaje("El usuario no existe.");
    header("Location: usuarios.php");
    exit;
}
$datos_actual = $datos; // rol original, por si es la propia cuenta
$datos['password'] = "";
$datos['password2'] = "";
$es_propia_cuenta = ($id == $_SESSION['id']);

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $datos = datos_desde_post();
    if ($es_propia_cuenta) {
        $datos['rol'] = $datos_actual['rol'] ?? $_SESSION['rol']; // no se puede quitar el propio rol
    }
    $errores = validar_usuario($datos, false);

    if (count($errores) == 0) {
        $horario_inicio = $datos['horario_inicio'] !== "" ? $datos['horario_inicio'] : null;
        $horario_fin = $datos['horario_fin'] !== "" ? $datos['horario_fin'] : null;
        if ($datos['password'] !== "") {
            $hash = password_hash($datos['password'], PASSWORD_DEFAULT);
            $sql = "UPDATE usuarios SET nombre=?, ap_paterno=?, ap_materno=?, fecha_nac=?, genero=?,
                    correo=?, telefono=?, telefono_fijo=?, direccion=?, pais=?, estado=?, ciudad=?,
                    codigo_postal=?, horario_inicio=?, horario_fin=?, usuario=?, password=?, rol=?
                    WHERE id=?";
            $stmt = mysqli_prepare($con, $sql);
            mysqli_stmt_bind_param($stmt, "ssssssssssssssssssi",
                $datos['nombre'], $datos['ap_paterno'], $datos['ap_materno'], $datos['fecha_nac'],
                $datos['genero'], $datos['correo'], $datos['telefono'], $datos['telefono_fijo'],
                $datos['direccion'], $datos['pais'], $datos['estado'], $datos['ciudad'],
                $datos['codigo_postal'], $horario_inicio, $horario_fin, $datos['usuario'],
                $hash, $datos['rol'], $id);
        } else {
            $sql = "UPDATE usuarios SET nombre=?, ap_paterno=?, ap_materno=?, fecha_nac=?, genero=?,
                    correo=?, telefono=?, telefono_fijo=?, direccion=?, pais=?, estado=?, ciudad=?,
                    codigo_postal=?, horario_inicio=?, horario_fin=?, usuario=?, rol=?
                    WHERE id=?";
            $stmt = mysqli_prepare($con, $sql);
            mysqli_stmt_bind_param($stmt, "sssssssssssssssssi",
                $datos['nombre'], $datos['ap_paterno'], $datos['ap_materno'], $datos['fecha_nac'],
                $datos['genero'], $datos['correo'], $datos['telefono'], $datos['telefono_fijo'],
                $datos['direccion'], $datos['pais'], $datos['estado'], $datos['ciudad'],
                $datos['codigo_postal'], $horario_inicio, $horario_fin, $datos['usuario'],
                $datos['rol'], $id);
        }

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            if ($id == $_SESSION['id']) {
                $_SESSION['usuario'] = $datos['usuario'];
            }
            poner_mensaje("Usuario actualizado correctamente.");
            header("Location: usuarios.php");
            exit;
        } elseif (mysqli_stmt_errno($stmt) == 1062) {
            $errores[] = "El usuario o el correo ya pertenecen a otra cuenta.";
        } else {
            $errores[] = "Error al actualizar: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar usuario - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Editar Usuario</h2>
        <p>Modificando la cuenta con ID <?php echo $id; ?></p>
    </header>

    <main>
        <?php foreach ($errores as $err) { echo '<p class="error-msg">' . esc($err) . '</p>'; } ?>
        <?php if ($es_propia_cuenta) { ?>
        <p>Estás editando tu propia cuenta: tu rol no se puede cambiar desde aquí.</p>
        <?php } ?>

        <form method="post" action="editar.php">
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <?php campos_usuario($datos, true, !$es_propia_cuenta); ?>
            <input type="submit" value="Guardar cambios">
        </form>

        <p><a href="usuarios.php">Volver al listado</a></p>
    </main>
</body>
</html>
