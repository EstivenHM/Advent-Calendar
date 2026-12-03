<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/day_types.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, null, 'Método no permitido.', 405);
}

require_role('admin', true);
require_csrf_api();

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

// Construir y validar content_data según el tipo elegido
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
    $correct = mb_substr(trim((string)($_POST['riddle_correct'] ?? '')), 0, 160);
    $wrong1  = mb_substr(trim((string)($_POST['riddle_wrong_1'] ?? '')), 0, 160);
    $wrong2  = mb_substr(trim((string)($_POST['riddle_wrong_2'] ?? '')), 0, 160);
    $success = mb_substr(trim((string)($_POST['riddle_success_msg'] ?? '')), 0, 500);
    $contentData = [
        'riddle_correct'     => $correct,
        'riddle_wrong_1'     => $wrong1,
        'riddle_wrong_2'     => $wrong2,
        'riddle_success_msg' => $success,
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

$pdo = db();
$stmt = $pdo->prepare('SELECT image_path, video_path FROM days WHERE day_number = :day');
$stmt->execute([':day' => $dayNum]);
$current = $stmt->fetch();
if (!$current) {
    json_response(false, null, 'No se encontró el día.', 404);
}

$oldImagePath = $current['image_path'] ?: null;
$newImagePath = $oldImagePath;
$oldVideoPath = $current['video_path'] ?: null;
$newVideoPath = $oldVideoPath;

$uploadsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
if (!is_dir($uploadsDir) && !mkdir($uploadsDir, 0755, true) && !is_dir($uploadsDir)) {
    json_response(false, null, 'No se pudo preparar la carpeta uploads/.', 500);
}

// --- Procesamiento de imagen ---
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
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        json_response(false, null, 'Formato de imagen no permitido. Usa JPG, PNG o WebP.', 400);
    }

    $ext = $allowed[$mime];
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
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

    if (!$saved) {
        if (!move_uploaded_file($file['tmp_name'], $destAbs)) {
            json_response(false, null, 'No se pudo guardar la imagen en uploads/. Revisa permisos.', 500);
        }
    }

    $newImagePath = 'uploads/' . $filename;

    if ($oldImagePath && str_starts_with($oldImagePath, 'uploads/')) {
        $oldAbs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldImagePath);
        if (is_file($oldAbs)) {
            @unlink($oldAbs);
        }
    }
} elseif ($removeImage && $oldImagePath) {
    if (str_starts_with($oldImagePath, 'uploads/')) {
        $oldAbs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldImagePath);
        if (is_file($oldAbs)) {
            @unlink($oldAbs);
        }
    }
    $newImagePath = null;
} elseif ($rotation !== 0 && $oldImagePath && str_starts_with($oldImagePath, 'uploads/')) {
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
                $saved = false;
                if ($mime === 'image/png') {
                    imagealphablending($rotated, false);
                    imagesavealpha($rotated, true);
                    $saved = imagepng($rotated, $destAbs, 6);
                } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
                    $saved = imagewebp($rotated, $destAbs, 85);
                } else {
                    $saved = imagejpeg($rotated, $destAbs, 85);
                }
                imagedestroy($rotated);
                if ($saved) {
                    @unlink($oldAbs);
                    $newImagePath = 'uploads/' . $filename;
                }
            }
        }
    }
}

// --- Procesamiento de minivideo (30 seg) ---
$hasVideoUpload = isset($_FILES['video']) && ($_FILES['video']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if ($hasVideoUpload) {
    $vfile = $_FILES['video'];
    if ($vfile['error'] !== UPLOAD_ERR_OK) {
        if ($vfile['error'] === UPLOAD_ERR_INI_SIZE || $vfile['error'] === UPLOAD_ERR_FORM_SIZE) {
            json_response(false, null, 'El video supera el tamaño máximo permitido por el servidor.', 400);
        }
        json_response(false, null, 'Error al subir el video (código ' . (int)$vfile['error'] . ').', 400);
    }
    if ((int)$vfile['size'] > 35 * 1024 * 1024) {
        json_response(false, null, 'El video supera el límite de 35 MB. Comprímelo o recórtalo a ~30 segundos.', 400);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $vmime = $finfo->file($vfile['tmp_name']);
    $allowedVideo = [
        'video/mp4'       => 'mp4',
        'video/webm'      => 'webm',
        'video/quicktime' => 'mov',
    ];
    if (!isset($allowedVideo[$vmime])) {
        json_response(false, null, 'Formato de video no permitido. Usa MP4, WebM o MOV.', 400);
    }

    $vext = $allowedVideo[$vmime];
    $vfilename = 'vid_' . bin2hex(random_bytes(16)) . '.' . $vext;
    $vdestAbs = $uploadsDir . DIRECTORY_SEPARATOR . $vfilename;

    if (!move_uploaded_file($vfile['tmp_name'], $vdestAbs)) {
        json_response(false, null, 'No se pudo guardar el video en uploads/. Revisa permisos.', 500);
    }

    $newVideoPath = 'uploads/' . $vfilename;

    if ($oldVideoPath && str_starts_with($oldVideoPath, 'uploads/')) {
        $oldVAbs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldVideoPath);
        if (is_file($oldVAbs)) {
            @unlink($oldVAbs);
        }
    }
} elseif ($removeVideo && $oldVideoPath) {
    if (str_starts_with($oldVideoPath, 'uploads/')) {
        $oldVAbs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldVideoPath);
        if (is_file($oldVAbs)) {
            @unlink($oldVAbs);
        }
    }
    $newVideoPath = null;
}

$contentDataJson = $contentData
    ? json_encode($contentData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    : null;

$upd = $pdo->prepare(
    'UPDATE days
     SET content_type = :ctype,
         title = :title,
         description = :desc,
         image_path = :img,
         video_path = :vid,
         content_data = :cdata
     WHERE day_number = :day'
);
$upd->execute([
    ':ctype' => $contentType,
    ':title' => $title !== '' ? $title : null,
    ':desc'  => $description !== '' ? $description : null,
    ':img'   => $newImagePath,
    ':vid'   => $newVideoPath,
    ':cdata' => $contentDataJson,
    ':day'   => $dayNum,
]);

json_response(true, [
    'day'          => $dayNum,
    'content_type' => $contentType,
    'image_url'    => $newImagePath ? base_url($newImagePath) : null,
    'video_url'    => $newVideoPath ? base_url($newVideoPath) : null,
]);
