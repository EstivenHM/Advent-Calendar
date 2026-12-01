<?php
declare(strict_types=1);

/**
 * Copia este archivo a includes/config.php y completa tus credenciales.
 * En InfinityFree, DB_HOST suele ser algo como sqlXXX.infinityfree.com (NO localhost).
 * En Hostinger o XAMPP, DB_HOST suele ser localhost.
 */

return [
    'db_host' => 'localhost',
    'db_name' => 'advent_calendar',
    'db_user' => 'root',
    'db_pass' => '',
    'db_charset' => 'utf8mb4',

    // 'development' en XAMPP, 'production' en InfinityFree / Hostinger
    'app_env' => 'development',

    // Déjalo vacío para detección automática, o fija por ej. '/Advent-Calendar' o '' en la raíz
    'base_path' => '',
];
