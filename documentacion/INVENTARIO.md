# Módulo de Inventario

Control de los productos que vende el local (shampoos, tintes, esmaltes, accesorios…): cuántos entran, cuántos se venden y cuántos quedan.

- **Versión:** migración `001_inventario` (2026-10-07)
- **Menú:** Inventario → Productos (`Inventario.php`)
- **Afecta también:** Facturación (se pueden vender productos), Inicio (alerta de productos por agotarse) y el PDF de la factura.

---

## 1. Guía de uso

### 1.1 Crear un producto

**Inventario → Productos → botón `+`**

| Campo | Obligatorio | Descripción |
|---|---|---|
| Nombre | Sí | Único. Ej: `SHAMPOO HIDRATANTE 500ML` |
| Código / Cód. barras | No | Único. Letras, números y guion |
| Categoría | Sí | Cuidado capilar, tintes, uñas, facial, maquillaje, accesorios, otros |
| Marca | No | |
| Costo unitario | Sí | Lo que le cuesta el producto al local |
| Precio de venta | Sí | Precio sugerido en la factura (se puede cambiar al facturar) |
| Stock mínimo | Sí | Al llegar a esta cantidad el producto aparece como *por agotarse* |
| Stock inicial | Sí (solo al crear) | Unidades que hay hoy en el local |

El formulario muestra la ganancia por unidad (precio − costo).

> El stock **no se edita directamente**. Después de creado el producto, solo cambia con entradas, ajustes o ventas, y cada cambio queda registrado en el kardex. Así siempre se puede explicar por qué hay la cantidad que hay.

### 1.2 Registrar entradas, ajustes y consumos

En la fila del producto, ícono verde **`+` (Entrada / Ajuste)**:

| Tipo | Efecto | Cuándo usarlo | Requiere |
|---|---|---|---|
| ENTRADA (COMPRA) | Suma | Llegó mercancía del proveedor | Costo unitario (actualiza el costo del producto) |
| AJUSTE ENTRADA | Suma | El conteo físico dio más unidades que el sistema | Motivo |
| AJUSTE SALIDA | Resta | Producto dañado, vencido, perdido, o el conteo dio menos | Motivo |
| CONSUMO INTERNO | Resta | Producto usado en un servicio y no vendido al cliente | Motivo |

El sistema muestra cómo queda el stock antes de guardar y no permite sacar más unidades de las que hay.

### 1.3 Vender productos

En **Facturación → Nueva factura**, el selector de cada línea ahora muestra dos grupos: **SERVICIOS** y **PRODUCTOS**. Los productos indican el stock disponible (`[Stock: 4]`) y los agotados aparecen deshabilitados.

- Al generar la factura, se descuenta el stock automáticamente (movimiento `VENTA`).
- Si algún producto no tiene stock suficiente, **no se genera la factura** y tampoco se consume número de factura.
- Al **anular** una factura, los productos regresan al inventario (movimiento `ANULACION DE VENTA`).
- En el PDF, la columna se llama ahora *DETALLE* (servicios y productos).

### 1.4 Consultar cuánto se vende y cuánto queda

En **Inventario → Productos**:

- **Rango de fechas** (por defecto, el mes actual): define el periodo de las columnas *Entradas* y *Vendidos*.
- **Columnas:**
  - *Entradas*: inventario inicial, compras y ajustes de entrada del periodo.
  - *Vendidos*: unidades vendidas del periodo menos las devueltas por anulación.
  - *Stock*: lo que queda **hoy**. Verde = suficiente, amarillo = por agotarse (≤ mínimo), rojo = agotado.
- **Filtros:** Activos, Por agotarse, Inactivos. La búsqueda de la tabla filtra por nombre, código, marca o categoría.
- **Tarjetas de resumen:** productos activos, unidades en stock, valor del inventario al costo, productos por agotarse, unidades vendidas y total vendido en productos (en el periodo).
- **Kardex** (ícono de lista): historial de movimientos del producto en el periodo, con stock anterior y nuevo, factura relacionada, motivo y usuario.

En **Inicio** aparece la tarjeta *Productos por agotarse*, y la lista *Más vendidos del mes* incluye productos.

### 1.5 Desactivar productos

Ícono de **flechas** en la fila. Un producto inactivo no aparece en la factura ni permite movimientos, pero conserva todo su historial. No se eliminan productos para no perder la trazabilidad de las facturas.

---

## 2. Documentación técnica

### 2.1 Modelo de datos

```
categorias_productos 1───* productos 1───* movimientos_inventario *───1 tipos_movimientos_inventario
                                │                    │
                                │                    └──* (id_facturas) facturas
                                └───* facturas_detalle (id_productos)
```

| Tabla | Propósito |
|---|---|
| `productos` | Catálogo. `stock` es el saldo actual (CHECK `stock >= 0`) |
| `movimientos_inventario` | Kardex: cada cambio de stock con `stock_anterior`, `stock_nuevo`, tipo, usuario, fecha y factura |
| `tipos_movimientos_inventario` | Tipos con `signo` (+1 suma, −1 resta) |
| `categorias_productos` | Catálogo de categorías |
| `facturas_detalle` | Nueva columna `id_productos`. `id_servicios` pasa a ser opcional. CHECK: cada línea es servicio **o** producto |
| `sistema_migraciones` | Registro de migraciones aplicadas |

Tipos de movimiento (ids fijos, usados como constantes en `ModelInventario`):

| id | Tipo | Signo | Origen |
|---|---|---|---|
| 1 | INVENTARIO INICIAL | + | Creación del producto |
| 2 | ENTRADA (COMPRA) | + | Manual |
| 3 | VENTA | − | Factura |
| 4 | ANULACION DE VENTA | + | Anulación de factura |
| 5 | AJUSTE ENTRADA | + | Manual |
| 6 | AJUSTE SALIDA | − | Manual |
| 7 | CONSUMO INTERNO | − | Manual |

### 2.2 Reglas de integridad

- **Un solo punto de cambio de stock:** `ModelInventario::registrarMovimiento()`. Bloquea la fila del producto (`SELECT … FOR UPDATE`), valida que el stock no quede negativo, actualiza `productos.stock` e inserta el movimiento. Siempre se ejecuta dentro de la transacción de quien la llama, así que factura y stock se confirman o se revierten juntos.
- **Concurrencia:** el bloqueo por producto impide que dos ventas simultáneas vendan la misma última unidad.
- **Totales y stock se validan en el servidor**; las validaciones del navegador son solo de ayuda.
- Se puede verificar en cualquier momento que el stock coincida con el kardex:
  ```sql
  SELECT P.id_productos, P.nombre, P.stock,
         SUM(M.cantidad * T.signo) AS stock_kardex
  FROM productos P
  LEFT JOIN movimientos_inventario M ON M.id_productos = P.id_productos
  LEFT JOIN tipos_movimientos_inventario T ON T.id_tipos_movimientos_inventario = M.id_tipos_movimientos_inventario
  GROUP BY P.id_productos
  HAVING P.stock <> IFNULL(stock_kardex, 0);   -- debe devolver 0 filas
  ```

### 2.3 Archivos

| Archivo | Cambio |
|---|---|
| `Inventario.php`, `scripts/Inventario.js` | Nuevo: pantalla del módulo |
| `php/controller/controller_inventario.php` | Nuevo: peticiones `buscarProductos`, `datosProducto`, `guardarProducto`, `cambiarEstado`, `registrarMovimiento`, `kardex` (permiso: submódulo `Inventario`) |
| `php/model/model_inventario.php` | Nuevo: lógica de inventario y `registrarMovimiento()` |
| `php/model/model_facturas.php` | Líneas de producto, descuento de stock al facturar y devolución al anular (anulación ahora transaccional) |
| `php/controller/controller_facturas.php` | Recibe `item[]` (`S<id>` servicio / `P<id>` producto) en vez de `servicio[]` |
| `php/model/model_cargar_select.php`, `php/controller/controller_cargar_select.php` | Nuevos selects: `cargarItemsFactura`, `cargarCategoriasProductos`, `cargarTiposMovimientoManual` |
| `Facturas.php`, `scripts/Facturas.js` | Selector de servicios y productos con stock disponible |
| `php/libraries/factura_pdf.php` | Columna *DETALLE* |
| `php/model/model_inicio.php`, `Inicio.php`, `scripts/Inicio.js` | Productos por agotarse y más vendidos con productos |
| `documentacion/migraciones/001_inventario.sql` | Migración de base de datos |
| `documentacion/despliegue/actualizar_inventario.sh` | Script de despliegue |

---

## 3. Despliegue

### 3.1 Orden recomendado

La migración es **compatible con el código anterior** (probado: el código actual sigue facturando y anulando con la base migrada). Por eso se actualiza primero la base de datos y luego los archivos, sin detener el sistema:

1. **Base de datos** (con el script, que primero saca un respaldo).
2. **Archivos** (con el mismo script usando `-a`, o con `git pull` / FTP).
3. Pedir a los usuarios que **cierren sesión y vuelvan a ingresar** (el menú se carga al iniciar sesión).

Se recomienda hacerlo fuera de la hora de mayor atención. El respaldo usa `--single-transaction` y no bloquea a quien esté trabajando.

### 3.2 Script

```bash
# Desde la carpeta del proyecto actualizado (rama feature/inventario o main ya fusionada)

# Opción A: base de datos + archivos a la carpeta publicada en Apache
sudo documentacion/despliegue/actualizar_inventario.sh -u root -d local_osorio -a /var/www/html/LocalOsorio

# Opción B: solo base de datos (los archivos se suben aparte)
documentacion/despliegue/actualizar_inventario.sh -u USUARIO -d NOMBRE_BD -h HOST
```

| Opción | Descripción |
|---|---|
| `-u` | Usuario de MySQL (obligatorio) |
| `-d` | Base de datos (obligatorio) |
| `-h` | Servidor (por defecto `localhost`) |
| `-a` | Carpeta de la aplicación a actualizar (opcional) |

- La contraseña se pide por teclado (o en la variable `MYSQL_PWD`).
- Los respaldos quedan en `../respaldos_localosorio/` (configurable con la variable `DIR_RESPALDOS`).
- Al copiar archivos **nunca** sobrescribe `php/conexion/params.php` (credenciales del servidor).
- Es seguro ejecutarlo más de una vez: si la migración ya estaba aplicada, la omite.

### 3.3 Instalación manual (sin el script)

```bash
mysqldump -u USUARIO -p --single-transaction local_osorio > respaldo.sql
mysql -u USUARIO -p local_osorio < documentacion/migraciones/001_inventario.sql
# luego subir los archivos (sin php/conexion/params.php)
```

### 3.4 Permisos de usuarios

La migración asigna el módulo Inventario automáticamente a los **administradores** (usuarios que tienen acceso a *Sistemas → Usuarios*). Para otros usuarios: **Sistemas → Usuarios → ícono de módulos → marcar Inventario → Productos**.

### 3.5 Reversión

Si algo falla, restaurar el respaldo que generó el script y la versión anterior de los archivos:

```bash
gunzip < ../respaldos_localosorio/local_osorio_antes_001_inventario_FECHA.sql.gz | mysql -u USUARIO -p local_osorio
tar -xzf ../respaldos_localosorio/app_antes_001_inventario_FECHA.tar.gz -C /var/www/html/LocalOsorio
```

> Restaurar la base de datos elimina lo registrado después del respaldo (facturas, citas, productos). Si el sistema ya se usó con inventario, es preferible volver solo a los archivos anteriores: el código viejo funciona con la base migrada.
