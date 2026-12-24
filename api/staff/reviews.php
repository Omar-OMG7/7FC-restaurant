<?php
/**
 * DELETE api/staff/reviews.php  (staff only)
 * Body (JSON): {id} - delete a guest review (moderation).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    json_error('Method not allowed.', 405);
}
require_staff();

$body = read_json_body();
$id = (int) ($body['id'] ?? 0);

$delete = db()->prepare('DELETE FROM reviews WHERE id = ?');
$delete->execute([$id]);
if ($delete->rowCount() === 0) {
    json_error('Review not found.', 404);
}

json_response(['message' => 'Review deleted.', 'id' => $id]);
