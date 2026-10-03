-- =====================================================================
-- LOCAL OSORIO - Sistema para local de belleza
-- Esquema base (mismas convenciones de AnaRvo: id_<tabla>, utf8mb4_unicode_520_ci,
-- estados/roles/modulos/submodulos/usuarios_has_submodulos/sistema_log)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `local_osorio` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci;
USE `local_osorio`;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Tablas del sistema (seguridad, menu y log)
-- ---------------------------------------------------------------------

CREATE TABLE `estados` (
  `id_estado` int(11) NOT NULL AUTO_INCREMENT,
  `descripcion` varchar(12) NOT NULL,
  PRIMARY KEY (`id_estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `estados` (`id_estado`, `descripcion`) VALUES
(1, 'ACTIVO'),
(2, 'INACTIVO'),
(3, 'ANULADA');

CREATE TABLE `roles` (
  `id_roles` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_roles`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `roles` (`id_roles`, `nombre`) VALUES
(1, 'SUPER'),
(2, 'ADMINISTRADOR'),
(3, 'RECEPCION');

CREATE TABLE `modulos` (
  `id_modulo` int(11) NOT NULL AUTO_INCREMENT,
  `modulo` varchar(50) DEFAULT NULL,
  `descripcion` varchar(100) DEFAULT NULL,
  `icono` varchar(50) DEFAULT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `id_estado` int(11) DEFAULT NULL,
  `usuario_creacion` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT NULL,
  `usuario_actualizacion` int(11) DEFAULT NULL,
  `fecha_actualizacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_modulo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `modulos` (`id_modulo`, `modulo`, `descripcion`, `icono`, `orden`, `id_estado`, `usuario_creacion`, `fecha_creacion`) VALUES
(1, 'Inicio', 'Inicio', 'fa-solid fa-house', 1, 1, 1, NOW()),
(2, 'Clientes', 'Clientes', 'fa-solid fa-users', 2, 1, 1, NOW()),
(3, 'Agenda', 'Agenda', 'fa-solid fa-calendar-days', 3, 1, 1, NOW()),
(4, 'Facturacion', 'Facturacion', 'fa-solid fa-file-invoice-dollar', 4, 1, 1, NOW()),
(5, 'Parametros', 'Parametros', 'fa-solid fa-gears', 5, 1, 1, NOW()),
(6, 'SISTEMAS', 'SISTEMAS', 'fa-solid fa-wrench', 6, 1, 1, NOW());

CREATE TABLE `submodulos` (
  `id_submodulo` int(11) NOT NULL AUTO_INCREMENT,
  `id_modulo` int(11) DEFAULT NULL,
  `submodulo` varchar(50) DEFAULT NULL,
  `descripcion` varchar(100) DEFAULT NULL,
  `url` varchar(100) DEFAULT NULL,
  `id_estado` int(11) DEFAULT NULL,
  `usuario_creacion` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT NULL,
  `usuario_actualizacion` int(11) DEFAULT NULL,
  `fecha_actualizacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_submodulo`),
  KEY `fk_submodulos_modulos` (`id_modulo`),
  CONSTRAINT `fk_submodulos_modulos` FOREIGN KEY (`id_modulo`) REFERENCES `modulos` (`id_modulo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `submodulos` (`id_submodulo`, `id_modulo`, `submodulo`, `descripcion`, `url`, `id_estado`, `usuario_creacion`, `fecha_creacion`) VALUES
(1, 1, 'Inicio', 'Panel', 'Inicio.php', 1, 1, NOW()),
(2, 2, 'Clientes', 'Clientes', 'Clientes.php', 1, 1, NOW()),
(3, 3, 'Agenda', 'Agenda', 'Agenda.php', 1, 1, NOW()),
(4, 4, 'Facturas', 'Facturas', 'Facturas.php', 1, 1, NOW()),
(5, 5, 'Servicios', 'Servicios', 'Servicios.php', 1, 1, NOW()),
(6, 5, 'Profesionales', 'Profesionales', 'Profesionales.php', 1, 1, NOW()),
(7, 5, 'Empresa', 'Datos del Local', 'Empresa.php', 1, 1, NOW()),
(8, 6, 'usuarios', 'Usuarios', 'usuarios.php', 1, 1, NOW());

CREATE TABLE `usuarios` (
  `id_usuarios` int(11) NOT NULL AUTO_INCREMENT,
  `correo` varchar(100) DEFAULT NULL,
  `contrasenia` longtext DEFAULT NULL,
  `nombre` varchar(50) DEFAULT NULL,
  `apellido` varchar(50) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `documento` varchar(15) DEFAULT NULL,
  `usuario_creacion` varchar(50) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT NULL,
  `id_estado` int(11) DEFAULT NULL,
  `home` int(11) DEFAULT NULL,
  `fecha_actualizacion` datetime DEFAULT NULL,
  `id_roles` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_usuarios`),
  UNIQUE KEY `uk_usuarios_correo` (`correo`),
  KEY `fk_usuarios_roles` (`id_roles`),
  CONSTRAINT `fk_usuarios_roles` FOREIGN KEY (`id_roles`) REFERENCES `roles` (`id_roles`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- Usuario inicial: ADMIN@LOCALOSORIO.COM / Admin123*  (cambiar al primer ingreso)
INSERT INTO `usuarios` (`id_usuarios`, `correo`, `contrasenia`, `nombre`, `apellido`, `telefono`, `documento`, `usuario_creacion`, `fecha_creacion`, `id_estado`, `home`, `id_roles`) VALUES
(1, 'ADMIN@LOCALOSORIO.COM', '$argon2i$v=19$m=65536,t=4,p=1$WTJ2ZWdSVEFwQlk2SDNwUw$b7WyWB/UKW10HLHI/vtmbcoQhHGkhpMjeWgDANW5/Lc', 'ADMINISTRADOR', 'LOCAL OSORIO', '0000000000', '0000000000', 'SISTEMA', NOW(), 1, 1, 1);

CREATE TABLE `usuarios_has_submodulos` (
  `id_submodulo` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `usuario_creacion` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_usuario`, `id_submodulo`),
  KEY `fk_uhs_submodulos` (`id_submodulo`),
  CONSTRAINT `fk_uhs_submodulos` FOREIGN KEY (`id_submodulo`) REFERENCES `submodulos` (`id_submodulo`),
  CONSTRAINT `fk_uhs_usuarios` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuarios`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `usuarios_has_submodulos` (`id_submodulo`, `id_usuario`, `usuario_creacion`, `fecha_creacion`)
SELECT `id_submodulo`, 1, 1, NOW() FROM `submodulos`;

CREATE TABLE `sistema_log_acciones` (
  `id_sistema_log_accion` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id_sistema_log_accion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `sistema_log_acciones` (`id_sistema_log_accion`, `nombre`) VALUES
(1, 'CREAR'),
(2, 'EDITAR'),
(3, 'ELIMINAR');

CREATE TABLE `sistema_log` (
  `id_sistema_log` int(11) NOT NULL AUTO_INCREMENT,
  `fecha_creacion` datetime DEFAULT NULL,
  `tabla` varchar(100) DEFAULT NULL,
  `tabla_id` int(11) DEFAULT NULL,
  `sql_operacion` text DEFAULT NULL,
  `sistema_log_accion_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_sistema_log`),
  KEY `idx_sistema_log_tabla` (`tabla`, `tabla_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- ---------------------------------------------------------------------
-- Catalogos
-- ---------------------------------------------------------------------

CREATE TABLE `tipo_documentos` (
  `id_tipo_documentos` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) DEFAULT NULL,
  `abreviatura` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id_tipo_documentos`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `tipo_documentos` (`id_tipo_documentos`, `nombre`, `abreviatura`) VALUES
(1, 'CEDULA DE CIUDADANIA', 'CC'),
(2, 'TARJETA DE IDENTIDAD', 'TI'),
(3, 'CEDULA DE EXTRANJERIA', 'CE'),
(4, 'PASAPORTE', 'PA'),
(5, 'PERMISO POR PROTECCION TEMPORAL', 'PPT'),
(6, 'NIT', 'NIT');

CREATE TABLE `metodos_pago` (
  `id_metodos_pago` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) DEFAULT NULL,
  `id_estados` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_metodos_pago`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `metodos_pago` (`id_metodos_pago`, `nombre`) VALUES
(1, 'EFECTIVO'),
(2, 'TARJETA DEBITO'),
(3, 'TARJETA CREDITO'),
(4, 'TRANSFERENCIA'),
(5, 'NEQUI'),
(6, 'DAVIPLATA');

CREATE TABLE `estados_citas` (
  `id_estados_citas` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(30) DEFAULT NULL,
  `color` varchar(7) DEFAULT NULL,
  PRIMARY KEY (`id_estados_citas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `estados_citas` (`id_estados_citas`, `nombre`, `color`) VALUES
(1, 'PROGRAMADA', '#3b82f6'),
(2, 'CONFIRMADA', '#8b5cf6'),
(3, 'ATENDIDA', '#16a34a'),
(4, 'CANCELADA', '#9ca3af'),
(5, 'NO ASISTIO', '#dc2626');

CREATE TABLE `categorias_servicios` (
  `id_categorias_servicios` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) DEFAULT NULL,
  `id_estados` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_categorias_servicios`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `categorias_servicios` (`id_categorias_servicios`, `nombre`) VALUES
(1, 'CABELLO'),
(2, 'UÑAS'),
(3, 'FACIAL'),
(4, 'CEJAS Y PESTAÑAS'),
(5, 'MAQUILLAJE'),
(6, 'DEPILACION'),
(7, 'OTROS');

-- ---------------------------------------------------------------------
-- Negocio
-- ---------------------------------------------------------------------

CREATE TABLE `configuracion_empresa` (
  `id_configuracion_empresa` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `nit` varchar(30) DEFAULT NULL,
  `direccion` varchar(150) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `prefijo_factura` varchar(10) NOT NULL DEFAULT 'FV',
  `consecutivo_factura` int(11) NOT NULL DEFAULT 0,
  `mensaje_pie` varchar(500) DEFAULT NULL,
  `fecha_actualizacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_configuracion_empresa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `configuracion_empresa` (`id_configuracion_empresa`, `nombre`, `prefijo_factura`, `consecutivo_factura`, `mensaje_pie`) VALUES
(1, 'LOCAL OSORIO', 'FV', 0, 'GRACIAS POR SU VISITA');

CREATE TABLE `clientes` (
  `id_clientes` int(11) NOT NULL AUTO_INCREMENT,
  `id_tipo_documentos` int(11) DEFAULT NULL,
  `documento` varchar(20) DEFAULT NULL,
  `nombre` varchar(80) NOT NULL,
  `apellido` varchar(80) DEFAULT NULL,
  `telefono` varchar(20) NOT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `direccion` varchar(150) DEFAULT NULL,
  `observaciones` text DEFAULT NULL COMMENT 'Alergias, preferencias, tipo de cabello, etc.',
  `id_estados` int(11) NOT NULL DEFAULT 1,
  `id_usuarios_creacion` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT NULL,
  `fecha_actualizacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_clientes`),
  UNIQUE KEY `uk_clientes_documento` (`documento`),
  KEY `idx_clientes_telefono` (`telefono`),
  KEY `fk_clientes_tipo_documentos` (`id_tipo_documentos`),
  KEY `fk_clientes_estados` (`id_estados`),
  CONSTRAINT `fk_clientes_tipo_documentos` FOREIGN KEY (`id_tipo_documentos`) REFERENCES `tipo_documentos` (`id_tipo_documentos`),
  CONSTRAINT `fk_clientes_estados` FOREIGN KEY (`id_estados`) REFERENCES `estados` (`id_estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

CREATE TABLE `profesionales` (
  `id_profesionales` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `documento` varchar(20) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `especialidad` varchar(100) DEFAULT NULL,
  `color` varchar(7) NOT NULL DEFAULT '#e83e8c' COMMENT 'Color en la agenda',
  `id_estados` int(11) NOT NULL DEFAULT 1,
  `id_usuarios_creacion` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT NULL,
  `fecha_actualizacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_profesionales`),
  KEY `fk_profesionales_estados` (`id_estados`),
  CONSTRAINT `fk_profesionales_estados` FOREIGN KEY (`id_estados`) REFERENCES `estados` (`id_estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

CREATE TABLE `servicios` (
  `id_servicios` int(11) NOT NULL AUTO_INCREMENT,
  `id_categorias_servicios` int(11) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `precio` decimal(12,2) NOT NULL DEFAULT 0.00,
  `duracion_minutos` int(11) NOT NULL DEFAULT 30,
  `id_estados` int(11) NOT NULL DEFAULT 1,
  `id_usuarios_creacion` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT NULL,
  `fecha_actualizacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_servicios`),
  UNIQUE KEY `uk_servicios_nombre` (`nombre`),
  KEY `fk_servicios_categorias` (`id_categorias_servicios`),
  KEY `fk_servicios_estados` (`id_estados`),
  CONSTRAINT `fk_servicios_categorias` FOREIGN KEY (`id_categorias_servicios`) REFERENCES `categorias_servicios` (`id_categorias_servicios`),
  CONSTRAINT `fk_servicios_estados` FOREIGN KEY (`id_estados`) REFERENCES `estados` (`id_estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

CREATE TABLE `citas` (
  `id_citas` int(11) NOT NULL AUTO_INCREMENT,
  `id_clientes` int(11) NOT NULL,
  `id_profesionales` int(11) NOT NULL,
  `fecha_inicio` datetime NOT NULL,
  `fecha_fin` datetime NOT NULL,
  `id_estados_citas` int(11) NOT NULL DEFAULT 1,
  `observaciones` varchar(500) DEFAULT NULL,
  `id_usuarios_creacion` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT NULL,
  `fecha_actualizacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_citas`),
  KEY `idx_citas_profesional_fecha` (`id_profesionales`, `fecha_inicio`, `fecha_fin`),
  KEY `idx_citas_fecha` (`fecha_inicio`),
  KEY `fk_citas_clientes` (`id_clientes`),
  KEY `fk_citas_estados_citas` (`id_estados_citas`),
  CONSTRAINT `fk_citas_clientes` FOREIGN KEY (`id_clientes`) REFERENCES `clientes` (`id_clientes`),
  CONSTRAINT `fk_citas_profesionales` FOREIGN KEY (`id_profesionales`) REFERENCES `profesionales` (`id_profesionales`),
  CONSTRAINT `fk_citas_estados_citas` FOREIGN KEY (`id_estados_citas`) REFERENCES `estados_citas` (`id_estados_citas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

CREATE TABLE `citas_has_servicios` (
  `id_citas` int(11) NOT NULL,
  `id_servicios` int(11) NOT NULL,
  `precio` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Precio del servicio al momento de agendar',
  PRIMARY KEY (`id_citas`, `id_servicios`),
  KEY `fk_chs_servicios` (`id_servicios`),
  CONSTRAINT `fk_chs_citas` FOREIGN KEY (`id_citas`) REFERENCES `citas` (`id_citas`) ON DELETE CASCADE,
  CONSTRAINT `fk_chs_servicios` FOREIGN KEY (`id_servicios`) REFERENCES `servicios` (`id_servicios`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

CREATE TABLE `facturas` (
  `id_facturas` int(11) NOT NULL AUTO_INCREMENT,
  `numero` varchar(20) NOT NULL,
  `consecutivo` int(11) NOT NULL,
  `id_clientes` int(11) NOT NULL,
  `id_citas` int(11) DEFAULT NULL,
  `fecha` datetime NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `id_metodos_pago` int(11) NOT NULL,
  `observaciones` varchar(500) DEFAULT NULL,
  `id_estados` int(11) NOT NULL DEFAULT 1 COMMENT '1 ACTIVO, 3 ANULADA',
  `motivo_anulacion` varchar(500) DEFAULT NULL,
  `id_usuarios_creacion` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT NULL,
  `id_usuarios_anulacion` int(11) DEFAULT NULL,
  `fecha_anulacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_facturas`),
  UNIQUE KEY `uk_facturas_numero` (`numero`),
  KEY `idx_facturas_fecha` (`fecha`),
  KEY `fk_facturas_clientes` (`id_clientes`),
  KEY `fk_facturas_citas` (`id_citas`),
  KEY `fk_facturas_metodos_pago` (`id_metodos_pago`),
  KEY `fk_facturas_estados` (`id_estados`),
  CONSTRAINT `fk_facturas_clientes` FOREIGN KEY (`id_clientes`) REFERENCES `clientes` (`id_clientes`),
  CONSTRAINT `fk_facturas_citas` FOREIGN KEY (`id_citas`) REFERENCES `citas` (`id_citas`),
  CONSTRAINT `fk_facturas_metodos_pago` FOREIGN KEY (`id_metodos_pago`) REFERENCES `metodos_pago` (`id_metodos_pago`),
  CONSTRAINT `fk_facturas_estados` FOREIGN KEY (`id_estados`) REFERENCES `estados` (`id_estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

CREATE TABLE `facturas_detalle` (
  `id_facturas_detalle` int(11) NOT NULL AUTO_INCREMENT,
  `id_facturas` int(11) NOT NULL,
  `id_servicios` int(11) NOT NULL,
  `id_profesionales` int(11) DEFAULT NULL,
  `descripcion` varchar(200) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `valor_unitario` decimal(12,2) NOT NULL DEFAULT 0.00,
  `valor_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_facturas_detalle`),
  KEY `fk_fd_facturas` (`id_facturas`),
  KEY `fk_fd_servicios` (`id_servicios`),
  KEY `fk_fd_profesionales` (`id_profesionales`),
  CONSTRAINT `fk_fd_facturas` FOREIGN KEY (`id_facturas`) REFERENCES `facturas` (`id_facturas`),
  CONSTRAINT `fk_fd_servicios` FOREIGN KEY (`id_servicios`) REFERENCES `servicios` (`id_servicios`),
  CONSTRAINT `fk_fd_profesionales` FOREIGN KEY (`id_profesionales`) REFERENCES `profesionales` (`id_profesionales`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

SET FOREIGN_KEY_CHECKS = 1;
