<?php
// MecaGest - Practica 06
// Conexion MySQLi (estilo procedural) + sesion.
// Base de datos: la misma de la Practica 05 ("dblogin").
// Si tu XAMPP es diferente, ajusta estos datos.
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "dblogin";

// Los errores de MySQL los manejamos nosotros con if(), no con excepciones
mysqli_report(MYSQLI_REPORT_OFF);

$con = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$con) {
    die("Error de conexion: " . mysqli_connect_error() .
        ". Verifica que MySQL este encendido en XAMPP y que exista la base de datos '" . $db_name . "'.");
}
mysqli_set_charset($con, "utf8mb4");

// ---------------------------------------------------------------------------
// Migracion: agrega una columna solo si todavia no existe (MySQL 8 no
// acepta ADD COLUMN IF NOT EXISTS, por eso se consulta INFORMATION_SCHEMA).
// ---------------------------------------------------------------------------
function agregar_columna_si_falta($con, $tabla, $columna, $definicion) {
    $stmt = mysqli_prepare($con,
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    mysqli_stmt_bind_param($stmt, "ss", $tabla, $columna);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $existe);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    if (!$existe) {
        mysqli_query($con, "ALTER TABLE `$tabla` ADD COLUMN `$columna` $definicion");
    }
}

// ---------------------------------------------------------------------------
// Tabla usuarios: la de la Practica 05, ampliada con rol y domicilio
// (campos del formulario de la Practica 04).
// ---------------------------------------------------------------------------
$sql_usuarios = "CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    ap_paterno VARCHAR(50) NOT NULL,
    ap_materno VARCHAR(50) NOT NULL DEFAULT '',
    fecha_nac DATE NOT NULL,
    genero CHAR(1) NOT NULL,
    correo VARCHAR(100) NOT NULL UNIQUE,
    telefono VARCHAR(20) NOT NULL,
    telefono_fijo VARCHAR(20) NOT NULL DEFAULT '',
    direccion VARCHAR(150) NOT NULL DEFAULT '',
    pais VARCHAR(60) NOT NULL DEFAULT '',
    estado VARCHAR(60) NOT NULL DEFAULT '',
    ciudad VARCHAR(60) NOT NULL DEFAULT '',
    codigo_postal VARCHAR(5) NOT NULL DEFAULT '',
    horario_inicio TIME NULL,
    horario_fin TIME NULL,
    usuario VARCHAR(30) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin','empleado','cliente') NOT NULL DEFAULT 'cliente',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($con, $sql_usuarios)) {
    die("No se pudo crear la tabla usuarios: " . mysqli_error($con));
}

// Migracion para bases que ya tenian la tabla de la Practica 05
agregar_columna_si_falta($con, "usuarios", "telefono_fijo", "VARCHAR(20) NOT NULL DEFAULT ''");
agregar_columna_si_falta($con, "usuarios", "direccion", "VARCHAR(150) NOT NULL DEFAULT ''");
agregar_columna_si_falta($con, "usuarios", "pais", "VARCHAR(60) NOT NULL DEFAULT ''");
agregar_columna_si_falta($con, "usuarios", "estado", "VARCHAR(60) NOT NULL DEFAULT ''");
agregar_columna_si_falta($con, "usuarios", "ciudad", "VARCHAR(60) NOT NULL DEFAULT ''");
agregar_columna_si_falta($con, "usuarios", "codigo_postal", "VARCHAR(5) NOT NULL DEFAULT ''");
agregar_columna_si_falta($con, "usuarios", "horario_inicio", "TIME NULL");
agregar_columna_si_falta($con, "usuarios", "horario_fin", "TIME NULL");
agregar_columna_si_falta($con, "usuarios", "rol", "ENUM('admin','empleado','cliente') NOT NULL DEFAULT 'cliente'");
// Migracion: bases que ya tenian el rol sin 'admin' (Practica 06 v1)
mysqli_query($con, "ALTER TABLE usuarios MODIFY COLUMN rol ENUM('admin','empleado','cliente') NOT NULL DEFAULT 'cliente'");

// ---------------------------------------------------------------------------
// Tabla refacciones: inventario de piezas (se descuenta al usarlas).
// ---------------------------------------------------------------------------
$sql_refacciones = "CREATE TABLE IF NOT EXISTS refacciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    categoria VARCHAR(50) NOT NULL DEFAULT 'General',
    descripcion TEXT,
    stock INT NOT NULL DEFAULT 0,
    unidad VARCHAR(20) NOT NULL DEFAULT 'Piezas',
    precio DECIMAL(10,2) NULL,
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($con, $sql_refacciones)) {
    die("No se pudo crear la tabla refacciones: " . mysqli_error($con));
}

// ---------------------------------------------------------------------------
// Tabla herramientas: lo prestado se descuenta de stock_disponible y
// se repone al devolverlo. stock_total nunca se toca en un prestamo.
// ---------------------------------------------------------------------------
$sql_herramientas = "CREATE TABLE IF NOT EXISTS herramientas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    categoria VARCHAR(50) NOT NULL DEFAULT 'General',
    descripcion TEXT,
    stock_total INT NOT NULL DEFAULT 0,
    stock_disponible INT NOT NULL DEFAULT 0,
    unidad VARCHAR(20) NOT NULL DEFAULT 'Piezas',
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($con, $sql_herramientas)) {
    die("No se pudo crear la tabla herramientas: " . mysqli_error($con));
}

// ---------------------------------------------------------------------------
// Tabla prestamos: el prestamo es EXCLUSIVO de empleados. El empleado que
// inicia sesion es quien agarra la herramienta (empleado_id) y quien
// despues marca la devolucion. estado 'activo' = sin devolver.
// ---------------------------------------------------------------------------
$sql_prestamos = "CREATE TABLE IF NOT EXISTS prestamos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    herramienta_id INT NOT NULL,
    empleado_id INT NOT NULL,
    cantidad INT NOT NULL,
    fecha_prestamo DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_devolucion_prevista DATE NULL,
    fecha_devolucion_real DATETIME NULL,
    estado ENUM('activo','devuelto') NOT NULL DEFAULT 'activo',
    notas TEXT,
    FOREIGN KEY (herramienta_id) REFERENCES herramientas(id),
    FOREIGN KEY (empleado_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($con, $sql_prestamos)) {
    die("No se pudo crear la tabla prestamos: " . mysqli_error($con));
}

// ---------------------------------------------------------------------------
// Tabla citas: citas para el carro del cliente. El cliente pide su cita
// (vehiculo, servicio y fecha) y el empleado la gestiona: la atiende,
// la cancela o la reprograma. Estatus tomados de la Practica 04.
// ---------------------------------------------------------------------------
$sql_citas = "CREATE TABLE IF NOT EXISTS citas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    vehiculo_marca VARCHAR(60) NOT NULL,
    vehiculo_modelo VARCHAR(60) NOT NULL,
    vehiculo_anio INT NOT NULL,
    servicio VARCHAR(100) NOT NULL,
    descripcion TEXT,
    fecha_cita DATETIME NOT NULL,
    estatus ENUM('Programada','Atendida','Cancelada','Reprogramada') NOT NULL DEFAULT 'Programada',
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($con, $sql_citas)) {
    die("No se pudo crear la tabla citas: " . mysqli_error($con));
}

// ---------------------------------------------------------------------------
// Tabla movimientos_refacciones: historial de entradas (+) y salidas (-).
// Cada movimiento es el comprobante del cambio de stock.
// ---------------------------------------------------------------------------
$sql_movimientos = "CREATE TABLE IF NOT EXISTS movimientos_refacciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    refaccion_id INT NOT NULL,
    empleado_id INT NOT NULL,
    tipo ENUM('entrada','salida') NOT NULL,
    cantidad INT NOT NULL,
    motivo VARCHAR(255) NOT NULL DEFAULT '',
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (refaccion_id) REFERENCES refacciones(id),
    FOREIGN KEY (empleado_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($con, $sql_movimientos)) {
    die("No se pudo crear la tabla movimientos_refacciones: " . mysqli_error($con));
}

// ---------------------------------------------------------------------------
// Cuentas de prueba (se crean solo si no existen). Contrasena: Prueba123
// - admin    / Prueba123  -> rol admin (manager: crea empleados y los borra)
// - empleado / Prueba123  -> rol empleado
// - cliente  / Prueba123  -> rol cliente
// Cambia o desactiva estas cuentas despues de la entrega.
// ---------------------------------------------------------------------------
function crear_cuenta_prueba_si_falta($con, $usuario, $rol, $nombre, $correo) {
    $stmt = mysqli_prepare($con, "SELECT COUNT(*) FROM usuarios WHERE usuario = ?");
    mysqli_stmt_bind_param($stmt, "s", $usuario);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $total);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    if ($total == 0) {
        $hash = password_hash("Prueba123", PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($con,
            "INSERT INTO usuarios (nombre, ap_paterno, fecha_nac, genero, correo, telefono, usuario, password, rol, activo)
             VALUES (?, 'Demo', '2000-01-01', 'X', ?, '5500000000', ?, ?, ?, 1)");
        mysqli_stmt_bind_param($stmt, "sssss", $nombre, $correo, $usuario, $hash, $rol);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}
crear_cuenta_prueba_si_falta($con, "admin", "admin", "Administrador", "admin@mecagest.local");
crear_cuenta_prueba_si_falta($con, "empleado", "empleado", "Empleado", "empleado@mecagest.local");
crear_cuenta_prueba_si_falta($con, "cliente", "cliente", "Cliente", "cliente@mecagest.local");

// ---------------------------------------------------------------------------
// Catalogo inicial de refacciones y herramientas (solo si estan vacias).
// Cantidades tomadas de la Practica 04.
// ---------------------------------------------------------------------------
$res = mysqli_query($con, "SELECT COUNT(*) AS total FROM refacciones");
$fila = mysqli_fetch_assoc($res);
if ($fila && $fila['total'] == 0) {
    // Precios en pesos mexicanos (MXN) por pieza.
    $seed_refacciones = array(
        array("Bujías", "Motor", "Bujías de encendido para afinación.", 24, 89.00),
        array("Pistones", "Motor", "Pistones para motor.", 12, 459.00),
        array("Válvulas", "Motor", "Válvulas de admisión y escape.", 16, 329.00),
        array("Kit de Embrague", "Transmisión", "Kit completo de embrague.", 6, 1899.00),
        array("Engranajes de Caja", "Transmisión", "Engranajes para caja de cambios.", 8, 949.00),
        array("Convertidor de Torque", "Transmisión", "Convertidor de torque.", 4, 4299.00),
        array("Amortiguadores", "Suspensión", "Amortiguadores delanteros/traseros.", 10, 1299.00),
        array("Resortes / Espirales", "Suspensión", "Resortes de suspensión.", 12, 649.00),
        array("Rótulas de Dirección", "Suspensión", "Rótulas de dirección.", 14, 389.00),
    );
    $stmt = mysqli_prepare($con,
        "INSERT INTO refacciones (nombre, categoria, descripcion, stock, precio) VALUES (?, ?, ?, ?, ?)");
    foreach ($seed_refacciones as $r) {
        mysqli_stmt_bind_param($stmt, "sssid", $r[0], $r[1], $r[2], $r[3], $r[4]);
        mysqli_stmt_execute($stmt);
    }
    mysqli_stmt_close($stmt);
}

// Bases que ya tenian el catalogo sin precio (Practica 06 v1): ponerles
// el precio cuando todavia sea NULL, sin tocar los precios que ya
// haya cambiado un empleado.
$precios_catalogo = array(
    "Bujías" => 89.00, "Pistones" => 459.00, "Válvulas" => 329.00,
    "Kit de Embrague" => 1899.00, "Engranajes de Caja" => 949.00,
    "Convertidor de Torque" => 4299.00, "Amortiguadores" => 1299.00,
    "Resortes / Espirales" => 649.00, "Rótulas de Dirección" => 389.00,
);
$stmt = mysqli_prepare($con, "UPDATE refacciones SET precio = ? WHERE nombre = ? AND precio IS NULL");
foreach ($precios_catalogo as $nombre_ref => $precio_ref) {
    mysqli_stmt_bind_param($stmt, "ds", $precio_ref, $nombre_ref);
    mysqli_stmt_execute($stmt);
}
mysqli_stmt_close($stmt);

$res = mysqli_query($con, "SELECT COUNT(*) AS total FROM herramientas");
$fila = mysqli_fetch_assoc($res);
if ($fila && $fila['total'] == 0) {
    $seed_herramientas = array(
        array("Llave combinada", "Herramienta manual", "Juego de llaves combinadas.", 4),
        array("Llave dinamométrica (Torquímetro)", "Herramienta especializada", "Torquímetro para apriete calibrado.", 2),
        array("Extractor de poleas", "Herramienta especializada", "Extractor de poleas.", 1),
        array("Llave Torx", "Herramienta manual", "Juego de llaves Torx.", 3),
        array("Compresor de válvulas", "Herramienta especializada", "Compresor para válvulas.", 2),
        array("Extractor de rodamientos", "Herramienta especializada", "Extractor de rodamientos.", 2),
    );
    $stmt = mysqli_prepare($con,
        "INSERT INTO herramientas (nombre, categoria, descripcion, stock_total, stock_disponible) VALUES (?, ?, ?, ?, ?)");
    foreach ($seed_herramientas as $h) {
        mysqli_stmt_bind_param($stmt, "sssii", $h[0], $h[1], $h[2], $h[3], $h[3]);
        mysqli_stmt_execute($stmt);
    }
    mysqli_stmt_close($stmt);
}

// Citas de ejemplo para el cliente de prueba (solo si no hay ninguna).
// Fechas relativas a hoy: una cita es de HOY (para que salga en
// "citas de hoy" del panel de empleado) y la otra en 2 dias (la
// "proxima cita" del panel de cliente). Con fechas fijas quedarian
// en el pasado y la demo ya no coincidiria con el manual.
$res = mysqli_query($con, "SELECT COUNT(*) AS total FROM citas");
$fila = mysqli_fetch_assoc($res);
if ($fila && $fila['total'] == 0) {
    $stmt = mysqli_prepare($con, "SELECT id FROM usuarios WHERE usuario = 'cliente' LIMIT 1");
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $cliente_demo);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    if (!empty($cliente_demo)) {
        $cita_hoy = date('Y-m-d') . ' 17:00:00';
        $cita_proxima = date('Y-m-d', strtotime('+2 days')) . ' 09:00:00';
        $stmt = mysqli_prepare($con,
            "INSERT INTO citas (cliente_id, vehiculo_marca, vehiculo_modelo, vehiculo_anio, servicio, descripcion, fecha_cita, estatus)
             VALUES (?, 'Volkswagen', 'Jetta', 2020, 'Cambio de bujías', 'La unidad está lista para entrega.', ?, 'Programada'),
                    (?, 'Volkswagen', 'Jetta', 2020, 'Revisión general', 'Revisión del cuerpo de aceleración.', ?, 'Programada')");
        mysqli_stmt_bind_param($stmt, "isis", $cliente_demo, $cita_hoy, $cliente_demo, $cita_proxima);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

// Bases ya instaladas con las citas de ejemplo en fechas pasadas
// (antes se sembraban con fecha fija): recorrer SOLO esas dos citas
// del cliente de prueba para que vuelvan a ser de hoy y proxima.
// No toca citas futuras ni de otros clientes.
mysqli_query($con,
    "UPDATE citas SET fecha_cita = TIMESTAMP(CURDATE(), '17:00:00')
     WHERE cliente_id = (SELECT id FROM usuarios WHERE usuario = 'cliente')
       AND vehiculo_modelo = 'Jetta' AND servicio = 'Cambio de bujías'
       AND estatus = 'Programada' AND DATE(fecha_cita) < CURDATE()");
mysqli_query($con,
    "UPDATE citas SET fecha_cita = TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00')
     WHERE cliente_id = (SELECT id FROM usuarios WHERE usuario = 'cliente')
       AND vehiculo_modelo = 'Jetta' AND servicio = 'Revisión general'
       AND estatus = 'Programada' AND DATE(fecha_cita) < CURDATE()");

// Prestamo activo de ejemplo (solo si no hay ninguno): el empleado de
// prueba agarro 1 Llave combinada, para que "prestamos por devolver"
// del panel de empleado ya traiga un dato. El disponible baja de 4 a 3.
$res = mysqli_query($con, "SELECT COUNT(*) AS total FROM prestamos");
$fila = mysqli_fetch_assoc($res);
if ($fila && $fila['total'] == 0) {
    $stmt = mysqli_prepare($con,
        "SELECT (SELECT id FROM usuarios WHERE usuario = 'empleado' LIMIT 1) AS empleado_id,
                (SELECT id FROM herramientas WHERE nombre = 'Llave combinada' LIMIT 1) AS herramienta_id");
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $empleado_demo, $herramienta_demo);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    if (!empty($empleado_demo) && !empty($herramienta_demo)) {
        $stmt = mysqli_prepare($con,
            "INSERT INTO prestamos (herramienta_id, empleado_id, cantidad, fecha_devolucion_prevista, estado, notas)
             VALUES (?, ?, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'activo', 'Servicio de afinación (ejemplo)')");
        mysqli_stmt_bind_param($stmt, "ii", $herramienta_demo, $empleado_demo);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $stmt = mysqli_prepare($con,
            "UPDATE herramientas SET stock_disponible = stock_disponible - 1
             WHERE id = ? AND stock_disponible > 0");
        mysqli_stmt_bind_param($stmt, "i", $herramienta_demo);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

session_start();
