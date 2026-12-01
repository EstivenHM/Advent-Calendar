<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/calendar_logic.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, null, 'Método no permitido.', 405);
}

$user = require_role('any', true);
require_csrf_api();

$body = read_json_body();
$isPreview = ($user['role'] === 'admin') && !empty($body['preview']);
$action = (string)($body['action'] ?? 'open');

// Acciones exclusivas del modo prueba (no tocan la tabla openings)
if ($isPreview && $action === 'reset') {
    $_SESSION['preview_opened'] = [];
    json_response(true, ['reset' => true]);
}

$dayNum = isset($body['day']) ? (int)$body['day'] : 0;
if ($dayNum < 1 || $dayNum > 24) {
    json_response(false, null, 'Día inválido.', 400);
}

if ($isPreview && $action === 'close') {
    $current = array_map('intval', $_SESSION['preview_opened'] ?? []);
    $_SESSION['preview_opened'] = array_values(array_diff($current, [$dayNum]));
    json_response(true, ['day' => $dayNum, 'opened' => false]);
}

$pdo = db();

if ($isPreview) {
    $current = array_map('intval', $_SESSION['preview_opened'] ?? []);
    if (!in_array($dayNum, $current, true)) {
        $current[] = $dayNum;
        $_SESSION['preview_opened'] = $current;
    }
} else {
    // Verificar si ya estaba abierto
    $check = $pdo->prepare('SELECT 1 FROM openings WHERE day_number = :day');
    $check->execute([':day' => $dayNum]);
    $alreadyOpened = (bool)$check->fetchColumn();

    if (!$alreadyOpened && !is_unlocked($dayNum)) {
        $left = days_until_unlock($dayNum);
        $msg = $left === 1
            ? 'Aún no, paciencia 🎅 Falta 1 día.'
            : ($left > 1
                ? "Aún no, paciencia 🎅 Faltan {$left} días."
                : 'Este día no está disponible hoy 🎅');
        json_response(false, null, $msg, 403);
    }

    if (!$alreadyOpened) {
        $ins = $pdo->prepare('INSERT IGNORE INTO openings (day_number, opened_at) VALUES (:day, NOW())');
        $ins->execute([':day' => $dayNum]);
    }
}

$stmt = $pdo->prepare('SELECT day_number, title, description, image_path FROM days WHERE day_number = :day');
$stmt->execute([':day' => $dayNum]);
$day = $stmt->fetch();

if (!$day) {
    json_response(false, null, 'Día no encontrado.', 404);
}

$hasContent = trim((string)$day['title']) !== ''
    || trim((string)$day['description']) !== ''
    || !empty($day['image_path']);

if (!$hasContent) {
    json_response(true, [
        'day'         => $dayNum,
        'title'       => 'Sorpresa en preparación 🎁',
        'description' => 'Este regalito todavía se está envolviendo con mucho cariño. Vuelve pronto ❤️',
        'image_url'   => null,
    ]);
}

json_response(true, [
    'day'         => $dayNum,
    'title'       => $day['title'] ?: ('Día ' . $dayNum),
    'description' => $day['description'] ?? '',
    'image_url'   => !empty($day['image_path']) ? base_url($day['image_path']) : null,
]);
