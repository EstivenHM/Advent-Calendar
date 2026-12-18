<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/bento_layout.php';
require_once __DIR__ . '/includes/store_designs.php';

start_app_session();

$slug = trim((string)($_GET['slug'] ?? ''));
$design = $slug !== '' ? find_design_by_slug($slug) : null;

$isBuyerPreview = $design
    && (($_GET['preview'] ?? '') === '1')
    && isset($_SESSION['buyer_preview_design_id'])
    && ((int)$_SESSION['buyer_preview_design_id'] === (int)$design['id']);

function render_public_status_page(int $httpCode, string $icon, string $title, string $message): never
{
    http_response_code($httpCode);
    ?>
    <!doctype html>
    <html lang="es">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <meta name="theme-color" content="#1c0508">
      <title><?= e($title) ?> · Calendario de Adviento</title>
      <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎁</text></svg>">
      <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
      <link rel="stylesheet" href="<?= e(base_url('assets/css/pin.css')) ?>">
    </head>
    <body class="pin-page">
      <main class="pin-card">
        <div class="pin-badge"><?= $icon ?></div>
        <h1><?= e($title) ?></h1>
        <p class="pin-subtitle"><?= e($message) ?></p>
      </main>
    </body>
    </html>
    <?php
    exit;
}

if (!$design) {
    render_public_status_page(
        404,
        '🎁',
        'Enlace no encontrado',
        'Este calendario no existe o el enlace está incompleto. Pídele a quien te lo envió que revise el link.'
    );
}

if (is_design_expired($design) && !$isBuyerPreview) {
    render_public_status_page(
        410,
        '⏳',
        'Este calendario ha expirado',
        'El periodo de vigencia de este calendario digital ha finalizado.'
    );
}

if (empty($design['is_published']) && !$isBuyerPreview) {
    render_public_status_page(
        404,
        '🎀',
        'Sorpresa en preparación',
        'Quien creó este calendario todavía está envolviendo los regalos con mucho cariño. ¡Vuelve pronto!'
    );
}

$custom = decode_design_custom_data($design['custom_data_json'] ?? null);
$partnerName = trim((string)($custom['partner_name'] ?? '')) ?: 'Mi Amor';
$senderName  = trim((string)($custom['sender_name'] ?? ''));
$dedication  = trim((string)($custom['dedication'] ?? ''));

$daysApiUrl = base_url('api/public_days.php?slug=' . rawurlencode($slug) . ($isBuyerPreview ? '&preview=1' : ''));
$openApiUrl = base_url('api/public_open.php?slug=' . rawurlencode($slug));
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1c0508">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="robots" content="noindex, nofollow">
  <title>Calendario de Adviento · Para <?= e($partnerName) ?> ❤️</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎄</text></svg>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/calendar.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/gift.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/modal.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/snow.css')) ?>">
</head>
<body
  class="calendar-page <?= $isBuyerPreview ? 'is-preview-mode' : '' ?>"
  data-days-url="<?= e($daysApiUrl) ?>"
  data-open-url="<?= e($openApiUrl) ?>"
  data-preview="<?= $isBuyerPreview ? '1' : '0' ?>"
>
  <canvas id="snow" aria-hidden="true"></canvas>

  <?php if ($isBuyerPreview): ?>
    <div class="preview-banner" role="region" aria-label="Vista previa del comprador">
      <span>👀 <strong>VISTA PREVIA PRIVADA</strong> · Así verá tu pareja el calendario (puedes abrir cualquier día sin afectar el regalo real)</span>
      <div class="preview-banner-actions">
        <button type="button" class="btn btn-ghost btn-sm" id="reset-preview-btn">Reiniciar vista previa</button>
      </div>
    </div>
  <?php endif; ?>

  <header class="cal-header">
    <div class="cal-topbar">
      <span class="cal-counter" id="cal-counter">0 / 24 abiertos</span>
    </div>

    <div class="cal-hero">
      <p class="cal-kicker">✨ Calendario de Adviento ✨</p>
      <h1>Para <?= e($partnerName) ?> ❤️</h1>
      <?php if ($dedication !== ''): ?>
        <p class="cal-dedication"><?= e($dedication) ?></p>
      <?php endif; ?>
      <?php if ($senderName !== ''): ?>
        <p class="cal-signature">· Con cariño, <?= e($senderName) ?> ·</p>
      <?php endif; ?>
    </div>
  </header>

  <main class="cal-main">
    <div class="calendar-grid" id="calendar-grid" aria-label="24 regalos de Adviento">
      <?php render_bento_grid(); ?>
    </div>
  </main>

  <div class="modal-backdrop" id="day-modal" hidden aria-hidden="true">
    <div class="modal-card" id="modal-card" role="dialog" aria-modal="true" aria-labelledby="modal-title">
      <button type="button" class="modal-close" id="modal-close" aria-label="Cerrar">✕</button>
      <div class="modal-header-pills">
        <span class="modal-day-pill" id="modal-day-pill">Día 1</span>
        <span class="modal-type-pill" id="modal-type-pill" hidden></span>
      </div>

      <div class="modal-media" id="modal-media" hidden>
        <img id="modal-image" src="" alt="" loading="lazy">
      </div>

      <div class="modal-video-wrap" id="modal-video-wrap" hidden>
        <video id="modal-video" controls playsinline preload="metadata"></video>
      </div>

      <div class="modal-dynamic" id="modal-dynamic"></div>

      <h2 class="modal-title" id="modal-title"></h2>
      <div class="modal-desc" id="modal-desc"></div>

      <?php if ($isBuyerPreview): ?>
        <div class="modal-preview-actions">
          <button type="button" class="btn btn-crimson btn-sm" id="modal-reclose-btn">Volver a envolver regalo</button>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="lightbox" id="lightbox" hidden aria-hidden="true">
    <button type="button" class="lightbox-close" id="lightbox-close" aria-label="Cerrar foto">✕</button>
    <img id="lightbox-img" src="" alt="">
  </div>

  <div class="toast" id="toast" role="status" aria-live="polite"></div>
  <button type="button" class="snow-toggle" id="snow-toggle" aria-label="Activar o desactivar nieve" title="Nieve">❄️</button>

  <script src="<?= e(base_url('assets/js/gift.js')) ?>" defer></script>
  <script src="<?= e(base_url('assets/js/modal.js')) ?>" defer></script>
  <script src="<?= e(base_url('assets/js/calendar.js')) ?>" defer></script>
  <script src="<?= e(base_url('assets/js/snow.js')) ?>" defer></script>
</body>
</html>
