<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$dayNum = isset($_GET['day']) ? (int)$_GET['day'] : 1;
if ($dayNum < 1 || $dayNum > 24) {
    redirect_to('admin/index.php');
}

$stmt = db()->prepare('SELECT day_number, title, description, image_path FROM days WHERE day_number = :day');
$stmt->execute([':day' => $dayNum]);
$day = $stmt->fetch();

if (!$day) {
    redirect_to('admin/index.php');
}

$prevDay = $dayNum > 1 ? $dayNum - 1 : null;
$nextDay = $dayNum < 24 ? $dayNum + 1 : null;
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b1628">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title>Editar Día <?= $dayNum ?> · Panel Admin</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎄</text></svg>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-page" data-save-url="<?= e(base_url('api/admin_save_day.php')) ?>">
  <header class="admin-header">
    <div class="admin-header-inner">
      <div>
        <h1>Día <?= $dayNum ?> de 24 🎁</h1>
        <p class="admin-sub">Sube una foto y escribe el mensaje sorpresa</p>
      </div>
      <nav class="admin-nav">
        <a class="btn btn-ghost btn-sm" href="<?= e(base_url('admin/index.php')) ?>">← Volver al panel</a>
      </nav>
    </div>
  </header>

  <main class="admin-container admin-narrow">
    <div class="day-pager">
      <?php if ($prevDay): ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(base_url('admin/edit.php?day=' . $prevDay)) ?>">← Día <?= $prevDay ?></a>
      <?php else: ?>
        <span></span>
      <?php endif; ?>
      <?php if ($nextDay): ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(base_url('admin/edit.php?day=' . $nextDay)) ?>">Día <?= $nextDay ?> →</a>
      <?php endif; ?>
    </div>

    <form id="day-edit-form" class="editor-card" enctype="multipart/form-data">
      <input type="hidden" name="day" value="<?= $dayNum ?>">

      <div class="form-group">
        <label for="title">Título del día</label>
        <input
          id="title"
          name="title"
          type="text"
          maxlength="120"
          placeholder="Ej. Nuestra primera foto juntos ❤️"
          value="<?= e($day['title']) ?>"
        >
      </div>

      <div class="form-group">
        <label for="description">Descripción / mensaje</label>
        <textarea
          id="description"
          name="description"
          rows="6"
          placeholder="Escribe algo bonito para este día..."
        ><?= e($day['description']) ?></textarea>
      </div>

      <div class="form-group">
        <label for="image">Foto (JPG, PNG o WebP · se optimiza automáticamente)</label>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">

        <div class="image-preview-wrap" id="preview-wrap">
          <?php if (!empty($day['image_path'])): ?>
            <img id="image-preview" src="<?= e(base_url($day['image_path'])) ?>" alt="Vista previa">
          <?php else: ?>
            <img id="image-preview" src="" alt="Vista previa" hidden>
            <p class="muted" id="no-image-text">Sin foto cargada todavía.</p>
          <?php endif; ?>
        </div>

        <div class="rotate-controls" id="rotate-controls" <?= empty($day['image_path']) ? 'hidden' : '' ?>>
          <button type="button" class="btn btn-ghost btn-sm" id="rotate-left-btn">↺ Girar izquierda</button>
          <button type="button" class="btn btn-ghost btn-sm" id="rotate-right-btn">↻ Girar derecha</button>
          <span class="rotate-label" id="rotate-label">0°</span>
        </div>

        <?php if (!empty($day['image_path'])): ?>
          <label class="checkbox-row" id="remove-image-row">
            <input type="checkbox" id="remove_image" name="remove_image" value="1">
            <span>Quitar foto actual al guardar</span>
          </label>
        <?php endif; ?>
      </div>

      <div class="editor-actions">
        <button type="submit" class="btn btn-gold" id="save-btn">Guardar cambios</button>
        <a class="btn btn-ghost" href="<?= e(base_url('admin/index.php')) ?>">Cancelar</a>
      </div>

      <p class="form-status" id="form-status" role="status" aria-live="polite"></p>
    </form>
  </main>

  <div class="toast" id="toast" role="status" aria-live="polite"></div>

  <script src="<?= e(base_url('assets/js/image-resize.js')) ?>" defer></script>
  <script src="<?= e(base_url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
