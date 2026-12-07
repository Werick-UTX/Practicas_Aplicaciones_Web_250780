# Manual técnico — MecaGest · Práctica 06

Integración de la Práctica 04 (diseño y registro) con la Práctica 05
(PHP + MySQL) en un solo sistema: **MecaGest**, taller mecánico con
login por roles, inventario de refacciones y préstamo de herramientas.

> Autor: Erick Cruz Gonzalez · Grupo 4-C · Matrícula 250780
> Tecnologías: HTML, CSS y JavaScript vanilla (sin frameworks),
> PHP 8 procedural + MySQLi y MySQL 8. Sin librerías externas.

---

## 1. Qué hace el sistema

| Módulo | Quién | Qué hace |
|---|---|---|
| Registro de usuarios | Público | Formulario por pasos de la Práctica 04. Crea cuentas con rol **cliente**. |
| Login con roles | Público | Entra con usuario y contraseña. Redirige según el rol. |
| Panel de empleado | Empleado | Resumen: clientes, empleados, préstamos activos, herramientas disponibles y refacciones con stock bajo (≤ 5). |
| Panel de cliente | Cliente | **Solo lectura**: catálogo de refacciones y herramientas con disponibilidad. Sin botones de acción (los préstamos son de empleados). Sí puede pedir citas para su carro. |
| Refacciones | Empleado | Agrega refacciones nuevas, registra entradas (+) y salidas (−) de stock con motivo. Cada movimiento queda en el historial. |
| Herramientas | Empleado | Agrega herramientas nuevas y agrega existencias (sube total y disponible). |
| Préstamos | Empleado | El empleado agarra la herramienta para un servicio (baja el disponible) y marca que la devolvió (repone el disponible). Queda registrado quién la agarró. |
| Citas | Cliente y empleado | El cliente pide citas para su carro (vehículo, servicio y fecha). El empleado las gestiona: Atendida, Cancelada o Reprogramada. |
| Usuarios | Empleado | Listado, edición (incluye cambio de rol), activar/desactivar y eliminar. |

### Reglas de negocio (las importantes)

1. **Una salida de refacción nunca deja el stock en negativo.** Si pides
   más de lo disponible, se rechaza y el stock no cambia.
2. **Un préstamo nunca presta más de lo disponible.** Si pides más
   herramientas de las disponibles, se rechaza.
   El préstamo es exclusivo de empleados: quien agarra la herramienta
   es el empleado de la sesión, y queda registrado su nombre.
3. **Préstamo y devolución son atómicos.** El préstamo y el cambio de
   disponible se hacen en una sola transacción MySQL: o se hacen los dos
   o no se hace ninguno. Igual con las entradas/salidas de refacciones.
4. **El disponible de herramientas solo se mueve con préstamos y
   devoluciones.** El total solo cambia al agregar existencias.
5. **El cliente no modifica nada.** Su panel no tiene formularios de
   acción y el servidor rechaza cualquier petición suya a las páginas
   de empleado (`requerir_rol('empleado')`).
6. **No puedes desactivar ni eliminar tu propia cuenta**, ni quitarte
   tu propio rol de empleado.
7. **Las citas son para fecha futura.** No se puede pedir una cita en el
   pasado, y reprogramar exige una fecha futura. El cliente solo ve y
   cancela sus propias citas; el empleado ve y gestiona todas.
7. **Eliminar un usuario con préstamos o movimientos es rechazado por
   MySQL** (llaves foráneas). En ese caso, desactiva la cuenta.

---

## 2. Requisitos

- XAMPP con **Apache** y **MySQL** encendidos (o cualquier servidor con
  PHP 8+ y MySQL 8+).
- MySQL con usuario `root` sin contraseña (el de XAMPP por defecto).
  Si tu MySQL tiene otra contraseña, edítala en `conexion.php`.
- Navegador moderno. No se necesita Node, Composer ni ningún framework.

---

## 3. Instalación

1. Copia la carpeta `Practica06` dentro de `C:\xampp\htdocs\`
   (o su equivalente en tu equipo).
2. Enciende **Apache** y **MySQL** en el panel de XAMPP.
3. Crea la base de datos `dblogin` en phpMyAdmin (pestaña SQL):
   `CREATE DATABASE dblogin CHARACTER SET utf8mb4;`
   Opcional: en lugar del paso 3, ejecuta el archivo `base_datos.sql`
   en phpMyAdmin (importar), que crea la base, las tablas, las cuentas
   de prueba y el catálogo inicial.
4. Abre `http://localhost/Practica06/`

**No es obligatorio ejecutar `base_datos.sql`.** Al abrir cualquier
página, `conexion.php` crea las tablas si faltan, migra la tabla
`usuarios` de la Práctica 05 (agrega `rol` y los campos de domicilio)
y siembra las cuentas de prueba y el catálogo si están vacíos.

### Si ya tenías la Práctica 05

La Práctica 06 usa la misma base `dblogin` y la misma tabla `usuarios`.
Tus usuarios de la Práctica 05 se conservan: la migración les pone
rol `cliente` y los campos nuevos quedan vacíos. Un empleado puede
cambiarles el rol desde **Usuarios → Editar**.

> El respaldo `DB/Respaldo 191126.sql` usa otra base (`db_mecagest`)
> y otra tabla `usuarios` (con contraseñas MD5). **No** es la base de
> este sistema y no se importa aquí.

---

## 4. Cuentas de prueba

| Usuario | Contraseña | Rol | Panel |
|---|---|---|---|
| `empleado` | `Prueba123` | Empleado | Gestión completa |
| `cliente` | `Prueba123` | Cliente | Solo lectura |

Las contraseñas se guardan con `password_hash()` (bcrypt). Cambia o
desactiva estas cuentas después de la entrega.

---

## 5. Uso paso a paso

### 5.1 Entrar al sistema

1. Abre `http://localhost/Practica06/` → te manda a `login.php`.
2. Escribe usuario y contraseña → **Entrar**.
3. Empleado → `panel_empleado.php`. Cliente → `panel_cliente.php`.
4. Para salir: **Cerrar sesión** (destruye la sesión).

### 5.2 Registrar un cliente nuevo

1. En el login, pulsa **Registrarse como cliente**.
2. Completa los 4 pasos (Personales → Contacto → Ubicación → Acceso).
   El formulario valida en vivo con JavaScript: letras, correo, teléfono
   de 10 dígitos, código postal de 5 dígitos, mayor de 18 años y
   contraseña de 8+ caracteres con mayúscula y número.
3. Pulsa **Enviar Solicitud**. El servidor vuelve a validar todo y
   guarda la cuenta con rol `cliente`.
4. Inicia sesión con esa cuenta: verás el panel de cliente.

### 5.3 Empleado: agregar y descontar refacciones

1. Entra como empleado → **Refacciones**.
2. **Agregar refacción nueva:** llena nombre, categoría, stock inicial
   y pulsa **Agregar refacción**.
3. **Entrada (+):** en la fila de la refacción elige `+ Entrada`,
   cantidad y motivo (ej: “Compra a proveedor”) → **Aplicar**.
   El stock sube.
4. **Salida (−):** elige `− Salida (uso)`, cantidad y motivo
   (ej: “Servicio Jetta 2020”) → **Aplicar**. El stock baja.
   Si la cantidad pasa el stock, verás el error y nada cambia.
5. Abajo está el historial de movimientos con fecha, tipo y empleado.

### 5.4 Empleado: agregar herramientas

1. Entra como empleado → **Herramientas**.
2. **Agregar herramienta nueva:** nombre, categoría y cantidad inicial.
3. **Agregar existencias:** en la fila, escribe la cantidad → **Agregar**.
   Suben el total y el disponible.
4. La columna **Prestadas** es `total − disponible` y se calcula sola.

### 5.5 Empleado: prestar y devolver herramientas

1. Entra como empleado → **Préstamos**.
2. **Registrar préstamo:** elige herramienta (se ven las disponibles),
   cantidad, fecha de devolución prevista (opcional) y notas.
   Pulsa **Registrar préstamo**. El préstamo queda a tu nombre (eres
   quien agarró la herramienta) y el disponible baja de inmediato.
3. **Devolver:** en **Préstamos activos**, pulsa **Devolver** y confirma.
   El préstamo pasa a “devuelto” con la fecha real y el disponible
   se repone.
4. Abajo está el historial de devoluciones.

### 5.6 Citas para el carro

1. **Cliente:** entra → **Mis citas** → llena marca, modelo y año del
   carro, servicio, descripción y fecha/hora → **Registrar cita**.
   La cita queda `Programada`. Solo ves tus citas y solo puedes
   cancelar las que sigan programadas.
2. **Empleado:** entra → **Citas** → ves todas las citas con su cliente
   y su carro. También puedes registrar una cita para un cliente.
3. **Gestionar (empleado):** en cada cita elige el estatus
   (`Atendida`, `Cancelada` o `Reprogramada`) y pulsa **Guardar**.
   Para reprogramar, escribe también la nueva fecha y hora.
4. Puedes filtrar la lista por estatus (Programada, Atendida,
   Cancelada, Reprogramada).

### 5.7 Empleado: administrar usuarios

1. Entra como empleado → **Usuarios**.
2. **Editar:** cambia datos, domicilio o rol (cliente ↔ empleado).
   Dejar la contraseña vacía no la cambia.
3. **Desactivar/Activar:** cambia el estado sin borrar. Una cuenta
   desactivada no puede entrar (el login lo dice).
4. **Eliminar:** borrado físico con confirmación. No se puede eliminar
   la propia cuenta ni un usuario con préstamos o movimientos.

### 5.8 Cliente: consultar (solo lectura)

1. Entra como cliente.
2. Verás el **catálogo de refacciones** con existencias y el
   **catálogo de herramientas** con disponibles y total del taller.
3. No hay botones para prestar, devolver ni modificar stock. Para
   cualquier movimiento, acude con un empleado. Lo que sí puedes
   hacer es pedir citas para tu carro en **Mis citas**.

---

## 6. Archivos

```
Practica06/
├── index.php                 Punto de entrada (redirige por rol)
├── login.php                 Login con roles
├── logout.php                Cierre de sesion
├── registro.php              Registro por pasos (diseno P04 + logica P05)
├── conexion.php              Conexion MySQLi, tablas, migracion y siembra
├── funciones.php             Validaciones, sesion/roles y formulario
├── panel_empleado.php        Resumen del taller (empleado)
├── panel_cliente.php         Catalogo (cliente, solo lectura)
├── refacciones.php           Inventario + entradas/salidas
├── herramientas.php          Inventario + agregar existencias
├── prestamos.php             Prestar y devolver herramientas (empleados)
├── citas.php                 Citas para el carro (cliente pide, empleado gestiona)
├── usuarios.php              Listado de usuarios
├── editar.php                Editar usuario y rol
├── estado.php                Activar / desactivar cuenta
├── eliminar.php              Eliminacion fisica (con confirmacion)
├── base_datos.sql            Esquema completo + siembra (opcional)
├── verificacion.sql          Consultas para comprobar el sistema
├── MANUAL_TECNICO.md         Este manual
├── LEEME.txt                 Arranque rapido
└── assets/
    ├── styles/styles.css     Estilo MecaGest de la P04 + paneles P06
    ├── scripts/registro.js   Validacion y pasos del registro (JS vanilla)
    └── data/domicilios.json  Paises, estados y ciudades (P04)
```

**Origen de cada pieza:** el diseño (CSS, formulario por pasos y
`domicilios.json`) viene de la Práctica 04; la conexión, el login, el
CRUD de usuarios y las validaciones de servidor vienen de la
Práctica 05; las tablas de inventario y préstamos, los roles y los
paneles son nuevos de la Práctica 06.

---

## 7. Base de datos

Base: `dblogin` (MySQL, InnoDB, `utf8mb4`).

### `usuarios`
La de la Práctica 05 + `rol` y domicilio de la Práctica 04.

| Campo | Tipo | Notas |
|---|---|---|
| id | INT AUTO_INCREMENT PK | |
| nombre, ap_paterno | VARCHAR(50) | Obligatorios |
| ap_materno | VARCHAR(50) | Opcional |
| fecha_nac | DATE | Mayor de 18 años |
| genero | CHAR(1) | M, F o X |
| correo | VARCHAR(100) UNIQUE | |
| telefono | VARCHAR(20) | 10 dígitos |
| telefono_fijo, direccion, pais, estado, ciudad | VARCHAR | Domicilio (P04) |
| codigo_postal | VARCHAR(5) | 5 dígitos |
| horario_inicio, horario_fin | TIME NULL | Contacto (P04) |
| usuario | VARCHAR(30) UNIQUE | 4–30, sin espacios |
| password | VARCHAR(255) | `password_hash()` (bcrypt) |
| rol | ENUM('empleado','cliente') | Default `cliente` |
| activo | TINYINT(1) | 1 = activo |
| fecha_registro | TIMESTAMP | |

### `refacciones`
| Campo | Tipo | Notas |
|---|---|---|
| id | INT AUTO_INCREMENT PK | |
| nombre | VARCHAR(100) | |
| categoria | VARCHAR(50) | Motor, Transmisión, Suspensión… |
| descripcion | TEXT | |
| stock | INT | Nunca negativo (lo cuida el servidor) |
| unidad | VARCHAR(20) | Default `Piezas` |
| precio | DECIMAL(10,2) NULL | Opcional |

### `herramientas`
| Campo | Tipo | Notas |
|---|---|---|
| id | INT AUTO_INCREMENT PK | |
| nombre, categoria, descripcion | — | |
| stock_total | INT | Total del taller |
| stock_disponible | INT | `total − prestadas` |
| unidad | VARCHAR(20) | Default `Piezas` |

### `prestamos`
| Campo | Tipo | Notas |
|---|---|---|
| id | INT AUTO_INCREMENT PK | |
| herramienta_id | INT FK → herramientas | |
| empleado_id | INT FK → usuarios | Empleado que agarró la herramienta |
| cantidad | INT | |
| fecha_prestamo | DATETIME | Default ahora |
| fecha_devolucion_prevista | DATE NULL | Opcional |
| fecha_devolucion_real | DATETIME NULL | Se llena al devolver |
| estado | ENUM('activo','devuelto') | |
| notas | TEXT | |

### `movimientos_refacciones`
| Campo | Tipo | Notas |
|---|---|---|
| id | INT AUTO_INCREMENT PK | |
| refaccion_id | INT FK → refacciones | |
| empleado_id | INT FK → usuarios | Quien lo registró |
| tipo | ENUM('entrada','salida') | |
| cantidad | INT | |
| motivo | VARCHAR(255) | Ej: “Servicio Jetta 2020” |
| fecha | DATETIME | Default ahora |

### `citas`
| Campo | Tipo | Notas |
|---|---|---|
| id | INT AUTO_INCREMENT PK | |
| cliente_id | INT FK → usuarios | Dueño del carro |
| vehiculo_marca | VARCHAR(60) | Ej: Volkswagen |
| vehiculo_modelo | VARCHAR(60) | Ej: Jetta |
| vehiculo_anio | INT | Ej: 2020 |
| servicio | VARCHAR(100) | Revisión, Mantenimiento correctivo… |
| descripcion | TEXT | |
| fecha_cita | DATETIME | Debe ser futura |
| estatus | ENUM('Programada','Atendida','Cancelada','Reprogramada') | |

### Relaciones
```
usuarios 1───∞ prestamos ∞───1 herramientas
usuarios 1───∞ movimientos_refacciones ∞───1 refacciones
usuarios 1───∞ citas ∞───1 (carro del cliente)
```

---

## 8. Seguridad

- Contraseñas con `password_hash()` / `password_verify()` (bcrypt).
  Nunca se guardan en texto plano.
- Todas las consultas a la base usan **sentencias preparadas**
  (MySQLi), no se concatena entrada del usuario en el SQL.
- Toda salida a HTML pasa por `esc()` (`htmlspecialchars`).
- Sesiones con `session_regenerate_id(true)` al entrar.
- Cada página de empleado exige `requerir_rol('empleado')` en el
  servidor: no basta con ocultar botones en el HTML.
- Las cuentas desactivadas no entran (el login lo rechaza).
- El registro público siempre crea rol `cliente`; el rol de empleado
  solo lo asigna otro empleado.
- **Limitaciones conocidas (práctica académica):** sin protección
  CSRF en los formularios, sin límite de intentos de login y sin
  HTTPS. No usar con datos reales sin endurecerlo.

---

## 9. Pruebas sugeridas

Con las cuentas de prueba (`empleado` / `cliente`, contraseña
`Prueba123` en ambas):

1. Entra como `cliente`: ves el catálogo y tus citas de ejemplo
   (Jetta 2020, Programadas). No hay botones de acción en el
   inventario: los préstamos son de empleados.
2. Cierra sesión y entra como `empleado`: ves el panel con los
   contadores (9 refacciones, 6 herramientas, 0 préstamos).
3. En **Refacciones**: haz una entrada de +5 Bujías (stock 24 → 29)
   y una salida de −2 con motivo (29 → 27). Revisa el historial.
4. Intenta una salida mayor al stock: debe dar error y no cambiar nada.
5. En **Préstamos**: agarra 2 Llaves dinamométricas
   (disponibles 2 → 0, el préstamo queda a tu nombre). Intenta
   agarrar una más: debe dar error.
6. Devuelve el préstamo: disponibles 0 → 2 y el préstamo aparece
   en el historial de devoluciones.
7. En **Citas**: como cliente, pide una cita para tu carro con fecha
   futura; como empleado, márcala Atendida, o reprograma con nueva
   fecha. El cliente solo ve sus citas.
7. En **Usuarios**: registra un cliente desde el formulario por pasos,
   edítalo para ponerlo como empleado, desactívalo e intenta entrar
   con él (debe decir que está desactivada). Vuelve a activarlo.
8. En phpMyAdmin ejecuta `verificacion.sql` y comprueba los conteos
   y los estados con tus propios ojos.

---

## 10. Problemas comunes

| Síntoma | Causa probable | Solución |
|---|---|---|
| “Error de conexion… base de datos 'dblogin'” | MySQL apagado o no existe la base | Enciende MySQL en XAMPP y crea `dblogin`, o importa `base_datos.sql` |
| Página en blanco | Error de PHP oculto | Activa errores temporalmente o revisa `C:\xampp\apache\logs\error.log` |
| El registro no avanza de paso | Falta un campo obligatorio o inválido | Los errores aparecen en rojo bajo cada campo |
| No carga la lista de países/estados | `domicilios.json` no se encontró | Abre la página por `http://localhost/…`, no con doble clic al archivo (el `fetch` no funciona con `file://`) |
| “No tienes permiso para ver esa pagina” | Entraste con el rol equivocado | Cada panel es de un rol; vuelve al login con la cuenta correcta |
| No se puede eliminar un usuario | Tiene préstamos o movimientos | Desactívalo en lugar de eliminarlo |
| Cambié la contraseña de MySQL | `conexion.php` usa root sin contraseña | Edita `$db_user` / `$db_pass` en `conexion.php` |
