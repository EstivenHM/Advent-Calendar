<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$errors = [];
$success = '';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token de seguridad inválido. Recarga la página.';
    } else {
        $startDate    = trim((string)($_POST['start_date'] ?? ''));
        $timezone     = trim((string)($_POST['timezone'] ?? 'America/Mexico_City'));
        $allowCatchUp = isset($_POST['allow_catch_up']) ? '1' : '0';
        $partnerName  = trim((string)($_POST['partner_name'] ?? ''));
        $newPartnerPin = trim((string)($_POST['new_partner_pin'] ?? ''));
        $newAdminPin   = trim((string)($_POST['new_admin_pin'] ?? ''));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $errors[] = 'La fecha de inicio debe tener formato YYYY-MM-DD.';
        }
        if (!in_array($timezone, timezone_identifiers_list(), true)) {
            $errors[] = 'Zona horaria no válida.';
        }
        if ($partnerName === '' || mb_strlen($partnerName) > 50) {
            $errors[] = 'El nombre de ella debe tener entre 1 y 50 caracteres.';
        }
        if ($newPartnerPin !== '' && !preg_match('/^\d{4}$/', $newPartnerPin)) {
            $errors[] = 'El nuevo PIN de ella debe tener 4 dígitos.';
        }
        if ($newAdminPin !== '' && !preg_match('/^\d{4}$/', $newAdminPin)) {
            $errors[] = 'El nuevo PIN de admin debe tener 4 dígitos.';
        }
        if ($newPartnerPin !== '' && $newAdminPin !== '' && $newPartnerPin === $newAdminPin) {
            $errors[] = 'Los PINs de ella y de admin deben ser diferentes.';
        }

        // Si solo se cambia un PIN, comprobar que no coincida con el actual del otro rol
        if (!$errors && ($newPartnerPin !== '' xor $newAdminPin !== '')) {
            $otherRole = $newPartnerPin !== '' ? 'admin' : 'partner';
            $candidate = $newPartnerPin !== '' ? $newPartnerPin : $newAdminPin;
            $stmt = $pdo->prepare('SELECT pin_hash FROM users WHERE role = :role');
            $stmt->execute([':role' => $otherRole]);
            $otherHash = (string)$stmt->fetchColumn();
            if ($otherHash !== '' && password_verify($candidate, $otherHash)) {
                $errors[] = 'Ese PIN ya está en uso por el otro usuario. Elige otro distinto.';
            }
        }

        if (!$errors) {
            set_setting('start_date', $startDate);
            set_setting('timezone', $timezone);
            set_setting('allow_catch_up', $allowCatchUp);

            $stmt = $pdo->prepare('UPDATE users SET name = :name WHERE role = :role');
            $stmt->execute([':name' => $partnerName, ':role' => 'partner']);

            if ($newPartnerPin !== '') {
                $stmt = $pdo->prepare('UPDATE users SET pin_hash = :hash WHERE role = :role');
                $stmt->execute([
                    ':hash' => password_hash($newPartnerPin, PASSWORD_DEFAULT),
                    ':role' => 'partner',
                ]);
            }
            if ($newAdminPin !== '') {
                $stmt = $pdo->prepare('UPDATE users SET pin_hash = :hash WHERE role = :role');
                $stmt->execute([
                    ':hash' => password_hash($newAdminPin, PASSWORD_DEFAULT),
                    ':role' => 'admin',
                ]);
            }

            $success = 'Configuración guardada correctamente.';
        }
    }
}

$startDate    = get_setting('start_date', '2026-12-01');
$timezone     = get_setting('timezone', 'America/Mexico_City');
$allowCatchUp = get_setting('allow_catch_up', '1') === '1';

$partnerRow = $pdo->query("SELECT name FROM users WHERE role = 'partner' LIMIT 1")->fetch();
$partnerName = $partnerRow ? (string)$partnerRow['name'] : 'Mi Amor';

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
if (!in_array($timezone, $commonTimezones, true)) {
    array_unshift($commonTimezones, $timezone);
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b1628">
  <title>Configuración · Panel Admin</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎄</text></svg>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-page">
  <header class="admin-header">
    <div class="admin-header-inner">
      <div>
        <h1>Configuración ⚙️</h1>
        <p class="admin-sub">Fecha de inicio, nombre y cambio de PINs</p>
      </div>
      <nav class="admin-nav">
        <a class="btn btn-ghost btn-sm" href="<?= e(base_url('admin/index.php')) ?>">← Volver al panel</a>
      </nav>
    </div>
  </header>

  <main class="admin-container admin-narrow">
    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert">
        <?php foreach ($errors as $err): ?>
          <p><?= e($err) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert alert-success" role="status">
        <?= e($success) ?>
      </div>
    <?php endif; ?>

    <form method="post" class="editor-card" autocomplete="off">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

      <div class="form-group">
        <label for="partner_name">Nombre de ella (aparece en "Para ___ ❤️")</label>
        <input id="partner_name" name="partner_name" type="text" maxlength="50" required value="<?= e($partnerName) ?>">
      </div>

      <div class="form-group">
        <label for="start_date">Fecha de inicio (Día 1)</label>
        <input id="start_date" name="start_date" type="date" required value="<?= e($startDate) ?>">
      </div>

      <div class="form-group">
        <label for="timezone">Zona horaria</label>
        <select id="timezone" name="timezone">
          <?php foreach ($commonTimezones as $tz): ?>
            <option value="<?= e($tz) ?>" <?= $tz === $timezone ? 'selected' : '' ?>><?= e($tz) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <label class="checkbox-row">
        <input type="checkbox" name="allow_catch_up" value="1" <?= $allowCatchUp ? 'checked' : '' ?>>
        <span>Permitir abrir días pasados que no se abrieron a tiempo</span>
      </label>

      <hr class="admin-divider">
      <p class="muted">Deja los campos de PIN vacíos si no quieres cambiarlos.</p>

      <div class="form-group">
        <label for="new_partner_pin">Nuevo PIN de ella (4 dígitos)</label>
        <input id="new_partner_pin" name="new_partner_pin" type="password" inputmode="numeric" pattern="\d{4}" maxlength="4" placeholder="••••">
      </div>

      <div class="form-group">
        <label for="new_admin_pin">Nuevo PIN de admin (4 dígitos)</label>
        <input id="new_admin_pin" name="new_admin_pin" type="password" inputmode="numeric" pattern="\d{4}" maxlength="4" placeholder="••••">
      </div>

      <div class="editor-actions">
        <button type="submit" class="btn btn-gold">Guardar configuración</button>
      </div>
    </form>
  </main>
</body>
</html>
