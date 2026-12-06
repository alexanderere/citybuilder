-- =====================================================
-- CITYbuilder - schema.sql
-- Crea la base de datos y las 4 tablas.
-- Importar en phpMyAdmin: pestaña "Importar" -> elegir este archivo.
-- AVISO: borra las tablas si ya existen (se pierden los datos).
-- =====================================================

CREATE DATABASE IF NOT EXISTS citybuilder
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE citybuilder;

-- Se borran en orden inverso (primero las que tienen llaves foráneas)
DROP TABLE IF EXISTS transacciones;
DROP TABLE IF EXISTS edificios;
DROP TABLE IF EXISTS tipos_edificio;
DROP TABLE IF EXISTS ciudades;

-- -----------------------------------------------------
-- Tabla ciudades: una fila por partida
-- -----------------------------------------------------
CREATE TABLE ciudades (
  id_ciudad  INT AUTO_INCREMENT PRIMARY KEY,
  nombre     VARCHAR(40) NOT NULL,
  dinero     DECIMAL(12,2) NOT NULL DEFAULT 5000.00,
  creada_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  meta_alcanzada_en DATETIME NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabla tipos_edificio: catálogo de lo que se puede construir
-- -----------------------------------------------------
CREATE TABLE tipos_edificio (
  id_tipo          INT AUTO_INCREMENT PRIMARY KEY,
  nombre           VARCHAR(40) NOT NULL,
  categoria        ENUM('negocio','relleno') NOT NULL,
  costo            DECIMAL(10,2) NOT NULL,
  ingreso_por_min  DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  imagen           VARCHAR(80) NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabla edificios: lo que cada ciudad ha construido
-- UNIQUE evita dos edificios en la misma casilla (regla 2)
-- -----------------------------------------------------
CREATE TABLE edificios (
  id_edificio   INT AUTO_INCREMENT PRIMARY KEY,
  id_ciudad     INT NOT NULL,
  id_tipo       INT NOT NULL,
  nombre        VARCHAR(40) NOT NULL,
  pos_x         TINYINT UNSIGNED NOT NULL,
  pos_y         TINYINT UNSIGNED NOT NULL,
  ultimo_cobro  DATETIME NOT NULL,
  CONSTRAINT fk_edificio_ciudad FOREIGN KEY (id_ciudad)
    REFERENCES ciudades(id_ciudad) ON DELETE CASCADE,
  CONSTRAINT fk_edificio_tipo FOREIGN KEY (id_tipo)
    REFERENCES tipos_edificio(id_tipo) ON DELETE RESTRICT,
  CONSTRAINT uq_casilla UNIQUE (id_ciudad, pos_x, pos_y),
  CONSTRAINT ck_rango CHECK (pos_x BETWEEN 0 AND 9 AND pos_y BETWEEN 0 AND 9)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabla transacciones: historial de compras, ingresos y ventas
-- id_edificio queda en NULL si el edificio se vende (se conserva el historial)
-- -----------------------------------------------------
CREATE TABLE transacciones (
  id_transaccion  INT AUTO_INCREMENT PRIMARY KEY,
  id_ciudad       INT NOT NULL,
  id_edificio     INT NULL,
  tipo            ENUM('compra','ingreso','venta') NOT NULL,
  monto           DECIMAL(12,2) NOT NULL,
  fecha           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_trans_ciudad FOREIGN KEY (id_ciudad)
    REFERENCES ciudades(id_ciudad) ON DELETE CASCADE,
  CONSTRAINT fk_trans_edificio FOREIGN KEY (id_edificio)
    REFERENCES edificios(id_edificio) ON DELETE SET NULL
) ENGINE=InnoDB;
