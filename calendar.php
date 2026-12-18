<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/calendar_logic.php';
require_once __DIR__ . '/includes/bento_layout.php';

$user = require_role('any');
$isAdmin = ($user['role'] === 'admin');
$isPreview = $isAdmin && (($_GET['preview'] ?? '') === '1');

$partnerRow = db()->query("SELECT name FROM users WHERE role = 'partner' LIMIT 1")->fetch();
$partnerName = $partnerRow ? (string)$partnerRow['name'] : 'Mi Amor';

$adminRow = db()->query("SELECT name FROM users WHERE role = 'admin' LIMIT 1")->fetch();
$adminName = $adminRow ? (string)$adminRow['name'] : '';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1c0508">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title>Calendario de Adviento · Para <?= e($partnerName) ?> ❤️</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎄</text></svg>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/calendar.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/gift.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/modal.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/snow.css')) ?>">
</head>
<body
  class="calendar-page <?= $isPreview ? 'is-preview-mode' : '' ?>"
  data-days-url="<?= e(base_url('api/days.php' . ($isPreview ? '?preview=1' : ''))) ?>"
  data-open-url="<?= e(base_url('api/open.php')) ?>"
  data-preview="<?= $isPreview ? '1' : '0' ?>"
>
  <canvas id="snow" aria-hidden="true"></canvas>

  <?php if ($isPreview): ?>
    <div class="preview-banner" role="region" aria-label="Modo prueba">
      <span>🔧 <strong>MODO PRUEBA</strong> · Puedes abrir y cerrar cualquier día sin afectar el calendario real</span>
      <div class="preview-banner-actions">
        <button type="button" class="btn btn-ghost btn-sm" id="reset-preview-btn">Reiniciar prueba</button>
        <a class="btn btn-gold btn-sm" href="<?= e(base_url('admin/index.php')) ?>">← Volver al panel</a>
      </div>
    </div>
  <?php endif; ?>

  <header class="cal-header">
    <div class="cal-topbar">
      <span class="cal-counter" id="cal-counter">0 / 24 abiertos</span>
      <div class="cal-meta">
        <?php if ($isAdmin && !$isPreview): ?>
          <a class="btn btn-gold btn-sm" href="<?= e(base_url('admin/index.php')) ?>">Panel Admin</a>
        <?php endif; ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(base_url('logout.php')) ?>">Salir</a>
      </div>
    </div>

    <div class="cal-hero">
      <p class="cal-kicker">✨ Calendario de Adviento ✨</p>
      <h1>Para <?= e($partnerName) ?> ❤️</h1>
      <p class="cal-dedication">24 detallitos que te recuerdan lo mucho que te quiero.</p>
      <?php if ($adminName !== '' && strtolower($adminName) !== 'admin'): ?>
        <p class="cal-signature">· Con cariño, <?= e($adminName) ?> ·</p>
      <?php endif; ?>
    </div>
  </header>

  <main class="cal-main">
    <div class="calendar-grid" id="calendar-grid" aria-label="24 regalos de Adviento">
      <?php render_bento_grid(); ?>
    </div>
  </main>

  <!-- Modal del detalle del día (soporta todos los tipos de regalo) -->
  <div class="modal-backdrop" id="day-modal" hidden aria-hidden="true">
    <div class="modal-card" id="modal-card" role="dialog" aria-modal="true" aria-labelledby="modal-title">
      <button type="button" class="modal-close" id="modal-close" aria-label="Cerrar">✕</button>
      <div class="modal-header-pills">
        <span class="modal-day-pill" id="modal-day-pill">Día 1</span>
        <span class="modal-type-pill" id="modal-type-pill" hidden></span>
      </div>

      <!-- Media: foto (con lightbox) -->
      <div class="modal-media" id="modal-media" hidden>
        <img id="modal-image" src="" alt="" loading="lazy">
      </div>

      <!-- Media: minivideo 30s -->
      <div class="modal-video-wrap" id="modal-video-wrap" hidden>
        <video id="modal-video" controls playsinline preload="metadata"></video>
      </div>

      <!-- Contenido dinámico específico por tipo -->
      <div class="modal-dynamic" id="modal-dynamic"></div>

      <!-- Título y descripción estándar (para foto / video / fallback) -->
      <h2 class="modal-title" id="modal-title"></h2>
      <div class="modal-desc" id="modal-desc"></div>

      <?php if ($isPreview): ?>
        <div class="modal-preview-actions">
          <button type="button" class="btn btn-crimson btn-sm" id="modal-reclose-btn">Cerrar regalo (repetir animación)</button>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Lightbox para ver la foto en grande -->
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
