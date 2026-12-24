<?php
/**
 * GET api/me.php - reports whether a staff session is active, so the
 * front-end can restore the dashboard after a page refresh.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed.', 405);
}

start_session();
if (isset($_SESSION['staff_id'])) {
    json_response([
        'authenticated' => true,
        'username'      => $_SESSION['staff_username'] ?? '',
    ]);
}
json_response(['authenticated' => false]);
