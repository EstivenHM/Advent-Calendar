<?php
declare(strict_types=1);

/**
 * Escapa texto para salida segura en HTML (previene XSS).
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Envía una respuesta JSON con el contrato estándar { ok, data, error } y termina.
 */
function json_response(bool $ok, mixed $data = null, ?string $error = null, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    $payload = ['ok' => $ok];
    if ($ok) {
        $payload['data'] = $data;
    } else {
        $payload['error'] = $error ?? 'Error inesperado';
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Lee el cuerpo JSON de una petición POST.
 */
function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Devuelve la ruta base del proyecto (sin barra final), ej. '' o '/Advent-Calendar'.
 */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    if (function_exists('app_config')) {
        $configured = app_config()['base_path'] ?? '';
        if ($configured !== '') {
            $base = rtrim($configured, '/');
            return $base;
        }
    }

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    // Si estamos dentro de /admin o /api, subimos un nivel
    if (preg_match('#/(admin|api)$#', $dir)) {
        $dir = rtrim(str_replace('\\', '/', dirname($dir)), '/');
    }
    $base = ($dir === '' || $dir === '/' || $dir === '.') ? '' : $dir;
    return $base;
}

/**
 * Construye una URL relativa a la raíz del proyecto.
 */
function base_url(string $path = ''): string
{
    $prefix = base_path();
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return $prefix === '' ? '/' : $prefix . '/';
    }
    return ($prefix === '' ? '' : $prefix) . '/' . $clean;
}

/**
 * Redirige a una ruta del proyecto.
 */
function redirect_to(string $path): never
{
    header('Location: ' . base_url($path));
    exit;
}

/**
 * Detecta si la petición llegó sobre HTTPS (incluye proxies de InfinityFree/Hostinger).
 */
function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
        return true;
    }
    if ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    return false;
}
