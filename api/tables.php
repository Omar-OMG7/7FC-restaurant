<?php
/**
 * GET api/tables.php
 * Returns the floor-plan tables (T01-T08) as JSON so the reservation page
 * can colour-code them: available = green, reserved = amber, occupied = red.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed.', 405);
}

$statement = db()->prepare(
    'SELECT id, name, seats, zone, status FROM restaurant_tables ORDER BY name ASC'
);
$statement->execute();
$tables = array_map('normalise_table', $statement->fetchAll());

json_response(['tables' => $tables]);
