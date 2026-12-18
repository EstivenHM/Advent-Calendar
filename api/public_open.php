<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/store_designs.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, null, 'Método no permitido.', 405);
}

start_app_session();
require_csrf_api();

$slug = trim((string)($_GET['slug'] ?? ''));
$design = $slug !== '' ? find_design_by_slug($slug) : null;
if (!$design) {
    json_response(false, null, 'Calendario no encontrado.', 404);
}

$designId = (int)$design['id'];
$body = read_json_body();
$action = (string)($body['action'] ?? 'open');

$isPreview = !empty($body['preview'])
    && isset($_SESSION['buyer_preview_design_id'])
    && ((int)$_SESSION['buyer_preview_design_id'] === $designId);

if (!$isPreview) {
    if (is_design_expired($design)) {
        json_response(false, null, 'Este calendario ha expirado.', 410);
    }
    if (empty($design['is_published'])) {
        json_response(false, null, 'Este calendario aún está en preparación.', 404);
    }
}

$previewSessionKey = 'buyer_preview_opened_' . $designId;

if ($isPreview && $action === 'reset') {
    $_SESSION[$previewSessionKey] = [];
    json_response(true, ['reset' => true]);
}

$dayNum = isset($body['day']) ? (int)$body['day'] : 0;
if ($dayNum < 1 || $dayNum > 24) {
    json_response(false, null, 'Día inválido.', 400);
}

if ($isPreview && $action === 'close') {
    $current = array_map('intval', $_SESSION[$previewSessionKey] ?? []);
    $_SESSION[$previewSessionKey] = array_values(array_diff($current, [$dayNum]));
    json_response(true, ['day' => $dayNum, 'opened' => false]);
}

$custom = decode_design_custom_data($design['custom_data_json'] ?? null);

if ($isPreview) {
    $current = array_map('intval', $_SESSION[$previewSessionKey] ?? []);
    if (!in_array($dayNum, $current, true)) {
        $current[] = $dayNum;
        $_SESSION[$previewSessionKey] = $current;
    }
} else {
    $pdo = db();
    $check = $pdo->prepare('SELECT 1 FROM client_design_openings WHERE design_id = :id AND day_number = :day');
    $check->execute([':id' => $designId, ':day' => $dayNum]);
    $alreadyOpened = (bool)$check->fetchColumn();

    if (!$alreadyOpened) {
        $status = design_day_unlock_status($custom, $dayNum);
        if (!$status['unlocked']) {
            $left = $status['days_left'];
            $msg = $left === 1
                ? 'Aún no, paciencia 🎅 Falta 1 día.'
                : ($left > 1
                    ? "Aún no, paciencia 🎅 Faltan {$left} días."
                    : 'Este día no está disponible hoy 🎅');
            json_response(false, null, $msg, 403);
        }

        $ins = $pdo->prepare(
            'INSERT IGNORE INTO client_design_openings (design_id, day_number, opened_at) VALUES (:id, :day, NOW())'
        );
        $ins->execute([':id' => $designId, ':day' => $dayNum]);
    }
}

$entry = $custom['days'][(string)$dayNum] ?? [];
json_response(true, build_instance_day_payload($entry, $dayNum));
