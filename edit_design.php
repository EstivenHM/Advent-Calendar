<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/store_designs.php';

start_app_session();

$rawToken = trim((string)($_GET['token'] ?? ''));
$design = $rawToken !== '' ? find_design_by_edit_token($rawToken) : null;

if (!$design || is_design_expired($design)) {
    http_response_code($design ? 410 : 404);
    ?>
    <!doctype html>
    <html lang="es">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <meta name="theme-color" content="#1c0508">
      <title>Enlace de edición no válido · Calendario de Adviento</title>
      <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
      <link rel="stylesheet" href="<?= e(base_url('assets/css/pin.css')) ?>">
    </head>
    <body class="pin-page">
      <main class="pin-card">
        <div class="pin-badge">🔒</div>
        <h1><?= $design ? 'Diseño expirado' : 'Enlace no válido' ?></h1>
        <p class="pin-subtitle">
          <?= $design
              ? 'El periodo de actividad de este calendario ha terminado.'
              : 'Este enlace privado de edición no existe o fue reemplazado por uno nuevo.' ?>
        </p>
        <a class="btn btn-gold btn-block" href="<?= e(base_url(recover_path())) ?>">🔑 Recuperar mi enlace por correo</a>
      </main>
    </body>
    </html>
    <?php
    exit;
}

$designId = (int)$design['id'];
// Autorizar vista previa segura en sesión sin exponer el token en la URL pública
$_SESSION['buyer_preview_design_id'] = $designId;

$custom = decode_design_custom_data($design['custom_data_json'] ?? null);
$isPublished = !empty($design['is_published']);
$publicSlug = (string)$design['public_share_slug'];
$publicUrl = absolute_url(design_public_path($publicSlug));
$previewUrl = base_url('view.php?slug=' . rawurlencode($publicSlug) . '&preview=1');

$editDay = isset($_GET['day']) ? (int)$_GET['day'] : 0;
if ($editDay < 0 || $editDay > 24) {
    $editDay = 0;
}

$types = day_content_types();
$withContent = 0;
for ($i = 1; $i <= 24; $i++) {
    if (instance_day_has_content($custom['days'][(string)$i] ?? [])) {
        $withContent++;
    }
}

$commonTimezones = [
    'America/Mexico_City',
    'America/Monterrey',
    'America/Tijuana',
    'America/Bogota',
    'America/Lima',
    'America/Santiago',
    'America/Argentina/Buenos_Aires',
    'America/New_York',
    'America/Los_Angeles',
    'Europe/Madrid',
];
$tz = (string)($custom['timezone'] ?? 'America/Mexico_City');
if (!in_array($tz, $commonTimezones, true)) {
    array_unshift($commonTimezones, $tz);
}

$waText = rawurlencode('Te preparé un Calendario de Adviento especial 🎄❤️ Ábrelo aquí: ' . $publicUrl);
$waUrl = 'https://wa.me/?text=' . $waText;

$baseEditSelf = base_url(design_edit_path($rawToken));
$sep = str_contains($baseEditSelf, '?') ? '&' : '?';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1c0508">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="robots" content="noindex, nofollow">
  <title>Editor Privado · <?= e((string)$design['product_name']) ?></title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎄</text></svg>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/admin.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/store.css')) ?>">
</head>
<body
  class="admin-page"
  data-save-url="<?= e(base_url('api/design_save.php')) ?>"
  data-edit-token="<?= e($rawToken) ?>"
>
  <div class="private-edit-banner" role="alert">
    🔒 <strong>ENLACE PRIVADO DE EDICIÓN (NO COMPARTIR)</strong> · Esta dirección es solo para ti. Para enviar el regalo a tu pareja, usa el botón verde de abajo.
  </div>

  <header class="admin-header">
    <div class="admin-header-inner">
      <div>
        <h1>Tu Calendario Personalizado 🎄</h1>
        <p class="admin-sub">
          Pedido <strong><?= e((string)$design['order_id']) ?></strong> · <?= $withContent ?> / 24 días listos
          <?php if (!empty($design['expires_at'])): ?>
            · Activo hasta <?= e(substr((string)$design['expires_at'], 0, 10)) ?>
          <?php endif; ?>
        </p>
      </div>
      <nav class="admin-nav">
        <a class="btn btn-gold btn-sm" href="<?= e($previewUrl) ?>" target="_blank" rel="noopener">👀 Vista previa</a>
      </nav>
    </div>
  </header>

  <main class="admin-container">
    <!-- Tarjeta destacada del ENLACE PÚBLICO PARA REGALAR -->
    <section class="share-box <?= $isPublished ? '' : 'is-draft' ?>" id="share-box">
      <div class="share-box-head">
        <h2>🎁 Enlace para regalar a <?= e((string)$custom['partner_name']) ?></h2>
        <span class="share-status-pill <?= $isPublished ? 'is-published' : 'is-draft' ?>" id="publish-pill">
          <?= $isPublished ? '🟢 Publicado · Visible para tu pareja' : '🟡 Borrador · Enlace bloqueado hasta publicar' ?>
        </span>
      </div>
      <p class="share-box-desc" id="publish-desc">
        <?= $isPublished
            ? 'Tu calendario ya está activo. Copia este enlace seguro (solo lectura) o envíalo directo por WhatsApp.'
            : 'Mientras esté en borrador, nadie puede verlo. Cuando termines de editar, presiona "Publicar y activar enlace".' ?>
      </p>

      <div class="share-url-row">
        <input type="text" class="share-url-input" id="public-url-input" value="<?= e($publicUrl) ?>" readonly aria-label="Enlace público para regalar">
        <button type="button" class="btn btn-emerald" id="copy-public-btn">📋 Copiar enlace para enviar</button>
        <a class="btn btn-whatsapp" id="whatsapp-share-btn" href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer">💬 Enviar por WhatsApp</a>
      </div>

      <div class="share-actions">
        <button
          type="button"
          class="btn <?= $isPublished ? 'btn-ghost' : 'btn-gold' ?> btn-sm"
          id="toggle-publish-btn"
          data-published="<?= $isPublished ? '1' : '0' ?>"
        >
          <?= $isPublished ? 'Pasar a borrador (ocultar temporalmente)' : '🚀 Publicar y activar enlace' ?>
        </button>
        <a class="btn btn-ghost btn-sm" href="<?= e($previewUrl) ?>" target="_blank" rel="noopener">👀 Probar cómo se ve</a>
      </div>
    </section>

    <?php if ($editDay >= 1 && $editDay <= 24):
      $dayEntry = $custom['days'][(string)$editDay] ?? [];
      $currentType = normalize_content_type($dayEntry['content_type'] ?? 'photo');
      $cdata = is_array($dayEntry['content_data'] ?? null) ? $dayEntry['content_data'] : [];
      $fiveItems = is_array($cdata['items'] ?? null) ? $cdata['items'] : [];
      $prevDay = $editDay > 1 ? $editDay - 1 : null;
      $nextDay = $editDay < 24 ? $editDay + 1 : null;
    ?>
      <div class="admin-narrow" style="margin: 0 auto;">
        <div class="day-pager">
          <a class="btn btn-ghost btn-sm" href="<?= e($baseEditSelf) ?>">← Ver los 24 días</a>
          <div style="display:flex;gap:0.45rem;">
            <?php if ($prevDay): ?>
              <a class="btn btn-ghost btn-sm" href="<?= e($baseEditSelf . $sep . 'day=' . $prevDay) ?>">← Día <?= $prevDay ?></a>
            <?php endif; ?>
            <?php if ($nextDay): ?>
              <a class="btn btn-ghost btn-sm" href="<?= e($baseEditSelf . $sep . 'day=' . $nextDay) ?>">Día <?= $nextDay ?> →</a>
            <?php endif; ?>
          </div>
        </div>

        <form id="buyer-day-form" class="editor-card" enctype="multipart/form-data">
          <input type="hidden" name="day" value="<?= $editDay ?>">
          <h2 style="margin:0;font-family:var(--font-serif);color:var(--gold-bright);">
            Editando Día <?= $editDay ?> de 24 <?= $editDay === 24 ? '✨ (El Gran Día Dorado)' : '🎁' ?>
          </h2>

          <div class="form-group">
            <label>Tipo de regalo</label>
            <div class="type-selector" id="type-selector" role="radiogroup">
              <?php foreach ($types as $key => $meta): ?>
                <label class="type-option <?= $key === $currentType ? 'is-selected' : '' ?>">
                  <input type="radio" name="content_type" value="<?= e($key) ?>" <?= $key === $currentType ? 'checked' : '' ?>>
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
            <input id="title" name="title" type="text" maxlength="120" value="<?= e((string)($dayEntry['title'] ?? '')) ?>">
          </div>

          <div class="type-fields" data-for="voucher" hidden>
            <div class="form-group">
              <label for="voucher_valid">Condiciones o vigencia del vale</label>
              <input id="voucher_valid" name="voucher_valid" type="text" maxlength="160" value="<?= e((string)($cdata['voucher_valid'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label for="voucher_code">Código del ticket (opcional)</label>
              <input id="voucher_code" name="voucher_code" type="text" maxlength="40" value="<?= e((string)($cdata['voucher_code'] ?? '')) ?>">
            </div>
          </div>

          <div class="type-fields" data-for="song" hidden>
            <div class="form-group">
              <label for="song_artist">Artista / Banda</label>
              <input id="song_artist" name="song_artist" type="text" maxlength="120" value="<?= e((string)($cdata['song_artist'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label for="song_url">Enlace de la canción (Spotify, YouTube, Apple Music...)</label>
              <input id="song_url" name="song_url" type="url" maxlength="500" placeholder="https://open.spotify.com/track/..." value="<?= e((string)($cdata['song_url'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label for="song_btn_label">Texto del botón (opcional)</label>
              <input id="song_btn_label" name="song_btn_label" type="text" maxlength="60" placeholder="Escuchar canción 🎧" value="<?= e((string)($cdata['song_btn_label'] ?? '')) ?>">
            </div>
          </div>

          <div class="type-fields" data-for="five_things" hidden>
            <div class="five-items-list">
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <div class="form-group">
                  <label for="five_item_<?= $i ?>">❤️ Razón #<?= $i ?></label>
                  <input id="five_item_<?= $i ?>" name="five_item_<?= $i ?>" type="text" maxlength="260" value="<?= e((string)($fiveItems[$i - 1] ?? '')) ?>">
                </div>
              <?php endfor; ?>
            </div>
          </div>

          <div class="type-fields" data-for="riddle" hidden>
            <div class="form-group">
              <label for="riddle_correct">✅ Respuesta correcta</label>
              <input id="riddle_correct" name="riddle_correct" type="text" maxlength="160" value="<?= e((string)($cdata['riddle_correct'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label for="riddle_wrong_1">❌ Respuesta falsa 1</label>
              <input id="riddle_wrong_1" name="riddle_wrong_1" type="text" maxlength="160" value="<?= e((string)($cdata['riddle_wrong_1'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label for="riddle_wrong_2">❌ Respuesta falsa 2</label>
              <input id="riddle_wrong_2" name="riddle_wrong_2" type="text" maxlength="160" value="<?= e((string)($cdata['riddle_wrong_2'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label for="riddle_success_msg">🎉 Mensaje al acertar</label>
              <textarea id="riddle_success_msg" name="riddle_success_msg" rows="3"><?= e((string)($cdata['riddle_success_msg'] ?? '')) ?></textarea>
            </div>
          </div>

          <div class="type-fields" data-for="surprise" hidden>
            <div class="form-group">
              <label for="surprise_badge">Etiqueta del vale (opcional)</label>
              <input id="surprise_badge" name="surprise_badge" type="text" maxlength="50" value="<?= e((string)($cdata['surprise_badge'] ?? '')) ?>">
            </div>
            <div class="form-group">
              <label for="surprise_hint">Pista secreta (se destapa con botón)</label>
              <textarea id="surprise_hint" name="surprise_hint" rows="3"><?= e((string)($cdata['surprise_hint'] ?? '')) ?></textarea>
            </div>
          </div>

          <div class="type-fields" data-for="letter" hidden>
            <div class="form-group">
              <label for="letter_greeting">Saludo inicial</label>
              <input id="letter_greeting" name="letter_greeting" type="text" maxlength="120" value="<?= e((string)($cdata['letter_greeting'] ?? '')) ?>">
            </div>
          </div>

          <div class="form-group">
            <label for="description" id="label-description">Descripción / mensaje</label>
            <textarea id="description" name="description" rows="6"><?= e((string)($dayEntry['description'] ?? '')) ?></textarea>
          </div>

          <div class="type-fields" data-for="letter" hidden>
            <div class="form-group">
              <label for="letter_signature">Firma al final</label>
              <input id="letter_signature" name="letter_signature" type="text" maxlength="160" value="<?= e((string)($cdata['letter_signature'] ?? '')) ?>">
            </div>
          </div>

          <div class="type-fields" data-for="video" hidden>
            <div class="form-group">
              <label for="video">Minivideo (MP4, WebM o MOV · máx. 30 seg / 35 MB)</label>
              <input id="video" name="video" type="file" accept="video/mp4,video/webm,video/quicktime">
              <p class="video-duration-note muted" id="video-duration-note"></p>
              <div class="video-preview-wrap">
                <?php if (!empty($dayEntry['video_path'])): ?>
                  <video id="video-preview" src="<?= e(base_url((string)$dayEntry['video_path'])) ?>" controls playsinline preload="metadata"></video>
                <?php else: ?>
                  <video id="video-preview" src="" controls playsinline preload="metadata" hidden></video>
                  <p class="muted" id="no-video-text">Sin video cargado todavía.</p>
                <?php endif; ?>
              </div>
              <?php if (!empty($dayEntry['video_path'])): ?>
                <label class="checkbox-row">
                  <input type="checkbox" id="remove_video" name="remove_video" value="1">
                  <span>Quitar video actual al guardar</span>
                </label>
              <?php endif; ?>
            </div>
          </div>

          <div class="form-group" id="image-section">
            <label for="image" id="label-image">Foto (JPG, PNG o WebP)</label>
            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
            <div class="image-preview-wrap">
              <?php if (!empty($dayEntry['image_path'])): ?>
                <img id="image-preview" src="<?= e(base_url((string)$dayEntry['image_path'])) ?>" alt="Vista previa">
              <?php else: ?>
                <img id="image-preview" src="" alt="Vista previa" hidden>
                <p class="muted" id="no-image-text">Sin foto cargada todavía.</p>
              <?php endif; ?>
            </div>
            <div class="rotate-controls" id="rotate-controls" <?= empty($dayEntry['image_path']) ? 'hidden' : '' ?>>
              <button type="button" class="btn btn-ghost btn-sm" id="rotate-left-btn">↺ Girar izquierda</button>
              <button type="button" class="btn btn-ghost btn-sm" id="rotate-right-btn">↻ Girar derecha</button>
              <span class="rotate-label" id="rotate-label">0°</span>
            </div>
            <?php if (!empty($dayEntry['image_path'])): ?>
              <label class="checkbox-row">
                <input type="checkbox" id="remove_image" name="remove_image" value="1">
                <span>Quitar foto actual al guardar</span>
              </label>
            <?php endif; ?>
          </div>

          <div class="editor-actions">
            <button type="submit" class="btn btn-gold" id="save-btn">Guardar Día <?= $editDay ?></button>
            <a class="btn btn-ghost" href="<?= e($baseEditSelf) ?>">Volver a los 24 días</a>
          </div>
          <p class="form-status" id="form-status" role="status" aria-live="polite"></p>
        </form>
      </div>
    <?php else: ?>
      <div class="store-tabs" role="tablist">
        <button type="button" class="store-tab-btn is-active" data-tab="days">🎁 Los 24 regalos (<?= $withContent ?>/24)</button>
        <button type="button" class="store-tab-btn" data-tab="settings">⚙️ Nombres y fechas</button>
      </div>

      <section class="store-panel" id="panel-days">
        <div class="days-grid">
          <?php for ($num = 1; $num <= 24; $num++):
            $d = $custom['days'][(string)$num] ?? [];
            $hasContent = instance_day_has_content($d);
            $meta = day_type_meta($d['content_type'] ?? 'photo');
            $isFinale = ($num === 24);
          ?>
            <article class="day-card <?= $isFinale ? 'is-finale' : '' ?>">
              <div class="day-card-media">
                <span class="day-badge <?= $isFinale ? 'day-badge-gold' : '' ?>">
                  <?= $isFinale ? 'Día 24 ✨' : 'Día ' . $num ?>
                </span>
                <?php if (!empty($d['image_path'])): ?>
                  <img src="<?= e(base_url((string)$d['image_path'])) ?>" alt="Día <?= $num ?>" loading="lazy">
                <?php elseif (!empty($d['video_path'])): ?>
                  <div class="day-placeholder day-placeholder-type"><span>🎬</span><small>Video cargado</small></div>
                <?php else: ?>
                  <div class="day-placeholder"><?= $hasContent ? $meta['icon'] : '🎁' ?></div>
                <?php endif; ?>
              </div>
              <div class="day-card-body">
                <h2 class="day-title"><?= !empty($d['title']) ? e((string)$d['title']) : '<span class="muted">Sin título</span>' ?></h2>
                <div class="day-tags">
                  <span class="tag tag-type"><?= $meta['icon'] ?> <?= e($meta['short_label']) ?></span>
                  <span class="tag <?= $hasContent ? 'tag-ok' : 'tag-empty' ?>">
                    <?= $hasContent ? 'Listo' : 'Vacío' ?>
                  </span>
                </div>
                <div class="day-actions">
                  <a class="btn btn-gold btn-sm btn-block" href="<?= e($baseEditSelf . $sep . 'day=' . $num) ?>">Editar Día <?= $num ?></a>
                </div>
              </div>
            </article>
          <?php endfor; ?>
        </div>
      </section>

      <section class="store-panel" id="panel-settings" hidden>
        <form id="buyer-settings-form" class="editor-card admin-narrow" style="margin:0 auto;">
          <div class="form-group">
            <label for="partner_name">Nombre de tu pareja (aparece en "Para ___ ❤️")</label>
            <input id="partner_name" name="partner_name" type="text" maxlength="60" required value="<?= e((string)$custom['partner_name']) ?>">
          </div>
          <div class="form-group">
            <label for="sender_name">Tu nombre (aparece en "· Con cariño, ___ ·")</label>
            <input id="sender_name" name="sender_name" type="text" maxlength="60" placeholder="Ej. Marcos" value="<?= e((string)$custom['sender_name']) ?>">
          </div>
          <div class="form-group">
            <label for="dedication">Frase de dedicatoria arriba del calendario</label>
            <input id="dedication" name="dedication" type="text" maxlength="220" value="<?= e((string)$custom['dedication']) ?>">
          </div>
          <div class="form-group">
            <label for="start_date">Fecha de inicio (Día 1)</label>
            <input id="start_date" name="start_date" type="date" required value="<?= e((string)$custom['start_date']) ?>">
          </div>
          <div class="form-group">
            <label for="timezone">Zona horaria</label>
            <select id="timezone" name="timezone">
              <?php foreach ($commonTimezones as $tzOpt): ?>
                <option value="<?= e($tzOpt) ?>" <?= $tzOpt === $tz ? 'selected' : '' ?>><?= e($tzOpt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <label class="checkbox-row">
            <input type="checkbox" name="allow_catch_up" value="1" <?= !empty($custom['allow_catch_up']) ? 'checked' : '' ?>>
            <span>Permitir abrir días pasados que no se abrieron a tiempo</span>
          </label>
          <div class="editor-actions">
            <button type="submit" class="btn btn-gold" id="save-settings-btn">Guardar datos generales</button>
          </div>
          <p class="form-status" id="settings-status" role="status" aria-live="polite"></p>
        </form>
      </section>
    <?php endif; ?>
  </main>

  <div class="toast" id="toast" role="status" aria-live="polite"></div>

  <script src="<?= e(base_url('assets/js/image-resize.js')) ?>" defer></script>
  <script src="<?= e(base_url('assets/js/buyer-editor.js')) ?>" defer></script>
</body>
</html>
