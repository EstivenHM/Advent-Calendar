<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/**
 * Devuelve la configuración de la aplicación.
 */
function app_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $path = __DIR__ . '/config.php';
    if (!is_file($path)) {
        http_response_code(500);
        exit('Falta includes/config.php. Copia includes/config.sample.php y configura tu base de datos.');
    }

    $config = require $path;

    if (($config['app_env'] ?? 'production') === 'production') {
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        error_reporting(E_ALL);
    } else {
        ini_set('display_errors', '1');
        error_reporting(E_ALL);
    }

    return $config;
}

/**
 * Conexión PDO singleton con utf8mb4 y prepared statements nativos.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = app_config();
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $cfg['db_host'],
        $cfg['db_name'],
        $cfg['db_charset'] ?? 'utf8mb4'
    );

    $pdo = new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

/**
 * Obtiene todos los settings como arreglo asociativo [key => value].
 */
function get_settings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }

    $stmt = db()->query('SELECT `key`, `value` FROM settings');
    $rows = $stmt->fetchAll();
    $cache = [];
    foreach ($rows as $row) {
        $cache[$row['key']] = $row['value'];
    }
    return $cache;
}

function get_setting(string $key, string $default = ''): string
{
    $settings = get_settings();
    return $settings[$key] ?? $default;
}

function set_setting(string $key, string $value): void
{
    $stmt = db()->prepare(
        'INSERT INTO settings (`key`, `value`) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
    );
    $stmt->execute([':k' => $key, ':v' => $value]);
    get_settings(true);
}
