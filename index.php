<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/store_designs.php';

start_app_session();

if (!has_users_configured()) {
    redirect_to('setup.php');
}

$user = current_user();
if ($user !== null) {
    redirect_to($user['role'] === 'admin' ? 'admin/index.php' : 'calendar.php');
}

$setupOk = isset($_GET['setup']) && $_GET['setup'] === 'ok';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b1628">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title>Calendario de Adviento 🎄</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎄</text></svg>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/pin.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/snow.css')) ?>">
</head>
<body class="pin-page" data-login-url="<?= e(base_url('api/login.php')) ?>">
  <canvas id="snow" aria-hidden="true"></canvas>

  <main class="pin-card" aria-labelledby="pin-title">
    <div class="pin-badge" aria-hidden="true">🎁</div>
    <h1 id="pin-title">Calendario de Adviento</h1>
    <p class="pin-subtitle">Ingresa tu código secreto de 4 dígitos</p>

    <?php if ($setupOk): ?>
      <div class="alert alert-success" role="status">
        ¡PINs guardados! Ya puedes ingresar con tu código.
      </div>
    <?php endif; ?>

    <div class="pin-dots" id="pin-dots" role="group" aria-label="Código PIN de 4 dígitos">
      <span class="pin-dot" data-index="0"></span>
      <span class="pin-dot" data-index="1"></span>
      <span class="pin-dot" data-index="2"></span>
      <span class="pin-dot" data-index="3"></span>
    </div>

    <p class="pin-error" id="pin-error" role="alert" aria-live="polite"></p>

    <div class="keypad" id="keypad" aria-label="Teclado numérico">
      <button type="button" class="key" data-digit="1">1</button>
      <button type="button" class="key" data-digit="2">2</button>
      <button type="button" class="key" data-digit="3">3</button>
      <button type="button" class="key" data-digit="4">4</button>
      <button type="button" class="key" data-digit="5">5</button>
      <button type="button" class="key" data-digit="6">6</button>
      <button type="button" class="key" data-digit="7">7</button>
      <button type="button" class="key" data-digit="8">8</button>
      <button type="button" class="key" data-digit="9">9</button>
      <button type="button" class="key key-action" data-action="clear" aria-label="Limpiar">C</button>
      <button type="button" class="key" data-digit="0">0</button>
      <button type="button" class="key key-action" data-action="back" aria-label="Borrar">⌫</button>
    </div>

    <div class="pin-footer-links" style="margin-top:1.15rem;display:flex;flex-direction:column;gap:0.45rem;">
      <a class="btn btn-gold btn-sm btn-block" href="<?= e(base_url(demo_path())) ?>">✨ Probar Demo Interactiva</a>
      <a class="btn btn-ghost btn-sm btn-block" href="<?= e(base_url(recover_path())) ?>">🔑 ¿Perdiste tu enlace de edición?</a>
    </div>
  </main>

  <button type="button" class="snow-toggle" id="snow-toggle" aria-label="Activar o desactivar nieve" title="Nieve">❄️</button>

  <script src="<?= e(base_url('assets/js/pin.js')) ?>" defer></script>
  <script src="<?= e(base_url('assets/js/snow.js')) ?>" defer></script>
</body>
</html>
