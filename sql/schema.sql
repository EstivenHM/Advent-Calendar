-- Esquema de base de datos para Calendario de Adviento (PHP + MySQL)
-- Importar primero schema.sql y después seed.sql en phpMyAdmin.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
  `key`   VARCHAR(50) PRIMARY KEY,
  `value` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  role      ENUM('admin','partner') NOT NULL UNIQUE,
  name      VARCHAR(50) NOT NULL,
  pin_hash  VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS days (
  day_number   TINYINT UNSIGNED PRIMARY KEY,
  content_type VARCHAR(30) NOT NULL DEFAULT 'photo',
  title        VARCHAR(120) NULL,
  description  TEXT NULL,
  image_path   VARCHAR(255) NULL,
  video_path   VARCHAR(255) NULL,
  content_data LONGTEXT NULL,
  updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS openings (
  day_number TINYINT UNSIGNED PRIMARY KEY,
  opened_at  DATETIME NOT NULL,
  FOREIGN KEY (day_number) REFERENCES days(day_number) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  ip           VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL,
  INDEX idx_ip_time (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tablas para modo Tienda (aislamiento por instancia de compra)
CREATE TABLE IF NOT EXISTS design_products (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug             VARCHAR(64) NOT NULL UNIQUE,
  name             VARCHAR(120) NOT NULL,
  description      TEXT NULL,
  price_cents      INT UNSIGNED NOT NULL DEFAULT 0,
  currency         CHAR(3) NOT NULL DEFAULT 'USD',
  base_config_json LONGTEXT NULL,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS client_designs (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id        INT UNSIGNED NOT NULL,
  order_id          VARCHAR(100) NOT NULL UNIQUE,
  buyer_email       VARCHAR(190) NOT NULL,
  edit_token_hash   CHAR(64) NOT NULL UNIQUE,
  public_share_slug VARCHAR(40) NOT NULL UNIQUE,
  custom_data_json  LONGTEXT NOT NULL,
  is_published      TINYINT(1) NOT NULL DEFAULT 0,
  expires_at        DATETIME NULL,
  created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_buyer_email (buyer_email),
  INDEX idx_expires_at (expires_at),
  CONSTRAINT fk_client_designs_product
    FOREIGN KEY (product_id) REFERENCES design_products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS client_design_openings (
  design_id  INT UNSIGNED NOT NULL,
  day_number TINYINT UNSIGNED NOT NULL,
  opened_at  DATETIME NOT NULL,
  PRIMARY KEY (design_id, day_number),
  CONSTRAINT fk_cdo_design
    FOREIGN KEY (design_id) REFERENCES client_designs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS design_recovery_requests (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  ip           VARCHAR(45) NOT NULL,
  buyer_email  VARCHAR(190) NOT NULL,
  requested_at DATETIME NOT NULL,
  INDEX idx_rec_ip_time (ip, requested_at),
  INDEX idx_rec_email_time (buyer_email, requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
