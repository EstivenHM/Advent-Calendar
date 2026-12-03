<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/day_types.php';

require_role('admin');

$dayNum = isset($_GET['day']) ? (int)$_GET['day'] : 1;
if ($dayNum < 1 || $dayNum > 24) {
    redirect_to('admin/index.php');
}

$stmt = db()->prepare(
    'SELECT day_number, content_type, title, description, image_path, video_path, content_data
     FROM days WHERE day_number = :day'
);
$stmt->execute([':day' => $dayNum]);
$day = $stmt->fetch();

if (!$day) {
    redirect_to('admin/index.php');
}

$types = day_content_types();
$currentType = normalize_content_type($day['content_type'] ?? 'photo');
$cdata = decode_content_data($day['content_data'] ?? null);
$fiveItems = is_array($cdata['items'] ?? null) ? $cdata['items'] : [];

$prevDay = $dayNum > 1 ? $dayNum - 1 : null;
$nextDay = $dayNum < 24 ? $dayNum + 1 : null;
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1f060a">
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
        <h1>Día <?= $dayNum ?> de 24 <?= $dayNum === 24 ? '✨' : '🎁' ?></h1>
        <p class="admin-sub">Elige el tipo de sorpresa y personaliza el contenido</p>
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
        <label>Tipo de regalo</label>
        <div class="type-selector" id="type-selector" role="radiogroup" aria-label="Tipo de regalo">
          <?php foreach ($types as $key => $meta): ?>
            <label class="type-option <?= $key === $currentType ? 'is-selected' : '' ?>">
              <input
                type="radio"
                name="content_type"
                value="<?= e($key) ?>"
                <?= $key === $currentType ? 'checked' : '' ?>
              >
              <span class="type-option-icon"><?= $meta['icon'] ?></span>
              <span class="type-option-label"><?= e($meta['short_label']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
        <p class="type-hint muted" id="type-hint"><?= e($types[$currentType]['hint']) ?></p>
      </div>

      <hr class="admin-divider">

      <div class="form-group">
        <label for="title" id="label-title">Título del día</label>
        <input
          id="title"
          name="title"
          type="text"
          maxlength="120"
          placeholder="Ej. Nuestra primera foto juntos ❤️"
          value="<?= e($day['title']) ?>"
        >
      </div>

      <!-- Campos específicos: VALE POR TICKET -->
      <div class="type-fields" data-for="voucher" hidden>
        <div class="form-group">
          <label for="voucher_valid">Condiciones o vigencia del vale</label>
          <input
            id="voucher_valid"
            name="voucher_valid"
            type="text"
            maxlength="160"
            placeholder="Ej. Válido cualquier día · Sin fecha de caducidad"
            value="<?= e((string)($cdata['voucher_valid'] ?? '')) ?>"
          >
        </div>
        <div class="form-group">
          <label for="voucher_code">Código del ticket (opcional)</label>
          <input
            id="voucher_code"
            name="voucher_code"
            type="text"
            maxlength="40"
            placeholder="Ej. VALE-0<?= $dayNum ?>"
            value="<?= e((string)($cdata['voucher_code'] ?? '')) ?>"
          >
        </div>
      </div>

      <!-- Campos específicos: DEDICATORIA DE CANCIÓN -->
      <div class="type-fields" data-for="song" hidden>
        <div class="form-group">
          <label for="song_artist">Artista / Banda</label>
          <input
            id="song_artist"
            name="song_artist"
            type="text"
            maxlength="120"
            placeholder="Ej. Ed Sheeran"
            value="<?= e((string)($cdata['song_artist'] ?? '')) ?>"
          >
        </div>
        <div class="form-group">
          <label for="song_url">Enlace de la canción (Spotify, YouTube, Apple Music...)</label>
          <input
            id="song_url"
            name="song_url"
            type="url"
            maxlength="500"
            placeholder="https://open.spotify.com/track/..."
            value="<?= e((string)($cdata['song_url'] ?? '')) ?>"
          >
        </div>
        <div class="form-group">
          <label for="song_btn_label">Texto del botón (opcional)</label>
          <input
            id="song_btn_label"
            name="song_btn_label"
            type="text"
            maxlength="60"
            placeholder="Escuchar canción 🎧"
            value="<?= e((string)($cdata['song_btn_label'] ?? '')) ?>"
          >
        </div>
      </div>

      <!-- Campos específicos: 5 COSAS QUE ME ENAMORAN DE TI -->
      <div class="type-fields" data-for="five_things" hidden>
        <div class="five-items-list">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <div class="form-group">
              <label for="five_item_<?= $i ?>">❤️ Razón #<?= $i ?></label>
              <input
                id="five_item_<?= $i ?>"
                name="five_item_<?= $i ?>"
                type="text"
                maxlength="260"
                placeholder="Escribe algo que te enamora de ella..."
                value="<?= e((string)($fiveItems[$i - 1] ?? '')) ?>"
              >
            </div>
          <?php endfor; ?>
        </div>
      </div>

      <!-- Campos específicos: ADIVINANZA -->
      <div class="type-fields" data-for="riddle" hidden>
        <div class="form-group">
          <label for="riddle_correct">✅ Respuesta correcta</label>
          <input
            id="riddle_correct"
            name="riddle_correct"
            type="text"
            maxlength="160"
            placeholder="La respuesta verdadera"
            value="<?= e((string)($cdata['riddle_correct'] ?? '')) ?>"
          >
        </div>
        <div class="form-group">
          <label for="riddle_wrong_1">❌ Respuesta falsa 1</label>
          <input
            id="riddle_wrong_1"
            name="riddle_wrong_1"
            type="text"
            maxlength="160"
            placeholder="Primera opción incorrecta"
            value="<?= e((string)($cdata['riddle_wrong_1'] ?? '')) ?>"
          >
        </div>
        <div class="form-group">
          <label for="riddle_wrong_2">❌ Respuesta falsa 2</label>
          <input
            id="riddle_wrong_2"
            name="riddle_wrong_2"
            type="text"
            maxlength="160"
            placeholder="Segunda opción incorrecta"
            value="<?= e((string)($cdata['riddle_wrong_2'] ?? '')) ?>"
          >
        </div>
        <div class="form-group">
          <label for="riddle_success_msg">🎉 Mensaje que aparece al acertar</label>
          <textarea
            id="riddle_success_msg"
            name="riddle_success_msg"
            rows="3"
            placeholder="¡Acertaste! Eres la mejor ❤️"
          ><?= e((string)($cdata['riddle_success_msg'] ?? '')) ?></textarea>
        </div>
      </div>

      <!-- Campos específicos: VALE POR UNA SORPRESA -->
      <div class="type-fields" data-for="surprise" hidden>
        <div class="form-group">
          <label for="surprise_badge">Etiqueta del vale (opcional)</label>
          <input
            id="surprise_badge"
            name="surprise_badge"
            type="text"
            maxlength="50"
            placeholder="SORPRESA ESPECIAL"
            value="<?= e((string)($cdata['surprise_badge'] ?? '')) ?>"
          >
        </div>
        <div class="form-group">
          <label for="surprise_hint">Pista secreta o instrucciones (se destapa al tocar un botón)</label>
          <textarea
            id="surprise_hint"
            name="surprise_hint"
            rows="3"
            placeholder="Ej. Hoy en la noche busca debajo de tu almohada ✨"
          ><?= e((string)($cdata['surprise_hint'] ?? '')) ?></textarea>
        </div>
      </div>

      <!-- Campos específicos: CARTA -->
      <div class="type-fields" data-for="letter" hidden>
        <div class="form-group">
          <label for="letter_greeting">Saludo inicial</label>
          <input
            id="letter_greeting"
            name="letter_greeting"
            type="text"
            maxlength="120"
            placeholder="Ej. Mi amor,"
            value="<?= e((string)($cdata['letter_greeting'] ?? '')) ?>"
          >
        </div>
      </div>

      <!-- Campo descripción / cuerpo (compartido, cambia etiqueta según el tipo) -->
      <div class="form-group">
        <label for="description" id="label-description">Descripción / mensaje</label>
        <textarea
          id="description"
          name="description"
          rows="6"
          placeholder="Escribe algo bonito para este día..."
        ><?= e($day['description']) ?></textarea>
      </div>

      <!-- Firma de la carta (debajo del cuerpo) -->
      <div class="type-fields" data-for="letter" hidden>
        <div class="form-group">
          <label for="letter_signature">Firma al final de la carta</label>
          <input
            id="letter_signature"
            name="letter_signature"
            type="text"
            maxlength="160"
            placeholder="Ej. Con todo mi cariño, siempre tuyo ❤️"
            value="<?= e((string)($cdata['letter_signature'] ?? '')) ?>"
          >
        </div>
      </div>

      <!-- Campos específicos: MINIVIDEO (30 SEG) -->
      <div class="type-fields" data-for="video" hidden>
        <div class="form-group">
          <label for="video">Minivideo (MP4, WebM o MOV · recomendado máx. 30 seg / 35 MB)</label>
          <input id="video" name="video" type="file" accept="video/mp4,video/webm,video/quicktime">
          <p class="video-duration-note muted" id="video-duration-note"></p>

          <div class="video-preview-wrap" id="video-preview-wrap">
            <?php if (!empty($day['video_path'])): ?>
              <video id="video-preview" src="<?= e(base_url((string)$day['video_path'])) ?>" controls playsinline preload="metadata"></video>
            <?php else: ?>
              <video id="video-preview" src="" controls playsinline preload="metadata" hidden></video>
              <p class="muted" id="no-video-text">Sin video cargado todavía.</p>
            <?php endif; ?>
          </div>

          <?php if (!empty($day['video_path'])): ?>
            <label class="checkbox-row" id="remove-video-row">
              <input type="checkbox" id="remove_video" name="remove_video" value="1">
              <span>Quitar video actual al guardar</span>
            </label>
          <?php endif; ?>
        </div>
      </div>

      <!-- Sección de foto (principal para photo, opcional para voucher y song) -->
      <div class="form-group" id="image-section">
        <label for="image" id="label-image">Foto (JPG, PNG o WebP · se optimiza automáticamente)</label>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">

        <div class="image-preview-wrap" id="preview-wrap">
          <?php if (!empty($day['image_path'])): ?>
            <img id="image-preview" src="<?= e(base_url((string)$day['image_path'])) ?>" alt="Vista previa">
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
