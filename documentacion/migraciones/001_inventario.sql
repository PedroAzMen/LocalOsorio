-- =====================================================================
-- MIGRACION 001 - MODULO DE INVENTARIO
-- Fecha: 2026-10-07
--
-- Agrega el control de inventario de productos y permite venderlos en
-- las facturas junto con los servicios.
--
-- * Es idempotente: se puede ejecutar mas de una vez sin dañar datos.
-- * Es compatible con el codigo anterior: las facturas existentes y el
--   codigo viejo siguen funcionando, por eso se ejecuta ANTES de subir
--   los archivos nuevos.
-- * No borra ni modifica datos existentes.
--
-- Uso recomendado: documentacion/despliegue/actualizar_inventario.sh
-- Uso manual:      mysql -u USUARIO -p local_osorio < 001_inventario.sql
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Control de migraciones aplicadas
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sistema_migraciones` (
  `id_sistema_migraciones` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `fecha_aplicacion` datetime NOT NULL,
  PRIMARY KEY (`id_sistema_migraciones`),
  UNIQUE KEY `uk_sistema_migraciones_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- ---------------------------------------------------------------------
-- Catalogos
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categorias_productos` (
  `id_categorias_productos` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `id_estados` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_categorias_productos`),
  UNIQUE KEY `uk_categorias_productos_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT IGNORE INTO `categorias_productos` (`nombre`) VALUES
('CUIDADO CAPILAR'),
('TINTES Y COLORACION'),
('UÑAS'),
('CUIDADO FACIAL'),
('MAQUILLAJE'),
('ACCESORIOS'),
('OTROS');

-- signo: +1 suma al stock, -1 resta del stock
CREATE TABLE IF NOT EXISTS `tipos_movimientos_inventario` (
  `id_tipos_movimientos_inventario` int(11) NOT NULL,
  `nombre` varchar(40) NOT NULL,
  `signo` tinyint(4) NOT NULL,
  PRIMARY KEY (`id_tipos_movimientos_inventario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT IGNORE INTO `tipos_movimientos_inventario` (`id_tipos_movimientos_inventario`, `nombre`, `signo`) VALUES
(1, 'INVENTARIO INICIAL', 1),
(2, 'ENTRADA (COMPRA)', 1),
(3, 'VENTA', -1),
(4, 'ANULACION DE VENTA', 1),
(5, 'AJUSTE ENTRADA', 1),
(6, 'AJUSTE SALIDA', -1),
(7, 'CONSUMO INTERNO', -1);

-- ---------------------------------------------------------------------
-- Productos y movimientos (kardex)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `productos` (
  `id_productos` int(11) NOT NULL AUTO_INCREMENT,
  `id_categorias_productos` int(11) NOT NULL,
  `codigo` varchar(40) DEFAULT NULL COMMENT 'Codigo interno o de barras',
  `nombre` varchar(120) NOT NULL,
  `marca` varchar(80) DEFAULT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `costo` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Ultimo costo de compra unitario',
  `precio_venta` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stock` int(11) NOT NULL DEFAULT 0 COMMENT 'Solo se modifica mediante movimientos_inventario',
  `stock_minimo` int(11) NOT NULL DEFAULT 0,
  `id_estados` int(11) NOT NULL DEFAULT 1,
  `id_usuarios_creacion` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT NULL,
  `fecha_actualizacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_productos`),
  UNIQUE KEY `uk_productos_nombre` (`nombre`),
  UNIQUE KEY `uk_productos_codigo` (`codigo`),
  KEY `fk_productos_categorias` (`id_categorias_productos`),
  KEY `fk_productos_estados` (`id_estados`),
  CONSTRAINT `fk_productos_categorias` FOREIGN KEY (`id_categorias_productos`) REFERENCES `categorias_productos` (`id_categorias_productos`),
  CONSTRAINT `fk_productos_estados` FOREIGN KEY (`id_estados`) REFERENCES `estados` (`id_estado`),
  CONSTRAINT `chk_productos_stock` CHECK (`stock` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

CREATE TABLE IF NOT EXISTS `movimientos_inventario` (
  `id_movimientos_inventario` int(11) NOT NULL AUTO_INCREMENT,
  `id_productos` int(11) NOT NULL,
  `id_tipos_movimientos_inventario` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL COMMENT 'Siempre positiva; el signo lo da el tipo',
  `stock_anterior` int(11) NOT NULL,
  `stock_nuevo` int(11) NOT NULL,
  `costo_unitario` decimal(12,2) DEFAULT NULL,
  `id_facturas` int(11) DEFAULT NULL,
  `observaciones` varchar(500) DEFAULT NULL,
  `id_usuarios_creacion` int(11) DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL,
  PRIMARY KEY (`id_movimientos_inventario`),
  KEY `idx_movimientos_producto_fecha` (`id_productos`, `fecha_creacion`),
  KEY `idx_movimientos_fecha` (`fecha_creacion`),
  KEY `fk_movimientos_tipos` (`id_tipos_movimientos_inventario`),
  KEY `fk_movimientos_facturas` (`id_facturas`),
  CONSTRAINT `fk_movimientos_productos` FOREIGN KEY (`id_productos`) REFERENCES `productos` (`id_productos`),
  CONSTRAINT `fk_movimientos_tipos` FOREIGN KEY (`id_tipos_movimientos_inventario`) REFERENCES `tipos_movimientos_inventario` (`id_tipos_movimientos_inventario`),
  CONSTRAINT `fk_movimientos_facturas` FOREIGN KEY (`id_facturas`) REFERENCES `facturas` (`id_facturas`),
  CONSTRAINT `chk_movimientos_cantidad` CHECK (`cantidad` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- ---------------------------------------------------------------------
-- Facturas: una linea puede ser un servicio O un producto
-- ---------------------------------------------------------------------
ALTER TABLE `facturas_detalle` MODIFY `id_servicios` int(11) DEFAULT NULL;
ALTER TABLE `facturas_detalle` ADD COLUMN IF NOT EXISTS `id_productos` int(11) DEFAULT NULL AFTER `id_servicios`;
ALTER TABLE `facturas_detalle` ADD CONSTRAINT `fk_fd_productos` FOREIGN KEY IF NOT EXISTS (`id_productos`) REFERENCES `productos` (`id_productos`);
ALTER TABLE `facturas_detalle` ADD CONSTRAINT IF NOT EXISTS `chk_fd_servicio_o_producto` CHECK ((`id_servicios` IS NULL) <> (`id_productos` IS NULL));

-- ---------------------------------------------------------------------
-- Menu: modulo Inventario entre Facturacion y Parametros
-- ---------------------------------------------------------------------
UPDATE `modulos` SET `orden` = 6 WHERE `modulo` = 'Parametros';
UPDATE `modulos` SET `orden` = 7 WHERE `modulo` = 'SISTEMAS';

INSERT INTO `modulos` (`modulo`, `descripcion`, `icono`, `orden`, `id_estado`, `usuario_creacion`, `fecha_creacion`)
SELECT 'Inventario', 'Inventario', 'fa-solid fa-boxes-stacked', 5, 1, 1, NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `modulos` WHERE `modulo` = 'Inventario');

INSERT INTO `submodulos` (`id_modulo`, `submodulo`, `descripcion`, `url`, `id_estado`, `usuario_creacion`, `fecha_creacion`)
SELECT M.`id_modulo`, 'Inventario', 'Productos', 'Inventario.php', 1, 1, NOW()
FROM `modulos` M
WHERE M.`modulo` = 'Inventario'
AND NOT EXISTS (SELECT 1 FROM `submodulos` WHERE `submodulo` = 'Inventario');

-- Se asigna a los administradores (usuarios que gestionan usuarios).
-- A los demas usuarios se les asigna desde Sistemas > Usuarios > Modulos.
INSERT IGNORE INTO `usuarios_has_submodulos` (`id_submodulo`, `id_usuario`, `usuario_creacion`, `fecha_creacion`)
SELECT S.`id_submodulo`, UA.`id_usuario`, 1, NOW()
FROM `submodulos` S
JOIN `usuarios_has_submodulos` UA ON UA.`id_submodulo` = (SELECT `id_submodulo` FROM `submodulos` WHERE `submodulo` = 'usuarios')
WHERE S.`submodulo` = 'Inventario';

INSERT IGNORE INTO `sistema_migraciones` (`nombre`, `fecha_aplicacion`) VALUES ('001_inventario', NOW());
