<?php
/**
 * POST api/staff/order-status.php  (staff only)
 * Body (JSON): {order_id, status}
 * Enforces the kitchen workflow in Gemini stage language:
 *   New -> Frying -> Packing -> Ready -> Served
 * except delivery orders go Ready -> Out for Delivery -> Served.
 * Cancellation is allowed before Ready. Illegal jumps return 409.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}
require_staff();

$body = read_json_body();
$orderId = (int) ($body['order_id'] ?? 0);
$newStatus = trim((string) ($body['status'] ?? ''));

$pdo = db();
$find = $pdo->prepare('SELECT id, status, order_type FROM orders WHERE id = ?');
$find->execute([$orderId]);
$order = $find->fetch();
if ($order === false) {
    json_error('Order not found.', 404);
}

$allowedTransitions = [
    'new'              => ['frying', 'cancelled'],
    'frying'           => ['packing', 'cancelled'],
    'packing'          => ['ready', 'cancelled'],
    // Only delivery orders leave the restaurant with a driver.
    'ready'            => $order['order_type'] === 'delivery'
        ? ['out_for_delivery'] : ['served'],
    'out_for_delivery' => ['served'],
    'served'           => [],
    'cancelled'        => [],
];

$current = $order['status'];
if (!isset($allowedTransitions[$newStatus])
    || !in_array($newStatus, $allowedTransitions[$current], true)) {
    json_error(
        "An order that is '" . kitchen_stage_label($current)
            . "' cannot become '" . kitchen_stage_label($newStatus) . "'.",
        409
    );
}

$update = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
$update->execute([$newStatus, $orderId]);

json_response([
    'message'      => "Order #{$orderId} is now " . kitchen_stage_label($newStatus) . '.',
    'order_id'     => $orderId,
    'status'       => $newStatus,
    'status_label' => kitchen_stage_label($newStatus),
]);
