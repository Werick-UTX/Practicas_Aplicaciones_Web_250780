<?php
require "conexion.php";
require "funciones.php";
requerir_sesion();

$res = mysqli_query($con, "SELECT id, nombre, ap_paterno, ap_materno, correo, telefono, usuario, activo, fecha_registro
                           FROM usuarios ORDER BY id");
$total = $res ? mysqli_num_rows($res) : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Listado de usuarios</title>
</head>
<body>
    <h2>Listado de usuarios</h2>
    <p>Sesion iniciada como: <b><?php echo esc($_SESSION['usuario']); ?></b>
       | <a href="registro.php">Registrar nuevo usuario</a>
       | <a href="logout.php">Cerrar sesion</a></p>

    <?php mostrar_mensaje(); ?>

    <p>Total de usuarios: <?php echo $total; ?></p>

    <table border="1" cellpadding="4" cellspacing="0">
        <tr>
            <th>ID</th>
            <th>Nombre completo</th>
            <th>Usuario</th>
            <th>Correo</th>
            <th>Telefono</th>
            <th>Estado</th>
            <th>Registro</th>
            <th colspan="3">Acciones</th>
        </tr>
        <?php while ($u = mysqli_fetch_assoc($res)) { ?>
        <tr>
            <td><?php echo (int)$u['id']; ?></td>
            <td><?php echo esc($u['nombre'] . " " . $u['ap_paterno'] . " " . $u['ap_materno']); ?></td>
            <td><?php echo esc($u['usuario']); ?></td>
            <td><?php echo esc($u['correo']); ?></td>
            <td><?php echo esc($u['telefono']); ?></td>
            <td><?php echo $u['activo'] == 1 ? "Activo" : "Inactivo"; ?></td>
            <td><?php echo esc($u['fecha_registro']); ?></td>
            <td><a href="editar.php?id=<?php echo (int)$u['id']; ?>">Editar</a></td>
            <?php if ($u['id'] != $_SESSION['id']) { ?>
            <td>
                <form method="post" action="estado.php">
                    <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                    <input type="hidden" name="activo" value="<?php echo $u['activo'] == 1 ? 0 : 1; ?>">
                    <input type="submit" value="<?php echo $u['activo'] == 1 ? "Desactivar" : "Activar"; ?>">
                </form>
            </td>
            <td><a href="eliminar.php?id=<?php echo (int)$u['id']; ?>">Eliminar</a></td>
            <?php } else { ?>
            <td colspan="2">(tu cuenta)</td>
            <?php } ?>
        </tr>
        <?php } ?>
    </table>
</body>
</html>
