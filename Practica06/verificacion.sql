-- MecaGest - Practica 06: consultas de verificacion
-- Ejecutar en phpMyAdmin > SQL (base de datos dblogin).

USE dblogin;

-- 1) Cuentas de prueba y sus roles (deben ser 3: admin, empleado y cliente)
SELECT id, usuario, rol, activo FROM usuarios WHERE usuario IN ('admin', 'empleado', 'cliente');

-- 2) Catalogo inicial: 9 refacciones y 6 herramientas
SELECT COUNT(*) AS total_refacciones FROM refacciones;
SELECT COUNT(*) AS total_herramientas FROM herramientas;

-- 3) Stock y precio de refacciones (despues de una salida, el stock baja)
SELECT id, nombre, stock, precio FROM refacciones ORDER BY id;

-- 4) Disponibilidad de herramientas (disponible <= total siempre)
SELECT id, nombre, stock_total, stock_disponible FROM herramientas ORDER BY id;

-- 5) Prestamos activos (debe aparecer el prestamo de ejemplo: 1 Llave
--    combinada agarrada por el empleado de prueba, con el disponible
--    de esa herramienta en 3 de 4; despues de prestar en la demo,
--    aparece una fila activa mas)
SELECT p.id, h.nombre AS herramienta, u.usuario AS empleado_que_la_agarro,
       p.cantidad, p.estado, p.fecha_prestamo, p.fecha_devolucion_prevista
FROM prestamos p
JOIN herramientas h ON h.id = p.herramienta_id
JOIN usuarios u ON u.id = p.empleado_id
WHERE p.estado = 'activo';

-- 6) Historial de movimientos de refacciones (entradas y salidas)
SELECT m.id, r.nombre AS refaccion, m.tipo, m.cantidad, m.motivo, m.fecha
FROM movimientos_refacciones m
JOIN refacciones r ON r.id = m.refaccion_id
ORDER BY m.fecha DESC LIMIT 20;

-- 7) Citas del cliente de prueba (las 2 de ejemplo, Programadas)
SELECT c.id, c.vehiculo_marca, c.vehiculo_modelo, c.vehiculo_anio,
       c.servicio, c.fecha_cita, c.estatus
FROM citas c
WHERE c.cliente_id = (SELECT id FROM usuarios WHERE usuario = 'cliente')
ORDER BY c.fecha_cita;

-- 8) Prestamos del empleado de prueba (el prestamo es de empleados)
SELECT p.id, h.nombre AS herramienta, p.cantidad, p.estado
FROM prestamos p
JOIN herramientas h ON h.id = p.herramienta_id
WHERE p.empleado_id = (SELECT id FROM usuarios WHERE usuario = 'empleado');
