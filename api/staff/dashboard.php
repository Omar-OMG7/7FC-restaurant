<?php
/**
 * GET api/staff/dashboard.php  (staff only)
 * Summary statistics for the staff dashboard cards.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed.', 405);
}
require_staff();

$pdo = db();
$one = static function (string $sql) use ($pdo) {
    return $pdo->query($sql)->fetchColumn();
};

json_response([
    'revenue'            => (float) $one(
        "SELECT COALESCE(SUM(total_price), 0) FROM orders WHERE status != 'cancelled'"),
    'orders_total'       => (int) $one('SELECT COUNT(*) FROM orders'),
    'orders_pending'     => (int) $one(
        "SELECT COUNT(*) FROM orders WHERE status = 'new'"),
    'orders_active'      => (int) $one(
        "SELECT COUNT(*) FROM orders WHERE status NOT IN ('served', 'cancelled')"),
    'reviews_total'      => (int) $one('SELECT COUNT(*) FROM reviews'),
    'reviews_average'    => (float) $one(
        'SELECT COALESCE(ROUND(AVG(stars), 1), 0) FROM reviews'),
    'reservations_total' => (int) $one(
        "SELECT COUNT(*) FROM reservations WHERE status != 'cancelled'"),
    'menu_items'         => (int) $one(
        'SELECT COUNT(*) FROM menu_items WHERE available = 1'),
    'tables_available'   => (int) $one(
        "SELECT COUNT(*) FROM restaurant_tables WHERE status = 'available'"),
    'tables_total'       => (int) $one('SELECT COUNT(*) FROM restaurant_tables'),
    'delivery_orders'    => (int) $one(
        "SELECT COUNT(*) FROM orders WHERE order_type = 'delivery'
          AND status NOT IN ('served', 'cancelled')"),
]);
