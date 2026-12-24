<?php
/**
 * GET api/menu.php?category=Burgers&search=spicy
 * Returns the menu as JSON (sold-out dishes included, flagged available=false, so the page can show a SOLD OUT badge; hidden dishes - deleted but kept for order history - are excluded) for the customer page (AJAX).
 * Category and search are optional filters, bound as prepared parameters.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed.', 405);
}

$category = trim((string) ($_GET['category'] ?? ''));
$search   = trim((string) ($_GET['search'] ?? ''));

$sql = 'SELECT id, name, category, price, description, is_spicy, is_popular,
               available, image, story, ingredients, is_special
        FROM menu_items
        WHERE hidden = 0';
$params = [];

if ($category !== '' && $category !== 'All') {
    $sql .= ' AND category = ?';
    $params[] = $category;
}
if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR description LIKE ? OR story LIKE ? OR ingredients LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
$sql .= ' ORDER BY category ASC, is_popular DESC, name ASC';

$statement = db()->prepare($sql);
$statement->execute($params);
$items = array_map('normalise_menu_item', $statement->fetchAll());

json_response(['items' => $items, 'count' => count($items)]);
