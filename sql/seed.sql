-- Datos iniciales (NO incluye PINs: se configuran en setup.php)
SET NAMES utf8mb4;

INSERT INTO settings (`key`, `value`) VALUES
  ('timezone', 'America/Mexico_City'),
  ('start_date', '2026-12-01'),
  ('total_days', '24'),
  ('allow_catch_up', '1')
ON DUPLICATE KEY UPDATE `value` = `value`;

INSERT IGNORE INTO days (day_number, title, description, image_path) VALUES
  (1, NULL, NULL, NULL),
  (2, NULL, NULL, NULL),
  (3, NULL, NULL, NULL),
  (4, NULL, NULL, NULL),
  (5, NULL, NULL, NULL),
  (6, NULL, NULL, NULL),
  (7, NULL, NULL, NULL),
  (8, NULL, NULL, NULL),
  (9, NULL, NULL, NULL),
  (10, NULL, NULL, NULL),
  (11, NULL, NULL, NULL),
  (12, NULL, NULL, NULL),
  (13, NULL, NULL, NULL),
  (14, NULL, NULL, NULL),
  (15, NULL, NULL, NULL),
  (16, NULL, NULL, NULL),
  (17, NULL, NULL, NULL),
  (18, NULL, NULL, NULL),
  (19, NULL, NULL, NULL),
  (20, NULL, NULL, NULL),
  (21, NULL, NULL, NULL),
  (22, NULL, NULL, NULL),
  (23, NULL, NULL, NULL),
  (24, NULL, NULL, NULL);
