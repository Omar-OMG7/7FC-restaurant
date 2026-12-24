# 7FC — 7alteta Fried Chicken

**Restaurant Web Application — CNC111 Network and Web Programming Project (Phase I & Phase II)**
E-JUST University · Computer Science and Information Technology Programs

We built this website for a fried chicken restaurant called
**7FC (7alteta Fried Chicken)**. Customers can look at the menu, hover over
a dish to see its story and ingredients, and order for **delivery, dine-in
or pickup**. The site also has saved delivery addresses, automatic table
assignment, an order tracker and **0-5 star reviews**. Staff log in from
the **"Staff Member?"** button to see kitchen orders
(New, Frying, Packing, Ready, Served), edit the menu, and manage
reservations, tables and reviews.

We used XHTML, external CSS, JavaScript, AJAX (JSON and XML), PHP and
MySQL, as required in the CNC111 project.

---

## 1. Project structure

The project folders are organised like this:

```text
7fc-restaurant-php/
│
├── index.html                  ← The single page (XHTML 1.0 Strict, DTD-valid).
│                                Content only: no inline styles, no inline
│                                scripts, no inline event handlers.
├── manifest.webmanifest        ← Phone/installable web-app manifest
│                                (name, icons, theme colour; no service
│                                worker)
├── START-HERE.txt              ← 1-minute portable + phone + guide
├── START-7FC-WINDOWS.bat       ← Double-click portable launcher (Windows)
├── start-7fc.sh                ← Portable launcher (Linux)
├── start-7fc.command           ← Portable launcher (macOS, double-click)
├── REQUIREMENTS-CHECKLIST.md   ← Where each CNC111 requirement is done
├── .htaccess                   ← Apache: directory index, no listing,
│                                database files are blocked
│
├── css/
│   └── style.css              ← All presentation. External stylesheet with
│                                element / class / id / combinator / attribute
│                                selectors and responsive media queries.
│
├── js/
│   ├── theme.js               ← Dark/light mode. Loaded in <head> without
│   │                            defer; sets data-theme before first render
│   │                            (saved choice, else OS preference).
│   ├── validation.js          ← Client-side validation. Reusable regex
│   │                            validator functions (parameters + return
│   │                            values), no DOM dependencies.
│   └── app.js                 ← Behaviour: hash-routed pages (#menu,
│                                #reviews, #track, …), hover menu panel,
│                                cart, checkout steps, auto table preview,
│                                live tracker, reviews, staff portal.
│                                AJAX with JSON (fetch) and XML (DOMParser).
│
├── images/                    ← Local photos + branding (works offline)
│   ├── logo.png              ← The 7alteta logo, transparent background
│   │                            (header, hero, footer)
│   ├── favicon.ico            ← Browser-tab icon (16/32/48 px)
│   ├── favicon-32x32.png      ← Tab icon, PNG
│   ├── favicon-16x16.png      ← Tab icon, small PNG
│   ├── apple-touch-icon.png   ← 180×180 home-screen icon
│   ├── icon-192.png           ← PWA/install icon 192×192
│   ├── icon-512.png           ← PWA/install icon 512×512
│   ├── hero.jpg               ← Landing hero food photo
│   ├── hero-burger.jpg        ← Today's Special banner photo
│   └── menu/                  ← One photo per dish (21 files), referenced
│                                by menu_items.image in the database
│
├── includes/                  ← Shared PHP code (server side)
│   ├── config.php             ← Database + staff-account configuration.
│   ├── db.php                 ← PDO connection (MySQL primary, SQLite
│   │                            fallback), schema creation, seed data.
│   ├── functions.php          ← JSON responses, escaping (XSS), sessions,
│   │                            staff authentication guard.
│   ├── validation.php         ← Server-side regex validation mirroring
│   │                            js/validation.js rule for rule.
│   ├── delivery.php           ← Delivery zones + fees (server-side truth)
│   │                            and order time estimates.
│   └── tables.php             ← Auto table assignment: best-fit free table,
│                                two combined for large groups, waitlist
│                                when nothing fits (shared by preview +
│                                order creation, so both give the same table).
│
├── api/                       ← AJAX endpoints (JSON, plus one XML)
│   ├── menu.php               ← GET menu incl. sold-out, story, ingredients
│   │                            (category filter + search)
│   ├── special.php            ← GET Today's Special as XML (staff-flagged)
│   ├── tables.php             ← GET floor-plan tables T01–T08
│   ├── table-preview.php      ← GET auto-assigned table preview
│   │                            (chairs + date + time)
│   ├── orders.php             ← POST checkout (delivery/dine-in/pickup;
│   │                            dine-in auto-assigns table(s))
│   │                            · GET staff kitchen order list
│   ├── track.php              ← GET live order status (order id + phone)
│   ├── reviews.php            ← GET reviews + average · POST a review
│   ├── addresses.php          ← GET/POST/DELETE saved delivery addresses
│   │                            (by phone) + delivery zone fees
│   ├── reservations.php       ← POST reservation · GET staff list
│   ├── login.php              ← POST staff login (password_verify + session)
│   ├── logout.php             ← POST staff logout
│   ├── me.php                 ← GET current staff session state
│   └── staff/                 ← Staff-only endpoints (401 when logged out)
│       ├── dashboard.php      ← GET statistics (revenue, orders, reviews…)
│       ├── order-status.php   ← POST kitchen-stage transitions
│       ├── reservation-status.php ← POST confirm / cancel reservation
│       ├── menu.php           ← GET/POST/PUT/DELETE menu management
│       ├── menu-toggle.php    ← POST Available / Sold Out toggle
│       ├── menu-special.php   ← POST Make Special (only one special)
│       ├── menu-price.php     ← POST inline price editing
│       ├── reviews.php        ← DELETE a review (moderation)
│       └── table-status.php   ← POST table status (floor-plan colour)
│
├── database/
│   └── schema.sql             ← MySQL schema + seed data for phpMyAdmin
│                                import (database `7fc_restaurant`).
│
├── docs/
│   ├── 7FC_Project_Documentation.pdf  ← Submission documentation (A4):
│   │                            cover sheet, requirements, UML diagrams,
│   │                            ERD, validation and AJAX design.
│   ├── 7FC_Project_Documentation.md   ← Editable source of the document.
│   └── generate_pdf.php       ← Regenerates the PDF: php docs/generate_pdf.php
│
├── tests/
│   └── run_tests.sh           ← Test script:
│                                bash tests/run_tests.sh
│
└── README.md                  ← This file.
```

## 2. How to run

### Option 1 - Portable version (no installation)

Use the **portable package** (`7fc-restaurant-php-portable.zip`): extract it
to a writable folder, then double-click `START-7FC-WINDOWS.bat` (Windows,
bundled PHP runtime included) or run `./start-7fc.sh` /
`start-7fc.command` (Linux/macOS, uses system PHP). The browser opens the
site; the terminal prints the address to open **on your phone** (same
Wi-Fi, e.g. `http://192.168.1.20:8000/` — allow the Windows Firewall
prompt). The portable version saves its SQLite database in the `data/` folder.
It works without internet. See `START-HERE.txt` for more details.

### Option 2 - XAMPP with MySQL

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and
   **MySQL** from the control panel.
2. Copy this whole folder into `C:\xampp\htdocs\` (Windows) or
   `/opt/lampp/htdocs/` (Linux), e.g. `htdocs/7fc-restaurant-php/`.
3. Open <http://localhost/phpmyadmin>, go to the **Import** tab, choose
   `database/schema.sql`, and click **Go**. This creates the MySQL database
   `7fc_restaurant` with all tables and seed data. It is a clean-install
   script: it drops any existing `7fc_restaurant` database first (so an old table does not cause import errors), so it is for a clean
   install only: do not
   re-import it after taking real orders, and do not edit out the
   `DROP DATABASE` line to re-import over a live database (the seed
   inserts would duplicate dishes and reviews).
   *(If you skip this step, the app creates the same database automatically
   on its first request — see `includes/db.php`.)*

   **Updating an existing copy?** Just replace the project folder in
   `htdocs`, then hard-refresh the browser (**Ctrl+F5**) — do **not**
   re-import. On the first request the app migrates your existing database
   in place and keeps your orders and reservations.
4. Open <http://localhost/7fc-restaurant-php/> in your browser.

Default database settings (in `includes/config.php`) match a fresh XAMPP
install: host `localhost`, database `7fc_restaurant`, user `root`, no
password. Change them there, or with environment variables
(`DB_DRIVER`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`,
`SQLITE_PATH`, `STAFF_USERNAME`, `STAFF_PASSWORD`).

### Option 3 - PHP only

If no MySQL server is reachable, the app automatically falls back to a
SQLite database file with the same tables (`database/7fc.sqlite`,
created and seeded on first run). All you need is PHP:

```bash
cd 7fc-restaurant-php
php -S localhost:8000
# open http://localhost:8000
```

To choose the database yourself:

```bash
DB_DRIVER=mysql  php -S localhost:8000   # MySQL only
DB_DRIVER=sqlite php -S localhost:8000   # SQLite fallback only
```

### Staff login

| Username | Password        |
|----------|-----------------|
| `admin`  | `7fc-admin-2026` |

The password is stored hashed (`password_hash`) and checked with
`password_verify`; login state is a PHP session. To change the seeded
account, set `STAFF_USERNAME` / `STAFF_PASSWORD` before the first run on a
fresh database.

## 3. Features

**Customer side**

- Welcome page with the logo, buttons to the menu, reviews and project
  docs, and a top bar with Menu, Reviews, Track Order, Cart, a dark/light
  mode toggle and a "Staff Member?" button. Pages change without reloading
  the whole site, using hash links like `#menu` and `#reviews`.
- Menu with 21 dishes in four categories: Fried Chicken, Burgers, Sides
  and Drinks. There is a search box and category buttons. Hovering over a
  dish opens a panel beside it with the dish story and ingredients.
  Clicking the dish adds it to the cart. Sold-out dishes cannot be added.
- Today's Special banner. Staff choose the special dish, and only one
  dish is special at a time. This part is loaded as XML.
- Cart drawer with quantity buttons and the subtotal.
- Checkout in steps. First the customer chooses Delivery, Dine-In or
  Pickup.
  - Delivery: the customer can use a saved address or write a new one.
    Delivery fees are: Borg El Arab 20 EGP, New Borg El Arab 25,
    King Mariout 35, Amreya 40, Agami 50, Alexandria 60.
  - Dine-In: the customer writes their name, number of chairs, date and
    time. The site shows the floor plan and the table that will be
    assigned. For large groups, two tables can be combined. If no table
    is free, the customer gets a waitlist message.
  - Pickup: no address and no delivery fee.
- Confirmation page with the order number and total. The total is
  calculated on the server from the database prices.
- Order tracker: the customer enters the order number and phone number
  and sees the kitchen stage: New, Frying, Packing, Ready, Served.
  Delivery orders also have Out for Delivery.
- Reviews page with 0 to 5 stars. Zero stars is allowed. The page shows
  the average rating.
- Project Docs & UML page inside the site, with a link to the PDF.

**Staff side** (login from "Staff Member?")

- Dashboard with revenue, orders, reservations, tables and reviews.
- Kitchen board with the orders and a button to move each order to the
  next stage. Orders can also be cancelled before they are Ready.
- Menu Manager: change prices, mark dishes Available or Sold Out, choose
  Today's Special, and add or edit dishes with photo, description, story
  and ingredients.
- Confirm or cancel reservations, change table status, and delete
  reviews.

## 4. CNC111 requirements

| Requirement | Where we did it |
|---|---|
| **HTML** — readable, indented, commented; well-formed XHTML; validates against W3C XHTML; content separated from presentation | `index.html`: XHTML 1.0 Strict doctype, lowercase tags, every tag closed (`<br />`, `<input … />`), quoted attributes, correct nesting, section comments throughout. No `<style>`, no inline `style=`, no inline handlers — presentation lives in `css/style.css`, behaviour in `js/`.  |
| **CSS** — external files; responsive; selectors (class, id, element, combinators) | `css/style.css` is the only stylesheet, linked from `index.html`. It uses element (`body`, `label`), class (`.menu-card`), id (`#floor-plan`), descendant (`.menu-card .item-price`), child (`.category-pills > .pill`), adjacent-sibling (`label + input`), attribute (`input[type="text"]`) and pseudo-class selectors (`:hover`, `:focus-within`), plus responsive media queries (the hover panel is shown under the card on small screens) and `prefers-reduced-motion` support. |
| **JavaScript** — functions (declaration, invocation, parameters, return values); separate files; modularity/reusability | `js/validation.js` (validators returning `{valid, message}`) and `js/app.js` (functions: `openPage` hash router, `loadMenu`, `addToCart`, `previewAssignedTable`, `loadTrackedOrder`, …). No JavaScript inside `index.html`; data from the server is escaped before it is shown on the page. |
| **Validation** — client-side **and** server-side; regular expressions; friendly messages | Same regex rules in `js/validation.js` and `includes/validation.php`: name, Egyptian mobile (`^(?:\+20\|0)?1[0125][0-9]{8}$`), email, date, time, chairs 1–16, guests ≤ seats, price, quantity, order type, delivery area/street/building/floor/apartment, image filename, review stars 0–5, comment/story/ingredients lengths. Errors appear under each field in plain language; the server checks it again and returns 422 with a message for each wrong field. |
| **XML or JSON-based AJAX** — XML interchange parsed in JS; JSON parsed/serialised securely and efficiently | We used both. JSON: all `api/*.php` endpoints via `fetch` + `JSON.stringify`/`response.json()` (menu, table preview, tracker polling, reviews, staff actions). XML: `api/special.php` returns a `<special>` XML document (dish chosen by staff with story/ingredients) parsed with `DOMParser` in `loadTodaysSpecial()` (`js/app.js`). |
| **Server side: PHP** | All server logic is PHP (`includes/`, `api/`): sessions, `password_hash`/`password_verify`, PDO prepared statements, `htmlspecialchars` for output, totals and table assignment calculated on the server, JSON errors with HTTP status codes (201/401/404/409/422). |
| **Database** — simple related tables | MySQL database `7fc_restaurant` (`database/schema.sql`, imported with phpMyAdmin) with eight related tables: `users`, `menu_items` (photo, story, ingredients, `is_special`), `restaurant_tables`, `customer_addresses`, `orders` (type, kitchen stage, delivery fee + address snapshot, assigned table(s)/chairs/reservation), `order_items`, `reservations`, `reviews`, linked by foreign keys. Accessed via PDO; if MySQL is not available, the same tables are created in SQLite. |
| **Functionality / features** | The features above are tested with the script in `tests/run_tests.sh`. |
| **UX / design** | Sticky header with logo + one name + "Staff Member?" entry, **dark/light mode** (CSS variables, the choice is saved and the device setting is used by default; photo hero, transparent favicon, hover menu panel, cart drawer, checkout steps, order tracker, Kitchen Display board, red/gold colours matching the logo, responsive layout, colour-coded floor plan, small confirmation messages and inline validation messages. All images are local, so the site works offline. |
| **Documentation** | `docs/7FC_Project_Documentation.pdf`: official cover sheet, numbered sections, stakeholders, functional & non-functional requirements, architecture, UML use-case/class/sequence diagrams, ERD + schema, validation & AJAX design, and interface design. |

## 5. Testing

```bash
bash tests/run_tests.sh
```

We wrote a test script to check the main parts of the site. It starts
the app with a temporary database and tests the menu, orders, delivery
fees, saved addresses, table assignment, order tracking, reviews, staff
login, kitchen stages, menu editing and validation. It also checks that
`index.html` is valid XHTML and that the CSS and JavaScript are in
separate files.

## 6. Image credits

Each dish photo was downloaded into `images/menu/` and resized to
800x500 so the project works offline. Sources:

- `images/menu/7alteta-family-bucket.jpg` — we added the حلتيتة logo to the bucket photo ourselves (base photo: https://yaboow.com/en/product/9322/LARGE_SPACE_DEPOSABLE_BAMBOO_PULP_PAPER__CONTAINER), resized to 800x500
- `images/menu/bbq-ranch-burger.jpg` — https://www.ubereats.com/ca/store/holyshakes-calgary-sage-hill/8uA7tqBAW7uBLl6YfCgsJg
- `images/menu/cheesy-loaded-fries.jpg` — https://flames-on-grill-boronia.nextorder.com/
- `images/menu/chicken-shawarma-wrap.jpg` — https://blossomhomelife.com/incredible-homemade-chicken-shawarma-wrap/
- `images/menu/classic-crunch-burger.jpg` — https://airfryerschnell.de/crispy-chicken-burger-heissluftfritteuse/
- `images/menu/coleslaw.jpg` — https://myloview.com/images/theme/coleslaw/16/
- `images/menu/crispy-strips.jpg` — https://rrrrecipes.com/crispy-air-fryer-chicken-tenders-5-irresistible-secrets/
- `images/menu/double-stack-burger.jpg` — https://chefmio.com.br/handmadebbq?nomeCategoria=burger&idCategoria=7166
- `images/menu/family-feast.jpg` — https://tamkeen360.com/r/good-time?lang=ar
- `images/menu/fresh-orange-juice.jpg` — https://thenounproject.com/browse/photos/term/juice-cart/?page=9
- `images/menu/garden-salad.jpg` — https://orders.popskitchen.in/menu/garden-fresh-salad/
- `images/menu/grilled-chicken-plate.jpg` — https://www.Svetness.com/blogs/personal-trainers-answer-should-you-eat-before-or-after-a-workout
- `images/menu/honey-mustard-burger.jpg` — http://burgerpointzm.nl/
- `images/menu/iced-tea.jpg` — https://recipeward.com/easy-peach-tea-recipe/
- `images/menu/mineral-water.jpg` — https://sciencephotogallery.com/featured/mineral-water-wladimir-bulgar.html?product=greeting-card
- `images/menu/mint-lemonade.jpg` — https://chefstrawberry.com/mint-lemonade-drink/
- `images/menu/mozzarella-sticks.jpg` — https://toast.app/r/wild-wing-cafe-farragut-tn-11335-campbell-lakes-drive/order/item-dr-pepper_dfae5241-5eb1-4140-ac84-b2835b3b35fa
- `images/menu/seasoned-fries.jpg` — https://menupictures.vgrubs.com/picture.php?/3835/category/22/74/2/posted-weekly-list-2025
- `images/menu/soft-drink.jpg` — https://www.1gcfilters.com/
- `images/menu/spicy-volcano-burger.jpg` — https://eato.health/food/smashburger-crispy-brussels-sprouts-29367765-1
- `images/menu/spicy-wings.jpg` — https://itsonly.recipes/view/spicy-chicken-wings

Hero/banner photography is from [Pexels](https://www.pexels.com). The
7alteta logo (`images/logo.png`, transparent background, and the favicons made from it) is our team logo.
