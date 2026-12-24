<?php
/**
 * GET api/track.php?id=12&phone=01012345678
 * Live Order Tracker lookup. The phone must match the order, so customers
 * can only track their own order. Returns the kitchen stage, the ordered
 * stage list for the progress bar, items and fulfilment details.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/delivery.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed.', 405);
}

$orderId = (int) ($_GET['id'] ?? 0);
$phone = trim((string) ($_GET['phone'] ?? ''));

$phoneCheck = validate_egyptian_phone($phone);
if ($orderId < 1 || !$phoneCheck['valid']) {
    json_error('Please enter your order number and the mobile number you ordered with.', 422, [
        'id'    => $orderId < 1 ? 'Please enter your order number.' : '',
        'phone' => $phoneCheck['valid'] ? '' : $phoneCheck['message'],
    ]);
}

$pdo = db();
$find = $pdo->prepare(
    'SELECT o.*, t.name AS table_name, t2.name AS second_table_name
     FROM orders o
     LEFT JOIN restaurant_tables t ON t.id = o.table_id
     LEFT JOIN restaurant_tables t2 ON t2.id = o.second_table_id
     WHERE o.id = ? AND o.phone = ?'
);
$find->execute([$orderId, $phone]);
$order = $find->fetch();
if ($order === false) {
    json_error('We could not find an order with that number and phone. Please check both and try again.', 404);
}

$lineQuery = $pdo->prepare(
    'SELECT oi.menu_item_id, m.name, oi.quantity, oi.unit_price
     FROM order_items oi
     JOIN menu_items m ON m.id = oi.menu_item_id
     WHERE oi.order_id = ?'
);
$lineQuery->execute([$orderId]);
$items = array_map(static function (array $line): array {
    return [
        'menu_item_id' => (int) $line['menu_item_id'],
        'name'         => $line['name'],
        'quantity'     => (int) $line['quantity'],
        'unit_price'   => (float) $line['unit_price'],
    ];
}, $lineQuery->fetchAll());

$stages = kitchen_stages_for($order['order_type']);

json_response([
    'order_id'       => (int) $order['id'],
    'customer_name'  => $order['customer_name'],
    'order_type'     => $order['order_type'],
    'status'         => $order['status'],
    'status_label'   => kitchen_stage_label($order['status']),
    'stages'         => $stages,
    'stage_labels'   => array_map('kitchen_stage_label', $stages),
    'total'          => (float) $order['total_price'],
    'delivery_fee'   => (float) $order['delivery_fee'],
    'estimated_time' => estimated_time_for($order['order_type']),
    'assigned_tables' => $order['assigned_tables']
        ?? ($order['table_name'] !== null ? $order['table_name'] : null),
    'chairs'         => $order['chairs'] !== null ? (int) $order['chairs'] : null,
    'reservation_date' => $order['reservation_date'],
    'reservation_time' => $order['reservation_time'],
    'delivery_address' => $order['order_type'] === 'delivery'
        ? format_delivery_address($order) : null,
    'items'          => $items,
    'created_at'     => $order['created_at'],
]);
