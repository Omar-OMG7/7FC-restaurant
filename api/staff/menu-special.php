<?php
/**
 * POST api/staff/menu-special.php  (staff only)
 * Body (JSON): {id} - make this dish Today's Special. Exactly one dish
 * is special at a time: the previous flag is cleared in the same request.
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

$pdo = db();
$exists = $pdo->prepare('SELECT id, name FROM menu_items WHERE id = ?');
$exists->execute([$id]);
$item = $exists->fetch();
if ($item === false) {
    json_error('Menu item not found.', 404);
}

$pdo->beginTransaction();
try {
    $pdo->exec('UPDATE menu_items SET is_special = 0 WHERE is_special = 1');
    $update = $pdo->prepare('UPDATE menu_items SET is_special = 1 WHERE id = ?');
    $update->execute([$id]);
    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    json_error('We could not update Today\'s Special. Please try again.', 500);
}

json_response([
    'message' => "'{$item['name']}' is now Today's Special.",
    'id'      => $id,
]);
