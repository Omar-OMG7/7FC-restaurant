<?php
/**
 * 7FC Restaurant Web Application
 * ---------------------------------------------------------------------------
 * includes/tables.php - automatic dine-in table assignment.
 *
 * The customer only tells us how many chairs they need, the date and the
 * time; the server picks the table:
 *   1. Best fit: the smallest free table that seats the whole group.
 *   2. Large groups: two free tables combined (smallest combined seats
 *      that still fits, so big tables stay free for other groups).
 *   3. Nothing fits: no assignment - the caller rejects the order with a
 *      clear waitlist message instead of silently double-booking.
 *
 * A table counts as busy when staff have marked it occupied/reserved on
 * the floor plan, when a non-cancelled reservation holds it at that
 * date/time, or when another dine-in order was auto-assigned it at that
 * date/time and has not been served/cancelled yet. The same function
 * powers the live preview endpoint and the final check at order creation,
 * so the preview and the confirmed assignment always agree.
 */

declare(strict_types=1);

/** Table ids already held at a date/time by reservations or dine-in orders. */
function booked_table_ids(PDO $pdo, string $date, string $time): array
{
    $booked = [];

    $reservations = $pdo->prepare(
        "SELECT table_id FROM reservations
         WHERE reservation_date = ? AND reservation_time = ?
           AND status != 'cancelled'"
    );
    $reservations->execute([$date, $time]);
    foreach ($reservations->fetchAll(PDO::FETCH_COLUMN) as $tableId) {
        $booked[(int) $tableId] = true;
    }

    $orders = $pdo->prepare(
        "SELECT table_id, second_table_id FROM orders
         WHERE order_type = 'dine_in'
           AND reservation_date = ? AND reservation_time = ?
           AND status NOT IN ('served', 'cancelled')"
    );
    $orders->execute([$date, $time]);
    foreach ($orders->fetchAll() as $row) {
        if ($row['table_id'] !== null) {
            $booked[(int) $row['table_id']] = true;
        }
        if ($row['second_table_id'] !== null) {
            $booked[(int) $row['second_table_id']] = true;
        }
    }

    return $booked;
}

/**
 * Auto-assign table(s) for a group. Returns null when nothing fits, else:
 * ['tables' => [tableRow, ...], 'label' => 'T03' or 'T06 + T07',
 *  'seats' => total seats, 'combined' => bool]
 */
function assign_tables(PDO $pdo, int $chairs, string $date, string $time): ?array
{
    $booked = booked_table_ids($pdo, $date, $time);

    $free = [];
    $rows = $pdo->query(
        'SELECT id, name, seats, zone, status FROM restaurant_tables
         ORDER BY seats ASC, name ASC'
    )->fetchAll();
    foreach ($rows as $row) {
        // Respect the floor-plan status staff set (occupied/reserved).
        if ($row['status'] !== 'available') {
            continue;
        }
        if (isset($booked[(int) $row['id']])) {
            continue;
        }
        $row['id'] = (int) $row['id'];
        $row['seats'] = (int) $row['seats'];
        $free[] = $row;
    }

    // 1) Best-fit single table: smallest that seats the group.
    foreach ($free as $table) {
        if ($table['seats'] >= $chairs) {
            return [
                'tables'   => [$table],
                'label'    => $table['name'],
                'seats'    => $table['seats'],
                'combined' => false,
            ];
        }
    }

    // 2) Combine two tables: smallest combined seat count that fits.
    $best = null;
    $count = count($free);
    for ($i = 0; $i < $count; $i++) {
        for ($j = $i + 1; $j < $count; $j++) {
            $seats = $free[$i]['seats'] + $free[$j]['seats'];
            if ($seats >= $chairs && ($best === null || $seats < $best['seats'])) {
                $best = [
                    'tables'   => [$free[$i], $free[$j]],
                    'label'    => $free[$i]['name'] . ' + ' . $free[$j]['name'],
                    'seats'    => $seats,
                    'combined' => true,
                ];
            }
        }
    }

    // 3) $best is null when no table (or pair) can seat the group.
    return $best;
}
