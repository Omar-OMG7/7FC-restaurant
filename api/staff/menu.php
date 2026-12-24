<?php
/**
 * api/staff/menu.php  (staff only) - menu management.
 *   GET    - all menu items, including unavailable ones.
 *   POST   - create an item {name, category, price, description, story,
 *            ingredients, is_spicy, is_popular, image?}
 *            (image = images/menu/*.jpg; story/ingredients feed the
 *            hover flood panel on the customer menu).
 *   PUT    - update an item {id, ...same fields}.
 *   DELETE - remove an item {id}. Items that appear in past orders are
 *            hidden (hidden = 1, removed from the public menu) instead
 *            of deleted, so order history
 *            and foreign keys stay intact.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/validation.php';

require_staff();
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $items = $pdo->query(
        'SELECT id, name, category, price, description, is_spicy, is_popular, available, image, story, ingredients, is_special, hidden
         FROM menu_items ORDER BY category ASC, name ASC'
    )->fetchAll();
    json_response(['items' => array_map('normalise_menu_item', $items)]);
}

if ($method === 'POST' || $method === 'PUT') {
    $body = read_json_body();
    $name        = trim((string) ($body['name'] ?? ''));
    $category    = trim((string) ($body['category'] ?? ''));
    $price       = $body['price'] ?? '';
    $description = trim((string) ($body['description'] ?? ''));
    $story       = trim((string) ($body['story'] ?? ''));
    $ingredients = trim((string) ($body['ingredients'] ?? ''));
    $isSpicy     = !empty($body['is_spicy']) ? 1 : 0;
    $isPopular   = !empty($body['is_popular']) ? 1 : 0;
    $image       = trim((string) ($body['image'] ?? ''));
    if ($image === '') {
        // Sensible default photo per category when staff leave it blank.
        $defaults = [
            'Burgers' => 'images/menu/classic-crunch-burger.jpg',
            'Fried Chicken' => 'images/menu/7alteta-family-bucket.jpg',
            'Sides'   => 'images/menu/seasoned-fries.jpg',
            'Drinks'  => 'images/menu/mint-lemonade.jpg',
        ];
        $image = $defaults[$category] ?? 'images/menu/classic-crunch-burger.jpg';
    }

    // Server-side validation mirrors js/validation.js.
    $errors = [];
    if (preg_match("/^[\\p{L}0-9][\\p{L}0-9 .,'&()\\-]{1,99}$/u", $name) !== 1) {
        $errors['name'] = 'Please enter an item name (2-100 characters).';
    }
    $categoryCheck = validate_category($category);
    if (!$categoryCheck['valid']) {
        $errors['category'] = $categoryCheck['message'];
    }
    $priceCheck = validate_price($price);
    if (!$priceCheck['valid']) {
        $errors['price'] = $priceCheck['message'];
    }
    if ($description === '' || text_length($description) > 300) {
        $errors['description'] = 'Please enter a description (up to 300 characters).';
    }
    $storyCheck = validate_story($story);
    if (!$storyCheck['valid']) {
        $errors['story'] = $storyCheck['message'];
    }
    $ingredientsCheck = validate_ingredients($ingredients);
    if (!$ingredientsCheck['valid']) {
        $errors['ingredients'] = $ingredientsCheck['message'];
    }
    $imageCheck = validate_image_filename($image);
    if (!$imageCheck['valid']) {
        $errors['image'] = $imageCheck['message'];
    }
    if ($errors !== []) {
        json_error('Please correct the highlighted fields.', 422, $errors);
    }

    if ($method === 'POST') {
        $insert = $pdo->prepare(
            'INSERT INTO menu_items
                (name, category, price, description, is_spicy, is_popular, available, image,
                 story, ingredients)
             VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?)'
        );
        $insert->execute([$name, $category, (float) $price, $description, $isSpicy, $isPopular, $image, $story, $ingredients]);
        json_response([
            'message' => "Menu item '{$name}' added.",
            'id'      => (int) $pdo->lastInsertId(),
        ], 201);
    }

    $id = (int) ($body['id'] ?? 0);
    $update = $pdo->prepare(
        'UPDATE menu_items
         SET name = ?, category = ?, price = ?, description = ?,
             is_spicy = ?, is_popular = ?, image = ?,
             story = ?, ingredients = ?
         WHERE id = ?'
    );
    $update->execute([$name, $category, (float) $price, $description, $isSpicy, $isPopular, $image, $story, $ingredients, $id]);
    if ($update->rowCount() === 0) {
        // Either the item does not exist, or nothing actually changed.
        $exists = $pdo->prepare('SELECT id FROM menu_items WHERE id = ?');
        $exists->execute([$id]);
        if ($exists->fetch() === false) {
            json_error('Menu item not found.', 404);
        }
    }
    json_response(['message' => "Menu item '{$name}' updated.", 'id' => $id]);
}

if ($method === 'DELETE') {
    $body = read_json_body();
    $id = (int) ($body['id'] ?? 0);

    $exists = $pdo->prepare('SELECT id, name, is_special FROM menu_items WHERE id = ?');
    $exists->execute([$id]);
    $item = $exists->fetch();
    if ($item === false) {
        json_error('Menu item not found.', 404);
    }

    $used = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE menu_item_id = ?');
    $used->execute([$id]);
    if ((int) $used->fetchColumn() > 0) {
        // Preserve order history: hide instead of deleting.
        $hide = $pdo->prepare('UPDATE menu_items SET available = 0, hidden = 1, is_special = 0 WHERE id = ?');
        $hide->execute([$id]);
        if ((int) $item['is_special'] === 1) {
            // Keep exactly one Today's Special.
            $pdo->exec(
                'UPDATE menu_items SET is_special = 1
                 WHERE id = (SELECT id FROM (SELECT id FROM menu_items
                             WHERE available = 1 AND hidden = 0 ORDER BY is_popular DESC, id ASC
                             LIMIT 1) AS next_special)'
            );
        }
        json_response([
            'message' => "'{$item['name']}' appears in past orders, so it was hidden from the menu instead of deleted.",
            'id'      => $id,
            'hidden'  => true,
        ]);
    }

    $delete = $pdo->prepare('DELETE FROM menu_items WHERE id = ?');
    $delete->execute([$id]);
    if ((int) $item['is_special'] === 1) {
        // Keep exactly one Today's Special.
        $pdo->exec(
            'UPDATE menu_items SET is_special = 1
             WHERE id = (SELECT id FROM (SELECT id FROM menu_items
                         WHERE available = 1 AND hidden = 0 ORDER BY is_popular DESC, id ASC
                         LIMIT 1) AS next_special)'
        );
    }
    json_response(['message' => "Menu item '{$item['name']}' deleted.", 'id' => $id]);
}

json_error('Method not allowed.', 405);
