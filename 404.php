<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
http_response_code(404);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b1628">
  <title>Página no encontrada · Calendario de Adviento 🎄</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎄</text></svg>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/pin.css')) ?>">
</head>
<body class="pin-page">
  <main class="pin-card">
    <div class="pin-badge">❄️</div>
    <h1>404 · Regalo no encontrado</h1>
    <p class="pin-subtitle">Parece que esta página se perdió en la nieve.</p>
    <a class="btn btn-gold" href="<?= e(base_url('index.php')) ?>">Volver al inicio</a>
  </main>
</body>
</html>
