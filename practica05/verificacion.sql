-- Consultas para la evidencia de la practica (ejecutar en phpMyAdmin > SQL)
USE dblogin;

-- 1) Despues de registrar los 5 usuarios: deben aparecer 5 filas
SELECT id, nombre, ap_paterno, usuario, correo, activo FROM usuarios;

-- 2) Despues de EDITAR a un usuario desde la app: ver los datos nuevos
SELECT id, nombre, ap_paterno, correo, telefono FROM usuarios WHERE usuario = 'usuario2';

-- 3) Despues de DESACTIVAR a un usuario: activo debe ser 0
SELECT id, usuario, activo FROM usuarios WHERE usuario = 'usuario3';

-- 4) Despues de ELIMINAR a un usuario (ej. usuario5): debe regresar 0 filas
SELECT * FROM usuarios WHERE usuario = 'usuario5';

-- 5) Conteo final: debe ser 4 (se registraron 5 y se elimino 1)
SELECT COUNT(*) AS total FROM usuarios;
