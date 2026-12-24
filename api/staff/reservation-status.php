<?php
/**
 * POST api/staff/reservation-status.php  (staff only)
 * Body (JSON): {reservation_id, status: confirmed|cancelled}
 * Confirming marks the table reserved; cancelling frees the table again
 * (unless staff have since marked it occupied).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}
require_staff();

$body = read_json_body();
$reservationId = (int) ($body['reservation_id'] ?? 0);
$newStatus = trim((string) ($body['status'] ?? ''));

if (!in_array($newStatus, ['confirmed', 'cancelled'], true)) {
    json_error('Status must be confirmed or cancelled.', 422);
}

$pdo = db();
$find = $pdo->prepare(
    'SELECT id, table_id, status FROM reservations WHERE id = ?'
);
$find->execute([$reservationId]);
$reservation = $find->fetch();
if ($reservation === false) {
    json_error('Reservation not found.', 404);
}
if ($reservation['status'] === 'cancelled' && $newStatus === 'confirmed') {
    json_error('A cancelled reservation cannot be confirmed.', 409);
}

$update = $pdo->prepare('UPDATE reservations SET status = ? WHERE id = ?');
$update->execute([$newStatus, $reservationId]);

// Keep the floor plan in sync with the reservation.
if ($newStatus === 'confirmed') {
    $tableUpdate = $pdo->prepare(
        "UPDATE restaurant_tables SET status = 'reserved' WHERE id = ? AND status = 'available'"
    );
    $tableUpdate->execute([$reservation['table_id']]);
} else {
    $tableUpdate = $pdo->prepare(
        "UPDATE restaurant_tables SET status = 'available' WHERE id = ? AND status = 'reserved'"
    );
    $tableUpdate->execute([$reservation['table_id']]);
}

json_response([
    'message'        => "Reservation #{$reservationId} is now {$newStatus}.",
    'reservation_id' => $reservationId,
    'status'         => $newStatus,
]);
