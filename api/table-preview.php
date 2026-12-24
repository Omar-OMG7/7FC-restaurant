<?php
/**
 * GET api/table-preview.php?chairs=4&date=2026-12-25&time=19:00
 * Live preview of the auto-assigned dine-in table(s). Uses exactly the
 * same server-side assignment as order creation (includes/tables.php),
 * so the preview the customer sees is the table they will be given.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/tables.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed.', 405);
}

$chairs = $_GET['chairs'] ?? '';
$date = trim((string) ($_GET['date'] ?? ''));
$time = trim((string) ($_GET['time'] ?? ''));

$errors = [];
$chairsCheck = validate_chairs($chairs);
if (!$chairsCheck['valid']) {
    $errors['chairs'] = $chairsCheck['message'];
}
$dateCheck = validate_reservation_date($date);
if (!$dateCheck['valid']) {
    $errors['date'] = $dateCheck['message'];
}
$timeCheck = validate_reservation_time($time);
if (!$timeCheck['valid']) {
    $errors['time'] = $timeCheck['message'];
}
if ($errors !== []) {
    json_error('Please correct the highlighted fields.', 422, $errors);
}

$assignment = assign_tables(db(), (int) $chairs, $date, $time);

if ($assignment === null) {
    json_response([
        'available' => false,
        'message'   => 'Host Waitlist - no free table can seat '
            . (int) $chairs . ' guest(s) on ' . $date . ' at ' . $time
            . '. Please try another time.',
        'tables'    => [],
        'label'     => null,
    ]);
}

json_response([
    'available' => true,
    'message'   => 'Auto-Assigned Table: ' . $assignment['label']
        . ' (' . $assignment['seats'] . ' seats'
        . ($assignment['combined'] ? ', combined tables' : '') . ')',
    'label'     => $assignment['label'],
    'seats'     => $assignment['seats'],
    'combined'  => $assignment['combined'],
    'tables'    => array_map('normalise_table', $assignment['tables']),
]);
