<?php
/**
 * 7FC Restaurant Web Application
 * ---------------------------------------------------------------------------
 * includes/validation.php - SERVER-SIDE validation (CNC111: validation must
 * happen on the client with JavaScript AND again on the server, because
 * client-side checks can always be bypassed).
 *
 * Each validator uses a regular expression and returns an array:
 *   ['valid' => bool, 'message' => string]
 * The rules mirror js/validation.js exactly, so the user sees the same
 * friendly message whichever side catches the problem first.
 */

declare(strict_types=1);

/** Build a validation result. */
function validation_result(bool $valid, string $message = ''): array
{
    return ['valid' => $valid, 'message' => $message];
}

/** Person name: letters, spaces, apostrophes, dots and hyphens, 2-60 chars. */
function validate_name(string $name): array
{
    $pattern = "/^[\\p{L}][\\p{L} .'-]{1,59}$/u";
    if (preg_match($pattern, trim($name)) !== 1) {
        return validation_result(false, 'Please enter a valid name (letters only, 2-60 characters).');
    }
    return validation_result(true);
}

/**
 * Egyptian mobile number: 010 / 011 / 012 / 015 followed by 8 digits,
 * optionally prefixed with the +20 country code.
 */
function validate_egyptian_phone(string $phone): array
{
    $pattern = '/^(?:\+20|0)?1[0125][0-9]{8}$/';
    if (preg_match($pattern, trim($phone)) !== 1) {
        return validation_result(false, 'Please enter a valid Egyptian mobile number, e.g. 01012345678.');
    }
    return validation_result(true);
}

/** E-mail address (regular expression, same rule as the client side). */
function validate_email(string $email): array
{
    $pattern = '/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/';
    if (preg_match($pattern, trim($email)) !== 1) {
        return validation_result(false, 'Please enter a valid e-mail address, e.g. name@example.com.');
    }
    return validation_result(true);
}

/** Reservation date in YYYY-MM-DD form, today or in the future. */
function validate_reservation_date(string $date): array
{
    if (preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $date) !== 1) {
        return validation_result(false, 'Please enter the date as YYYY-MM-DD, e.g. 2026-12-25.');
    }
    $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);
    if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
        return validation_result(false, 'That is not a real calendar date.');
    }
    if ($date < date('Y-m-d')) {
        return validation_result(false, 'The reservation date cannot be in the past.');
    }
    return validation_result(true);
}

/** Reservation time in 24-hour HH:MM form, within opening hours 10:00-23:30. */
function validate_reservation_time(string $time): array
{
    if (preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $time) !== 1) {
        return validation_result(false, 'Please enter the time as HH:MM (24-hour), e.g. 19:30.');
    }
    if ($time < '10:00' || $time > '23:30') {
        return validation_result(false, 'Reservations are taken between 10:00 and 23:30.');
    }
    return validation_result(true);
}

/** Guest count: a whole number between 1 and the seats at the chosen table. */
function validate_guests($guests, int $seats): array
{
    if (preg_match('/^[0-9]+$/', (string) $guests) !== 1) {
        return validation_result(false, 'Please enter the number of guests as a whole number.');
    }
    $count = (int) $guests;
    if ($count < 1) {
        return validation_result(false, 'At least one guest is required.');
    }
    if ($count > $seats) {
        return validation_result(false, "This table seats {$seats} guest(s); please choose a larger table.");
    }
    return validation_result(true);
}

/** Menu price: a positive amount with at most two decimal places. */
function validate_price($price): array
{
    if (preg_match('/^[0-9]+(\.[0-9]{1,2})?$/', (string) $price) !== 1 || (float) $price <= 0) {
        return validation_result(false, 'Please enter a price greater than zero, e.g. 145 or 145.50.');
    }
    return validation_result(true);
}

/** Item quantity in an order: a whole number from 1 to 20. */
function validate_quantity($quantity): array
{
    if (preg_match('/^[0-9]+$/', (string) $quantity) !== 1) {
        return validation_result(false, 'Quantity must be a whole number.');
    }
    $count = (int) $quantity;
    if ($count < 1 || $count > 20) {
        return validation_result(false, 'Quantity must be between 1 and 20 per item.');
    }
    return validation_result(true);
}

/** Menu category must be one of the four fixed categories. */
function validate_category(string $category): array
{
    $allowed = ['Fried Chicken', 'Burgers', 'Sides', 'Drinks'];
    if (!in_array($category, $allowed, true)) {
        return validation_result(false, 'Category must be one of: ' . implode(', ', $allowed) . '.');
    }
    return validation_result(true);
}

/** Order type must be dine-in, pickup or delivery. */
function validate_order_type(string $orderType): array
{
    $allowed = ['dine_in', 'pickup', 'delivery'];
    if (!in_array($orderType, $allowed, true)) {
        return validation_result(false, 'Please choose dine-in, pickup or delivery.');
    }
    return validation_result(true);
}

/** Saved-address label: Home, Work or Other. */
function validate_address_label(string $label): array
{
    if (!in_array($label, ['Home', 'Work', 'Other'], true)) {
        return validation_result(false, 'Address label must be Home, Work or Other.');
    }
    return validation_result(true);
}

/** Street name: 3-100 letters/digits and common punctuation. */
function validate_street(string $street): array
{
    $pattern = "/^[\\p{L}0-9][\\p{L}0-9 .,'\\/-]{2,99}$/u";
    if (preg_match($pattern, trim($street)) !== 1) {
        return validation_result(false, 'Please enter your street name (3-100 characters).');
    }
    return validation_result(true);
}

/** Building number/name: 1-20 letters, digits, hyphens or slashes. */
function validate_building(string $building): array
{
    if (preg_match('/^[A-Za-z0-9][A-Za-z0-9 \\/-]{0,19}$/', trim($building)) !== 1) {
        return validation_result(false, 'Please enter your building number or name.');
    }
    return validation_result(true);
}

/** Floor/apartment: optional, but numeric (or like 3B) when given. */
function validate_floor_or_apartment(string $value, string $field): array
{
    $value = trim($value);
    if ($value === '') {
        return validation_result(true);
    }
    if (preg_match('/^[0-9]{1,3}[A-Za-z]?$/', $value) !== 1) {
        return validation_result(false, "Please enter the {$field} as a number, e.g. 3.");
    }
    return validation_result(true);
}

/** Optional landmark: up to 100 printable characters. */
function validate_landmark(string $landmark): array
{
    if (text_length(trim($landmark)) > 100) {
        return validation_result(false, 'Landmark must be 100 characters or fewer.');
    }
    return validation_result(true);
}

/**
 * Validate a whole delivery address at once (label, area/zone, street,
 * building, floor, apartment, landmark). The zone must be one we deliver
 * to, checked against includes/delivery.php. Returns field => message.
 */
function validate_delivery_address(array $address): array
{
    require_once __DIR__ . '/delivery.php';
    $errors = [];
    $checks = [
        'label'     => validate_address_label(trim((string) ($address['label'] ?? 'Home'))),
        'street'    => validate_street((string) ($address['street'] ?? '')),
        'building'  => validate_building((string) ($address['building'] ?? '')),
        'floor'     => validate_floor_or_apartment((string) ($address['floor'] ?? ''), 'floor'),
        'apartment' => validate_floor_or_apartment((string) ($address['apartment'] ?? ''), 'apartment'),
        'landmark'  => validate_landmark((string) ($address['landmark'] ?? '')),
    ];
    foreach ($checks as $field => $check) {
        if (!$check['valid']) {
            $errors[$field] = $check['message'];
        }
    }
    $area = trim((string) ($address['area'] ?? ''));
    if (delivery_fee_for_zone($area) === null) {
        $errors['area'] = 'Please choose a delivery area we serve: '
            . implode(', ', array_keys(delivery_zones())) . '.';
    }
    return $errors;
}

/** Menu image: empty, or a local file under images/menu/ ending in .jpg. */
function validate_image_filename(string $image): array
{
    $image = trim($image);
    if ($image === '') {
        return validation_result(true);
    }
    if (preg_match('#^images/menu/[a-z0-9][a-z0-9-]*\\.jpg$#', $image) !== 1) {
        return validation_result(false,
            'Image must be a file in images/menu/, e.g. images/menu/classic-crunch-burger.jpg.');
    }
    return validation_result(true);
}

/**
 * Validate a whole checkout/reservation identity block at once.
 * Returns an associative array of field => message (empty when all valid).
 */
function validate_customer_details(string $name, string $phone): array
{
    $errors = [];
    $nameCheck = validate_name($name);
    if (!$nameCheck['valid']) {
        $errors['customer_name'] = $nameCheck['message'];
    }
    $phoneCheck = validate_egyptian_phone($phone);
    if (!$phoneCheck['valid']) {
        $errors['phone'] = $phoneCheck['message'];
    }
    return $errors;
}

/** Review stars: a whole number from 0 to 5 (0 is a valid rating). */
function validate_stars($stars): array
{
    if (preg_match('/^[0-5]$/', (string) $stars) !== 1) {
        return validation_result(false, 'Please choose a rating from 0 to 5 stars.');
    }
    return validation_result(true);
}

/** Optional review comment: up to 500 characters. */
function validate_review_comment(string $comment): array
{
    if (text_length(trim($comment)) > 500) {
        return validation_result(false, 'Your comment must be 500 characters or fewer.');
    }
    return validation_result(true);
}

/** Dine-in chairs (group size) for auto table assignment: 1 to 16. */
function validate_chairs($chairs): array
{
    if (preg_match('/^[0-9]+$/', (string) $chairs) !== 1) {
        return validation_result(false, 'Please enter the number of chairs as a whole number.');
    }
    $count = (int) $chairs;
    if ($count < 1 || $count > 16) {
        return validation_result(false, 'Number of chairs must be between 1 and 16.');
    }
    return validation_result(true);
}

/** Dish story (hover panel): 10-400 characters. */
function validate_story(string $story): array
{
    $length = text_length(trim($story));
    if ($length < 10 || $length > 400) {
        return validation_result(false, 'Please enter a brief story for the dish (10-400 characters).');
    }
    return validation_result(true);
}

/** Dish ingredients (hover panel): 3-300 characters. */
function validate_ingredients(string $ingredients): array
{
    $length = text_length(trim($ingredients));
    if ($length < 3 || $length > 300) {
        return validation_result(false, 'Please list the ingredients (3-300 characters).');
    }
    return validation_result(true);
}
