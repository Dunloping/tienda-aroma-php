-- =============================================================
--  Aroma & Código — Tienda online de café de especialidad
--  Base de datos MySQL / MariaDB (XAMPP)
--  7 tablas relacionadas:
--    categorias ─┐
--    marcas ─────┴─< productos >─┐
--    clientes ─< direcciones     │
--    clientes ─< pedidos >─ direcciones
--    pedidos ─< detalle_pedido >─ productos
-- =============================================================

CREATE DATABASE IF NOT EXISTS tienda_aroma
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE tienda_aroma;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detalle_pedido;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS direcciones;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS marcas;
DROP TABLE IF EXISTS categorias;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Categorías del catálogo
CREATE TABLE categorias (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(80)  NOT NULL,
  slug        VARCHAR(90)  NOT NULL,
  descripcion VARCHAR(255) NOT NULL DEFAULT '',
  CONSTRAINT uq_categorias_nombre UNIQUE (nombre),
  CONSTRAINT uq_categorias_slug   UNIQUE (slug)
) ENGINE=InnoDB;

-- 2. Marcas / tostadores
CREATE TABLE marcas (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(80)  NOT NULL,
  pais        VARCHAR(60)  NOT NULL,
  descripcion VARCHAR(255) NOT NULL DEFAULT '',
  CONSTRAINT uq_marcas_nombre UNIQUE (nombre)
) ENGINE=InnoDB;

-- 3. Productos (pertenece a una categoría y a una marca)
CREATE TABLE productos (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  categoria_id INT UNSIGNED  NOT NULL,
  marca_id     INT UNSIGNED  NOT NULL,
  nombre       VARCHAR(120)  NOT NULL,
  slug         VARCHAR(140)  NOT NULL,
  descripcion  TEXT          NOT NULL,
  precio       DECIMAL(10,2) NOT NULL,
  stock        INT UNSIGNED  NOT NULL DEFAULT 0,
  presentacion VARCHAR(60)   NOT NULL DEFAULT '',
  tueste       ENUM('claro','medio','oscuro') NULL,
  imagen       VARCHAR(150)  NOT NULL DEFAULT 'bolsa-medio.jpg',
  destacado    TINYINT(1)    NOT NULL DEFAULT 0,
  activo       TINYINT(1)    NOT NULL DEFAULT 1,
  creado_en    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_productos_slug UNIQUE (slug),
  CONSTRAINT ck_productos_precio CHECK (precio >= 0),
  CONSTRAINT fk_productos_categoria FOREIGN KEY (categoria_id)
    REFERENCES categorias (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_productos_marca FOREIGN KEY (marca_id)
    REFERENCES marcas (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX ix_productos_activo (activo, destacado)
) ENGINE=InnoDB;

-- 4. Clientes (también guarda el rol de administrador)
CREATE TABLE clientes (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(60)  NOT NULL,
  apellido      VARCHAR(60)  NOT NULL,
  email         VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  telefono      VARCHAR(30)  NOT NULL DEFAULT '',
  rol           ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',
  creado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_clientes_email UNIQUE (email)
) ENGINE=InnoDB;

-- 5. Direcciones de envío (un cliente tiene muchas)
CREATE TABLE direcciones (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cliente_id    INT UNSIGNED NOT NULL,
  alias         VARCHAR(40)  NOT NULL DEFAULT 'Casa',
  direccion     VARCHAR(200) NOT NULL,
  ciudad        VARCHAR(80)  NOT NULL,
  estado        VARCHAR(80)  NOT NULL,
  codigo_postal VARCHAR(10)  NOT NULL DEFAULT '',
  creado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_direcciones_cliente FOREIGN KEY (cliente_id)
    REFERENCES clientes (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Pedidos (de un cliente, enviados a una de sus direcciones)
CREATE TABLE pedidos (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cliente_id   INT UNSIGNED  NOT NULL,
  direccion_id INT UNSIGNED  NOT NULL,
  metodo_pago  ENUM('pago_movil','transferencia','efectivo','tarjeta') NOT NULL,
  subtotal     DECIMAL(10,2) NOT NULL,
  envio        DECIMAL(10,2) NOT NULL DEFAULT 0,
  total        DECIMAL(10,2) NOT NULL,
  estado       ENUM('pendiente','pagado','enviado','entregado','cancelado') NOT NULL DEFAULT 'pendiente',
  notas        VARCHAR(255)  NOT NULL DEFAULT '',
  creado_en    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pedidos_cliente FOREIGN KEY (cliente_id)
    REFERENCES clientes (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pedidos_direccion FOREIGN KEY (direccion_id)
    REFERENCES direcciones (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX ix_pedidos_estado (estado, creado_en)
) ENGINE=InnoDB;

-- 7. Detalle de cada pedido (relación N:M entre pedidos y productos)
CREATE TABLE detalle_pedido (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido_id       INT UNSIGNED  NOT NULL,
  producto_id     INT UNSIGNED  NOT NULL,
  cantidad        INT UNSIGNED  NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  subtotal        DECIMAL(10,2) NOT NULL,
  CONSTRAINT uq_detalle_pedido_producto UNIQUE (pedido_id, producto_id),
  CONSTRAINT ck_detalle_cantidad CHECK (cantidad > 0),
  CONSTRAINT fk_detalle_pedido FOREIGN KEY (pedido_id)
    REFERENCES pedidos (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detalle_producto FOREIGN KEY (producto_id)
    REFERENCES productos (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================================
--  Datos de ejemplo
-- =============================================================

INSERT INTO categorias (id, nombre, slug, descripcion) VALUES
  (1, 'Café en grano',          'cafe-en-grano', 'Granos enteros recién tostados para moler en casa.'),
  (2, 'Café molido',            'cafe-molido',   'Molienda lista para tu método favorito.'),
  (3, 'Cápsulas',               'capsulas',      'Cápsulas compatibles y compostables.'),
  (4, 'Métodos de preparación', 'metodos',       'Prensas, goteros y cafeteras manuales.'),
  (5, 'Molinos',                'molinos',       'Molinos manuales y eléctricos de muelas.'),
  (6, 'Tazas y accesorios',     'accesorios',    'Tazas, balanzas, filtros y más.');

INSERT INTO marcas (id, nombre, pais, descripcion) VALUES
  (1, 'Aroma & Código',      'Venezuela', 'Nuestro tostado de la casa, en pequeños lotes.'),
  (2, 'Tostaduría Andina',   'Venezuela', 'Cafés de altura de Mérida y Táchira.'),
  (3, 'Hacienda El Ávila',   'Venezuela', 'Fincas familiares de la Cordillera de la Costa.'),
  (4, 'Origen Etíope Co.',   'Etiopía',   'Microlotes lavados y naturales de Yirgacheffe.'),
  (5, 'BrewLab',             'Alemania',  'Equipos de preparación de precisión.');

INSERT INTO productos
  (id, categoria_id, marca_id, nombre, slug, descripcion, precio, stock, presentacion, tueste, imagen, destacado) VALUES
  (1,  1, 1, 'Blend de la Casa',           'blend-de-la-casa',        'Mezcla balanceada con notas a chocolate, panela y nuez. Ideal para espresso y cafetera moka.', 12.50, 40, '500 g', 'medio',  'bolsa-medio.jpg',  1),
  (2,  1, 2, 'Mérida Altura 1.800 m',      'merida-altura-1800',      'Lavado de altura con acidez brillante, notas a mandarina y caramelo.',                         15.90, 25, '340 g', 'claro',  'bolsa-claro.jpg',  1),
  (3,  1, 4, 'Yirgacheffe Natural',        'yirgacheffe-natural',     'Proceso natural con aromas florales, arándanos y té negro.',                                   19.75, 12, '250 g', 'claro',  'bolsa-claro.jpg',  1),
  (4,  1, 3, 'Ávila Tostado Oscuro',       'avila-tostado-oscuro',    'Cuerpo intenso y amargor suave con notas a cacao y especias.',                                 11.90, 30, '500 g', 'oscuro', 'bolsa-oscuro.jpg', 0),
  (5,  2, 1, 'Molido para Greca',          'molido-para-greca',       'Molienda fina pensada para cafetera italiana. Aroma de café de abuela.',                        9.50, 50, '250 g', 'oscuro', 'bolsa-oscuro.jpg', 1),
  (6,  2, 2, 'Molido Filtro Andino',       'molido-filtro-andino',    'Molienda media para goteo y V60; taza limpia y dulce.',                                         10.75, 35, '250 g', 'medio',  'bolsa-medio.jpg',  0),
  (7,  2, 3, 'Molido Prensa Francesa',     'molido-prensa-francesa',  'Molienda gruesa para prensa y cold brew, con cuerpo sedoso.',                                   10.25, 20, '250 g', 'medio',  'bolsa-medio.jpg',  0),
  (8,  3, 1, 'Cápsulas Intenso x10',       'capsulas-intenso-x10',    'Diez cápsulas compostables compatibles con Nespresso®. Intensidad 10.',                          6.90, 60, '10 und', 'oscuro', 'capsulas.jpg',     0),
  (9,  3, 2, 'Cápsulas Lungo Andino x10',  'capsulas-lungo-andino',   'Diez cápsulas de tueste medio para un lungo suave y aromático.',                                 6.90, 45, '10 und', 'medio',  'capsulas.jpg',     0),
  (10, 4, 5, 'Gotero V60 Cerámica',        'gotero-v60-ceramica',     'Gotero cónico de cerámica para 1–4 tazas. Retiene mejor la temperatura.',                       24.00, 15, '1 und',  NULL,     'gotero.jpg',       1),
  (11, 4, 5, 'Prensa Francesa 600 ml',     'prensa-francesa-600',     'Vidrio borosilicato y filtro de acero inoxidable de doble malla.',                              29.50, 10, '600 ml', NULL,     'prensa.jpg',       0),
  (12, 4, 5, 'Cafetera Moka 6 tazas',      'cafetera-moka-6',         'Aluminio de grado alimenticio con válvula de seguridad.',                                       27.00,  8, '6 tazas', NULL,    'moka.jpg',         0),
  (13, 5, 5, 'Molino Manual Muelas Acero', 'molino-manual-muelas',    'Muelas cónicas de acero con 18 niveles de molienda.',                                           45.00,  6, '1 und',  NULL,     'molino.jpg',       1),
  (14, 6, 1, 'Taza Aroma & Código',        'taza-aroma-codigo',       'Taza de cerámica de 350 ml con el logo de la casa.',                                             8.50, 40, '350 ml', NULL,     'taza.jpg',         0),
  (15, 6, 5, 'Balanza con Temporizador',   'balanza-temporizador',    'Precisión de 0,1 g y cronómetro para preparar como barista.',                                   32.00,  9, '1 und',  NULL,     'balanza.jpg',      0),
  (16, 6, 5, 'Filtros de Papel x100',      'filtros-papel-x100',      'Filtros blanqueados sin cloro para goteros cónicos tamaño 02.',                                  5.25, 80, '100 und', NULL,    'filtros.jpg',      0);

-- Contraseñas de demostración (bcrypt):
--   admin@aromaycodigo.com  /  Admin123!
--   cliente@demo.com        /  Cliente123!
INSERT INTO clientes (id, nombre, apellido, email, password_hash, telefono, rol) VALUES
  (1, 'Admin',  'Tienda', 'admin@aromaycodigo.com', '$2y$10$jGhv0EWWTg5aajcdaymNw.NPkf6oGrD65SUlFo3skDFWVkWEWnOnS', '0414-0000000', 'admin'),
  (2, 'María',  'Pérez',  'cliente@demo.com',       '$2y$10$WRIR0PQOd06SXyWcZ2o6ce9mGvd4y1qW5OEzeHD1zD3GGiz6bdOKW', '0412-1234567', 'cliente');

INSERT INTO direcciones (id, cliente_id, alias, direccion, ciudad, estado, codigo_postal) VALUES
  (1, 2, 'Casa',    'Av. Las Américas, Res. El Parque, Apto 4B', 'Mérida',  'Mérida',           '5101'),
  (2, 2, 'Oficina', 'Calle 72, Edif. Torre Norte, Piso 3',       'Maracaibo', 'Zulia',          '4002');

INSERT INTO pedidos (id, cliente_id, direccion_id, metodo_pago, subtotal, envio, total, estado, creado_en) VALUES
  (1, 2, 1, 'pago_movil', 40.40, 0.00, 40.40, 'entregado', '2026-10-14 10:22:00'),
  (2, 2, 2, 'transferencia', 24.00, 4.00, 28.00, 'enviado', '2026-11-20 16:05:00');

INSERT INTO detalle_pedido (pedido_id, producto_id, cantidad, precio_unitario, subtotal) VALUES
  (1, 1, 2, 12.50, 25.00),
  (1, 14, 1, 8.50, 8.50),
  (1, 8, 1, 6.90, 6.90),
  (2, 10, 1, 24.00, 24.00);
