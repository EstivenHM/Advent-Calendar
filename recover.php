<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/store_designs.php';

start_app_session();

$errors = [];
$done = false;
$devLinks = [];
$emailInput = trim((string)($_POST['buyer_email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token de seguridad inválido. Recarga la página e intenta de nuevo.';
    } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Por favor escribe un correo electrónico válido.';
    } else {
        $pdo = db();
        $ip = client_ip();
        $emailNorm = mb_strtolower($emailInput);

        // Rate limit: máx. 5 solicitudes por IP en 15 minutos
        $rl = $pdo->prepare(
            'SELECT COUNT(*) FROM design_recovery_requests
             WHERE ip = :ip AND requested_at >= (NOW() - INTERVAL 15 MINUTE)'
        );
        $rl->execute([':ip' => $ip]);
        if ((int)$rl->fetchColumn() >= 5) {
            $errors[] = 'Demasiados intentos recientes. Espera 15 minutos e intenta de nuevo.';
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO design_recovery_requests (ip, buyer_email, requested_at) VALUES (:ip, :email, NOW())'
            );
            $ins->execute([':ip' => $ip, ':email' => $emailNorm]);

            $stmt = $pdo->prepare(
                'SELECT id, order_id, public_share_slug, expires_at
                 FROM client_designs
                 WHERE buyer_email = :email
                 ORDER BY created_at DESC'
            );
            $stmt->execute([':email' => $emailNorm]);
            $rows = $stmt->fetchAll();

            $generated = [];
            foreach ($rows as $row) {
                if (is_design_expired($row)) {
                    continue;
                }
                // Genera token nuevo e invalida automáticamente el anterior
                $newToken = rotate_design_edit_token((int)$row['id']);
                $generated[] = [
                    'order_id'   => (string)$row['order_id'],
                    'edit_url'   => absolute_url(design_edit_path($newToken)),
                    'public_url' => absolute_url(design_public_path((string)$row['public_share_slug'])),
                ];
            }

            if ($generated) {
                $bodyLines = [
                    "Hola,",
                    "",
                    "Solicitaste recuperar tu enlace privado de edición. Por seguridad, tu enlace anterior fue invalidado y se generó uno nuevo:",
                    "",
                ];
                foreach ($generated as $g) {
                    $bodyLines[] = "Pedido: " . $g['order_id'];
                    $bodyLines[] = "Enlace PRIVADO de edición (NO compartir): " . $g['edit_url'];
                    $bodyLines[] = "Enlace PÚBLICO para regalar: " . $g['public_url'];
                    $bodyLines[] = "";
                }
                $bodyLines[] = "Si no solicitaste esto, puedes ignorar este correo.";

                $cfg = app_config();
                $from = (string)($cfg['mail_from'] ?? ('no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost')));
                $headers = "From: {$from}\r\nContent-Type: text/plain; charset=UTF-8\r\n";
                @mail($emailNorm, 'Tu nuevo enlace privado de edición · Calendario de Adviento', implode("\r\n", $bodyLines), $headers);

                if (($cfg['app_env'] ?? 'production') === 'development') {
                    $devLinks = $generated;
                }
            }

            $done = true;
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1c0508">
  <title>Recuperar enlace de edición · Calendario de Adviento</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🔑</text></svg>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/pin.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/store.css')) ?>">
</head>
<body class="pin-page">
  <main class="pin-card setup-card">
    <div class="pin-badge">🔑</div>
    <h1>Recuperar enlace privado</h1>
    <p class="pin-subtitle">
      Ingresa el correo con el que realizaste tu compra. Generaremos un enlace privado nuevo (el anterior dejará de funcionar por seguridad).
    </p>

    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert">
        <?php foreach ($errors as $err): ?>
          <p><?= e($err) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($done): ?>
      <div class="alert alert-success" role="status">
        Si existe una compra activa asociada a <strong><?= e($emailInput) ?></strong>, hemos generado un nuevo enlace privado y lo enviamos a tu correo.
      </div>

      <?php if ($devLinks): ?>
        <div class="created-links-box" style="text-align:left;">
          <h3>🛠️ Modo desarrollo (XAMPP / local)</h3>
          <p style="margin:0 0 0.5rem;font-size:0.84rem;">En local no hay servidor SMTP; aquí tienes tu nuevo enlace generado:</p>
          <?php foreach ($devLinks as $item): ?>
            <p style="margin:0.4rem 0 0.15rem;font-size:0.84rem;"><strong>Pedido <?= e($item['order_id']) ?>:</strong></p>
            <code><a href="<?= e($item['edit_url']) ?>"><?= e($item['edit_url']) ?></a></code>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <a class="btn btn-ghost btn-block" href="<?= e(base_url('index.php')) ?>">← Volver al inicio</a>
    <?php else: ?>
      <form method="post" class="setup-form" autocomplete="on">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <div class="field">
          <label for="buyer_email">Correo de compra</label>
          <input
            id="buyer_email"
            name="buyer_email"
            type="email"
            required
            maxlength="190"
            placeholder="tu-correo@ejemplo.com"
            value="<?= e($emailInput) ?>"
          >
        </div>
        <button type="submit" class="btn btn-gold btn-block">Generar y enviar nuevo enlace</button>
        <a class="btn btn-ghost btn-block" href="<?= e(base_url('index.php')) ?>">← Volver</a>
      </form>
    <?php endif; ?>
  </main>
</body>
</html>
