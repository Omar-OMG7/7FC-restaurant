<?php
/**
 * POST api/login.php  {username, password}
 * Staff login: verifies the password with password_verify() against the
 * hashed value in the users table and starts a PHP session.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

$body = read_json_body();
$username = trim((string) ($body['username'] ?? ''));
$password = (string) ($body['password'] ?? '');

if ($username === '' || $password === '') {
    json_error('Please enter both username and password.', 422, [
        'username' => $username === '' ? 'Username is required.' : '',
        'password' => $password === '' ? 'Password is required.' : '',
    ]);
}

$statement = db()->prepare(
    'SELECT id, username, password_hash, role FROM users WHERE username = ?'
);
$statement->execute([$username]);
$user = $statement->fetch();

// One generic message either way, so valid usernames cannot be probed.
if ($user === false || !password_verify($password, $user['password_hash'])) {
    json_error('Invalid username or password.', 401);
}

start_session();
session_regenerate_id(true);
$_SESSION['staff_id'] = (int) $user['id'];
$_SESSION['staff_username'] = $user['username'];

json_response([
    'message'  => 'Welcome back, ' . $user['username'] . '.',
    'username' => $user['username'],
    'role'     => $user['role'],
]);
