<?php
/**
 * 7FC Restaurant Web Application
 * ---------------------------------------------------------------------------
 * includes/functions.php - shared helpers for every API endpoint:
 * JSON responses, JSON request parsing, output escaping (XSS protection)
 * and staff-session authentication.
 */

declare(strict_types=1);

/** Character length of a UTF-8 string (works without the mbstring extension). */
function text_length(string $text): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }
    $count = preg_match_all('/./us', $text);
    return $count === false ? strlen($text) : $count;
}

/** Escape a value for safe output in HTML/XML (prevents XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/** Send a JSON response with an HTTP status code and stop. */
function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Send a JSON error response: {"error": "...", "errors": {field: message}}. */
function json_error(string $message, int $status = 400, array $errors = []): void
{
    $payload = ['error' => $message];
    if ($errors !== []) {
        $payload['errors'] = $errors;
    }
    json_response($payload, $status);
}

/**
 * Read and decode a JSON request body (AJAX fetch with JSON.stringify).
 * Returns an empty array when the body is empty; rejects malformed JSON.
 */
function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        json_error('Request body must be valid JSON.', 400);
    }
    return $decoded;
}

/** Start the PHP session exactly once, with hardened cookie flags. */
function start_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/** The logged-in staff user id, or null when nobody is logged in. */
function current_staff_id(): ?int
{
    start_session();
    return isset($_SESSION['staff_id']) ? (int) $_SESSION['staff_id'] : null;
}

/** Guard for staff-only endpoints: 401 JSON when not authenticated. */
function require_staff(): int
{
    $staffId = current_staff_id();
    if ($staffId === null) {
        json_error('Staff login required.', 401);
    }
    return $staffId;
}

/** Cast a database row's numeric fields to real numbers for clean JSON. */
function normalise_menu_item(array $row): array
{
    return [
        'id'          => (int) $row['id'],
        'name'        => $row['name'],
        'category'    => $row['category'],
        'price'       => (float) $row['price'],
        'description' => $row['description'],
        'is_spicy'    => (bool) $row['is_spicy'],
        'is_popular'  => (bool) $row['is_popular'],
        'available'   => (bool) $row['available'],
        'image'       => $row['image'] ?? 'images/menu/classic-crunch-burger.jpg',
        'story'       => $row['story'] ?? '',
        'ingredients' => $row['ingredients'] ?? '',
        'is_special'  => (bool) ($row['is_special'] ?? 0),
        'hidden'      => (bool) ($row['hidden'] ?? 0),
    ];
}

/** Normalise a restaurant table row for JSON output. */
function normalise_table(array $row): array
{
    return [
        'id'     => (int) $row['id'],
        'name'   => $row['name'],
        'seats'  => (int) $row['seats'],
        'zone'   => $row['zone'],
        'status' => $row['status'],
    ];
}

/** Normalise a saved customer address row for JSON output. */
function normalise_address(array $row): array
{
    return [
        'id'            => (int) $row['id'],
        'customer_name' => $row['customer_name'],
        'phone'         => $row['phone'],
        'label'         => $row['label'],
        'area'          => $row['area'],
        'street'        => $row['street'],
        'building'      => $row['building'],
        'floor'         => $row['floor'],
        'apartment'     => $row['apartment'],
        'landmark'      => $row['landmark'],
        'notes'         => $row['notes'] ?? '',
        'is_default'    => (bool) $row['is_default'],
        'created_at'    => $row['created_at'],
    ];
}

/** Kitchen stage labels shown to customers and staff (Gemini wording). */
function kitchen_stage_label(string $status): string
{
    $labels = [
        'new'              => 'New',
        'frying'           => 'Frying',
        'packing'          => 'Packing',
        'ready'            => 'Ready',
        'out_for_delivery' => 'Out for Delivery',
        'served'           => 'Served',
        'cancelled'        => 'Cancelled',
    ];
    return $labels[$status] ?? $status;
}

/** Ordered kitchen stages for an order type (tracker progress bar). */
function kitchen_stages_for(string $orderType): array
{
    $stages = ['new', 'frying', 'packing', 'ready'];
    $stages[] = $orderType === 'delivery' ? 'out_for_delivery' : 'served';
    if ($orderType === 'delivery') {
        $stages[] = 'served';
    }
    return $stages;
}

/** Normalise a guest review row for JSON output. */
function normalise_review(array $row): array
{
    return [
        'id'            => (int) $row['id'],
        'customer_name' => $row['customer_name'],
        'stars'         => (int) $row['stars'],
        'comment'       => $row['comment'] ?? '',
        'created_at'    => $row['created_at'],
    ];
}
