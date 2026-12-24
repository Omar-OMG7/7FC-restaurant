<?php
/**
 * GET api/special.php
 * Returns "Today's Special" as XML (CNC111: XML data interchange parsed in
 * JavaScript/AJAX). The browser fetches this document and parses it with
 * DOMParser in js/app.js. Staff choose the special with the is_special flag (Menu Manager "Make Special"); exactly one dish is special at a time.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<error>Method not allowed.</error>';
    exit;
}

$statement = db()->prepare(
    'SELECT id, name, category, price, description, is_spicy, image,
            story, ingredients, available
     FROM menu_items
     WHERE is_special = 1 AND hidden = 0
     ORDER BY id ASC
     LIMIT 1'
);
$statement->execute();
$special = $statement->fetch();

if ($special === false) {
    // Fallback only if the flag was somehow cleared: first popular dish.
    $fallback = db()->query(
        'SELECT id, name, category, price, description, is_spicy, image,
                story, ingredients, available
         FROM menu_items WHERE available = 1 AND hidden = 0 AND is_popular = 1
         ORDER BY id ASC LIMIT 1'
    );
    $special = $fallback->fetch();
}

if ($special === false) {
    http_response_code(404);
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<error>No special available today.</error>';
    exit;
}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo "<special>\n";
echo '  <id>' . (int) $special['id'] . "</id>\n";
echo '  <name>' . e($special['name']) . "</name>\n";
echo '  <category>' . e($special['category']) . "</category>\n";
echo '  <description>' . e($special['description']) . "</description>\n";
echo '  <story>' . e($special['story'] ?? '') . "</story>\n";
echo '  <ingredients>' . e($special['ingredients'] ?? '') . "</ingredients>\n";
echo '  <price>' . number_format((float) $special['price'], 2, '.', '') . "</price>\n";
echo '  <available>' . ((int) $special['available'] === 1 ? 'true' : 'false') . "</available>\n";
echo '  <spicy>' . ((int) $special['is_spicy'] === 1 ? 'true' : 'false') . "</spicy>\n";
echo '  <image>' . e($special['image'] ?? 'images/menu/classic-crunch-burger.jpg') . "</image>\n";
echo '  <date>' . date('Y-m-d') . "</date>\n";
echo "</special>\n";
