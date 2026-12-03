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
