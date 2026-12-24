-- ============================================================================
-- 7FC - 7alteta Fried Chicken : MySQL database schema and seed data
-- CNC111 Network and Web Programming Project (Phase I & Phase II)
-- ----------------------------------------------------------------------------
-- HOW TO USE (XAMPP / phpMyAdmin):
--   1. Start Apache and MySQL in the XAMPP control panel.
--   2. Open http://localhost/phpmyadmin and choose the "Import" tab.
--   3. Select this file (database/schema.sql) and click "Go".
--   4. The database "7fc_restaurant" is created with all tables and data.
--
-- Note: if you skip this step, the PHP application creates the same
-- database, tables and seed data automatically on its first request
-- (see includes/db.php). Importing this file is the documented setup.
--
-- EXISTING DATABASE? You do NOT need to re-import this file after updating
-- the project: includes/db.php migrates your database in place on the first
-- request (adds customer_addresses, delivery columns, menu story/ingredients/
-- is_special, the reviews table and the auto-table-assignment order fields;
-- renames the "Chicken" category to "Fried Chicken" and the old order
-- statuses to the kitchen stages new/frying/packing/ready/served) without
-- deleting any orders.
--
-- CLEAN INSTALL: this script first drops any existing "7fc_restaurant"
-- database, so an old/incompatible copy of the tables (for example a
-- menu_items table without a "description" column, which causes MySQL
-- error #1054 on import) can never break the setup. WARNING: dropping
-- deletes any orders/reservations already stored, so this file is for a
-- CLEAN INSTALL ONLY. Do not edit out the DROP line and re-import over a
-- live database: the seed INSERTs would duplicate dishes/reviews. To keep
-- existing data, simply do not re-import - the app migrates in place.
-- ============================================================================

DROP DATABASE IF EXISTS `7fc_restaurant`;

CREATE DATABASE `7fc_restaurant`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `7fc_restaurant`;

-- ----------------------------------------------------------------------------
-- Table: users  (staff accounts; passwords are stored hashed, never plain)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(20)  NOT NULL DEFAULT 'staff',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default staff account: username "admin", password "7fc-admin-2026".
-- The value below is a password_hash() of that password (bcrypt).
INSERT IGNORE INTO users (username, password_hash, role) VALUES
    ('admin', '$2y$10$7fNPvARwCz7QY1FbMHTCsu1USMbl9I/QuGm3Kmlvk52zpxGaksYEG', 'staff');

-- ----------------------------------------------------------------------------
-- Table: menu_items  (dishes shown to customers; category is Fried Chicken,
-- Burgers, Sides or Drinks. story + ingredients fill the hover "flood
-- panel"; exactly one row has is_special = 1 - Today's Special, chosen by
-- staff in the Menu Manager. available = 0 shows a SOLD OUT badge;
-- hidden = 1 removes a dish from the public menu entirely, used when a
-- dish in past orders is deleted so order history stays intact.)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS menu_items (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    category    VARCHAR(30)   NOT NULL,
    price       DECIMAL(10,2) NOT NULL,
    description TEXT          NOT NULL,
    story       TEXT          NOT NULL DEFAULT '',
    ingredients TEXT          NOT NULL DEFAULT '',
    is_spicy    TINYINT       NOT NULL DEFAULT 0,
    is_popular  TINYINT       NOT NULL DEFAULT 0,
    is_special  TINYINT       NOT NULL DEFAULT 0,
    available   TINYINT       NOT NULL DEFAULT 1,
    hidden      TINYINT       NOT NULL DEFAULT 0,
    image       VARCHAR(255)  NOT NULL DEFAULT 'images/menu/classic-crunch-burger.jpg'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO menu_items (name, category, price, description, story, ingredients, is_spicy, is_popular, is_special, image) VALUES
    ('Classic Crunch Burger', 'Burgers', 145, 'Crispy fried chicken fillet, cheddar, pickles and 7FC sauce in a toasted brioche bun.', 'Our signature crunch, built the 7alteta way: a fillet brined overnight, hand-breaded to order and fried until the coating shatters.', 'Chicken fillet, cheddar, pickles, 7FC sauce, toasted brioche bun.', 0, 1, 0, 'images/menu/classic-crunch-burger.jpg'),
    ('Spicy Volcano Burger', 'Burgers', 165, 'Chilli-marinated fillet, jalapenos, pepper jack cheese and volcano mayo.', 'For heat seekers: the fillet marinates in chilli oil before frying, then meets volcano mayo that keeps building with every bite.', 'Chilli-marinated chicken fillet, jalapenos, pepper jack cheese, volcano mayo, brioche bun.', 1, 1, 0, 'images/menu/spicy-volcano-burger.jpg'),
    ('Double Stack Burger', 'Burgers', 210, 'Two crunchy fillets, double cheese, caramelised onions and smoky sauce.', 'Two crunchy fillets stacked high with double cheese - the burger you need both hands and a plan for.', 'Two chicken fillets, double cheese, caramelised onions, smoky sauce, brioche bun.', 0, 0, 0, 'images/menu/double-stack-burger.jpg'),
    ('Honey Mustard Burger', 'Burgers', 155, 'Golden fillet glazed with honey mustard, lettuce and tomato.', 'Sweet meets tangy: a golden fillet glazed in honey mustard while it is still crackling from the fryer.', 'Chicken fillet, honey mustard glaze, lettuce, tomato, brioche bun.', 0, 0, 0, 'images/menu/honey-mustard-burger.jpg'),
    ('BBQ Ranch Burger', 'Burgers', 170, 'BBQ-glazed chicken, ranch dressing, crispy onion rings.', 'Smoky barbecue glaze, cool ranch and crispy onion rings - a backyard cookout in burger form.', 'BBQ-glazed chicken fillet, ranch dressing, crispy onion rings, lettuce, brioche bun.', 0, 0, 0, 'images/menu/bbq-ranch-burger.jpg'),
    ('7alteta Family Bucket', 'Fried Chicken', 320, 'Eight pieces of our signature house-spice fried chicken, made for sharing.', 'The flagship: eight pieces of our house-spice fried chicken, brined, breaded and fried in small batches for sharing.', 'Eight chicken pieces, house-spice flour blend, sea salt.', 1, 1, 1, 'images/menu/7alteta-family-bucket.jpg'),
    ('Crispy Strips (5 pcs)', 'Fried Chicken', 135, 'Hand-breaded chicken strips with your choice of dipping sauce.', 'Hand-cut strips with the same signature breading, made for dipping, dunking and sharing (or not).', 'Chicken breast strips, seasoned flour coating, dipping sauce.', 0, 1, 0, 'images/menu/crispy-strips.jpg'),
    ('Spicy Wings (8 pcs)', 'Fried Chicken', 120, 'Wings tossed in fiery 7FC hot sauce with celery sticks.', 'Double-fried wings tossed in fiery 7FC hot sauce, with celery sticks to cool the burn between bites.', 'Chicken wings, 7FC hot sauce, celery.', 1, 0, 0, 'images/menu/spicy-wings.jpg'),
    ('Grilled Chicken Plate', 'Fried Chicken', 185, 'Char-grilled chicken breast, herbed rice and grilled vegetables.', 'The lighter plate: char-grilled chicken breast over herbed rice with vegetables straight off the grill.', 'Grilled chicken breast, herbed rice, grilled vegetables.', 0, 0, 0, 'images/menu/grilled-chicken-plate.jpg'),
    ('Chicken Shawarma Wrap', 'Fried Chicken', 95, 'Marinated chicken shavings, garlic sauce and pickles in saj bread.', 'Marinated chicken shavings wrapped tight in saj bread with garlic sauce and pickles, pressed until crisp.', 'Marinated chicken, garlic sauce, pickles, saj bread.', 0, 1, 0, 'images/menu/chicken-shawarma-wrap.jpg'),
    ('Family Feast', 'Fried Chicken', 520, 'Twelve chicken pieces, four fries, coleslaw and a 1-litre drink.', 'The full table: twelve chicken pieces, four fries, coleslaw and a litre of drink - nobody leaves hungry.', 'Twelve chicken pieces, four portions of fries, coleslaw, 1-litre soft drink.', 0, 0, 0, 'images/menu/family-feast.jpg'),
    ('Seasoned Fries', 'Sides', 55, 'Crispy fries dusted with our house-spice seasoning.', 'Crispy fries dusted while hot with our house-spice seasoning, so every fry carries the flavour.', 'Potatoes, house-spice seasoning, sea salt.', 0, 1, 0, 'images/menu/seasoned-fries.jpg'),
    ('Cheesy Loaded Fries', 'Sides', 85, 'Fries loaded with cheese sauce, chicken bits and jalapenos.', 'Fries loaded with cheese sauce, crispy chicken bits and jalapenos - a side that eats like a meal.', 'Fries, cheese sauce, chicken bits, jalapenos.', 1, 0, 0, 'images/menu/cheesy-loaded-fries.jpg'),
    ('Coleslaw', 'Sides', 40, 'Fresh cabbage and carrot slaw in a light creamy dressing.', 'Fresh cabbage and carrot in a light, creamy dressing - the cool crunch that balances the heat.', 'Cabbage, carrot, light creamy dressing.', 0, 0, 0, 'images/menu/coleslaw.jpg'),
    ('Mozzarella Sticks', 'Sides', 75, 'Golden mozzarella sticks with marinara dip.', 'Golden, stretchy mozzarella sticks with marinara for dipping. Pull one apart and watch the cheese go.', 'Mozzarella, seasoned breadcrumb coating, marinara dip.', 0, 0, 0, 'images/menu/mozzarella-sticks.jpg'),
    ('Garden Salad', 'Sides', 65, 'Mixed greens, cucumber, tomato and lemon-olive dressing.', 'Mixed greens, cucumber and tomato with a bright lemon-olive dressing, chopped fresh each day.', 'Mixed greens, cucumber, tomato, lemon-olive dressing.', 0, 0, 0, 'images/menu/garden-salad.jpg'),
    ('Fresh Orange Juice', 'Drinks', 60, 'Freshly squeezed oranges, served chilled.', 'Oranges squeezed fresh and served chilled - no concentrate, just sunshine in a glass.', 'Fresh oranges.', 0, 0, 0, 'images/menu/fresh-orange-juice.jpg'),
    ('Mint Lemonade', 'Drinks', 50, 'Lemon, fresh mint and a touch of honey over crushed ice.', 'Lemon and fresh mint over crushed ice with a touch of honey - our most refreshing pour.', 'Lemon, fresh mint, honey, crushed ice.', 0, 1, 0, 'images/menu/mint-lemonade.jpg'),
    ('Iced Tea', 'Drinks', 45, 'House-brewed peach iced tea.', 'House-brewed peach iced tea, steeped daily and served over ice.', 'Black tea, peach, ice.', 0, 0, 0, 'images/menu/iced-tea.jpg'),
    ('Soft Drink', 'Drinks', 30, 'Chilled 330 ml can - cola, lemon-lime or orange.', 'A chilled 330 ml can - cola, lemon-lime or orange - the classic partner for fried chicken.', 'Carbonated soft drink, 330 ml.', 0, 0, 0, 'images/menu/soft-drink.jpg'),
    ('Mineral Water', 'Drinks', 20, 'Still mineral water, 600 ml.', 'Still mineral water, 600 ml, served cold.', 'Mineral water, 600 ml.', 0, 0, 0, 'images/menu/mineral-water.jpg');

-- ----------------------------------------------------------------------------
-- Table: restaurant_tables  (floor-plan tables T01-T08 and their status)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS restaurant_tables (
    id     INT AUTO_INCREMENT PRIMARY KEY,
    name   VARCHAR(10) NOT NULL UNIQUE,
    seats  INT         NOT NULL,
    zone   VARCHAR(30) NOT NULL DEFAULT 'Main Hall',
    status VARCHAR(20) NOT NULL DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO restaurant_tables (name, seats, zone, status) VALUES
    ('T01', 2, 'Window', 'available'),
    ('T02', 2, 'Window', 'available'),
    ('T03', 4, 'Main Hall', 'available'),
    ('T04', 4, 'Main Hall', 'available'),
    ('T05', 4, 'Main Hall', 'available'),
    ('T06', 6, 'Family Corner', 'available'),
    ('T07', 6, 'Family Corner', 'reserved'),
    ('T08', 8, 'VIP Area', 'occupied');

-- ----------------------------------------------------------------------------
-- Table: customer_addresses  (saved delivery addresses, keyed by phone;
-- label Home/Work/Other, area is a delivery zone - see includes/delivery.php
-- for the zone fees: Borg El Arab 20, New Borg El Arab 25, King Mariout 35,
-- Amreya 40, Agami 50, Alexandria (city) 60 EGP)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS customer_addresses (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(60)  NOT NULL,
    phone         VARCHAR(20)  NOT NULL,
    label         VARCHAR(20)  NOT NULL DEFAULT 'Home',
    area          VARCHAR(60)  NOT NULL,
    street        VARCHAR(120) NOT NULL,
    building      VARCHAR(30)  NOT NULL,
    floor         VARCHAR(10)  NULL,
    apartment     VARCHAR(10)  NULL,
    landmark      VARCHAR(120) NULL,
    notes         TEXT         NULL,
    is_default    TINYINT      NOT NULL DEFAULT 0,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- Table: orders  (one row per customer checkout; order_type is dine_in,
-- pickup or delivery; delivery orders snapshot the address and the
-- server-computed delivery_fee, total_price = items subtotal + fee.
-- Kitchen stages in status: new -> frying -> packing -> ready -> served,
-- with out_for_delivery before served for delivery orders; cancelled is
-- terminal. Dine-in orders record chairs + reservation date/time and the
-- auto-assigned table(s): table_id, second_table_id when two tables are
-- combined for a large group, and assigned_tables as a label e.g. "T03"
-- or "T03 + T06".)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    customer_name      VARCHAR(60)   NOT NULL,
    phone              VARCHAR(20)   NOT NULL,
    table_id           INT           NULL,
    notes              TEXT          NULL,
    total_price        DECIMAL(10,2) NOT NULL,
    status             VARCHAR(20)   NOT NULL DEFAULT 'new',
    created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    order_type         VARCHAR(20)   NOT NULL DEFAULT 'dine_in',
    delivery_fee       DECIMAL(10,2) NOT NULL DEFAULT 0,
    address_id         INT           NULL,
    delivery_area      VARCHAR(60)   NULL,
    delivery_street    VARCHAR(120)  NULL,
    delivery_building  VARCHAR(30)   NULL,
    delivery_floor     VARCHAR(10)   NULL,
    delivery_apartment VARCHAR(10)   NULL,
    delivery_landmark  VARCHAR(120)  NULL,
    chairs             INT           NULL,
    reservation_date   DATE          NULL,
    reservation_time   VARCHAR(5)    NULL,
    second_table_id    INT           NULL,
    assigned_tables    VARCHAR(60)   NULL,
    FOREIGN KEY (table_id) REFERENCES restaurant_tables(id),
    FOREIGN KEY (second_table_id) REFERENCES restaurant_tables(id),
    FOREIGN KEY (address_id) REFERENCES customer_addresses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- Table: order_items  (normalised line items; unit_price is a snapshot so
-- later menu price changes never rewrite past orders)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT           NOT NULL,
    menu_item_id INT           NOT NULL,
    quantity     INT           NOT NULL,
    unit_price   DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- Table: reservations  (table bookings; status pending/confirmed/cancelled)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reservations (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    customer_name    VARCHAR(60) NOT NULL,
    phone            VARCHAR(20) NOT NULL,
    table_id         INT         NOT NULL,
    reservation_date DATE        NOT NULL,
    reservation_time VARCHAR(5)  NOT NULL,
    guests           INT         NOT NULL,
    status           VARCHAR(20) NOT NULL DEFAULT 'pending',
    created_at       DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (table_id) REFERENCES restaurant_tables(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- Table: reviews  (guest feedback from the Reviews page; stars is a whole
-- number 0-5, comment is optional; staff can delete a review to moderate)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(60)  NOT NULL,
    stars         INT          NOT NULL DEFAULT 5,
    comment       TEXT         NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO reviews (customer_name, stars, comment) VALUES
    ('Ahmed H.', 5, 'Best crunch in town! Fast delivery and hot food.'),
    ('Salma M.', 4, 'Volcano wings were amazing, table assignment was super easy.');
