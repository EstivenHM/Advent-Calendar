<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/store_designs.php';

$admin = require_role('admin');

$errors = [];
$created = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token de seguridad inválido. Recarga la página.';
    } else {
        $orderId = trim((string)($_POST['order_id'] ?? ''));
        $buyerEmail = trim((string)($_POST['buyer_email'] ?? ''));
        $expiresMonths = (int)($_POST['expires_months'] ?? 12);

        if ($orderId === '') {
            $orderId = 'ORD-' . strtoupper(bin2hex(random_bytes(4)));
        }
        if (!filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Escribe un correo electrónico válido para el comprador.';
        }

        if (!$errors) {
            try {
                $created = create_client_design(
                    $orderId,
                    $buyerEmail,
                    'advent-calendar-24',
                    $expiresMonths > 0 ? $expiresMonths : null
                );
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1] ?? 0) === 1062) {
                    $errors[] = 'Ese Order ID ya existe. Usa otro identificador único.';
                } else {
                    $errors[] = 'Error de base de datos: verifica que ejecutaste sql/migration_v3_store.sql.';
                }
            } catch (Throwable $ex) {
                $errors[] = $ex->getMessage();
            }
        }
    }
}

$designs = [];
$tableMissing = false;
try {
    $stmt = db()->query(
        'SELECT cd.id, cd.order_id, cd.buyer_email, cd.public_share_slug, cd.is_published, cd.expires_at, cd.created_at,
                dp.name AS product_name
         FROM client_designs cd
         JOIN design_products dp ON dp.id = cd.product_id
         ORDER BY cd.id DESC
         LIMIT 100'
    );
    $designs = $stmt->fetchAll();
} catch (Throwable) {
    $tableMissing = true;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1c0508">
  <title>Tienda e Instancias · Panel Admin</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛍️</text></svg>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/admin.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/store.css')) ?>">
</head>
<body class="admin-page">
  <header class="admin-header">
    <div class="admin-header-inner">
      <div>
        <h1>Tienda · Instancias de Clientes 🛍️</h1>
        <p class="admin-sub">Cada compra genera una copia aislada con enlace privado de edición y enlace público de regalo</p>
      </div>
      <nav class="admin-nav">
        <a class="btn btn-gold btn-sm" href="<?= e(base_url(demo_path())) ?>" target="_blank" rel="noopener">✨ Abrir Demo Portafolio</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(base_url('admin/index.php')) ?>">← Panel Admin</a>
      </nav>
    </div>
  </header>

  <main class="admin-container">
    <?php if ($tableMissing): ?>
      <div class="alert alert-error" role="alert">
        <p><strong>Faltan las tablas de la tienda en MySQL.</strong></p>
        <p>Importa <code>sql/migration_v3_store.sql</code> en phpMyAdmin para activar el modo tienda.</p>
      </div>
    <?php endif; ?>

    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert">
        <?php foreach ($errors as $err): ?>
          <p><?= e($err) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($created): ?>
      <section class="created-links-box">
        <h3>✅ Instancia creada para el pedido <?= e($created['order_id']) ?></h3>
        <p style="margin:0 0 0.4rem;font-size:0.88rem;">
          <strong>🔒 Enlace PRIVADO de edición (se muestra una sola vez; en BD solo se guarda su hash SHA-256):</strong>
        </p>
        <code><a href="<?= e($created['edit_url']) ?>" target="_blank" rel="noopener"><?= e($created['edit_url']) ?></a></code>
        <p style="margin:0 0 0.4rem;font-size:0.88rem;">
          <strong>🎁 Enlace PÚBLICO de solo lectura (permanece bloqueado hasta que el comprador presione "Publicar"):</strong>
        </p>
        <code><a href="<?= e($created['public_url']) ?>" target="_blank" rel="noopener"><?= e($created['public_url']) ?></a></code>
      </section>
    <?php endif; ?>

    <section class="editor-card" style="margin-bottom:1.5rem;">
      <h2 style="margin:0;font-family:var(--font-serif);color:var(--gold-bright);">Generar nueva compra / instancia aislada</h2>
      <p class="muted" style="margin:0;font-size:0.9rem;">
        Simula un pago confirmado de PayPal o genera manualmente un calendario independiente para un cliente.
      </p>
      <form method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:0.85rem;align-items:end;">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label for="order_id">Order ID (PayPal / Tienda · opcional)</label>
          <input id="order_id" name="order_id" type="text" maxlength="100" placeholder="Ej. PAYPAL-9X82K1">
        </div>
        <div class="form-group">
          <label for="buyer_email">Correo del comprador</label>
          <input id="buyer_email" name="buyer_email" type="email" required maxlength="190" placeholder="cliente@correo.com">
        </div>
        <div class="form-group">
          <label for="expires_months">Vigencia</label>
          <select id="expires_months" name="expires_months">
            <option value="6">6 meses</option>
            <option value="12" selected>12 meses</option>
            <option value="0">Sin expiración</option>
          </select>
        </div>
        <div>
          <button type="submit" class="btn btn-gold btn-block">+ Crear instancia</button>
        </div>
      </form>
    </section>

    <section class="store-table-wrap">
      <table class="store-table">
        <thead>
          <tr>
            <th>Pedido</th>
            <th>Comprador</th>
            <th>Estado</th>
            <th>Enlace Público</th>
            <th>Expira</th>
            <th>Creado</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$designs): ?>
            <tr>
              <td colspan="6" class="muted" style="text-align:center;padding:1.5rem;">
                Todavía no hay instancias creadas. Crea una arriba para probar el flujo completo.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($designs as $row):
              $pubUrl = base_url(design_public_path((string)$row['public_share_slug']));
            ?>
              <tr>
                <td><strong><?= e((string)$row['order_id']) ?></strong></td>
                <td><?= e((string)$row['buyer_email']) ?></td>
                <td>
                  <span class="tag <?= !empty($row['is_published']) ? 'tag-opened' : 'tag-empty' ?>">
                    <?= !empty($row['is_published']) ? 'Publicado' : 'Borrador' ?>
                  </span>
                </td>
                <td>
                  <a href="<?= e($pubUrl) ?>" target="_blank" rel="noopener">/d/<?= e((string)$row['public_share_slug']) ?></a>
                </td>
                <td><?= $row['expires_at'] ? e(substr((string)$row['expires_at'], 0, 10)) : '∞' ?></td>
                <td><?= e(substr((string)$row['created_at'], 0, 10)) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </section>
  </main>
</body>
</html>
