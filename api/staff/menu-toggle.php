<?php
/**
 * POST api/staff/menu-toggle.php  (staff only)
 * Body (JSON): {id, available} - Available / Sold Out toggle in the Menu Manager.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}
require_staff();

$body = read_json_body();
$id = (int) ($body['id'] ?? 0);
$available = !empty($body['available']) ? 1 : 0;

$pdo = db();
$update = $pdo->prepare('UPDATE menu_items SET available = ? WHERE id = ?');
$update->execute([$available, $id]);

$exists = $pdo->prepare('SELECT id FROM menu_items WHERE id = ?');
$exists->execute([$id]);
if ($exists->fetch() === false) {
    json_error('Menu item not found.', 404);
}

json_response([
    'message'   => $available ? 'Item is now Available on the menu.'
                              : 'Item is now Sold Out on the menu.',
    'id'        => $id,
    'available' => (bool) $available,
]);
