<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, null, 'Método no permitido.', 405);
}

start_app_session();
require_csrf_api();

if (is_rate_limited()) {
    json_response(
        false,
        null,
        'Demasiados intentos fallidos. Espera 15 minutos e inténtalo de nuevo.',
        429
    );
}

$body = read_json_body();
$pin = trim((string)($body['pin'] ?? ''));

if (!preg_match('/^\d{4}$/', $pin)) {
    json_response(false, null, 'El PIN debe tener exactamente 4 dígitos.', 400);
}

$stmt = db()->query('SELECT id, role, name, pin_hash FROM users');
$users = $stmt->fetchAll();

$matched = null;
foreach ($users as $u) {
    if (password_verify($pin, $u['pin_hash'])) {
        $matched = $u;
        break;
    }
}

if ($matched === null) {
    record_failed_attempt();
    json_response(false, null, 'PIN incorrecto. Intenta de nuevo.', 401);
}

clear_failed_attempts();
login_user($matched);

$redirect = $matched['role'] === 'admin'
    ? base_url('admin/index.php')
    : base_url('calendar.php');

json_response(true, [
    'role'     => $matched['role'],
    'redirect' => $redirect,
]);
