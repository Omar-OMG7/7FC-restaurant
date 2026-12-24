<?php
/**
 * api/addresses.php - saved delivery addresses (the addresses system).
 *   GET    ?phone=01012345678 - addresses saved for that phone, plus the
 *                               delivery zones and their fees.
 *   POST   - save an address {customer_name, phone, label, area, street,
 *            building, floor?, apartment?, landmark?, notes?, is_default?}.
 *   DELETE - remove one {id, phone}; the phone must own the address.
 *
 * Addresses are keyed by phone number because customers check out as
 * guests (no customer accounts in this project); the phone is validated
 * with the same Egyptian-mobile regex as checkout, on both sides.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/delivery.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = db();

if ($method === 'GET') {
    $phone = trim((string) ($_GET['phone'] ?? ''));
    $phoneCheck = validate_egyptian_phone($phone);
    if (!$phoneCheck['valid']) {
        json_error('Please correct the highlighted fields.', 422,
            ['phone' => $phoneCheck['message']]);
    }
    $statement = $pdo->prepare(
        'SELECT * FROM customer_addresses WHERE phone = ?
         ORDER BY is_default DESC, id DESC'
    );
    $statement->execute([$phone]);
    json_response([
        'addresses' => array_map('normalise_address', $statement->fetchAll()),
        'zones'     => delivery_zones(),
    ]);
}

if ($method === 'POST') {
    $body = read_json_body();
    $name  = trim((string) ($body['customer_name'] ?? ''));
    $phone = trim((string) ($body['phone'] ?? ''));
    $address = [
        'label'     => trim((string) ($body['label'] ?? 'Home')),
        'area'      => trim((string) ($body['area'] ?? '')),
        'street'    => trim((string) ($body['street'] ?? '')),
        'building'  => trim((string) ($body['building'] ?? '')),
        'floor'     => trim((string) ($body['floor'] ?? '')),
        'apartment' => trim((string) ($body['apartment'] ?? '')),
        'landmark'  => trim((string) ($body['landmark'] ?? '')),
    ];
    $notes = trim((string) ($body['notes'] ?? ''));
    $isDefault = !empty($body['is_default']) ? 1 : 0;

    $errors = validate_customer_details($name, $phone)
        + validate_delivery_address($address);
    if (text_length($notes) > 300) {
        $errors['notes'] = 'Delivery notes must be 300 characters or fewer.';
    }
    if ($errors !== []) {
        json_error('Please correct the highlighted fields.', 422, $errors);
    }

    $pdo->beginTransaction();
    try {
        if ($isDefault === 1) {
            $clear = $pdo->prepare(
                'UPDATE customer_addresses SET is_default = 0 WHERE phone = ?'
            );
            $clear->execute([$phone]);
        }
        $insert = $pdo->prepare(
            'INSERT INTO customer_addresses
                (customer_name, phone, label, area, street, building, floor,
                 apartment, landmark, notes, is_default)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([
            $name, $phone, $address['label'], $address['area'],
            $address['street'], $address['building'],
            $address['floor'] === '' ? null : $address['floor'],
            $address['apartment'] === '' ? null : $address['apartment'],
            $address['landmark'] === '' ? null : $address['landmark'],
            $notes === '' ? null : $notes, $isDefault,
        ]);
        $addressId = (int) $pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        json_error('We could not save that address. Please try again.', 500);
    }

    $find = $pdo->prepare('SELECT * FROM customer_addresses WHERE id = ?');
    $find->execute([$addressId]);
    json_response([
        'message' => 'Address saved.',
        'address' => normalise_address($find->fetch()),
        'delivery_fee' => delivery_fee_for_zone($address['area']),
    ], 201);
}

if ($method === 'DELETE') {
    $body = read_json_body();
    $id = (int) ($body['id'] ?? 0);
    $phone = trim((string) ($body['phone'] ?? ''));
    // Ownership check: an address can only be deleted by its own phone.
    $delete = $pdo->prepare(
        'DELETE FROM customer_addresses WHERE id = ? AND phone = ?'
    );
    $delete->execute([$id, $phone]);
    if ($delete->rowCount() === 0) {
        json_error('Address not found for that phone number.', 404);
    }
    json_response(['message' => 'Address deleted.', 'id' => $id]);
}

json_error('Method not allowed.', 405);
