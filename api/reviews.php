<?php
/**
 * api/reviews.php - guest reviews (0-5 stars, 0 is a valid rating).
 *   GET  - every review, newest first, plus the average rating.
 *   POST - submit a review {customer_name, stars, comment?}.
 *          Validated client-side (js/validation.js) and again here with
 *          the same regex rules; output is escaped by the browser code.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = db();

if ($method === 'GET') {
    $rows = $pdo->query(
        'SELECT id, customer_name, stars, comment, created_at
         FROM reviews ORDER BY id DESC'
    )->fetchAll();
    $reviews = array_map('normalise_review', $rows);
    $average = $reviews === []
        ? 0.0
        : round(array_sum(array_column($reviews, 'stars')) / count($reviews), 1);
    json_response([
        'reviews' => $reviews,
        'average' => $average,
        'count'   => count($reviews),
    ]);
}

if ($method === 'POST') {
    $body = read_json_body();
    $name = trim((string) ($body['customer_name'] ?? ''));
    $stars = $body['stars'] ?? '';
    $comment = trim((string) ($body['comment'] ?? ''));

    $errors = [];
    $nameCheck = validate_name($name);
    if (!$nameCheck['valid']) {
        $errors['customer_name'] = $nameCheck['message'];
    }
    $starsCheck = validate_stars($stars);
    if (!$starsCheck['valid']) {
        $errors['stars'] = $starsCheck['message'];
    }
    $commentCheck = validate_review_comment($comment);
    if (!$commentCheck['valid']) {
        $errors['comment'] = $commentCheck['message'];
    }
    if ($errors !== []) {
        json_error('Please correct the highlighted fields.', 422, $errors);
    }

    $insert = $pdo->prepare(
        'INSERT INTO reviews (customer_name, stars, comment) VALUES (?, ?, ?)'
    );
    $insert->execute([$name, (int) $stars, $comment === '' ? null : $comment]);

    $find = $pdo->prepare('SELECT * FROM reviews WHERE id = ?');
    $find->execute([(int) $pdo->lastInsertId()]);
    json_response([
        'message' => 'Thank you for your review!',
        'review'  => normalise_review($find->fetch()),
    ], 201);
}

json_error('Method not allowed.', 405);
