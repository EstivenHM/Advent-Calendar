<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/calendar_logic.php';

$user = require_role('any');
$isAdmin = ($user['role'] === 'admin');
$isPreview = $isAdmin && (($_GET['preview'] ?? '') === '1');

$partnerRow = db()->query("SELECT name FROM users WHERE role = 'partner' LIMIT 1")->fetch();
$partnerName = $partnerRow ? (string)$partnerRow['name'] : 'Mi Amor';

$adminRow = db()->query("SELECT name FROM users WHERE role = 'admin' LIMIT 1")->fetch();
$adminName = $adminRow ? (string)$adminRow['name'] : '';

// Distribución Bento 6x6 (36 celdas exactas, sin huecos) inspirada en el diseño:
// Cada elemento define el número de día, su tamaño (1x1, 2x1, 1x2, 2x2) y su estilo (cream, red, dark, gold).
$bentoTiles = [
    ['day' => 7,  'size' => '1x1', 'style' => 'cream'],
    ['day' => 15, 'size' => '1x1', 'style' => 'dark'],
    ['day' => 1,  'size' => '2x1', 'style' => 'red'],
    ['day' => 22, 'size' => '1x1', 'style' => 'cream'],
    ['day' => 6,  'size' => '1x1', 'style' => 'red'],

    ['day' => 24, 'size' => '2x2', 'style' => 'gold'],
    ['day' => 4,  'size' => '1x1', 'style' => 'cream'],
    ['day' => 19, 'size' => '1x2', 'style' => 'cream'],
    ['day' => 9,  'size' => '2x1', 'style' => 'red'],

    ['day' => 20, 'size' => '1x1', 'style' => 'dark'],
    ['day' => 18, 'size' => '1x1', 'style' => 'cream'],
    ['day' => 2,  'size' => '1x1', 'style' => 'cream'],

    ['day' => 5,  'size' => '1x1', 'style' => 'red'],
    ['day' => 16, 'size' => '1x1', 'style' => 'cream'],
    ['day' => 11, 'size' => '2x1', 'style' => 'red'],
    ['day' => 3,  'size' => '1x2', 'style' => 'dark'],
    ['day' => 23, 'size' => '1x1', 'style' => 'cream'],

    ['day' => 8,  'size' => '1x1', 'style' => 'cream'],
    ['day' => 14, 'size' => '1x1', 'style' => 'red'],
    ['day' => 12, 'size' => '1x2', 'style' => 'dark'],
    ['day' => 17, 'size' => '1x1', 'style' => 'cream'],
    ['day' => 21, 'size' => '1x2', 'style' => 'red'],

    ['day' => 10, 'size' => '2x1', 'style' => 'dark'],
    ['day' => 13, 'size' => '2x1', 'style' => 'cream'],
];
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
      <?php foreach ($bentoTiles as $tile):
        $i = $tile['day'];
        $size = $tile['size'];
        $style = $tile['style'];
      ?>
        <div
          class="gift size-<?= e($size) ?> is-locked"
          data-day="<?= $i ?>"
          data-style="<?= e($style) ?>"
          role="button"
          tabindex="0"
          aria-label="Regalo del día <?= $i ?>"
        >
          <!-- Interior descubierto cuando el regalo está abierto -->
          <div class="gift-inside">
            <img class="gift-thumb" src="" alt="" hidden>
            <div class="gift-inside-fallback" aria-hidden="true">
              <span class="gift-inside-icon">✨</span>
              <span class="gift-inside-type"></span>
            </div>
            <span class="gift-day-chip">Día <?= $i ?></span>
          </div>

          <!-- Envoltorio cerrado (se rompe al abrir) -->
          <div class="gift-wrap" aria-hidden="true">
            <div class="gift-paper"></div>
            <div class="gift-ribbon-v"></div>
            <div class="gift-ribbon-h"></div>
            <div class="gift-bow">
              <span class="bow-loop bow-left"></span>
              <span class="bow-loop bow-right"></span>
              <span class="bow-knot"></span>
            </div>
            <?php if ($i === 24): ?>
              <span class="gift-grand-badge">EL GRAN DÍA</span>
              <span class="gift-gold-stars">✦</span>
            <?php endif; ?>
            <div class="gift-number"><?= $i ?></div>
            <div class="gift-status-label"></div>
          </div>
        </div>
      <?php endforeach; ?>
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
