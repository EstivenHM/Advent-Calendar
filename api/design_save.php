<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/store_designs.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, null, 'Método no permitido.', 405);
}

start_app_session();
require_csrf_api();

$rawToken = trim((string)($_POST['token'] ?? ''));
$design = $rawToken !== '' ? find_design_by_edit_token($rawToken) : null;
if (!$design) {
    json_response(false, null, 'Enlace de edición inválido o reemplazado.', 403);
}

if (is_design_expired($design)) {
    json_response(false, null, 'Este diseño ha expirado y ya no puede editarse.', 410);
}

$designId = (int)$design['id'];
$action = trim((string)($_POST['action'] ?? ''));
$custom = decode_design_custom_data($design['custom_data_json'] ?? null);

// --- Acción 1: Publicar / Pasar a borrador ---
if ($action === 'publish' || $action === 'unpublish') {
    $isPublished = $action === 'publish' ? 1 : 0;
    $upd = db()->prepare('UPDATE client_designs SET is_published = :pub WHERE id = :id');
    $upd->execute([':pub' => $isPublished, ':id' => $designId]);

    $publicUrl = absolute_url(design_public_path((string)$design['public_share_slug']));
    json_response(true, [
        'is_published' => (bool)$isPublished,
        'public_url'   => $publicUrl,
    ]);
}

// --- Acción 2: Guardar datos generales de la instancia ---
if ($action === 'save_settings') {
    $partnerName  = trim((string)($_POST['partner_name'] ?? ''));
    $senderName   = trim((string)($_POST['sender_name'] ?? ''));
    $dedication   = trim((string)($_POST['dedication'] ?? ''));
    $startDate    = trim((string)($_POST['start_date'] ?? ''));
    $timezone     = trim((string)($_POST['timezone'] ?? 'America/Mexico_City'));
    $allowCatchUp = ($_POST['allow_catch_up'] ?? '') === '1';

    if ($partnerName === '' || mb_strlen($partnerName) > 60) {
        json_response(false, null, 'El nombre de tu pareja debe tener entre 1 y 60 caracteres.', 400);
    }
    if (mb_strlen($senderName) > 60) {
        json_response(false, null, 'Tu nombre no puede superar los 60 caracteres.', 400);
    }
    if (mb_strlen($dedication) > 220) {
        json_response(false, null, 'La dedicatoria no puede superar los 220 caracteres.', 400);
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
        json_response(false, null, 'La fecha de inicio debe tener formato YYYY-MM-DD.', 400);
    }
    if (!in_array($timezone, timezone_identifiers_list(), true)) {
        json_response(false, null, 'Zona horaria no válida.', 400);
    }

    $custom['partner_name']   = $partnerName;
    $custom['sender_name']    = $senderName;
    $custom['dedication']     = $dedication;
    $custom['start_date']     = $startDate;
    $custom['timezone']       = $timezone;
    $custom['allow_catch_up'] = $allowCatchUp;

    save_design_custom_data($designId, $custom);

    json_response(true, ['saved' => true]);
}

// --- Acción 3: Guardar un día (1..24) con cualquiera de los 8 tipos ---
if ($action === 'save_day') {
    $dayNum = isset($_POST['day']) ? (int)$_POST['day'] : 0;
    if ($dayNum < 1 || $dayNum > 24) {
        json_response(false, null, 'Día inválido (debe ser entre 1 y 24).', 400);
    }

    $contentType = normalize_content_type((string)($_POST['content_type'] ?? 'photo'));
    $title       = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $removeImage = ($_POST['remove_image'] ?? '') === '1';
    $removeVideo = ($_POST['remove_video'] ?? '') === '1';
    $rotation    = ((int)($_POST['rotation'] ?? 0) % 360 + 360) % 360;
    if (!in_array($rotation, [0, 90, 180, 270], true)) {
        $rotation = 0;
    }

    if (mb_strlen($title) > 120) {
        json_response(false, null, 'El título no puede superar los 120 caracteres.', 400);
    }

    $contentData = [];
    if ($contentType === 'voucher') {
        $contentData = [
            'voucher_valid' => mb_substr(trim((string)($_POST['voucher_valid'] ?? '')), 0, 160),
            'voucher_code'  => mb_substr(trim((string)($_POST['voucher_code'] ?? '')), 0, 40),
        ];
    } elseif ($contentType === 'song') {
        $songUrl = trim((string)($_POST['song_url'] ?? ''));
        if ($songUrl !== '' && !preg_match('#^https?://#i', $songUrl)) {
            json_response(false, null, 'El enlace de la canción debe comenzar con http:// o https://', 400);
        }
        if (mb_strlen($songUrl) > 500) {
            json_response(false, null, 'El enlace de la canción es demasiado largo.', 400);
        }
        $contentData = [
            'song_artist'    => mb_substr(trim((string)($_POST['song_artist'] ?? '')), 0, 120),
            'song_url'       => $songUrl,
            'song_btn_label' => mb_substr(trim((string)($_POST['song_btn_label'] ?? '')), 0, 60),
        ];
    } elseif ($contentType === 'five_things') {
        $items = [];
        for ($i = 1; $i <= 5; $i++) {
            $items[] = mb_substr(trim((string)($_POST['five_item_' . $i] ?? '')), 0, 260);
        }
        $contentData = ['items' => $items];
    } elseif ($contentType === 'riddle') {
        $contentData = [
            'riddle_correct'     => mb_substr(trim((string)($_POST['riddle_correct'] ?? '')), 0, 160),
            'riddle_wrong_1'     => mb_substr(trim((string)($_POST['riddle_wrong_1'] ?? '')), 0, 160),
            'riddle_wrong_2'     => mb_substr(trim((string)($_POST['riddle_wrong_2'] ?? '')), 0, 160),
            'riddle_success_msg' => mb_substr(trim((string)($_POST['riddle_success_msg'] ?? '')), 0, 500),
        ];
    } elseif ($contentType === 'surprise') {
        $contentData = [
            'surprise_badge' => mb_substr(trim((string)($_POST['surprise_badge'] ?? '')), 0, 50),
            'surprise_hint'  => mb_substr(trim((string)($_POST['surprise_hint'] ?? '')), 0, 300),
        ];
    } elseif ($contentType === 'letter') {
        $contentData = [
            'letter_greeting'  => mb_substr(trim((string)($_POST['letter_greeting'] ?? '')), 0, 120),
            'letter_signature' => mb_substr(trim((string)($_POST['letter_signature'] ?? '')), 0, 160),
        ];
    }

    $dayKey = (string)$dayNum;
    $existingDay = $custom['days'][$dayKey] ?? [];
    $oldImagePath = !empty($existingDay['image_path']) ? (string)$existingDay['image_path'] : null;
    $newImagePath = $oldImagePath;
    $oldVideoPath = !empty($existingDay['video_path']) ? (string)$existingDay['video_path'] : null;
    $newVideoPath = $oldVideoPath;

    // Carpeta de archivos aislada exclusivamente para esta instancia
    $relPrefix = 'uploads/d_' . $designId . '/';
    $uploadsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'd_' . $designId;
    if (!is_dir($uploadsDir) && !mkdir($uploadsDir, 0755, true) && !is_dir($uploadsDir)) {
        json_response(false, null, 'No se pudo preparar la carpeta de archivos del diseño.', 500);
    }

    // Imagen
    $hasImageUpload = isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($hasImageUpload) {
        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            json_response(false, null, 'Error al subir la imagen (código ' . (int)$file['error'] . ').', 400);
        }
        if ((int)$file['size'] > 5 * 1024 * 1024) {
            json_response(false, null, 'La imagen supera el límite de 5 MB.', 400);
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime])) {
            json_response(false, null, 'Formato de imagen no permitido. Usa JPG, PNG o WebP.', 400);
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $destAbs = $uploadsDir . DIRECTORY_SEPARATOR . $filename;
        $saved = false;
        if (function_exists('imagecreatefromjpeg')) {
            $img = match ($mime) {
                'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
                'image/png'  => @imagecreatefrompng($file['tmp_name']),
                'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file['tmp_name']) : false,
                default      => false,
            };
            if ($img !== false) {
                if ($mime === 'image/png') {
                    imagealphablending($img, false);
                    imagesavealpha($img, true);
                    $saved = imagepng($img, $destAbs, 6);
                } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
                    $saved = imagewebp($img, $destAbs, 85);
                } else {
                    $saved = imagejpeg($img, $destAbs, 85);
                }
                imagedestroy($img);
            }
        }
        if (!$saved && !move_uploaded_file($file['tmp_name'], $destAbs)) {
            json_response(false, null, 'No se pudo guardar la imagen.', 500);
        }
        $newImagePath = $relPrefix . $filename;
        if ($oldImagePath && str_starts_with($oldImagePath, $relPrefix)) {
            $oldAbs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldImagePath);
            if (is_file($oldAbs)) @unlink($oldAbs);
        }
    } elseif ($removeImage && $oldImagePath) {
        if (str_starts_with($oldImagePath, $relPrefix)) {
            $oldAbs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldImagePath);
            if (is_file($oldAbs)) @unlink($oldAbs);
        }
        $newImagePath = null;
    } elseif ($rotation !== 0 && $oldImagePath && str_starts_with($oldImagePath, $relPrefix)) {
        $oldAbs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldImagePath);
        if (is_file($oldAbs) && function_exists('imagerotate')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($oldAbs);
            $img = match ($mime) {
                'image/jpeg' => @imagecreatefromjpeg($oldAbs),
                'image/png'  => @imagecreatefrompng($oldAbs),
                'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($oldAbs) : false,
                default      => false,
            };
            if ($img !== false) {
                $rotated = imagerotate($img, -$rotation, 0);
                imagedestroy($img);
                if ($rotated !== false) {
                    $ext = $mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg');
                    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
                    $destAbs = $uploadsDir . DIRECTORY_SEPARATOR . $filename;
                    $saved = ($mime === 'image/png')
                        ? (imagealphablending($rotated, false) && imagesavealpha($rotated, true) && imagepng($rotated, $destAbs, 6))
                        : (($mime === 'image/webp' && function_exists('imagewebp')) ? imagewebp($rotated, $destAbs, 85) : imagejpeg($rotated, $destAbs, 85));
                    imagedestroy($rotated);
                    if ($saved) {
                        @unlink($oldAbs);
                        $newImagePath = $relPrefix . $filename;
                    }
                }
            }
        }
    }

    // Video
    $hasVideoUpload = isset($_FILES['video']) && ($_FILES['video']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($hasVideoUpload) {
        $vfile = $_FILES['video'];
        if ($vfile['error'] !== UPLOAD_ERR_OK) {
            json_response(false, null, 'Error al subir el video (código ' . (int)$vfile['error'] . ').', 400);
        }
        if ((int)$vfile['size'] > 35 * 1024 * 1024) {
            json_response(false, null, 'El video supera el límite de 35 MB.', 400);
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $vmime = $finfo->file($vfile['tmp_name']);
        $allowedVideo = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];
        if (!isset($allowedVideo[$vmime])) {
            json_response(false, null, 'Formato de video no permitido. Usa MP4, WebM o MOV.', 400);
        }
        $vfilename = 'vid_' . bin2hex(random_bytes(16)) . '.' . $allowedVideo[$vmime];
        $vdestAbs = $uploadsDir . DIRECTORY_SEPARATOR . $vfilename;
        if (!move_uploaded_file($vfile['tmp_name'], $vdestAbs)) {
            json_response(false, null, 'No se pudo guardar el video.', 500);
        }
        $newVideoPath = $relPrefix . $vfilename;
        if ($oldVideoPath && str_starts_with($oldVideoPath, $relPrefix)) {
            $oldVAbs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldVideoPath);
            if (is_file($oldVAbs)) @unlink($oldVAbs);
        }
    } elseif ($removeVideo && $oldVideoPath) {
        if (str_starts_with($oldVideoPath, $relPrefix)) {
            $oldVAbs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldVideoPath);
            if (is_file($oldVAbs)) @unlink($oldVAbs);
        }
        $newVideoPath = null;
    }

    $custom['days'][$dayKey] = [
        'day_number'   => $dayNum,
        'content_type' => $contentType,
        'title'        => $title,
        'description'  => $description,
        'image_path'   => $newImagePath,
        'video_path'   => $newVideoPath,
        'content_data' => $contentData,
    ];

    save_design_custom_data($designId, $custom);

    json_response(true, [
        'day'          => $dayNum,
        'content_type' => $contentType,
        'image_url'    => $newImagePath ? base_url($newImagePath) : null,
        'video_url'    => $newVideoPath ? base_url($newVideoPath) : null,
    ]);
}

json_response(false, null, 'Acción no reconocida.', 400);
