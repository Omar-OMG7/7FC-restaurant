<?php
/**
 * api/orders.php
 *   POST - customer checkout. Body (JSON):
 *          {customer_name, phone, order_type: dine_in|pickup|delivery,
 *           chairs?+date?+time? (dine-in: server auto-assigns the best
 *           free table, combining two for large groups), notes?,
 *           address_id? OR address {label, area, street, building, floor?,
 *           apartment?, landmark?} (delivery), save_address?,
 *           items: [{menu_item_id, quantity}, ...]}
 *          Subtotal AND delivery fee are computed HERE (database prices +
 *          the zone fee table in includes/delivery.php) - totals or fees
 *          sent by the client are never trusted. Responds 201 with the
 *          order id, breakdown, address snapshot and time estimate.
 *   GET  - staff only: every order with its line items, newest first.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/delivery.php';
require_once __DIR__ . '/../includes/tables.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $body = read_json_body();
    $name  = trim((string) ($body['customer_name'] ?? ''));
    $phone = trim((string) ($body['phone'] ?? ''));
    $notes = trim((string) ($body['notes'] ?? ''));
    $tableId = isset($body['table_id']) && $body['table_id'] !== ''
        ? (int) $body['table_id'] : null;
    // Backward compatible default: a table means dine-in, otherwise pickup.
    $orderType = trim((string) ($body['order_type']
        ?? ($tableId !== null ? 'dine_in' : 'pickup')));
    $items = $body['items'] ?? [];
    $chairs = $body['chairs'] ?? null;
    $resDate = trim((string) ($body['date'] ?? ''));
    $resTime = trim((string) ($body['time'] ?? ''));

    // ---- Server-side validation (mirrors the JavaScript rules) -------------
    $errors = validate_customer_details($name, $phone);
    if (!is_array($items) || $items === []) {
        $errors['items'] = 'Your cart is empty - please add at least one item.';
    }
    if (text_length($notes) > 300) {
        $errors['notes'] = 'Notes must be 300 characters or fewer.';
    }
    $typeCheck = validate_order_type($orderType);
    if (!$typeCheck['valid']) {
        $errors['order_type'] = $typeCheck['message'];
    }
    if ($errors !== []) {
        json_error('Please correct the highlighted fields.', 422, $errors);
    }

    $pdo = db();

    // ---- Delivery address: saved address, or a new one from the form -----
    $deliveryFee = 0.0;
    $addressId = null;
    $addressSnapshot = null;
    if ($orderType === 'delivery') {
        $tableId = null; // Delivery orders never hold a table.
        if (!empty($body['address_id'])) {
            $findAddress = $pdo->prepare(
                'SELECT * FROM customer_addresses WHERE id = ? AND phone = ?'
            );
            $findAddress->execute([(int) $body['address_id'], $phone]);
            $saved = $findAddress->fetch();
            if ($saved === false) {
                json_error('Please correct the highlighted fields.', 422,
                    ['address_id' => 'That saved address does not belong to this phone number.']);
            }
            $addressId = (int) $saved['id'];
            $addressSnapshot = $saved;
        } else {
            $address = is_array($body['address'] ?? null) ? $body['address'] : [];
            $address = [
                'label'     => trim((string) ($address['label'] ?? 'Home')),
                'area'      => trim((string) ($address['area'] ?? '')),
                'street'    => trim((string) ($address['street'] ?? '')),
                'building'  => trim((string) ($address['building'] ?? '')),
                'floor'     => trim((string) ($address['floor'] ?? '')),
                'apartment' => trim((string) ($address['apartment'] ?? '')),
                'landmark'  => trim((string) ($address['landmark'] ?? '')),
            ];
            $addressErrors = validate_delivery_address($address);
            if ($addressErrors !== []) {
                json_error('Please correct the highlighted fields.', 422, $addressErrors);
            }
            $addressSnapshot = $address;
            // "Save this address" - stored against the customer's phone.
            if (!empty($body['save_address'])) {
                $insertAddress = $pdo->prepare(
                    'INSERT INTO customer_addresses
                        (customer_name, phone, label, area, street, building,
                         floor, apartment, landmark, notes, is_default)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)'
                );
                $insertAddress->execute([
                    $name, $phone, $address['label'], $address['area'],
                    $address['street'], $address['building'],
                    $address['floor'] === '' ? null : $address['floor'],
                    $address['apartment'] === '' ? null : $address['apartment'],
                    $address['landmark'] === '' ? null : $address['landmark'],
                    $notes === '' ? null : $notes,
                ]);
                $addressId = (int) $pdo->lastInsertId();
            }
        }
        // Fee from the server-side zone table - never from the client.
        $deliveryFee = delivery_fee_for_zone((string) $addressSnapshot['area']) ?? 0.0;
    } elseif ($orderType === 'pickup') {
        $tableId = null; // Pickup: no table, no address, no fee.
    }

    // ---- Dine-in: auto-assign the best free table (server-side) ----------
    $assignment = null;
    $secondTableId = null;
    $assignedLabel = null;
    if ($orderType === 'dine_in' && ($chairs !== null || $resDate !== '' || $resTime !== '')) {
        $dineErrors = [];
        $chairsCheck = validate_chairs($chairs ?? '');
        if (!$chairsCheck['valid']) {
            $dineErrors['chairs'] = $chairsCheck['message'];
        }
        $dateCheck = validate_reservation_date($resDate);
        if (!$dateCheck['valid']) {
            $dineErrors['date'] = $dateCheck['message'];
        }
        $timeCheck = validate_reservation_time($resTime);
        if (!$timeCheck['valid']) {
            $dineErrors['time'] = $timeCheck['message'];
        }
        if ($dineErrors !== []) {
            json_error('Please correct the highlighted fields.', 422, $dineErrors);
        }
        // Final assignment is re-checked here, at order creation, with the
        // same function as the live preview - so a table taken since the
        // preview is never double-booked.
        $assignment = assign_tables($pdo, (int) $chairs, $resDate, $resTime);
        if ($assignment === null) {
            json_error(
                'Host Waitlist - no free table can seat ' . (int) $chairs
                . ' guest(s) on ' . $resDate . ' at ' . $resTime
                . '. Please try another time.',
                409,
                ['chairs' => 'No free table fits your group at that time.']
            );
        }
        $tableId = $assignment['tables'][0]['id'];
        $secondTableId = $assignment['tables'][1]['id'] ?? null;
        $assignedLabel = $assignment['label'];
    } elseif ($tableId !== null) {
        // Legacy/manual table choice must exist.
        $check = $pdo->prepare('SELECT id, name FROM restaurant_tables WHERE id = ?');
        $check->execute([$tableId]);
        $chosen = $check->fetch();
        if ($chosen === false) {
            json_error('The selected table does not exist.', 422,
                ['table_id' => 'Please choose a valid table.']);
        }
        $assignedLabel = $chosen['name'];
    }

    // ---- Price every line from the database --------------------------------
    $findItem = $pdo->prepare(
        'SELECT id, name, price FROM menu_items WHERE id = ? AND available = 1 AND hidden = 0'
    );
    $lines = [];
    $subtotal = 0.0;
    foreach ($items as $item) {
        $menuItemId = (int) ($item['menu_item_id'] ?? 0);
        $quantityCheck = validate_quantity($item['quantity'] ?? '');
        if (!$quantityCheck['valid']) {
            json_error($quantityCheck['message'], 422, ['items' => $quantityCheck['message']]);
        }
        $quantity = (int) $item['quantity'];

        $findItem->execute([$menuItemId]);
        $menuItem = $findItem->fetch();
        if ($menuItem === false) {
            json_error('One of the selected items is no longer available.', 422,
                ['items' => 'Please refresh the menu and try again.']);
        }
        $unitPrice = (float) $menuItem['price'];
        $subtotal += $unitPrice * $quantity;
        $lines[] = [
            'menu_item_id' => $menuItemId,
            'name'         => $menuItem['name'],
            'quantity'     => $quantity,
            'unit_price'   => $unitPrice,
        ];
    }

    $total = round($subtotal + $deliveryFee, 2);

    // ---- Insert order + normalised line items in one transaction -----------
    $pdo->beginTransaction();
    try {
        $insertOrder = $pdo->prepare(
            'INSERT INTO orders
                (customer_name, phone, table_id, notes, total_price, status,
                 order_type, delivery_fee, address_id, delivery_area,
                 delivery_street, delivery_building, delivery_floor,
                 delivery_apartment, delivery_landmark, chairs,
                 reservation_date, reservation_time, second_table_id,
                 assigned_tables)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insertOrder->execute([
            $name, $phone, $tableId, $notes, $total, 'new',
            $orderType, round($deliveryFee, 2), $addressId,
            $addressSnapshot['area'] ?? null,
            $addressSnapshot['street'] ?? null,
            $addressSnapshot['building'] ?? null,
            ($addressSnapshot['floor'] ?? '') === '' ? null : $addressSnapshot['floor'],
            ($addressSnapshot['apartment'] ?? '') === '' ? null : $addressSnapshot['apartment'],
            ($addressSnapshot['landmark'] ?? '') === '' ? null : $addressSnapshot['landmark'],
            $assignment !== null ? (int) $chairs : null,
            $assignment !== null ? $resDate : null,
            $assignment !== null ? $resTime : null,
            $secondTableId,
            $assignedLabel,
        ]);
        $orderId = (int) $pdo->lastInsertId();

        $insertLine = $pdo->prepare(
            'INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price)
             VALUES (?, ?, ?, ?)'
        );
        foreach ($lines as $line) {
            $insertLine->execute([$orderId, $line['menu_item_id'], $line['quantity'], $line['unit_price']]);
        }
        if ($assignment !== null) {
            // Hold the assigned table(s) as reservations too, so the floor
            // plan and staff list show the booking.
            $insertReservation = $pdo->prepare(
                'INSERT INTO reservations
                    (customer_name, phone, table_id, reservation_date,
                     reservation_time, guests, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($assignment['tables'] as $assignedTable) {
                $insertReservation->execute([
                    $name, $phone, $assignedTable['id'], $resDate, $resTime,
                    (int) $chairs, 'confirmed',
                ]);
            }
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        json_error('We could not place your order. Please try again.', 500);
    }

    json_response([
        'message'        => 'Order placed successfully.',
        'order_id'       => $orderId,
        'order_type'     => $orderType,
        'subtotal'       => round($subtotal, 2),
        'delivery_fee'   => round($deliveryFee, 2),
        'total'          => $total,
        'status'         => 'new',
        'status_label'   => kitchen_stage_label('new'),
        'customer_name'  => $name,
        'phone'          => $phone,
        'assigned_tables' => $assignedLabel,
        'combined_tables' => $assignment !== null && $assignment['combined'],
        'chairs'         => $assignment !== null ? (int) $chairs : null,
        'reservation_date' => $assignment !== null ? $resDate : null,
        'reservation_time' => $assignment !== null ? $resTime : null,
        'estimated_time' => estimated_time_for($orderType),
        'address'        => $addressSnapshot === null ? null : [
            'label'     => $addressSnapshot['label'] ?? 'Home',
            'area'      => $addressSnapshot['area'],
            'street'    => $addressSnapshot['street'],
            'building'  => $addressSnapshot['building'],
            'floor'     => $addressSnapshot['floor'] ?? null,
            'apartment' => $addressSnapshot['apartment'] ?? null,
            'landmark'  => $addressSnapshot['landmark'] ?? null,
            'formatted' => format_delivery_address([
                'delivery_area'      => $addressSnapshot['area'],
                'delivery_street'    => $addressSnapshot['street'],
                'delivery_building'  => $addressSnapshot['building'],
                'delivery_floor'     => $addressSnapshot['floor'] ?? null,
                'delivery_apartment' => $addressSnapshot['apartment'] ?? null,
                'delivery_landmark'  => $addressSnapshot['landmark'] ?? null,
            ]),
        ],
        'items'          => $lines,
    ], 201);
}

if ($method === 'GET') {
    require_staff(); // Staff only.
    $pdo = db();

    $orders = $pdo->query(
        'SELECT o.id, o.customer_name, o.phone, o.notes, o.total_price, o.status,
                o.created_at, o.order_type, o.delivery_fee, o.address_id,
                o.delivery_area, o.delivery_street, o.delivery_building,
                o.delivery_floor, o.delivery_apartment, o.delivery_landmark,
                o.chairs, o.reservation_date, o.reservation_time,
                o.second_table_id, o.assigned_tables,
                t.name AS table_name, t2.name AS second_table_name
         FROM orders o
         LEFT JOIN restaurant_tables t ON t.id = o.table_id
         LEFT JOIN restaurant_tables t2 ON t2.id = o.second_table_id
         ORDER BY o.id DESC'
    )->fetchAll();

    $lineQuery = $pdo->prepare(
        'SELECT oi.menu_item_id, m.name, oi.quantity, oi.unit_price
         FROM order_items oi
         JOIN menu_items m ON m.id = oi.menu_item_id
         WHERE oi.order_id = ?'
    );

    foreach ($orders as &$order) {
        $order['id'] = (int) $order['id'];
        $order['total_price'] = (float) $order['total_price'];
        $order['delivery_fee'] = (float) $order['delivery_fee'];
        $order['subtotal'] = round($order['total_price'] - $order['delivery_fee'], 2);
        $order['status_label'] = kitchen_stage_label($order['status']);
        $order['chairs'] = $order['chairs'] !== null ? (int) $order['chairs'] : null;
        $order['assigned_tables'] = $order['assigned_tables']
            ?? $order['table_name'];
        $order['delivery_address'] = $order['order_type'] === 'delivery'
            ? format_delivery_address($order) : null;
        $lineQuery->execute([$order['id']]);
        $order['items'] = array_map(static function (array $line): array {
            return [
                'menu_item_id' => (int) $line['menu_item_id'],
                'name'         => $line['name'],
                'quantity'     => (int) $line['quantity'],
                'unit_price'   => (float) $line['unit_price'],
            ];
        }, $lineQuery->fetchAll());
    }
    unset($order);

    json_response(['orders' => $orders]);
}

json_error('Method not allowed.', 405);
