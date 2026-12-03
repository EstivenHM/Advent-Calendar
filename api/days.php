<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/calendar_logic.php';
require_once __DIR__ . '/../includes/day_types.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(false, null, 'Método no permitido.', 405);
}

$user = require_role('any', true);
$isPreview = ($user['role'] === 'admin') && (($_GET['preview'] ?? '') === '1');

$pdo = db();
$stmt = $pdo->query(
    'SELECT d.day_number, d.content_type, d.title, d.description, d.image_path, d.video_path, d.content_data, o.opened_at
     FROM days d
     LEFT JOIN openings o ON o.day_number = d.day_number
     ORDER BY d.day_number ASC'
);
$rows = $stmt->fetchAll();

$previewOpened = [];
if ($isPreview) {
    $previewOpened = array_map('intval', $_SESSION['preview_opened'] ?? []);
}

$days = [];
foreach ($rows as $row) {
    $num = (int)$row['day_number'];
    $hasContent = day_has_content($row);

    if ($isPreview) {
        $opened = in_array($num, $previewOpened, true);
        $unlocked = true;
        $daysLeft = 0;
    } else {
        $opened = !empty($row['opened_at']);
        $unlocked = $opened || is_unlocked($num);
        $daysLeft = $unlocked ? 0 : days_until_unlock($num);
    }

    // Nunca se envía contenido ni tipo ni media de días cerrados
    $thumbUrl = ($opened && !empty($row['image_path'])) ? base_url((string)$row['image_path']) : null;
    $typeMeta = $opened ? day_type_meta($row['content_type'] ?? 'photo') : null;

    $days[] = [
        'day'          => $num,
        'unlocked'     => $unlocked,
        'opened'       => $opened,
        'has_content'  => $hasContent,
        'days_left'    => $daysLeft,
        'thumb_url'    => $thumbUrl,
        'content_type' => $typeMeta ? $typeMeta['key'] : null,
        'type_icon'    => $typeMeta ? $typeMeta['icon'] : null,
        'type_label'   => $typeMeta ? $typeMeta['short_label'] : null,
    ];
}

json_response(true, [
    'today'   => today_in_tz()->format('Y-m-d'),
    'preview' => $isPreview,
    'days'    => $days,
]);
