<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/store_designs.php';

/**
 * Endpoint servidor-a-servidor para crear una instancia aislada en client_designs
 * cada vez que se confirma un pago en PayPal / pasarela de tu tienda.
 *
 * Seguridad: requiere cabecera HTTP `X-Store-Api-Key` coincidente con
 * `store_api_key` definido en includes/config.php.
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, null, 'Método no permitido.', 405);
}

$cfg = app_config();
$expectedKey = (string)($cfg['store_api_key'] ?? '');
if ($expectedKey === '' || strlen($expectedKey) < 16) {
    json_response(false, null, 'store_api_key no configurada en includes/config.php.', 500);
}

$providedKey = trim((string)($_SERVER['HTTP_X_STORE_API_KEY'] ?? ''));
if ($providedKey === '' || !hash_equals($expectedKey, $providedKey)) {
    json_response(false, null, 'API key inválida.', 403);
}

$body = read_json_body();
$orderId       = trim((string)($body['order_id'] ?? ''));
$buyerEmail    = trim((string)($body['buyer_email'] ?? ''));
$productSlug   = trim((string)($body['product_slug'] ?? 'advent-calendar-24'));
$expiresMonths = isset($body['expires_months']) ? (int)$body['expires_months'] : 12;

if ($orderId === '' || mb_strlen($orderId) > 100) {
    json_response(false, null, 'order_id inválido.', 400);
}
if (!filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
    json_response(false, null, 'buyer_email inválido.', 400);
}
if ($expiresMonths < 0 || $expiresMonths > 60) {
    $expiresMonths = 12;
}

try {
    $created = create_client_design(
        $orderId,
        $buyerEmail,
        $productSlug,
        $expiresMonths > 0 ? $expiresMonths : null
    );
    json_response(true, $created, null, 201);
} catch (PDOException $ex) {
    if (($ex->errorInfo[1] ?? 0) === 1062) {
        json_response(false, null, 'Ya existe un diseño registrado para este order_id.', 409);
    }
    json_response(false, null, 'Error de base de datos al crear la instancia.', 500);
} catch (Throwable $ex) {
    json_response(false, null, $ex->getMessage(), 400);
}
