-- ==========================================================
-- BASE DE DATOS: SUPERMAPS
-- Proyecto Fin de Ciclo DAW - Cámara FP
-- Autores: Rubén Medina, Paula Sotomayor y Laura Salvador
-- ==========================================================

CREATE DATABASE IF NOT EXISTS supermaps_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE supermaps_db;

-- 1. Establecimientos (Multi-tenant)
CREATE TABLE IF NOT EXISTS supermercados (
    id_supermercado INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    codigo_qr VARCHAR(64) NOT NULL UNIQUE,
    email_contacto VARCHAR(150) NULL,
    telefono VARCHAR(30) NULL,
    ancho_plano INT UNSIGNED NOT NULL DEFAULT 1000,
    alto_plano INT UNSIGNED NOT NULL DEFAULT 700,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Personal del supermercado (Encargado / Reponedor)
CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_supermercado INT UNSIGNED NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('encargado', 'reponedor') NOT NULL DEFAULT 'reponedor',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_baja DATETIME NULL,
    ultimo_acceso DATETIME NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuarios_supermercado
        FOREIGN KEY (id_supermercado) REFERENCES supermercados(id_supermercado)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Planos del supermercado
CREATE TABLE IF NOT EXISTS planos (
    id_plano INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_supermercado INT UNSIGNED NOT NULL,
    nombre VARCHAR(100) NOT NULL DEFAULT 'Plano principal',
    estado ENUM('borrador', 'publicado') NOT NULL DEFAULT 'borrador',
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_planos_supermercado
        FOREIGN KEY (id_supermercado) REFERENCES supermercados(id_supermercado)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Elementos 2D del plano (estanterías, cajas, entradas y baños)
CREATE TABLE IF NOT EXISTS elementos_plano (
    id_elemento INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_plano INT UNSIGNED NOT NULL,
    tipo ENUM('estanteria', 'stand', 'caja', 'entrada', 'bano') NOT NULL,
    etiqueta VARCHAR(80) NOT NULL,
    pos_x DECIMAL(8,2) NOT NULL DEFAULT 0,
    pos_y DECIMAL(8,2) NOT NULL DEFAULT 0,
    ancho DECIMAL(8,2) NOT NULL DEFAULT 120,
    alto DECIMAL(8,2) NOT NULL DEFAULT 60,
    rotacion DECIMAL(5,2) NOT NULL DEFAULT 0,
    color VARCHAR(20) NULL,
    metadata JSON NULL,
    CONSTRAINT fk_elementos_plano
        FOREIGN KEY (id_plano) REFERENCES planos(id_plano)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Catálogo y ubicación de productos
CREATE TABLE IF NOT EXISTS productos (
    id_producto INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_supermercado INT UNSIGNED NOT NULL,
    id_elemento INT UNSIGNED NULL,
    nombre VARCHAR(150) NOT NULL,
    categoria VARCHAR(80) NULL,
    descripcion_ubicacion VARCHAR(255) NULL,
    coord_x DECIMAL(8,2) NULL,
    coord_y DECIMAL(8,2) NULL,
    disponible TINYINT(1) NOT NULL DEFAULT 1,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_productos_busqueda (id_supermercado, nombre),
    CONSTRAINT fk_productos_supermercado
        FOREIGN KEY (id_supermercado) REFERENCES supermercados(id_supermercado)
        ON DELETE CASCADE,
    CONSTRAINT fk_productos_elemento
        FOREIGN KEY (id_elemento) REFERENCES elementos_plano(id_elemento)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================================================
-- DATOS DE PRUEBA INICIALES
-- ==========================================================

INSERT INTO supermercados (nombre, codigo_qr, email_contacto, telefono)
VALUES ('SuperMercado Centro', 'qr-super-centro-01', 'encargado@supercentro.es', '964000111');

-- Contraseña de ejemplo para ambos usuarios: "1234"
INSERT INTO usuarios (id_supermercado, nombre, email, password_hash, rol)
VALUES
(1, 'Carlos Encargado', 'encargado@supercentro.es', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'encargado'),
(1, 'Lucia Reponedora', 'reponedor@supercentro.es', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'reponedor');

INSERT INTO planos (id_supermercado, nombre, estado)
VALUES (1, 'Planta Baja', 'publicado');

INSERT INTO elementos_plano (id_plano, tipo, etiqueta, pos_x, pos_y, ancho, alto, rotacion)
VALUES
(1, 'entrada', 'Entrada Principal', 40, 600, 120, 50, 0),
(1, 'caja', 'Caja 1', 760, 580, 90, 60, 0),
(1, 'bano', 'Baño', 920, 620, 44, 44, 0),
(1, 'estanteria', 'Estantería Bebidas', 220, 140, 260, 56, 0),
(1, 'estanteria', 'Estantería Frescos', 220, 260, 260, 56, 0);

UPDATE elementos_plano
SET metadata = JSON_OBJECT(
    'version', 1,
    'modo_uso', 'estanteria',
    'nevera_lado', 'ninguno',
    'division', 'horizontal',
    'secciones', JSON_ARRAY(
        JSON_OBJECT('id', 'tramo-1', 'etiqueta', 'General', 'categoria', 'General', 'color', '#64748b')
    )
)
WHERE id_plano = 1 AND tipo = 'estanteria';

UPDATE elementos_plano
SET metadata = JSON_OBJECT(
    'version', 1,
    'modo_uso', 'estanteria',
    'nevera_lado', 'lado_b',
    'division', 'horizontal',
    'secciones', JSON_ARRAY(
        JSON_OBJECT('id', 'tramo-bebidas', 'etiqueta', 'Bebidas', 'categoria', 'Bebidas', 'color', '#7c3aed')
    )
)
WHERE id_plano = 1 AND id_elemento = 4;

UPDATE elementos_plano
SET metadata = JSON_OBJECT(
    'version', 1,
    'modo_uso', 'estanteria',
    'nevera_lado', 'ambos',
    'division', 'horizontal',
    'secciones', JSON_ARRAY(
        JSON_OBJECT('id', 'tramo-lacteos', 'etiqueta', 'Lácteos', 'categoria', 'Lacteos', 'color', '#3b82f6')
    )
)
WHERE id_plano = 1 AND id_elemento = 5;

INSERT INTO productos (id_supermercado, id_elemento, nombre, categoria, descripcion_ubicacion, coord_x, coord_y)
VALUES
(1, 4, 'Agua Mineral 1.5L', 'Bebidas', 'Estantería 1 (Bebidas), zona central', 330, 170),
(1, 5, 'Leche Entera 1L', 'Lácteos', 'Estantería 2 (Lácteos), zona central', 330, 292);
