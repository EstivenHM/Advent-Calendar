<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/demo_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, null, 'Método no permitido.', 405);
}

start_app_session();
require_csrf_api();

$body = read_json_body();
$action = (string)($body['action'] ?? 'open');

if ($action === 'reset') {
    $_SESSION['demo_opened'] = [];
    json_response(true, ['reset' => true]);
}

$dayNum = isset($body['day']) ? (int)$body['day'] : 0;
if ($dayNum < 1 || $dayNum > 24) {
    json_response(false, null, 'Día inválido.', 400);
}

$current = array_map('intval', $_SESSION['demo_opened'] ?? []);

if ($action === 'close') {
    $_SESSION['demo_opened'] = array_values(array_diff($current, [$dayNum]));
    json_response(true, ['day' => $dayNum, 'opened' => false]);
}

if (!in_array($dayNum, $current, true)) {
    $current[] = $dayNum;
    $_SESSION['demo_opened'] = $current;
}

json_response(true, demo_day_payload($dayNum));
