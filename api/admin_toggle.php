<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, null, 'Método no permitido.', 405);
}

require_role('admin', true);
require_csrf_api();

$body = read_json_body();
$dayNum = isset($body['day']) ? (int)$body['day'] : 0;
$action = (string)($body['action'] ?? '');

if ($dayNum < 1 || $dayNum > 24) {
    json_response(false, null, 'Día inválido (1 a 24).', 400);
}

if ($action !== 'open' && $action !== 'close') {
    json_response(false, null, 'Acción inválida (usa "open" o "close").', 400);
}

$pdo = db();

if ($action === 'open') {
    $stmt = $pdo->prepare('INSERT IGNORE INTO openings (day_number, opened_at) VALUES (:day, NOW())');
    $stmt->execute([':day' => $dayNum]);
    json_response(true, [
        'day'    => $dayNum,
        'opened' => true,
    ]);
}

$stmt = $pdo->prepare('DELETE FROM openings WHERE day_number = :day');
$stmt->execute([':day' => $dayNum]);

json_response(true, [
    'day'    => $dayNum,
    'opened' => false,
]);
