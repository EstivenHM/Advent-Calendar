<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/bento_layout.php';
require_once __DIR__ . '/includes/store_designs.php';

start_app_session();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1c0508">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title>Demo Interactiva · Calendario de Adviento Personalizable 🎄</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎄</text></svg>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/calendar.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/gift.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/modal.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/snow.css')) ?>">
</head>
<body
  class="calendar-page is-preview-mode"
  data-days-url="<?= e(base_url('api/demo_days.php')) ?>"
  data-open-url="<?= e(base_url('api/demo_open.php')) ?>"
  data-preview="1"
>
  <canvas id="snow" aria-hidden="true"></canvas>

  <div class="preview-banner" role="region" aria-label="Modo demostración">
    <span>✨ <strong>DEMO INTERACTIVA</strong> · Todos los días están desbloqueados para que pruebes los 8 tipos de regalo (prueba los días 1 al 7 y el 24 dorado)</span>
    <div class="preview-banner-actions">
      <button type="button" class="btn btn-ghost btn-sm" id="reset-preview-btn">🔄 Reiniciar Demo</button>
      <a class="btn btn-gold btn-sm" href="<?= e(base_url('index.php')) ?>">← Inicio</a>
    </div>
  </div>

  <header class="cal-header">
    <div class="cal-topbar">
      <span class="cal-counter" id="cal-counter">0 / 24 abiertos</span>
      <div class="cal-meta">
        <a class="btn btn-ghost btn-sm" href="<?= e(base_url(recover_path())) ?>">🔑 ¿Perdiste tu enlace?</a>
      </div>
    </div>

    <div class="cal-hero">
      <p class="cal-kicker">✨ Demo de Portafolio · Calendario de Adviento ✨</p>
      <h1>Para Sofía ❤️</h1>
      <p class="cal-dedication">24 detallitos que te recuerdan lo mucho que te quiero.</p>
      <p class="cal-signature">· Con cariño, Marcos ·</p>
    </div>
  </header>

  <main class="cal-main">
    <div class="calendar-grid" id="calendar-grid" aria-label="24 regalos de Adviento (Demo)">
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

      <div class="modal-preview-actions">
        <button type="button" class="btn btn-crimson btn-sm" id="modal-reclose-btn">Volver a envolver regalo</button>
      </div>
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
