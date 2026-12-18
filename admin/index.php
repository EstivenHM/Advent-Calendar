<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/day_types.php';

$admin = require_role('admin');

$stmt = db()->query(
    'SELECT d.day_number, d.content_type, d.title, d.description, d.image_path, d.video_path, d.content_data, d.updated_at, o.opened_at
     FROM days d
     LEFT JOIN openings o ON o.day_number = d.day_number
     ORDER BY d.day_number ASC'
);
$days = $stmt->fetchAll();

$withContent = 0;
$openedCount = 0;
foreach ($days as $d) {
    if (day_has_content($d)) {
        $withContent++;
    }
    if (!empty($d['opened_at'])) {
        $openedCount++;
    }
}

$startDate = get_setting('start_date', '2026-12-01');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1f060a">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title>Panel Admin · Calendario de Adviento 🎄</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎄</text></svg>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-page" data-toggle-url="<?= e(base_url('api/admin_toggle.php')) ?>">
  <header class="admin-header">
    <div class="admin-header-inner">
      <div>
        <h1>Panel Admin 🎄</h1>
        <p class="admin-sub">Hola, <?= e($admin['name']) ?> · Inicio: <?= e($startDate) ?></p>
      </div>
      <nav class="admin-nav">
        <a class="btn btn-gold btn-sm" href="<?= e(base_url('calendar.php?preview=1')) ?>">🎁 Probar calendario</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(base_url('admin/store.php')) ?>">🛍️ Tienda / Instancias</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(base_url('admin/settings.php')) ?>">⚙️ Configuración</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(base_url('logout.php')) ?>">Salir</a>
      </nav>
    </div>
  </header>

  <main class="admin-container">
    <section class="stats-bar" aria-label="Resumen">
      <div class="stat-pill">
        <span class="stat-num"><?= $withContent ?> / 24</span>
        <span class="stat-label">Con contenido</span>
      </div>
      <div class="stat-pill">
        <span class="stat-num"><?= $openedCount ?> / 24</span>
        <span class="stat-label">Abiertos por ella</span>
      </div>
    </section>

    <section class="days-grid" aria-label="Lista de 24 días">
      <?php foreach ($days as $d):
        $num = (int)$d['day_number'];
        $hasContent = day_has_content($d);
        $isOpened = !empty($d['opened_at']);
        $meta = day_type_meta($d['content_type'] ?? 'photo');
        $isFinale = ($num === 24);
      ?>
        <article class="day-card <?= $isOpened ? 'is-opened' : '' ?> <?= $isFinale ? 'is-finale' : '' ?>" data-day="<?= $num ?>">
          <div class="day-card-media">
            <span class="day-badge <?= $isFinale ? 'day-badge-gold' : '' ?>">
              <?= $isFinale ? 'Día 24 ✨' : 'Día ' . $num ?>
            </span>
            <?php if (!empty($d['image_path'])): ?>
              <img src="<?= e(base_url((string)$d['image_path'])) ?>" alt="Día <?= $num ?>" loading="lazy">
            <?php elseif (!empty($d['video_path'])): ?>
              <div class="day-placeholder day-placeholder-type">
                <span>🎬</span>
                <small>Video cargado</small>
              </div>
            <?php else: ?>
              <div class="day-placeholder"><?= $hasContent ? $meta['icon'] : '🎁' ?></div>
            <?php endif; ?>
          </div>

          <div class="day-card-body">
            <h2 class="day-title"><?= $d['title'] ? e((string)$d['title']) : '<span class="muted">Sin título</span>' ?></h2>
            <div class="day-tags">
              <span class="tag tag-type"><?= $meta['icon'] ?> <?= e($meta['short_label']) ?></span>
              <span class="tag <?= $hasContent ? 'tag-ok' : 'tag-empty' ?>">
                <?= $hasContent ? 'Listo' : 'Vacío' ?>
              </span>
              <span class="tag tag-state <?= $isOpened ? 'tag-opened' : 'tag-closed' ?>">
                <?= $isOpened ? 'Abierto' : 'Cerrado' ?>
              </span>
            </div>

            <div class="day-actions">
              <a class="btn btn-gold btn-sm" href="<?= e(base_url('admin/edit.php?day=' . $num)) ?>">Editar</a>
              <button
                type="button"
                class="btn btn-ghost btn-sm js-toggle-open"
                data-day="<?= $num ?>"
                data-action="<?= $isOpened ? 'close' : 'open' ?>"
              >
                <?= $isOpened ? 'Cerrar regalo' : 'Abrir regalo' ?>
              </button>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </section>
  </main>

  <div class="toast" id="toast" role="status" aria-live="polite"></div>

  <script src="<?= e(base_url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
