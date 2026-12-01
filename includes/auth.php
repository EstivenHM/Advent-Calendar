<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

const PARTNER_SESSION_TTL = 30 * 24 * 3600; // 30 días
const ADMIN_SESSION_TTL   = 2 * 3600;       // 2 horas
const RATE_LIMIT_MAX      = 5;
const RATE_LIMIT_MINUTES  = 15;

function session_cookie_options(int $lifetime = 0): array
{
    $path = base_path();
    return [
        'lifetime' => $lifetime,
        'path'     => $path === '' ? '/' : $path . '/',
        'domain'   => '',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string)PARTNER_SESSION_TTL);

    session_name('ADVENT_SID');
    session_set_cookie_params(session_cookie_options(0));
    session_start();

    // Validar expiración según rol
    if (!empty($_SESSION['user']) && !empty($_SESSION['login_at'])) {
        $role = $_SESSION['user']['role'] ?? 'partner';
        $ttl  = $role === 'admin' ? ADMIN_SESSION_TTL : PARTNER_SESSION_TTL;
        if ((time() - (int)$_SESSION['login_at']) > $ttl) {
            logout_user();
            session_start();
        }
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function csrf_token(): string
{
    start_app_session();
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $provided = null): bool
{
    start_app_session();
    $token = $provided
        ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
        ?? ($_POST['_csrf'] ?? null);

    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf_api(): void
{
    if (!verify_csrf()) {
        json_response(false, null, 'Token de seguridad inválido. Recarga la página.', 403);
    }
}

function current_user(): ?array
{
    start_app_session();
    return $_SESSION['user'] ?? null;
}

function require_role(string $role = 'any', bool $isApi = false): array
{
    $user = current_user();
    if ($user === null) {
        if ($isApi) {
            json_response(false, null, 'Sesión expirada. Inicia sesión de nuevo.', 401);
        }
        redirect_to('index.php');
    }

    if ($role !== 'any' && ($user['role'] ?? '') !== $role) {
        if ($isApi) {
            json_response(false, null, 'No tienes permisos para esta acción.', 403);
        }
        if ($user['role'] === 'partner') {
            redirect_to('calendar.php');
        }
        http_response_code(403);
        exit('Acceso denegado.');
    }

    return $user;
}

function login_user(array $user): void
{
    start_app_session();
    session_regenerate_id(true);

    $role = $user['role'];
    $_SESSION['user'] = [
        'id'   => (int)$user['id'],
        'role' => $role,
        'name' => (string)$user['name'],
    ];
    $_SESSION['login_at'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $ttl = $role === 'admin' ? ADMIN_SESSION_TTL : PARTNER_SESSION_TTL;
    $opts = session_cookie_options(time() + $ttl);
    setcookie(session_name(), session_id(), [
        'expires'  => time() + $ttl,
        'path'     => $opts['path'],
        'domain'   => $opts['domain'],
        'secure'   => $opts['secure'],
        'httponly' => $opts['httponly'],
        'samesite' => $opts['samesite'],
    ]);
}

function logout_user(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('ADVENT_SID');
        session_start();
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $opts = session_cookie_options(0);
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $opts['path'],
            'domain'   => $opts['domain'],
            'secure'   => $opts['secure'],
            'httponly' => $opts['httponly'],
            'samesite' => $opts['samesite'],
        ]);
    }
    session_destroy();
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function is_rate_limited(): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE ip = :ip AND attempted_at >= (NOW() - INTERVAL :mins MINUTE)'
    );
    $stmt->bindValue(':ip', client_ip(), PDO::PARAM_STR);
    $stmt->bindValue(':mins', RATE_LIMIT_MINUTES, PDO::PARAM_INT);
    $stmt->execute();
    return (int)$stmt->fetchColumn() >= RATE_LIMIT_MAX;
}

function record_failed_attempt(): void
{
    $pdo = db();
    $stmt = $pdo->prepare('INSERT INTO login_attempts (ip, attempted_at) VALUES (:ip, NOW())');
    $stmt->execute([':ip' => client_ip()]);

    // Limpieza ocasional de intentos antiguos (> 1 día)
    if (random_int(1, 20) === 1) {
        $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
    }
}

function clear_failed_attempts(): void
{
    $stmt = db()->prepare('DELETE FROM login_attempts WHERE ip = :ip');
    $stmt->execute([':ip' => client_ip()]);
}

function has_users_configured(): bool
{
    $count = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    return $count >= 2;
}
