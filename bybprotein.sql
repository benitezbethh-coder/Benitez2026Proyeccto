-- ============================================================
-- BYBProtein — Estructura de Base de Datos
-- Base de datos: icei_41781113_protein
-- Host: sql101.iceiy.com
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;

-- ─────────────────────────────────────────
-- TABLA: categorias
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `categorias` (
  `id`         INT(11) NOT NULL AUTO_INCREMENT,
  `nombre`     VARCHAR(100) NOT NULL,
  `slug`       VARCHAR(100) NOT NULL,
  `icono`      VARCHAR(10) DEFAULT '💪',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `categorias` (`id`, `nombre`, `slug`, `icono`) VALUES
(1, 'Proteínas',      'proteinas',   '🥛'),
(2, 'Creatinas',      'creatinas',   '⚡'),
(3, 'Pre-Entreno',    'pre-entreno', '🔥'),
(4, 'Vitaminas',      'vitaminas',   '💊'),
(5, 'Accesorios Gym', 'accesorios',  '🏋️'),
(6, 'Ropa Deportiva', 'ropa',        '👕');

-- ─────────────────────────────────────────
-- TABLA: productos
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `productos` (
  `id`            INT(11) NOT NULL AUTO_INCREMENT,
  `categoria_id`  INT(11) DEFAULT NULL,
  `nombre`        VARCHAR(200) NOT NULL,
  `slug`          VARCHAR(200) NOT NULL,
  `descripcion`   TEXT,
  `precio`        DECIMAL(10,2) NOT NULL,
  `precio_oferta` DECIMAL(10,2) DEFAULT NULL,
  `stock`         INT(11) DEFAULT 0,
  `imagen`        VARCHAR(255) DEFAULT NULL,
  `destacado`     TINYINT(1) DEFAULT 0,
  `activo`        TINYINT(1) DEFAULT 1,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `fk_categoria` (`categoria_id`),
  CONSTRAINT `fk_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `productos` (`id`, `categoria_id`, `nombre`, `slug`, `descripcion`, `precio`, `precio_oferta`, `stock`, `imagen`, `destacado`, `activo`) VALUES
(1,  1, 'Whey Protein 1kg Chocolate', 'whey-chocolate',   'Proteína de suero de leche sabor chocolate. 24g de proteína por porción. Ideal para recuperación muscular post-entrenamiento.',          8500.00, 7200.00, 50, NULL, 1, 1),
(2,  1, 'Whey Protein 1kg Vainilla',  'whey-vainilla',    'Proteína de suero de leche sabor vainilla. 24g de proteína por porción. Textura suave y sabor premium.',                               8500.00, NULL,    30, NULL, 0, 1),
(3,  1, 'Proteína Vegana 1kg',        'proteina-vegana',  'Base de guisante y arroz integral. Apta para veganos y vegetarianos. 22g de proteína por porción sin lactosa.',                        9800.00, 8500.00, 20, NULL, 1, 1),
(4,  2, 'Creatina Monohidrato 300g',  'creatina-mono',    'Creatina pura micronizada de grado farmacéutico. Aumenta la fuerza, potencia y rendimiento en entrenamientos de alta intensidad.',    4200.00, NULL,    60, NULL, 1, 1),
(5,  2, 'Creatina HCL 90 caps',       'creatina-hcl',     'Clorhidrato de creatina con mayor absorción. Sin retención de líquidos. Ideal para definición muscular.',                             5500.00, 4800.00, 25, NULL, 0, 1),
(6,  3, 'Pre-Entreno RAGE 300g',      'pre-entreno-rage', 'Máxima energía, foco mental y bomba muscular. Contiene cafeína, beta-alanina y L-citrulina. 30 servicios.',                           6800.00, 6000.00, 40, NULL, 1, 1),
(7,  4, 'Multivitamínico 60 tabs',    'multivitaminico',  'Complejo vitamínico y mineral completo para deportistas. Con vitaminas A, C, D, E, complejo B y minerales esenciales.',               3200.00, NULL,    80, NULL, 0, 1),
(8,  4, 'Omega 3 120 caps',           'omega3',           'Ácidos grasos esenciales EPA y DHA. Efecto antiinflamatorio natural, mejora la recuperación y la salud cardiovascular.',              3800.00, 3200.00, 45, NULL, 1, 1),
(9,  5, 'Shaker 700ml',               'shaker',           'Vaso mezclador premium con malla metálica antimezclas. Material libre de BPA. Tapa a rosca segura.',                                  1500.00, NULL,   100, NULL, 0, 1),
(10, 5, 'Guantes de Gym',             'guantes-gym',      'Cuero sintético reforzado con acolchado en palma. Protegen la piel y mejoran el agarre. Tallas S/M/L/XL.',                           2800.00, 2400.00, 35, NULL, 1, 1),
(11, 5, 'Cinturón Lumbar',            'cinturon-lumbar',  'Soporte lumbar de nylon para levantamiento pesado. Ancho 10cm. Ajuste con hebilla doble. Tallas S a XXL.',                           4500.00, NULL,    20, NULL, 0, 1),
(12, 6, 'Remera Dry-Fit',             'remera-dryfit',    'Tejido técnico transpirable de secado rápido. Costuras planas anti-rozaduras. Colores: negro, gris, rojo. Tallas XS a XXL.',         3500.00, 2900.00, 55, NULL, 1, 1);

-- ─────────────────────────────────────────
-- TABLA: carrito
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `carrito` (
  `id`          INT(11) NOT NULL AUTO_INCREMENT,
  `session_id`  VARCHAR(100) NOT NULL,
  `producto_id` INT(11) NOT NULL,
  `cantidad`    INT(11) NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_carrito_producto` (`producto_id`),
  CONSTRAINT `fk_carrito_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────
-- TABLA: pedidos
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `pedidos` (
  `id`             INT(11) NOT NULL AUTO_INCREMENT,
  `numero_pedido`  VARCHAR(20) NOT NULL,
  `nombre`         VARCHAR(100) NOT NULL,
  `email`          VARCHAR(150) NOT NULL,
  `telefono`       VARCHAR(30) DEFAULT NULL,
  `direccion`      TEXT NOT NULL,
  `ciudad`         VARCHAR(100) DEFAULT NULL,
  `provincia`      VARCHAR(100) DEFAULT NULL,
  `total`          DECIMAL(10,2) NOT NULL,
  `estado`         ENUM('pendiente','confirmado','enviado','entregado','cancelado') DEFAULT 'pendiente',
  `notas`          TEXT,
  `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_pedido` (`numero_pedido`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─────────────────────────────────────────
-- TABLA: pedido_items
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `pedido_items` (
  `id`               INT(11) NOT NULL AUTO_INCREMENT,
  `pedido_id`        INT(11) NOT NULL,
  `producto_id`      INT(11) NOT NULL,
  `nombre_producto`  VARCHAR(200) DEFAULT NULL,
  `cantidad`         INT(11) NOT NULL,
  `precio_unitario`  DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_item_pedido`   (`pedido_id`),
  KEY `fk_item_producto` (`producto_id`),
  CONSTRAINT `fk_item_pedido`   FOREIGN KEY (`pedido_id`)   REFERENCES `pedidos`   (`id`),
  CONSTRAINT `fk_item_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET foreign_key_checks = 1;

-- ============================================================
-- FIN DEL SCRIPT
-- Importar en phpMyAdmin:
--   1. Ingresá a phpMyAdmin en tu hosting aeonfree
--   2. Seleccioná la BD: icei_41781113_protein
--   3. Pestaña "Importar" → seleccioná este archivo → Ejecutar
-- ============================================================
