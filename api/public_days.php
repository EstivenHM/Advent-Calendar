<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/store_designs.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(false, null, 'Método no permitido.', 405);
}

start_app_session();

$slug = trim((string)($_GET['slug'] ?? ''));
$design = $slug !== '' ? find_design_by_slug($slug) : null;
if (!$design) {
    json_response(false, null, 'Calendario no encontrado.', 404);
}

$designId = (int)$design['id'];
$isPreview = (($_GET['preview'] ?? '') === '1')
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

$custom = decode_design_custom_data($design['custom_data_json'] ?? null);

$openedSet = [];
if ($isPreview) {
    $openedSet = array_map('intval', $_SESSION['buyer_preview_opened_' . $designId] ?? []);
} else {
    $stmt = db()->prepare('SELECT day_number FROM client_design_openings WHERE design_id = :id');
    $stmt->execute([':id' => $designId]);
    $openedSet = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

$days = [];
$todayStr = date('Y-m-d');
for ($num = 1; $num <= 24; $num++) {
    $entry = $custom['days'][(string)$num] ?? [];
    $hasContent = instance_day_has_content($entry);
    $opened = in_array($num, $openedSet, true);

    if ($isPreview) {
        $unlocked = true;
        $daysLeft = 0;
    } else {
        $status = design_day_unlock_status($custom, $num);
        $todayStr = $status['today'];
        $unlocked = $opened || $status['unlocked'];
        $daysLeft = $unlocked ? 0 : $status['days_left'];
    }

    $thumbUrl = ($opened && !empty($entry['image_path'])) ? base_url((string)$entry['image_path']) : null;
    $typeMeta = $opened ? day_type_meta($entry['content_type'] ?? 'photo') : null;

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
    'today'   => $todayStr,
    'preview' => $isPreview,
    'days'    => $days,
]);
