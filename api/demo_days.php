<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/demo_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(false, null, 'Método no permitido.', 405);
}

start_app_session();
$openedSet = array_map('intval', $_SESSION['demo_opened'] ?? []);
$catalog = demo_days_catalog();

$days = [];
for ($num = 1; $num <= 24; $num++) {
    $opened = in_array($num, $openedSet, true);
    $entry = $catalog[$num] ?? [];
    $meta = $opened ? day_type_meta($entry['content_type'] ?? 'photo') : null;

    $days[] = [
        'day'          => $num,
        'unlocked'     => true,
        'opened'       => $opened,
        'has_content'  => true,
        'days_left'    => 0,
        'thumb_url'    => ($opened && !empty($entry['image_url'])) ? $entry['image_url'] : null,
        'content_type' => $meta ? $meta['key'] : null,
        'type_icon'    => $meta ? $meta['icon'] : null,
        'type_label'   => $meta ? $meta['short_label'] : null,
    ];
}

json_response(true, [
    'today'   => date('Y-m-d'),
    'preview' => true,
    'demo'    => true,
    'days'    => $days,
]);
