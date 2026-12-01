<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

start_app_session();

if (has_users_configured()) {
    http_response_code(403);
    ?>
    <!doctype html>
    <html lang="es">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <meta name="theme-color" content="#0b1628">
      <title>Configuración bloqueada 🎄</title>
      <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎄</text></svg>">
      <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
      <link rel="stylesheet" href="<?= e(base_url('assets/css/pin.css')) ?>">
    </head>
    <body class="pin-page">
      <main class="pin-card">
        <div class="pin-badge">🔒</div>
        <h1>Configuración completada</h1>
        <p class="pin-subtitle">Los PINs ya fueron creados y este asistente quedó bloqueado por seguridad.</p>
        <a class="btn btn-gold" href="<?= e(base_url('index.php')) ?>">Ir al inicio</a>
      </main>
    </body>
    </html>
    <?php
    exit;
}

$errors = [];
$partnerName = trim((string)($_POST['partner_name'] ?? 'Mi Amor'));
$adminName   = trim((string)($_POST['admin_name'] ?? 'Admin'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token de seguridad inválido. Recarga la página.';
    } else {
        $partnerPin = trim((string)($_POST['partner_pin'] ?? ''));
        $adminPin   = trim((string)($_POST['admin_pin'] ?? ''));

        if ($partnerName === '' || mb_strlen($partnerName) > 50) {
            $errors[] = 'Escribe un nombre válido para tu pareja (máx. 50 caracteres).';
        }
        if ($adminName === '' || mb_strlen($adminName) > 50) {
            $errors[] = 'Escribe un nombre válido para admin (máx. 50 caracteres).';
        }
        if (!preg_match('/^\d{4}$/', $partnerPin)) {
            $errors[] = 'El PIN de ella debe tener exactamente 4 dígitos.';
        }
        if (!preg_match('/^\d{4}$/', $adminPin)) {
            $errors[] = 'El PIN de admin debe tener exactamente 4 dígitos.';
        }
        if ($partnerPin !== '' && $partnerPin === $adminPin) {
            $errors[] = 'Los dos PINs deben ser diferentes.';
        }

        if (!$errors) {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO users (role, name, pin_hash) VALUES (:role, :name, :hash)'
                );
                $stmt->execute([
                    ':role' => 'partner',
                    ':name' => $partnerName,
                    ':hash' => password_hash($partnerPin, PASSWORD_DEFAULT),
                ]);
                $stmt->execute([
                    ':role' => 'admin',
                    ':name' => $adminName,
                    ':hash' => password_hash($adminPin, PASSWORD_DEFAULT),
                ]);
                $pdo->commit();
                redirect_to('index.php?setup=ok');
            } catch (Throwable $ex) {
                $pdo->rollBack();
                $errors[] = 'No se pudieron guardar los PINs. Verifica que las tablas SQL estén importadas.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b1628">
  <title>Configuración inicial · Calendario de Adviento 🎄</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎄</text></svg>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/pin.css')) ?>">
</head>
<body class="pin-page">
  <main class="pin-card setup-card">
    <div class="pin-badge">🎄</div>
    <h1>Configuración inicial</h1>
    <p class="pin-subtitle">Define los dos PINs de 4 dígitos. Una vez guardados, esta pantalla se bloqueará automáticamente.</p>

    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert">
        <?php foreach ($errors as $err): ?>
          <p><?= e($err) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" class="setup-form" autocomplete="off">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

      <div class="field">
        <label for="partner_name">Nombre de ella (sale en "Para ___ ❤️")</label>
        <input id="partner_name" name="partner_name" type="text" maxlength="50" required value="<?= e($partnerName) ?>">
      </div>

      <div class="field">
        <label for="partner_pin">PIN de ella (4 dígitos)</label>
        <input id="partner_pin" name="partner_pin" type="password" inputmode="numeric" pattern="\d{4}" maxlength="4" required placeholder="••••">
      </div>

      <hr class="divider">

      <div class="field">
        <label for="admin_name">Tu nombre (Admin)</label>
        <input id="admin_name" name="admin_name" type="text" maxlength="50" required value="<?= e($adminName) ?>">
      </div>

      <div class="field">
        <label for="admin_pin">Tu PIN de admin (4 dígitos, distinto al de ella)</label>
        <input id="admin_pin" name="admin_pin" type="password" inputmode="numeric" pattern="\d{4}" maxlength="4" required placeholder="••••">
      </div>

      <button type="submit" class="btn btn-gold btn-block">Guardar PINs y comenzar</button>
    </form>
  </main>
</body>
</html>
