# 7FC — 7alteta Fried Chicken

**Restaurant Web Application — CNC111 Network and Web Programming Project (Phase I & Phase II)**
E-JUST University · Computer Science and Information Technology Programs

A complete web application for the fictional fried-chicken restaurant
**7FC (7alteta Fried Chicken)**: customers land on a welcome screen, browse
the photo menu (hovering a dish floods out its story and ingredients),
order for **delivery, dine-in or pickup** through step-by-step checkout
pages — with a saved-addresses system, automatic table assignment and a
live order tracker — and leave **0–5 star reviews**; staff log in through
the **"Staff Member?"** entry to run the Kitchen Display board
(New → Frying → Packing → Ready → Served), the Menu Manager (inline prices,
Available/Sold Out, Make Special), reservations, tables and review
moderation. Built with well-formed XHTML, external CSS, modular
JavaScript, AJAX (JSON **and** XML), PHP and MySQL — exactly the stack
required by the CNC111 project rubric.

---

## 1. Project structure

The project is organised by responsibility, so every part can be found and
explained quickly during the lab discussion:

```text
7fc-restaurant-php/
│
├── index.html                  ← The single page (XHTML 1.0 Strict, DTD-valid).
│                                Content only: no inline styles, no inline
│                                scripts, no inline event handlers.
├── manifest.webmanifest        ← Phone/installable web-app manifest
│                                (name, icons, theme colour; no service
│                                worker, so the demo never serves stale cache)
├── START-HERE.txt              ← 1-minute portable + phone + submission guide
├── START-7FC-WINDOWS.bat       ← Double-click portable launcher (Windows)
├── start-7fc.sh                ← Portable launcher (Linux)
├── start-7fc.command           ← Portable launcher (macOS, double-click)
├── REQUIREMENTS-CHECKLIST.md   ← Every CNC111 rubric item -> evidence
├── .htaccess                   ← Apache: directory index, no listing,
│                                database files never web-accessible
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
│                                #reviews, #track, …), hover flood menu,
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
│                                order creation, so they always agree).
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
│       ├── menu-special.php   ← POST Make Special (exactly one special)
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
│   │                            ERD, validation & AJAX design, testing.
│   ├── 7FC_Project_Documentation.md   ← Editable source of the document.
│   └── generate_pdf.php       ← Regenerates the PDF: php docs/generate_pdf.php
│
├── tests/
│   └── run_tests.sh           ← 64 automated tests (TC1–TC32):
│                                bash tests/run_tests.sh
│
└── README.md                  ← This file.
```

## 2. How to run

### Option 0 — Portable double-click (lab PC / CD / USB, no installation)

Use the **portable package** (`7fc-restaurant-php-portable.zip`): extract it
to a writable folder, then double-click `START-7FC-WINDOWS.bat` (Windows,
bundled PHP runtime included) or run `./start-7fc.sh` /
`start-7fc.command` (Linux/macOS, uses system PHP). The browser opens the
site; the terminal prints the address to open **on your phone** (same
Wi-Fi, e.g. `http://192.168.1.20:8000/` — allow the Windows Firewall
prompt). SQLite data travels in the package's `data/` folder; everything
works offline. Full instructions + troubleshooting: `START-HERE.txt`.

### Option A — XAMPP (the documented course setup: PHP + MySQL)

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and
   **MySQL** from the control panel.
2. Copy this whole folder into `C:\xampp\htdocs\` (Windows) or
   `/opt/lampp/htdocs/` (Linux), e.g. `htdocs/7fc-restaurant-php/`.
3. Open <http://localhost/phpmyadmin>, go to the **Import** tab, choose
   `database/schema.sql`, and click **Go**. This creates the MySQL database
   `7fc_restaurant` with all tables and seed data. It is a clean-install
   script: it drops any existing `7fc_restaurant` database first (so a stale
   table from an earlier attempt cannot cause import errors such as MySQL
   #1054 "Unknown column"), so it is for a clean install only: do not
   re-import it after taking real orders, and do not edit out the
   `DROP DATABASE` line to re-import over a live database (the seed
   inserts would duplicate dishes and reviews).
   *(If you skip this step, the app creates the same database automatically
   on its first request — see `includes/db.php`.)*

   **Updating an existing copy?** Just replace the project folder in
   `htdocs`, then hard-refresh the browser (**Ctrl+F5**) — do **not**
   re-import. On the first request the app migrates your existing database
   in place (adds `customer_addresses`, delivery columns, menu
   `story`/`ingredients`/`is_special`, the `reviews` table and the
   auto-assignment order fields; renames the `Chicken` category to
   `Fried Chicken` and old order statuses to the kitchen stages) without
   deleting any orders or reservations.
4. Open <http://localhost/7fc-restaurant-php/> in your browser.

Default database settings (in `includes/config.php`) match a fresh XAMPP
install: host `localhost`, database `7fc_restaurant`, user `root`, no
password. Change them there, or with environment variables
(`DB_DRIVER`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`,
`SQLITE_PATH`, `STAFF_USERNAME`, `STAFF_PASSWORD`).

### Option B — PHP only (no XAMPP needed)

If no MySQL server is reachable, the app automatically falls back to a
SQLite database file with **identical tables** (`database/7fc.sqlite`,
created and seeded on first run). All you need is PHP:

```bash
cd 7fc-restaurant-php
php -S localhost:8000
# open http://localhost:8000
```

Force a specific database if you want to demonstrate the switch:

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

**Customer**

- **Welcome screen** with the 7alteta logo over a food-photo hero
  ("FRESH • CRISPY • MADE TO ORDER"), actions for **Explore Menu & Order**,
  **See Guest Reviews** and **Project Docs & UML**, plus Customer / Staff
  entry cards. The sticky top nav shows the logo + **7alteta Fried Chicken** (one name,
  no abbreviation badge), Menu, Reviews, Track Order, Cart (count), a
  **Dark/Light mode toggle** (saved in localStorage; defaults to the OS
  `prefers-color-scheme`) and a distinct **"Staff Member?"** button. Pages switch SPA-style with **hash routing** (`#menu`,
  `#reviews`, `#track`, …) so Back and refresh behave sensibly. The logo
  is also the transparent browser-tab **favicon**.
- **Hover flood menu**: hovering (or keyboard-focusing) a dish enlarges its
  photo and floods a 250px panel out beside it (the original
  directional flood geometry: grows from the card edge, 0.28s, photo
  zooms to 1.1, the card itself stays still) — alternating right/left by
  position — with the dish's **story**, **"Made from: ingredients"** and
  "Click to add to cart". Clicking the card adds it (an explicit Add
  button is kept for touch/accessibility; on small screens the panel
  becomes a static block under the card). Sold-out dishes show a
  **SOLD OUT** badge and cannot be added.
- Menu of 21 seeded dishes in four categories (**Fried Chicken**, Burgers,
  Sides, Drinks), each with its own **distinct photo** (21 different source
  photos, verified on a contact sheet), story, ingredients, EGP prices,
  spicy/popular/special tags in the flood panel, category filters and search.
- **Today's Special** photo banner with story/ingredients and an
  **Add Special** button, loaded as XML and parsed in JavaScript. Staff
  choose the special with **Make Special** in the Menu Manager — exactly
  one dish is special at a time.
- **Cart drawer** with an Amazon-style stepper (minus becomes a
  delete/trash button at quantity 1), subtotal, toast notifications and
  **Proceed to Checkout**.
- **Checkout as distinct steps**: Choose Order Type page (order summary +
  big **Delivery / Dine-In / Pickup** choice cards), then:
  - **Delivery** — saved addresses on one side (click one to auto-fill),
    delivery form with label Home/Work/Other, structured address fields,
    instructions and a save-address checkbox. Delivery zones/fees:
    Borg El Arab EGP 20, New Borg El Arab 25, King Mariout 35,
    Amreya 40, Agami 50, Alexandria (city) 60.
  - **Dine-In** — reservation name, number of chairs, date and time, with
    a **live preview of the auto-assigned table** and the visual floor
    plan (T01–T08, colour-coded) highlighting it. The server assigns the
    best-fit smallest free table, **combines two tables** for large
    groups, and answers with a clear **Host Waitlist** message when
    nothing fits — never a silent double-booking.
  - **Pickup** — no table, no address, no fee (ready in ~20 minutes).
- **Confirmation page** with a success badge, order ID/type/customer/total,
  delivery address or reservation + assigned table, and **Track Order
  Live / Rate Your Experience (0–5 ★) / Order More** actions. Totals and
  fees are computed **server-side** from database prices and the zone
  table — values sent by the browser are never trusted.
- **Live Order Tracker**: track by order number + mobile number (or
  straight from the confirmation page) and watch the kitchen stages
  **New → Frying → Packing → Ready → Served** (delivery orders insert
  **Out for Delivery**), refreshing automatically every 5 seconds.
- **Guest Reviews page**: 0–5 star picker (**0 is allowed**), name and
  optional comment, star rendering and the average rating; seeded with
  Ahmed H. (5★) and Salma M. (4★).
- **Project Docs & UML page** in the app: architecture, UML/ERD summary
  and a requirements-coverage checklist, linking to the PDF documentation.

**Staff** (login via "Staff Member?"; every staff endpoint returns 401
otherwise — real server login, no PIN)

- Dashboard statistics: revenue, total/new/active orders, reservations,
  menu items, table occupancy, active delivery orders, review average.
- **Kitchen Display board**: live order tickets with items, type,
  table/address and one **"Mark as <next stage> →"** button per ticket
  (plus cancel before Ready). Illegal stage jumps are rejected (409).
- **Menu Manager**: inline price editing, **Available / Sold Out** toggle,
  **Make Special** toggle, and an add/edit form with name, category,
  price, photo, description, **story** and **ingredients** (items in past
  orders are hidden rather than deleted, preserving order history).
- Reservation confirm/cancel and table status changes, reflected
  immediately on the customer floor plan and in auto assignment.
- Review moderation: delete a guest review from the Reviews tab.

## 4. How each CNC111 rubric item is satisfied

| Rubric item | Where it is satisfied in this project |
|---|---|
| **HTML** — readable, indented, commented; well-formed XHTML; validates against W3C XHTML; content separated from presentation | `index.html`: XHTML 1.0 Strict doctype, lowercase tags, every tag closed (`<br />`, `<input … />`), quoted attributes, correct nesting, section comments throughout. No `<style>`, no inline `style=`, no inline handlers — presentation lives in `css/style.css`, behaviour in `js/`. Verified by TC1 (rendered page parsed as XML). |
| **CSS** — external files; responsive; selectors (class, id, element, combinators) | `css/style.css` is the only stylesheet, linked from `index.html`. It demonstrably uses element (`body`, `label`), class (`.menu-card`), id (`#floor-plan`), descendant (`.menu-card .item-price`), child (`.category-pills > .pill`), adjacent-sibling (`label + input`), attribute (`input[type="text"]`) and pseudo-class selectors (`:hover`, `:focus-within`), plus responsive media queries (flood panels become static blocks on touch/narrow screens) and `prefers-reduced-motion` support. |
| **JavaScript** — functions (declaration, invocation, parameters, return values); separate files; modularity/reusability | `js/validation.js` (pure reusable validators returning `{valid, message}`) and `js/app.js` (small single-purpose functions: `openPage` hash router, `loadMenu`, `addToCart`, `previewAssignedTable`, `loadTrackedOrder`, …). No JavaScript inside `index.html`; all server data is escaped before insertion (no XSS). |
| **Validation** — client-side **and** server-side; regular expressions; friendly messages | Same regex rules in `js/validation.js` and `includes/validation.php`: name, Egyptian mobile (`^(?:\+20\|0)?1[0125][0-9]{8}$`), email, date, time, chairs 1–16, guests ≤ seats, price, quantity, order type, delivery area/street/building/floor/apartment, image filename, review stars 0–5, comment/story/ingredients lengths. Errors appear under each field in plain language; the server re-checks everything and returns 422 with per-field messages. |
| **XML or JSON-based AJAX** — XML interchange parsed in JS; JSON parsed/serialised securely and efficiently | **Both implemented.** JSON: all `api/*.php` endpoints via `fetch` + `JSON.stringify`/`response.json()` (menu, table preview, tracker polling, reviews, staff actions). XML: `api/special.php` returns a `<special>` XML document (staff-flagged dish with story/ingredients) parsed with `DOMParser` in `loadTodaysSpecial()` (`js/app.js`). |
| **Server side: PHP** | All server logic is PHP (`includes/`, `api/`): sessions, `password_hash`/`password_verify`, PDO prepared statements everywhere (no SQL injection), `htmlspecialchars` output escaping (no XSS), server-computed totals/fees and table assignment, JSON errors with proper HTTP status codes (201/401/404/409/422). |
| **Database** — simple related tables | MySQL database `7fc_restaurant` (`database/schema.sql`, phpMyAdmin-ready) with eight related tables: `users`, `menu_items` (photo, story, ingredients, `is_special`), `restaurant_tables`, `customer_addresses`, `orders` (type, kitchen stage, delivery fee + address snapshot, assigned table(s)/chairs/reservation), `order_items`, `reservations`, `reviews`, linked by foreign keys. Accessed via PDO; SQLite fallback with identical tables when MySQL is unavailable; existing databases migrate in place. |
| **Functionality / features** | Every feature above works end-to-end and is covered by 64 automated tests (`tests/run_tests.sh`, TC1–TC32, all passing). Code is grouped by responsibility (see structure tree) for maintainability. |
| **UX / design** | Sticky header with logo + one name + "Staff Member?" entry, **dark/light mode** (CSS variables, toggle persisted, OS-preference default; light = white header/cards with red/gold, dark = charcoal-maroon with cream text, screenshot-checked in both themes), photo hero with gradient overlay, transparent favicon with no white ring (cache-busted `?v=4`), original directional flood-panel hover menu, Amazon-style cart stepper, step-by-step checkout cards, live tracker progress, Kitchen Display board, red/gold palette matching the logo, responsive grids with no horizontal scroll, colour-coded floor plan, toast confirmations, inline validation messages, labelled controls with visible focus states; plain XHTML/CSS/JS for cross-browser compatibility, all images local (works offline, no CDN). |
| **Documentation** | `docs/7FC_Project_Documentation.pdf`: official cover sheet, numbered sections, stakeholders, functional & non-functional requirements, architecture, UML use-case/class/sequence diagrams, ERD + schema, validation & AJAX design, interface design, and a testing table with the real automated results. |

## 5. Testing

```bash
bash tests/run_tests.sh
```

Starts the app on a throwaway database and runs 64 checks (TC1–TC32):
XHTML well-formedness and separation of concerns, hash-routed pages and
flood-panel markup/JS/CSS geometry, theme toggle + dark variables + Node theme unit checks, header without the 7FC badge, transparent favicon (corner alpha 0) and 21 unique dish-photo hashes, menu JSON + Fried
Chicken filter + story/ingredients, special XML parsing, server-side order
totals, pickup/delivery checkout with server-side zone fees (fake client
fees ignored), delivery-address validation, the saved-addresses system
(save/list/delete with phone ownership), kitchen stages
New → Frying → Packing → Ready → Served with the delivery
Out-for-Delivery stage and illegal-transition rejection, guest reviews
(seeded average, 0 stars allowed, invalid stars/name rejected, staff
moderation), auto table assignment (best-fit preview, combined tables,
waitlist, no double-booking, reservation blocking), live tracker by
order id + phone (wrong phone rejected), staff Make Special reflected in
XML, inline price editing, sold-out dishes that cannot be ordered,
in-place migration of an old-schema database, invalid-input rejection,
reservation double-booking/capacity/past-date rules, staff authentication
(including rejection of the old hard-coded PIN `1234`), menu CRUD, table
status, and logout.
Latest result: **64 passed, 0 failed**.

## 6. Image credits

Every dish has its own distinct source photograph (downloaded into
`images/menu/`, resized to 800×500, so the project runs offline; verified
visually on a labelled contact sheet — no reused crops). Sources:

- `images/menu/7alteta-family-bucket.jpg` — team-branded bucket composite: the project team's own edit with the حلتيتة logo printed on the bucket front (base bucket photo: https://yaboow.com/en/product/9322/LARGE_SPACE_DEPOSABLE_BAMBOO_PULP_PAPER__CONTAINER), optimised to 800×500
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
7alteta logo (`images/logo.png`, transparent with no white sticker ring,
and the favicons generated from it) was provided by the project team.

## 7. Before submission — fill in your details

- Documentation cover sheet: team member IDs and full names are filled in
  (320250030 Omar Ahmed Abdellah; 320250056 Mohamed Hany — ordered by ID).
  The **QR code** on page 1 links to the project materials on GitHub:
  https://github.com/Omar-OMG7/7FC-restaurant
- Attendance signatures are handwritten on the printed cover sheet; the
  Teaching Assistant signs at the discussion.
