<?php
/**
 * api/reservations.php
 *   POST - customer table reservation. Body (JSON):
 *          {customer_name, phone, table_id, date, time, guests}
 *          Server-side rules: valid name/phone (regex), date not in the
 *          past, time within opening hours, guests <= table seats, and no
 *          double-booking of the same table at the same date and time.
 *   GET  - staff only: every reservation, soonest first.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $body = read_json_body();
    $name    = trim((string) ($body['customer_name'] ?? ''));
    $phone   = trim((string) ($body['phone'] ?? ''));
    $tableId = (int) ($body['table_id'] ?? 0);
    $date    = trim((string) ($body['date'] ?? ''));
    $time    = trim((string) ($body['time'] ?? ''));
    $guests  = $body['guests'] ?? '';

    $pdo = db();

    // The chosen table must exist before seat-count validation makes sense.
    $tableQuery = $pdo->prepare(
        'SELECT id, name, seats, status FROM restaurant_tables WHERE id = ?'
    );
    $tableQuery->execute([$tableId]);
    $table = $tableQuery->fetch();

    // ---- Server-side validation (mirrors the JavaScript rules) -------------
    $errors = validate_customer_details($name, $phone);

    $dateCheck = validate_reservation_date($date);
    if (!$dateCheck['valid']) {
        $errors['date'] = $dateCheck['message'];
    }
    $timeCheck = validate_reservation_time($time);
    if (!$timeCheck['valid']) {
        $errors['time'] = $timeCheck['message'];
    }
    if ($table === false) {
        $errors['table_id'] = 'Please select a table from the floor plan.';
    } else {
        $guestCheck = validate_guests($guests, (int) $table['seats']);
        if (!$guestCheck['valid']) {
            $errors['guests'] = $guestCheck['message'];
        }
    }
    if ($errors !== []) {
        json_error('Please correct the highlighted fields.', 422, $errors);
    }

    // ---- No double-booking: same table + date + time, not cancelled --------
    $conflict = $pdo->prepare(
        "SELECT id FROM reservations
         WHERE table_id = ? AND reservation_date = ? AND reservation_time = ?
           AND status != 'cancelled'"
    );
    $conflict->execute([$tableId, $date, $time]);
    if ($conflict->fetch() !== false) {
        json_error(
            "Table {$table['name']} is already booked on {$date} at {$time}. "
            . 'Please choose another time or table.',
            409,
            ['time' => 'This table is already booked at that time.']
        );
    }

    $insert = $pdo->prepare(
        'INSERT INTO reservations
            (customer_name, phone, table_id, reservation_date, reservation_time, guests, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $insert->execute([$name, $phone, $tableId, $date, $time, (int) $guests, 'pending']);

    json_response([
        'message'        => 'Reservation received. We look forward to seeing you!',
        'reservation_id' => (int) $pdo->lastInsertId(),
        'table_name'     => $table['name'],
        'date'           => $date,
        'time'           => $time,
        'guests'         => (int) $guests,
        'status'         => 'pending',
    ], 201);
}

if ($method === 'GET') {
    require_staff(); // Staff only.
    $reservations = db()->query(
        'SELECT r.id, r.customer_name, r.phone, r.reservation_date,
                r.reservation_time, r.guests, r.status, r.created_at,
                t.name AS table_name
         FROM reservations r
         JOIN restaurant_tables t ON t.id = r.table_id
         ORDER BY r.reservation_date ASC, r.reservation_time ASC, r.id DESC'
    )->fetchAll();

    foreach ($reservations as &$reservation) {
        $reservation['id'] = (int) $reservation['id'];
        $reservation['guests'] = (int) $reservation['guests'];
    }
    unset($reservation);

    json_response(['reservations' => $reservations]);
}

json_error('Method not allowed.', 405);
