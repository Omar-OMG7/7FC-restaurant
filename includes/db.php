<?php
/**
 * 7FC Restaurant Web Application
 * ---------------------------------------------------------------------------
 * includes/db.php - database connection (PDO) and automatic setup.
 *
 * Primary database : MySQL (XAMPP). If the MySQL server is reachable, the
 *                    database, tables and seed data are created automatically
 *                    on first use (database/schema.sql does the same thing
 *                    manually through phpMyAdmin).
 * Fallback database: SQLite file with identical tables, used automatically
 *                    when MySQL is unavailable, so the app runs anywhere.
 *
 * All queries in this project use PDO prepared statements, which prevents
 * SQL injection. Tables are normalised and linked with foreign keys:
 *   users, menu_items, restaurant_tables, customer_addresses, orders,
 *   order_items, reservations, reviews.
 *
 * Existing databases are migrated in place (migrate_schema): missing
 * columns/tables for delivery, saved addresses and menu photos are added
 * automatically, so nobody has to re-import schema.sql after an update.
 */

declare(strict_types=1);

/**
 * Return a shared PDO connection, creating + seeding the schema if needed.
 * The active driver is remembered in $GLOBALS['db_driver'] ('mysql'|'sqlite').
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = require __DIR__ . '/config.php';
    $driver = strtolower($config['db_driver']);

    if ($driver === 'mysql' || $driver === 'auto') {
        try {
            $pdo = connect_mysql($config);
            $GLOBALS['db_driver'] = 'mysql';
        } catch (PDOException $exception) {
            if ($driver === 'mysql') {
                throw $exception; // MySQL was forced: surface the real error.
            }
            $pdo = null; // 'auto': fall through to the SQLite fallback.
        }
    }

    if ($pdo === null) {
        $pdo = connect_sqlite($config);
        $GLOBALS['db_driver'] = 'sqlite';
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    create_schema($pdo, $GLOBALS['db_driver']);
    migrate_schema($pdo, $GLOBALS['db_driver']);
    seed_database($pdo, $config);

    return $pdo;
}

/** Connect to MySQL, creating the application database if it is missing. */
function connect_mysql(array $config): PDO
{
    $options = [
        PDO::ATTR_TIMEOUT => 2,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
    ];
    $serverDsn = "mysql:host={$config['db_host']};port={$config['db_port']};charset=utf8mb4";
    $server = new PDO($serverDsn, $config['db_user'], $config['db_password'], $options);
    $server->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Database name comes from our own config, never from user input.
    $server->exec("CREATE DATABASE IF NOT EXISTS `{$config['db_name']}`"
        . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

    $dsn = $serverDsn . ";dbname={$config['db_name']}";
    return new PDO($dsn, $config['db_user'], $config['db_password'], $options);
}

/** Connect to the SQLite fallback file (created automatically). */
function connect_sqlite(array $config): PDO
{
    $directory = dirname($config['sqlite_path']);
    if (!is_dir($directory)) {
        mkdir($directory, 0777, true);
    }
    $pdo = new PDO('sqlite:' . $config['sqlite_path']);
    $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
}

/** Create every table if it does not exist (dialect-aware DDL). */
function create_schema(PDO $pdo, string $driver): void
{
    $autoId = $driver === 'mysql'
        ? 'INT AUTO_INCREMENT PRIMARY KEY'
        : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $engine = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';

    $statements = [
        "CREATE TABLE IF NOT EXISTS users (
            id {$autoId},
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'staff',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ){$engine}",

        "CREATE TABLE IF NOT EXISTS menu_items (
            id {$autoId},
            name VARCHAR(100) NOT NULL,
            category VARCHAR(30) NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            description TEXT NOT NULL,
            is_spicy TINYINT NOT NULL DEFAULT 0,
            is_popular TINYINT NOT NULL DEFAULT 0,
            available TINYINT NOT NULL DEFAULT 1,
            image VARCHAR(255) NOT NULL DEFAULT 'images/menu/classic-crunch-burger.jpg',
            story TEXT NOT NULL DEFAULT '',
            ingredients TEXT NOT NULL DEFAULT '',
            is_special TINYINT NOT NULL DEFAULT 0,
            hidden TINYINT NOT NULL DEFAULT 0
        ){$engine}",

        "CREATE TABLE IF NOT EXISTS restaurant_tables (
            id {$autoId},
            name VARCHAR(10) NOT NULL UNIQUE,
            seats INT NOT NULL,
            zone VARCHAR(30) NOT NULL DEFAULT 'Main Hall',
            status VARCHAR(20) NOT NULL DEFAULT 'available'
        ){$engine}",

        // Saved delivery addresses, looked up by the customer's phone.
        "CREATE TABLE IF NOT EXISTS customer_addresses (
            id {$autoId},
            customer_name VARCHAR(60) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            label VARCHAR(20) NOT NULL DEFAULT 'Home',
            area VARCHAR(60) NOT NULL,
            street VARCHAR(120) NOT NULL,
            building VARCHAR(30) NOT NULL,
            floor VARCHAR(10) NULL,
            apartment VARCHAR(10) NULL,
            landmark VARCHAR(120) NULL,
            notes TEXT NULL,
            is_default TINYINT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ){$engine}",

        // order_type: dine_in / pickup / delivery. Delivery orders snapshot
        // the address onto the order (plus address_id when a saved address
        // was used), so editing a saved address never rewrites past orders.
        "CREATE TABLE IF NOT EXISTS orders (
            id {$autoId},
            customer_name VARCHAR(60) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            table_id INT NULL,
            notes TEXT NULL,
            total_price DECIMAL(10,2) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'new',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            order_type VARCHAR(20) NOT NULL DEFAULT 'dine_in',
            delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
            address_id INT NULL,
            delivery_area VARCHAR(60) NULL,
            delivery_street VARCHAR(120) NULL,
            delivery_building VARCHAR(30) NULL,
            delivery_floor VARCHAR(10) NULL,
            delivery_apartment VARCHAR(10) NULL,
            delivery_landmark VARCHAR(120) NULL,
            chairs INT NULL,
            reservation_date DATE NULL,
            reservation_time VARCHAR(5) NULL,
            second_table_id INT NULL,
            assigned_tables VARCHAR(60) NULL,
            FOREIGN KEY (table_id) REFERENCES restaurant_tables(id),
            FOREIGN KEY (second_table_id) REFERENCES restaurant_tables(id),
            FOREIGN KEY (address_id) REFERENCES customer_addresses(id)
        ){$engine}",

        // One row per ordered dish: normalised, with a unit-price snapshot so
        // later menu price changes never rewrite past orders.
        "CREATE TABLE IF NOT EXISTS order_items (
            id {$autoId},
            order_id INT NOT NULL,
            menu_item_id INT NOT NULL,
            quantity INT NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
        ){$engine}",

        "CREATE TABLE IF NOT EXISTS reservations (
            id {$autoId},
            customer_name VARCHAR(60) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            table_id INT NOT NULL,
            reservation_date DATE NOT NULL,
            reservation_time VARCHAR(5) NOT NULL,
            guests INT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (table_id) REFERENCES restaurant_tables(id)
        ){$engine}",

        // Guest reviews, 0-5 stars (0 is a valid rating).
        "CREATE TABLE IF NOT EXISTS reviews (
            id {$autoId},
            customer_name VARCHAR(60) NOT NULL,
            stars INT NOT NULL DEFAULT 5,
            comment TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ){$engine}",
    ];

    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }
}

/** Column names of a table, whichever driver is active. */
function table_columns(PDO $pdo, string $driver, string $table): array
{
    if ($driver === 'mysql') {
        $statement = $pdo->prepare(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $statement->execute([$table]);
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }
    $rows = $pdo->query("PRAGMA table_info({$table})")->fetchAll();
    return array_column($rows, 'name');
}

/**
 * Migrate an existing database in place: add the columns/tables that the
 * delivery, saved-address and menu-photo features need. Safe to run on
 * every request - it only adds what is missing and never drops data, so
 * the user's already-imported MySQL database keeps working as-is.
 */
function migrate_schema(PDO $pdo, string $driver): void
{
    $additions = [
        'menu_items' => [
            'image'       => "VARCHAR(255) NOT NULL DEFAULT 'images/menu/classic-crunch-burger.jpg'",
            'story'       => "TEXT NOT NULL DEFAULT ''",
            'ingredients' => "TEXT NOT NULL DEFAULT ''",
            'is_special'  => 'TINYINT NOT NULL DEFAULT 0',
            'hidden'      => 'TINYINT NOT NULL DEFAULT 0',
        ],
        'orders' => [
            'order_type'         => "VARCHAR(20) NOT NULL DEFAULT 'dine_in'",
            'delivery_fee'       => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
            'address_id'         => 'INT NULL',
            'delivery_area'      => 'VARCHAR(60) NULL',
            'delivery_street'    => 'VARCHAR(120) NULL',
            'delivery_building'  => 'VARCHAR(30) NULL',
            'delivery_floor'     => 'VARCHAR(10) NULL',
            'delivery_apartment' => 'VARCHAR(10) NULL',
            'delivery_landmark'  => 'VARCHAR(120) NULL',
            'chairs'             => 'INT NULL',
            'reservation_date'   => 'DATE NULL',
            'reservation_time'   => 'VARCHAR(5) NULL',
            'second_table_id'    => 'INT NULL',
            'assigned_tables'    => 'VARCHAR(60) NULL',
        ],
    ];
    $imageColumnAdded = false;
    foreach ($additions as $table => $columns) {
        $existing = table_columns($pdo, $driver, $table);
        foreach ($columns as $column => $definition) {
            if (!in_array($column, $existing, true)) {
                $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
                if ($table === 'menu_items' && $column === 'image') {
                    $imageColumnAdded = true;
                }
            }
        }
    }
    // Link orders to saved addresses on MySQL when the FK is not there yet
    // (SQLite cannot add a foreign key to an existing table; the column
    // alone is enough there because the API validates ownership).
    if ($driver === 'mysql') {
        $statement = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
               AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL'
        );
        $statement->execute(['orders', 'address_id']);
        if ((int) $statement->fetchColumn() === 0) {
            try {
                $pdo->exec('ALTER TABLE orders ADD CONSTRAINT fk_orders_address
                    FOREIGN KEY (address_id) REFERENCES customer_addresses(id)');
            } catch (PDOException $exception) {
                // A duplicate/legacy constraint is harmless; the API still
                // validates that the address belongs to the customer.
            }
        }
    }
    // Give every seeded dish its own photo. This runs on every request but
    // only touches rows still carrying the column default (or an empty
    // image), so it self-heals a database that was migrated before the
    // per-dish photos existed - where every item would otherwise show the
    // same Classic Crunch Burger photo - without overwriting a photo that
    // staff deliberately set in the dashboard.
    $update = $pdo->prepare(
        "UPDATE menu_items SET image = ?
         WHERE name = ?
           AND (image IS NULL OR image = ''
                OR image = 'images/menu/classic-crunch-burger.jpg')"
    );
    foreach (menu_image_map() as $name => $image) {
        $update->execute([$image, $name]);
    }
    $pdo->exec("UPDATE menu_items SET image = 'images/menu/classic-crunch-burger.jpg'
                WHERE image IS NULL OR image = ''");

    // Category rename from the Gemini-imagined menu: Chicken -> Fried Chicken.
    $pdo->exec("UPDATE menu_items SET category = 'Fried Chicken' WHERE category = 'Chicken'");

    // Kitchen-stage rename: pending/preparing/completed -> New/Frying/Served.
    $pdo->exec("UPDATE orders SET status = 'new' WHERE status = 'pending'");
    $pdo->exec("UPDATE orders SET status = 'frying' WHERE status = 'preparing'");
    $pdo->exec("UPDATE orders SET status = 'served' WHERE status = 'completed'");

    // Backfill each seeded dish's story and ingredients (hover flood panel),
    // only where still empty so staff edits are never overwritten.
    $storyUpdate = $pdo->prepare(
        "UPDATE menu_items SET story = ?, ingredients = ?
         WHERE name = ? AND (story = '' OR ingredients = '')"
    );
    foreach (menu_story_map() as $name => $details) {
        $storyUpdate->execute([$details[0], $details[1], $name]);
    }

    // Exactly one Today's Special at a time (staff-controlled flag).
    $specialCount = (int) $pdo->query(
        'SELECT COUNT(*) FROM menu_items WHERE is_special = 1'
    )->fetchColumn();
    if ($specialCount === 0) {
        $pdo->exec(
            "UPDATE menu_items SET is_special = 1
             WHERE id = (SELECT id FROM menu_items
                         WHERE name = '7alteta Family Bucket' LIMIT 1)"
        );
        $specialCount = (int) $pdo->query(
            'SELECT COUNT(*) FROM menu_items WHERE is_special = 1'
        )->fetchColumn();
        if ($specialCount === 0) {
            $pdo->exec(
                'UPDATE menu_items SET is_special = 1
                 WHERE id = (SELECT MIN(id) FROM menu_items)'
            );
        }
    } elseif ($specialCount > 1) {
        $pdo->exec(
            'UPDATE menu_items SET is_special = 0
             WHERE is_special = 1
               AND id != (SELECT MIN(id) FROM (SELECT id FROM menu_items WHERE is_special = 1) AS keep_one)'
        );
    }
}

/** Photo file for each seeded dish (images/menu/, served locally). */
function menu_image_map(): array
{
    return [
        'Classic Crunch Burger'   => 'images/menu/classic-crunch-burger.jpg',
        'Spicy Volcano Burger'    => 'images/menu/spicy-volcano-burger.jpg',
        'Double Stack Burger'     => 'images/menu/double-stack-burger.jpg',
        'Honey Mustard Burger'    => 'images/menu/honey-mustard-burger.jpg',
        'BBQ Ranch Burger'        => 'images/menu/bbq-ranch-burger.jpg',
        '7alteta Family Bucket'   => 'images/menu/7alteta-family-bucket.jpg',
        'Crispy Strips (5 pcs)'   => 'images/menu/crispy-strips.jpg',
        'Spicy Wings (8 pcs)'     => 'images/menu/spicy-wings.jpg',
        'Grilled Chicken Plate'   => 'images/menu/grilled-chicken-plate.jpg',
        'Chicken Shawarma Wrap'   => 'images/menu/chicken-shawarma-wrap.jpg',
        'Family Feast'            => 'images/menu/family-feast.jpg',
        'Seasoned Fries'          => 'images/menu/seasoned-fries.jpg',
        'Cheesy Loaded Fries'     => 'images/menu/cheesy-loaded-fries.jpg',
        'Coleslaw'                => 'images/menu/coleslaw.jpg',
        'Mozzarella Sticks'       => 'images/menu/mozzarella-sticks.jpg',
        'Garden Salad'            => 'images/menu/garden-salad.jpg',
        'Fresh Orange Juice'      => 'images/menu/fresh-orange-juice.jpg',
        'Mint Lemonade'           => 'images/menu/mint-lemonade.jpg',
        'Iced Tea'                => 'images/menu/iced-tea.jpg',
        'Soft Drink'              => 'images/menu/soft-drink.jpg',
        'Mineral Water'           => 'images/menu/mineral-water.jpg',
    ];
}


/** Story + ingredients for each seeded dish (hover flood panel). */
function menu_story_map(): array
{
    return [
        'Classic Crunch Burger' => ['Our signature crunch, built the 7alteta way: a fillet brined overnight, hand-breaded to order and fried until the coating shatters.', 'Chicken fillet, cheddar, pickles, 7FC sauce, toasted brioche bun.'],
        'Spicy Volcano Burger' => ['For heat seekers: the fillet marinates in chilli oil before frying, then meets volcano mayo that keeps building with every bite.', 'Chilli-marinated chicken fillet, jalapenos, pepper jack cheese, volcano mayo, brioche bun.'],
        'Double Stack Burger' => ['Two crunchy fillets stacked high with double cheese - the burger you need both hands and a plan for.', 'Two chicken fillets, double cheese, caramelised onions, smoky sauce, brioche bun.'],
        'Honey Mustard Burger' => ['Sweet meets tangy: a golden fillet glazed in honey mustard while it is still crackling from the fryer.', 'Chicken fillet, honey mustard glaze, lettuce, tomato, brioche bun.'],
        'BBQ Ranch Burger' => ['Smoky barbecue glaze, cool ranch and crispy onion rings - a backyard cookout in burger form.', 'BBQ-glazed chicken fillet, ranch dressing, crispy onion rings, lettuce, brioche bun.'],
        '7alteta Family Bucket' => ['The flagship: eight pieces of our house-spice fried chicken, brined, breaded and fried in small batches for sharing.', 'Eight chicken pieces, house-spice flour blend, sea salt.'],
        'Crispy Strips (5 pcs)' => ['Hand-cut strips with the same signature breading, made for dipping, dunking and sharing (or not).', 'Chicken breast strips, seasoned flour coating, dipping sauce.'],
        'Spicy Wings (8 pcs)' => ['Double-fried wings tossed in fiery 7FC hot sauce, with celery sticks to cool the burn between bites.', 'Chicken wings, 7FC hot sauce, celery.'],
        'Grilled Chicken Plate' => ['The lighter plate: char-grilled chicken breast over herbed rice with vegetables straight off the grill.', 'Grilled chicken breast, herbed rice, grilled vegetables.'],
        'Chicken Shawarma Wrap' => ['Marinated chicken shavings wrapped tight in saj bread with garlic sauce and pickles, pressed until crisp.', 'Marinated chicken, garlic sauce, pickles, saj bread.'],
        'Family Feast' => ['The full table: twelve chicken pieces, four fries, coleslaw and a litre of drink - nobody leaves hungry.', 'Twelve chicken pieces, four portions of fries, coleslaw, 1-litre soft drink.'],
        'Seasoned Fries' => ['Crispy fries dusted while hot with our house-spice seasoning, so every fry carries the flavour.', 'Potatoes, house-spice seasoning, sea salt.'],
        'Cheesy Loaded Fries' => ['Fries loaded with cheese sauce, crispy chicken bits and jalapenos - a side that eats like a meal.', 'Fries, cheese sauce, chicken bits, jalapenos.'],
        'Coleslaw' => ['Fresh cabbage and carrot in a light, creamy dressing - the cool crunch that balances the heat.', 'Cabbage, carrot, light creamy dressing.'],
        'Mozzarella Sticks' => ['Golden, stretchy mozzarella sticks with marinara for dipping. Pull one apart and watch the cheese go.', 'Mozzarella, seasoned breadcrumb coating, marinara dip.'],
        'Garden Salad' => ['Mixed greens, cucumber and tomato with a bright lemon-olive dressing, chopped fresh each day.', 'Mixed greens, cucumber, tomato, lemon-olive dressing.'],
        'Fresh Orange Juice' => ['Oranges squeezed fresh and served chilled - no concentrate, just sunshine in a glass.', 'Fresh oranges.'],
        'Mint Lemonade' => ['Lemon and fresh mint over crushed ice with a touch of honey - our most refreshing pour.', 'Lemon, fresh mint, honey, crushed ice.'],
        'Iced Tea' => ['House-brewed peach iced tea, steeped daily and served over ice.', 'Black tea, peach, ice.'],
        'Soft Drink' => ['A chilled 330 ml can - cola, lemon-lime or orange - the classic partner for fried chicken.', 'Carbonated soft drink, 330 ml.'],
        'Mineral Water' => ['Still mineral water, 600 ml, served cold.', 'Mineral water, 600 ml.'],
    ];
}

/** Seed menu, tables and the staff account - only when tables are empty. */
function seed_database(PDO $pdo, array $config): void
{
    // ---- Staff account (password stored with password_hash, never plain) --
    $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count === 0) {
        $insert = $pdo->prepare(
            'INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)'
        );
        $insert->execute([
            $config['staff_username'],
            password_hash($config['staff_password'], PASSWORD_DEFAULT),
            'staff',
        ]);
    }

    // ---- Menu items ---------------------------------------------------------
    $count = (int) $pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn();
    if ($count === 0) {
        $menu = [
            // name, category, price (EGP), description, spicy, popular
            ['Classic Crunch Burger', 'Burgers', 145, 'Crispy fried chicken fillet, cheddar, pickles and 7FC sauce in a toasted brioche bun.', 0, 1],
            ['Spicy Volcano Burger', 'Burgers', 165, 'Chilli-marinated fillet, jalapenos, pepper jack cheese and volcano mayo.', 1, 1],
            ['Double Stack Burger', 'Burgers', 210, 'Two crunchy fillets, double cheese, caramelised onions and smoky sauce.', 0, 0],
            ['Honey Mustard Burger', 'Burgers', 155, 'Golden fillet glazed with honey mustard, lettuce and tomato.', 0, 0],
            ['BBQ Ranch Burger', 'Burgers', 170, 'BBQ-glazed chicken, ranch dressing, crispy onion rings.', 0, 0],
            ['7alteta Family Bucket', 'Fried Chicken', 320, 'Eight pieces of our signature house-spice fried chicken, made for sharing.', 1, 1],
            ['Crispy Strips (5 pcs)', 'Fried Chicken', 135, 'Hand-breaded chicken strips with your choice of dipping sauce.', 0, 1],
            ['Spicy Wings (8 pcs)', 'Fried Chicken', 120, 'Wings tossed in fiery 7FC hot sauce with celery sticks.', 1, 0],
            ['Grilled Chicken Plate', 'Fried Chicken', 185, 'Char-grilled chicken breast, herbed rice and grilled vegetables.', 0, 0],
            ['Chicken Shawarma Wrap', 'Fried Chicken', 95, 'Marinated chicken shavings, garlic sauce and pickles in saj bread.', 0, 1],
            ['Family Feast', 'Fried Chicken', 520, 'Twelve chicken pieces, four fries, coleslaw and a 1-litre drink.', 0, 0],
            ['Seasoned Fries', 'Sides', 55, 'Crispy fries dusted with our house-spice seasoning.', 0, 1],
            ['Cheesy Loaded Fries', 'Sides', 85, 'Fries loaded with cheese sauce, chicken bits and jalapenos.', 1, 0],
            ['Coleslaw', 'Sides', 40, 'Fresh cabbage and carrot slaw in a light creamy dressing.', 0, 0],
            ['Mozzarella Sticks', 'Sides', 75, 'Golden mozzarella sticks with marinara dip.', 0, 0],
            ['Garden Salad', 'Sides', 65, 'Mixed greens, cucumber, tomato and lemon-olive dressing.', 0, 0],
            ['Fresh Orange Juice', 'Drinks', 60, 'Freshly squeezed oranges, served chilled.', 0, 0],
            ['Mint Lemonade', 'Drinks', 50, 'Lemon, fresh mint and a touch of honey over crushed ice.', 0, 1],
            ['Iced Tea', 'Drinks', 45, 'House-brewed peach iced tea.', 0, 0],
            ['Soft Drink', 'Drinks', 30, 'Chilled 330 ml can - cola, lemon-lime or orange.', 0, 0],
            ['Mineral Water', 'Drinks', 20, 'Still mineral water, 600 ml.', 0, 0],
        ];
        $images = menu_image_map();
        $stories = menu_story_map();
        $insert = $pdo->prepare(
            'INSERT INTO menu_items
                (name, category, price, description, is_spicy, is_popular, image,
                 story, ingredients, is_special)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($menu as $item) {
            $item[] = $images[$item[0]] ?? 'images/menu/classic-crunch-burger.jpg';
            $item[] = $stories[$item[0]][0] ?? $item[3];
            $item[] = $stories[$item[0]][1] ?? '';
            // Exactly one seeded Today's Special: the flagship bucket.
            $item[] = $item[0] === '7alteta Family Bucket' ? 1 : 0;
            $insert->execute($item);
        }
    }

    // ---- Restaurant tables T01-T08 (floor plan) -----------------------------
    $count = (int) $pdo->query('SELECT COUNT(*) FROM restaurant_tables')->fetchColumn();
    if ($count === 0) {
        $tables = [
            ['T01', 2, 'Window', 'available'],
            ['T02', 2, 'Window', 'available'],
            ['T03', 4, 'Main Hall', 'available'],
            ['T04', 4, 'Main Hall', 'available'],
            ['T05', 4, 'Main Hall', 'available'],
            ['T06', 6, 'Family Corner', 'available'],
            ['T07', 6, 'Family Corner', 'reserved'],
            ['T08', 8, 'VIP Area', 'occupied'],
        ];
        $insert = $pdo->prepare(
            'INSERT INTO restaurant_tables (name, seats, zone, status) VALUES (?, ?, ?, ?)'
        );
        foreach ($tables as $table) {
            $insert->execute($table);
        }
    }

    // ---- Guest reviews (seeded examples, 0-5 stars) -------------------------
    $count = (int) $pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn();
    if ($count === 0) {
        $insert = $pdo->prepare(
            'INSERT INTO reviews (customer_name, stars, comment) VALUES (?, ?, ?)'
        );
        $insert->execute(['Ahmed H.', 5, 'Best crunch in town! Fast delivery and hot food.']);
        $insert->execute(['Salma M.', 4, 'Volcano wings were amazing, table assignment was super easy.']);
    }
}
