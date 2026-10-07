# Local Osorio

Sistema web para la administración de un local de belleza: clientes, agenda de citas por profesional, facturación de servicios y productos, e inventario.

Construido con la misma arquitectura y librerías del proyecto AnaRvo: PHP 8 + MySQL/MariaDB (mysqli), patrón `controller` / `model`, jQuery, Bootstrap 4, DataTables, Select2, FullCalendar 4, SweetAlert2 y FPDF.

## Módulos

| Menú | Página | Descripción |
|---|---|---|
| Inicio | `Inicio.php` | Citas y ventas del día, ventas del mes, cumpleaños próximos y servicios más vendidos |
| Clientes | `Clientes.php` | Registro de clientes con observaciones (alergias, preferencias), historial de citas y facturas |
| Agenda | `Agenda.php` | Calendario por profesional; valida cruces de horario, arrastrar para reprogramar, estados de la cita, recordatorio por WhatsApp y paso directo a facturar |
| Facturación | `Facturas.php` | Facturas con servicios y productos, profesional, descuento, método de pago, consecutivo automático, PDF tamaño media carta (A5) y anulación con motivo (devuelve los productos al inventario) |
| Inventario | `Inventario.php` | Productos con stock, entradas, ajustes, unidades vendidas por periodo, alerta de stock mínimo y kardex. Ver [documentacion/INVENTARIO.md](documentacion/INVENTARIO.md) |
| Parámetros | `Servicios.php`, `Profesionales.php`, `Empresa.php` | Catálogo de servicios (precio y duración), personal y datos del local que salen en la factura |
| Sistemas | `usuarios.php` | Usuarios, roles y asignación de módulos por usuario |

## Instalación

1. Crear la base de datos y aplicar las migraciones en orden:
   ```bash
   mysql -u root -p < documentacion/local_osorio.sql
   mysql -u root -p local_osorio < documentacion/migraciones/001_inventario.sql
   ```
2. Copiar `php/conexion/params.example.php` a `php/conexion/params.php` y ajustar los datos de conexión y `TOKEN_SESION` (cadena aleatoria larga, por ejemplo `php -r 'echo bin2hex(random_bytes(25));'`).
3. Publicar la carpeta en Apache (por ejemplo `http://localhost/LocalOsorio/`).
4. Ingresar con el usuario inicial y **cambiar la contraseña** desde el menú del usuario:
   - Usuario: `ADMIN@LOCALOSORIO.COM`
   - Contraseña: `123456`
5. Configurar en orden: **Parámetros → Datos del Local**, **Profesionales**, **Servicios** e **Inventario → Productos**.

## Actualizar una instalación existente

Los cambios de base de datos se entregan como migraciones en `documentacion/migraciones/` (se registran en la tabla `sistema_migraciones`). Para el módulo de inventario hay un script que respalda, migra, verifica y opcionalmente copia los archivos:

```bash
sudo documentacion/despliegue/actualizar_inventario.sh -u root -d local_osorio -a /var/www/html/LocalOsorio
```

Detalle, orden recomendado y reversión en [documentacion/INVENTARIO.md](documentacion/INVENTARIO.md#3-despliegue).

Opcional: para mostrar el logo en la factura, guardar un PNG en `img/logo_factura.png`.

## Notas técnicas

- Todas las consultas usan sentencias preparadas (`conexion::consultar`, `conexion::ejecutar`).
- Toda modificación queda en `sistema_log` con usuario, fecha, SQL y parámetros.
- El consecutivo de factura se toma con bloqueo (`SELECT ... FOR UPDATE`) dentro de una transacción, por lo que no se repiten números aunque dos usuarios facturen al mismo tiempo. Los totales se recalculan en el servidor.
- La disponibilidad del profesional se valida en el servidor (también bloqueando su fila) para evitar dos citas en el mismo horario.
- Los controladores comparten el arranque en `php/libraries/controlador.php` (valida AJAX, sesión y permiso del submódulo).
- El stock de productos solo cambia mediante `ModelInventario::registrarMovimiento()` (bloqueo por producto + kardex en `movimientos_inventario`).
- Para agregar un módulo nuevo: crear la página, su `controller`/`model`/`script`, registrar el submódulo en la tabla `submodulos` y asignarlo al usuario desde **Usuarios → Módulos**.
