<?php
// MecaGest - Practica 06: listado de usuarios (solo admin).
// Basado en usuarios.php de la Practica 05; agrega la columna de rol.
// Solo el admin (manager) crea empleados y borra cuentas.
require "conexion.php";
require "funciones.php";
requerir_rol('admin');

$res = mysqli_query($con, "SELECT id, nombre, ap_paterno, ap_materno, correo, telefono,
                           usuario, rol, activo, fecha_registro
                           FROM usuarios ORDER BY id");
$total = $res ? mysqli_num_rows($res) : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listado de usuarios - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Listado de Usuarios</h2>
        <p>Administración de cuentas del sistema</p>
    </header>

    <main class="ancho">
        <div class="barra">
            Sesión iniciada como: <b><?php echo esc($_SESSION['usuario']); ?></b>
            <span class="badge">Admin</span>
            <a href="panel_admin.php">Panel</a>
            <a href="crear_empleado.php">Crear empleado</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>

        <?php mostrar_mensaje(); ?>

        <p>Total de usuarios: <b><?php echo $total; ?></b></p>

        <div class="tabla-scroll">
        <table>
            <tr>
                <th>ID</th>
                <th>Nombre completo</th>
                <th>Usuario</th>
                <th>Rol</th>
                <th>Correo</th>
                <th>Teléfono</th>
                <th>Estado</th>
                <th>Registro</th>
                <th colspan="3">Acciones</th>
            </tr>
            <?php while ($u = mysqli_fetch_assoc($res)) { ?>
            <tr>
                <td><?php echo (int)$u['id']; ?></td>
                <td><?php echo esc($u['nombre'] . " " . $u['ap_paterno'] . " " . $u['ap_materno']); ?></td>
                <td><?php echo esc($u['usuario']); ?></td>
                <td><?php echo $u['rol'] === 'admin' ? '<span class="badge">Admin</span>' : ($u['rol'] === 'empleado' ? '<span class="badge">Empleado</span>' : 'Cliente'); ?></td>
                <td><?php echo esc($u['correo']); ?></td>
                <td><?php echo esc($u['telefono']); ?></td>
                <td>
                    <?php if ($u['activo'] == 1) { ?>
                        <span class="estado-activo">Activo</span>
                    <?php } else { ?>
                        <span class="estado-inactivo">Inactivo</span>
                    <?php } ?>
                </td>
                <td><?php echo esc($u['fecha_registro']); ?></td>
                <td><a href="editar.php?id=<?php echo (int)$u['id']; ?>">Editar</a></td>
                <?php if ($u['id'] != $_SESSION['id']) { ?>
                <td>
                    <form method="post" action="estado.php">
                        <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                        <input type="hidden" name="activo" value="<?php echo $u['activo'] == 1 ? 0 : 1; ?>">
                        <input type="submit" class="btn-secundario" value="<?php echo $u['activo'] == 1 ? "Desactivar" : "Activar"; ?>">
                    </form>
                </td>
                <td><a class="link-peligro" href="eliminar.php?id=<?php echo (int)$u['id']; ?>">Eliminar</a></td>
                <?php } else { ?>
                <td colspan="2">(tu cuenta)</td>
                <?php } ?>
            </tr>
            <?php } ?>
        </table>
        </div>
    </main>
</body>
</html>
