<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/day_types.php';

/**
 * Devuelve la URL absoluta (con esquema y host) para compartir o enviar por correo.
 */
function absolute_url(string $path = ''): string
{
    $scheme = is_https() ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . base_url($path);
}

/**
 * Detecta si se pueden usar rutas limpias (.htaccess) o fallback .php (ej. php -S).
 */
function supports_pretty_urls(): bool
{
    return PHP_SAPI !== 'cli-server';
}

function design_edit_path(string $rawToken): string
{
    return supports_pretty_urls()
        ? 'mi-diseno/editar/' . rawurlencode($rawToken)
        : 'edit_design.php?token=' . rawurlencode($rawToken);
}

function design_public_path(string $slug): string
{
    return supports_pretty_urls()
        ? 'd/' . rawurlencode($slug)
        : 'view.php?slug=' . rawurlencode($slug);
}

function demo_path(): string
{
    return supports_pretty_urls() ? 'demo' : 'demo.php';
}

function recover_path(): string
{
    return supports_pretty_urls() ? 'recuperar' : 'recover.php';
}

/**
 * Genera un token criptográfico aleatorio de 64 caracteres hexadecimales (256 bits).
 */
function generate_edit_token(): string
{
    return bin2hex(random_bytes(32));
}

/**
 * Hash SHA-256 del token de edición (lo único que se guarda en la BD).
 */
function hash_edit_token(string $rawToken): string
{
    return hash('sha256', trim($rawToken));
}

/**
 * Genera un slug corto aleatorio y único para el enlace público (ej. x7k9m2p4).
 */
function generate_unique_share_slug(PDO $pdo, int $length = 8): string
{
    $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
    $maxIdx = strlen($alphabet) - 1;

    for ($attempt = 0; $attempt < 15; $attempt++) {
        $slug = '';
        for ($i = 0; $i < $length; $i++) {
            $slug .= $alphabet[random_int(0, $maxIdx)];
        }
        $check = $pdo->prepare('SELECT 1 FROM client_designs WHERE public_share_slug = :s LIMIT 1');
        $check->execute([':s' => $slug]);
        if (!$check->fetchColumn()) {
            return $slug;
        }
    }

    return bin2hex(random_bytes(6));
}

/**
 * Estructura inicial aislada de custom_data_json para una nueva compra.
 */
function default_design_custom_data(): array
{
    $days = [];
    for ($i = 1; $i <= 24; $i++) {
        $days[(string)$i] = [
            'day_number'   => $i,
            'content_type' => $i === 24 ? 'letter' : 'photo',
            'title'        => '',
            'description'  => '',
            'image_path'   => null,
            'video_path'   => null,
            'content_data' => [],
        ];
    }

    return [
        'partner_name'   => 'Mi Amor',
        'sender_name'    => '',
        'dedication'     => '24 detallitos que te recuerdan lo mucho que te quiero.',
        'start_date'     => date('Y') . '-12-01',
        'timezone'       => 'America/Mexico_City',
        'allow_catch_up' => true,
        'days'           => $days,
    ];
}

function decode_design_custom_data(?string $rawJson): array
{
    $defaults = default_design_custom_data();
    if ($rawJson === null || trim($rawJson) === '') {
        return $defaults;
    }
    $decoded = json_decode($rawJson, true);
    if (!is_array($decoded)) {
        return $defaults;
    }

    $merged = array_merge($defaults, $decoded);
    $days = [];
    for ($i = 1; $i <= 24; $i++) {
        $key = (string)$i;
        $src = (isset($decoded['days'][$key]) && is_array($decoded['days'][$key]))
            ? $decoded['days'][$key]
            : [];
        $days[$key] = [
            'day_number'   => $i,
            'content_type' => normalize_content_type((string)($src['content_type'] ?? ($i === 24 ? 'letter' : 'photo'))),
            'title'        => (string)($src['title'] ?? ''),
            'description'  => (string)($src['description'] ?? ''),
            'image_path'   => !empty($src['image_path']) ? (string)$src['image_path'] : null,
            'video_path'   => !empty($src['video_path']) ? (string)$src['video_path'] : null,
            'content_data' => is_array($src['content_data'] ?? null) ? $src['content_data'] : [],
        ];
    }
    $merged['days'] = $days;
    return $merged;
}

/**
 * Crea una nueva instancia aislada en client_designs para una orden verificada.
 * Devuelve el raw edit_token UNA sola vez; en BD solo se guarda su hash SHA-256.
 */
function create_client_design(
    string $orderId,
    string $buyerEmail,
    string $productSlug = 'advent-calendar-24',
    ?int $expiresMonths = 12
): array {
    $pdo = db();

    $prodStmt = $pdo->prepare('SELECT id, slug, name FROM design_products WHERE slug = :slug AND is_active = 1 LIMIT 1');
    $prodStmt->execute([':slug' => $productSlug]);
    $product = $prodStmt->fetch();
    if (!$product) {
        throw new RuntimeException('Plantilla de producto no encontrada: ' . $productSlug);
    }

    $rawToken = generate_edit_token();
    $tokenHash = hash_edit_token($rawToken);
    $publicSlug = generate_unique_share_slug($pdo, 8);
    $customData = default_design_custom_data();
    $expiresAt = ($expiresMonths !== null && $expiresMonths > 0)
        ? (new DateTimeImmutable('now'))->modify('+' . $expiresMonths . ' months')->format('Y-m-d H:i:s')
        : null;

    $ins = $pdo->prepare(
        'INSERT INTO client_designs
           (product_id, order_id, buyer_email, edit_token_hash, public_share_slug, custom_data_json, is_published, expires_at)
         VALUES
           (:pid, :oid, :email, :thash, :slug, :json, 0, :exp)'
    );
    $ins->execute([
        ':pid'   => (int)$product['id'],
        ':oid'   => trim($orderId),
        ':email' => mb_strtolower(trim($buyerEmail)),
        ':thash' => $tokenHash,
        ':slug'  => $publicSlug,
        ':json'  => json_encode($customData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ':exp'   => $expiresAt,
    ]);

    $designId = (int)$pdo->lastInsertId();

    return [
        'design_id'         => $designId,
        'product_slug'      => $product['slug'],
        'order_id'          => trim($orderId),
        'buyer_email'       => mb_strtolower(trim($buyerEmail)),
        'edit_token'        => $rawToken,
        'edit_url'          => absolute_url(design_edit_path($rawToken)),
        'public_share_slug' => $publicSlug,
        'public_url'        => absolute_url(design_public_path($publicSlug)),
        'is_published'      => false,
        'expires_at'        => $expiresAt,
    ];
}

function find_design_by_edit_token(string $rawToken): ?array
{
    $clean = trim($rawToken);
    if (!preg_match('/^[a-fA-F0-9]{32,128}$/', $clean)) {
        return null;
    }
    $hash = hash_edit_token($clean);
    $stmt = db()->prepare(
        'SELECT cd.*, dp.name AS product_name, dp.slug AS product_slug
         FROM client_designs cd
         JOIN design_products dp ON dp.id = cd.product_id
         WHERE cd.edit_token_hash = :h
         LIMIT 1'
    );
    $stmt->execute([':h' => $hash]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function find_design_by_slug(string $slug): ?array
{
    $clean = trim($slug);
    if (!preg_match('/^[a-zA-Z0-9_-]{4,40}$/', $clean)) {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT cd.id, cd.product_id, cd.public_share_slug, cd.custom_data_json, cd.is_published, cd.expires_at,
                dp.name AS product_name
         FROM client_designs cd
         JOIN design_products dp ON dp.id = cd.product_id
         WHERE cd.public_share_slug = :s
         LIMIT 1'
    );
    $stmt->execute([':s' => $clean]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function is_design_expired(array $design): bool
{
    if (empty($design['expires_at'])) {
        return false;
    }
    try {
        $exp = new DateTimeImmutable((string)$design['expires_at']);
        return $exp < new DateTimeImmutable('now');
    } catch (Throwable) {
        return false;
    }
}

function save_design_custom_data(int $designId, array $customData): void
{
    $upd = db()->prepare('UPDATE client_designs SET custom_data_json = :json WHERE id = :id');
    $upd->execute([
        ':json' => json_encode($customData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ':id'   => $designId,
    ]);
}

function rotate_design_edit_token(int $designId): string
{
    $newToken = generate_edit_token();
    $newHash = hash_edit_token($newToken);
    $upd = db()->prepare('UPDATE client_designs SET edit_token_hash = :h WHERE id = :id');
    $upd->execute([':h' => $newHash, ':id' => $designId]);
    return $newToken;
}

/**
 * Lógica de desbloqueo por fecha aislada para una instancia de cliente.
 */
function design_day_unlock_status(array $customData, int $dayNumber): array
{
    $tzName = (string)($customData['timezone'] ?? 'America/Mexico_City');
    try {
        $tz = new DateTimeZone($tzName);
    } catch (Throwable) {
        $tz = new DateTimeZone('America/Mexico_City');
    }

    $today = (new DateTimeImmutable('now', $tz))->setTime(0, 0, 0);
    $startStr = (string)($customData['start_date'] ?? (date('Y') . '-12-01'));
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $startStr, $tz);
    if ($start === false) {
        $start = new DateTimeImmutable(date('Y') . '-12-01 00:00:00', $tz);
    }
    $unlock = $start->modify('+' . max(0, $dayNumber - 1) . ' days');
    $allowCatchUp = !empty($customData['allow_catch_up']);

    $unlocked = $allowCatchUp ? ($today >= $unlock) : ($today == $unlock);
    $daysLeft = 0;
    if ($today < $unlock) {
        $daysLeft = (int)$today->diff($unlock)->days;
    }

    return [
        'today'     => $today->format('Y-m-d'),
        'unlocked'  => $unlocked,
        'days_left' => $daysLeft,
    ];
}

/**
 * Construye el payload de un día de client_designs reutilizando build_day_open_payload().
 */
function build_instance_day_payload(array $dayEntry, int $dayNum): array
{
    $row = [
        'day_number'   => $dayNum,
        'content_type' => $dayEntry['content_type'] ?? 'photo',
        'title'        => $dayEntry['title'] ?? '',
        'description'  => $dayEntry['description'] ?? '',
        'image_path'   => $dayEntry['image_path'] ?? null,
        'video_path'   => $dayEntry['video_path'] ?? null,
        'content_data' => is_array($dayEntry['content_data'] ?? null)
            ? json_encode($dayEntry['content_data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : (string)($dayEntry['content_data'] ?? ''),
    ];
    return build_day_open_payload($row);
}

function instance_day_has_content(array $dayEntry): bool
{
    $row = [
        'title'        => $dayEntry['title'] ?? '',
        'description'  => $dayEntry['description'] ?? '',
        'image_path'   => $dayEntry['image_path'] ?? null,
        'video_path'   => $dayEntry['video_path'] ?? null,
        'content_data' => is_array($dayEntry['content_data'] ?? null)
            ? json_encode($dayEntry['content_data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : (string)($dayEntry['content_data'] ?? ''),
    ];
    return day_has_content($row);
}
