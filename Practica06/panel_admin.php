<?php
// MecaGest - Practica 06: panel del admin (manager).
// El admin gestiona las cuentas: crea empleados, edita usuarios,
// activa/desactiva y borra cuentas. No gestiona el inventario del
// taller: eso es trabajo del empleado.
require "conexion.php";
require "funciones.php";
requerir_rol('admin');

function contar($con, $sql) {
    $res = mysqli_query($con, $sql);
    $fila = $res ? mysqli_fetch_assoc($res) : array('total' => 0);
    return (int)$fila['total'];
}

$total_admins = contar($con, "SELECT COUNT(*) AS total FROM usuarios WHERE rol = 'admin' AND activo = 1");
$total_empleados = contar($con, "SELECT COUNT(*) AS total FROM usuarios WHERE rol = 'empleado' AND activo = 1");
$total_clientes = contar($con, "SELECT COUNT(*) AS total FROM usuarios WHERE rol = 'cliente' AND activo = 1");
$total_inactivos = contar($con, "SELECT COUNT(*) AS total FROM usuarios WHERE activo = 0");

// Ultimos usuarios registrados
$res_ultimos = mysqli_query($con,
    "SELECT id, nombre, ap_paterno, usuario, rol, activo, fecha_registro
     FROM usuarios ORDER BY fecha_registro DESC, id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Admin - MecaGest</title>
    <link rel="stylesheet" href="assets/styles/styles.css">
</head>
<body>
    <header>
        <h2>Panel de Admin</h2>
        <p>MecaGest · Administración de cuentas (manager)</p>
    </header>

    <main class="ancho">
        <div class="barra">
            Sesión iniciada como: <b><?php echo esc($_SESSION['usuario']); ?></b>
            <span class="badge">Admin</span>
            <a href="usuarios.php">Usuarios</a>
            <a href="crear_empleado.php">Crear empleado</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>

        <?php mostrar_mensaje(); ?>

        <h2>¿Qué quieres hacer?</h2>
        <div class="acciones">
            <div class="accion">
                <h3>Usuarios</h3>
                <p>Ver todas las cuentas del sistema.</p>
                <p><b><?php echo $total_admins; ?></b> admins · <b><?php echo $total_empleados; ?></b> empleados · <b><?php echo $total_clientes; ?></b> clientes · <b><?php echo $total_inactivos; ?></b> inactivos</p>
                <p><a href="usuarios.php"><b>Ver usuarios</b></a></p>
            </div>
            <div class="accion">
                <h3>Crear empleado</h3>
                <p>Da de alta una cuenta de empleado del taller.</p>
                <p>Los clientes se registran solos desde el login.</p>
                <p><a href="crear_empleado.php"><b>Crear empleado</b></a></p>
            </div>
        </div>

        <h2>Últimos usuarios registrados</h2>
        <?php if ($res_ultimos && mysqli_num_rows($res_ultimos) > 0) { ?>
        <div class="tabla-scroll">
        <table>
            <tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Estado</th><th>Registro</th><th>Acción</th></tr>
            <?php while ($u = mysqli_fetch_assoc($res_ultimos)) { ?>
            <tr>
                <td><?php echo esc($u['nombre'] . " " . $u['ap_paterno']); ?></td>
                <td><?php echo esc($u['usuario']); ?></td>
                <td><?php echo $u['rol'] === 'admin' ? '<span class="badge">Admin</span>' : ($u['rol'] === 'empleado' ? '<span class="badge">Empleado</span>' : 'Cliente'); ?></td>
                <td><?php echo $u['activo'] == 1 ? '<span class="estado-activo">Activo</span>' : '<span class="estado-inactivo">Inactivo</span>'; ?></td>
                <td><?php echo esc($u['fecha_registro']); ?></td>
                <td><a href="editar.php?id=<?php echo (int)$u['id']; ?>">Editar</a></td>
            </tr>
            <?php } ?>
        </table>
        </div>
        <p><a href="usuarios.php">Ver todos los usuarios</a></p>
        <?php } else { ?>
        <p>Todavía no hay usuarios.</p>
        <?php } ?>
    </main>
</body>
</html>
