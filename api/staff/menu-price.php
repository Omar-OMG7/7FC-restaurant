<?php
/**
 * POST api/staff/menu-price.php  (staff only)
 * Body (JSON): {id, price} - inline price editing in the Menu Manager.
 * The price is validated with the same regex rule as the full menu form.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/validation.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}
require_staff();

$body = read_json_body();
$id = (int) ($body['id'] ?? 0);
$price = $body['price'] ?? '';

$priceCheck = validate_price($price);
if (!$priceCheck['valid']) {
    json_error('Please correct the highlighted fields.', 422,
        ['price' => $priceCheck['message']]);
}

$pdo = db();
$exists = $pdo->prepare('SELECT id, name FROM menu_items WHERE id = ?');
$exists->execute([$id]);
$item = $exists->fetch();
if ($item === false) {
    json_error('Menu item not found.', 404);
}

$update = $pdo->prepare('UPDATE menu_items SET price = ? WHERE id = ?');
$update->execute([(float) $price, $id]);

json_response([
    'message' => "Updated '{$item['name']}' price to EGP "
        . number_format((float) $price, 2) . '.',
    'id'      => $id,
    'price'   => (float) $price,
]);
