<?php
/**
 * POST api/staff/table-status.php  (staff only)
 * Body (JSON): {table_id, status: available|reserved|occupied}
 * Updates the floor-plan colour of a table.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}
require_staff();

$body = read_json_body();
$tableId = (int) ($body['table_id'] ?? 0);
$status = trim((string) ($body['status'] ?? ''));

if (!in_array($status, ['available', 'reserved', 'occupied'], true)) {
    json_error('Status must be available, reserved or occupied.', 422);
}

$pdo = db();
$exists = $pdo->prepare('SELECT id, name FROM restaurant_tables WHERE id = ?');
$exists->execute([$tableId]);
$table = $exists->fetch();
if ($table === false) {
    json_error('Table not found.', 404);
}

$update = $pdo->prepare('UPDATE restaurant_tables SET status = ? WHERE id = ?');
$update->execute([$status, $tableId]);

json_response([
    'message'  => "Table {$table['name']} is now {$status}.",
    'table_id' => $tableId,
    'status'   => $status,
]);
