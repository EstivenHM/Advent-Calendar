-- Migración v2: soporte para múltiples tipos de regalo (vales, canciones,
-- 5 cosas, adivinanzas, sorpresas, minivideos y carta).
-- Ejecuta este archivo en phpMyAdmin si ya tenías la base de datos creada.

SET NAMES utf8mb4;

ALTER TABLE days
  ADD COLUMN content_type VARCHAR(30) NOT NULL DEFAULT 'photo' AFTER day_number,
  ADD COLUMN video_path   VARCHAR(255) NULL AFTER image_path,
  ADD COLUMN content_data LONGTEXT NULL AFTER video_path;
