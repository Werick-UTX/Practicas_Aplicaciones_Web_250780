-- =====================================================================
-- MecaGest - Practica 06: base de datos completa
-- Motor: MySQL 8 (XAMPP) - Base: dblogin (la misma de la Practica 05)
--
-- NOTA: no es obligatorio ejecutar este archivo. Al abrir cualquier pagina
-- de la Practica 06, conexion.php crea las tablas, migra la tabla
-- usuarios de la Practica 05 (agrega rol y domicilio) y siembra las
-- cuentas de prueba y el catalogo inicial. Este script sirve para crear
-- todo a mano o para reinstalar desde cero en phpMyAdmin.
--
-- Cuentas de prueba (contrasena de las tres: Prueba123):
--   admin    / Prueba123  -> rol admin (manager: crea empleados y los borra)
--   empleado / Prueba123  -> rol empleado
--   cliente  / Prueba123  -> rol cliente
-- =====================================================================

CREATE DATABASE IF NOT EXISTS dblogin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dblogin;

-- ---------------------------------------------------------------------
-- usuarios: Practica 05 + rol + domicilio (Practica 04)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- refacciones: inventario de piezas. stock baja solo con una salida
-- registrada en movimientos_refacciones.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS refacciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    categoria VARCHAR(50) NOT NULL DEFAULT 'General',
    descripcion TEXT,
    stock INT NOT NULL DEFAULT 0,
    unidad VARCHAR(20) NOT NULL DEFAULT 'Piezas',
    precio DECIMAL(10,2) NULL,
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- herramientas: stock_total es el total del taller; stock_disponible es
-- lo que no esta prestado. Un prestamo baja el disponible, una
-- devolucion lo repone. El total solo cambia al agregar existencias.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS herramientas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    categoria VARCHAR(50) NOT NULL DEFAULT 'General',
    descripcion TEXT,
    stock_total INT NOT NULL DEFAULT 0,
    stock_disponible INT NOT NULL DEFAULT 0,
    unidad VARCHAR(20) NOT NULL DEFAULT 'Piezas',
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- prestamos: herramienta + empleado que la agarro (el prestamo es
-- exclusivo de empleados). No hay cliente en esta tabla.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS prestamos (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- citas: citas para el carro del cliente. El cliente pide su cita y el
-- empleado la gestiona (Atendida, Cancelada o Reprogramada).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS citas (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- movimientos_refacciones: historial de entradas (+) y salidas (-).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS movimientos_refacciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    refaccion_id INT NOT NULL,
    empleado_id INT NOT NULL,
    tipo ENUM('entrada','salida') NOT NULL,
    cantidad INT NOT NULL,
    motivo VARCHAR(255) NOT NULL DEFAULT '',
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (refaccion_id) REFERENCES refacciones(id),
    FOREIGN KEY (empleado_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Cuentas de prueba (hashes bcrypt de la contrasena "Prueba123").
-- INSERT IGNORE: si ya existen, no se duplican.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO usuarios
    (id, nombre, ap_paterno, fecha_nac, genero, correo, telefono, usuario, password, rol, activo)
VALUES
    (1, 'Empleado', 'Demo', '2000-01-01', 'X', 'empleado@mecagest.local', '5500000000',
     'empleado', '$2b$10$2GiMcjNIAc9.aOJWxWf5WucWyDiB8e1AF7xVTLQyL5WmqIGqrwS3m', 'empleado', 1),
    (2, 'Cliente', 'Demo', '2000-01-01', 'X', 'cliente@mecagest.local', '5500000000',
     'cliente', '$2b$10$BpOORNCawARZ0Gk6PIY2f.w7c0aiEw51iP3DacLH7QHwyXJahI76a', 'cliente', 1),
    (3, 'Administrador', 'Demo', '2000-01-01', 'X', 'admin@mecagest.local', '5500000000',
     'admin', '$2b$10$2GiMcjNIAc9.aOJWxWf5WucWyDiB8e1AF7xVTLQyL5WmqIGqrwS3m', 'admin', 1);

-- ---------------------------------------------------------------------
-- Catalogo inicial (cantidades tomadas de la Practica 04).
-- ---------------------------------------------------------------------
-- Precios en pesos mexicanos (MXN) por pieza.
INSERT IGNORE INTO refacciones (id, nombre, categoria, descripcion, stock, precio) VALUES
    (1, 'Bujías', 'Motor', 'Bujías de encendido para afinación.', 24, 89.00),
    (2, 'Pistones', 'Motor', 'Pistones para motor.', 12, 459.00),
    (3, 'Válvulas', 'Motor', 'Válvulas de admisión y escape.', 16, 329.00),
    (4, 'Kit de Embrague', 'Transmisión', 'Kit completo de embrague.', 6, 1899.00),
    (5, 'Engranajes de Caja', 'Transmisión', 'Engranajes para caja de cambios.', 8, 949.00),
    (6, 'Convertidor de Torque', 'Transmisión', 'Convertidor de torque.', 4, 4299.00),
    (7, 'Amortiguadores', 'Suspensión', 'Amortiguadores delanteros/traseros.', 10, 1299.00),
    (8, 'Resortes / Espirales', 'Suspensión', 'Resortes de suspensión.', 12, 649.00),
    (9, 'Rótulas de Dirección', 'Suspensión', 'Rótulas de dirección.', 14, 389.00);

INSERT IGNORE INTO herramientas (id, nombre, categoria, descripcion, stock_total, stock_disponible) VALUES
    (1, 'Llave combinada', 'Herramienta manual', 'Juego de llaves combinadas.', 4, 3),
    (2, 'Llave dinamométrica (Torquímetro)', 'Herramienta especializada', 'Torquímetro para apriete calibrado.', 2, 2),
    (3, 'Extractor de poleas', 'Herramienta especializada', 'Extractor de poleas.', 1, 1),
    (4, 'Llave Torx', 'Herramienta manual', 'Juego de llaves Torx.', 3, 3),
    (5, 'Compresor de válvulas', 'Herramienta especializada', 'Compresor para válvulas.', 2, 2),
    (6, 'Extractor de rodamientos', 'Herramienta especializada', 'Extractor de rodamientos.', 2, 2);

-- Citas de ejemplo para el cliente de prueba (id 2). Fechas relativas
-- a hoy: una es de HOY (sale en "citas de hoy" del panel de empleado)
-- y la otra en 2 dias (la "proxima cita" del panel de cliente).
INSERT IGNORE INTO citas (id, cliente_id, vehiculo_marca, vehiculo_modelo, vehiculo_anio, servicio, descripcion, fecha_cita, estatus) VALUES
    (1, 2, 'Volkswagen', 'Jetta', 2020, 'Cambio de bujías', 'La unidad está lista para entrega.', TIMESTAMP(CURDATE(), '17:00:00'), 'Programada'),
    (2, 2, 'Volkswagen', 'Jetta', 2020, 'Revisión general', 'Revisión del cuerpo de aceleración.', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00'), 'Programada');

-- Prestamo activo de ejemplo: el empleado de prueba (id 1) agarro
-- 1 Llave combinada (id 1); por eso su disponible arranca en 3 de 4.
-- Asi "prestamos por devolver" del panel de empleado ya trae un dato.
INSERT IGNORE INTO prestamos (id, herramienta_id, empleado_id, cantidad, fecha_devolucion_prevista, estado, notas) VALUES
    (1, 1, 1, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'activo', 'Servicio de afinación (ejemplo)');
