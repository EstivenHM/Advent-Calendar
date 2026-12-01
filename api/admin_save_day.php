<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, null, 'Método no permitido.', 405);
}

require_role('admin', true);
require_csrf_api();

$dayNum = isset($_POST['day']) ? (int)$_POST['day'] : 0;
if ($dayNum < 1 || $dayNum > 24) {
    json_response(false, null, 'Día inválido (debe ser entre 1 y 24).', 400);
}

$title       = trim((string)($_POST['title'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$removeImage = ($_POST['remove_image'] ?? '') === '1';
$rotation    = ((int)($_POST['rotation'] ?? 0) % 360 + 360) % 360;
if (!in_array($rotation, [0, 90, 180, 270], true)) {
    $rotation = 0;
}

if (mb_strlen($title) > 120) {
    json_response(false, null, 'El título no puede superar los 120 caracteres.', 400);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT image_path FROM days WHERE day_number = :day');
$stmt->execute([':day' => $dayNum]);
$current = $stmt->fetch();
if (!$current) {
    json_response(false, null, 'No se encontró el día.', 404);
}

$oldImagePath = $current['image_path'] ?: null;
$newImagePath = $oldImagePath;
$uploadsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';

if (!is_dir($uploadsDir) && !mkdir($uploadsDir, 0755, true) && !is_dir($uploadsDir)) {
    json_response(false, null, 'No se pudo preparar la carpeta uploads/.', 500);
}

$hasUpload = isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if ($hasUpload) {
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
        json_response(false, null, 'Formato no permitido. Usa JPG, PNG o WebP.', 400);
    }

    $ext = $allowed[$mime];
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destAbs = $uploadsDir . DIRECTORY_SEPARATOR . $filename;

    $saved = false;
    // Re-codificar con GD si está disponible para limpiar metadatos EXIF y asegurar imagen válida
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

    // Borrar imagen anterior si existía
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
            // imagerotate gira en sentido antihorario, por eso usamos -$rotation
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

$upd = $pdo->prepare(
    'UPDATE days SET title = :title, description = :desc, image_path = :img WHERE day_number = :day'
);
$upd->execute([
    ':title' => $title !== '' ? $title : null,
    ':desc'  => $description !== '' ? $description : null,
    ':img'   => $newImagePath,
    ':day'   => $dayNum,
]);

json_response(true, [
    'day'       => $dayNum,
    'image_url' => $newImagePath ? base_url($newImagePath) : null,
]);
