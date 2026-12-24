# 7FC Restaurant Web Application — Project Documentation

**E-JUST University — Computer Science and Information Technology Programs**
**Subject: Network and Web Programming (CNC111) — Project Phase I & Phase II**
**Project Name: 7FC Restaurant Web Application (7FC — 7alteta Fried Chicken)**

> This markdown file is the editable source of `7FC_Project_Documentation.pdf`.
> After editing, regenerate the PDF with `php docs/generate_pdf.php`
> (cover-sheet team details are in the `buildCover()` function of that script).

## Cover Sheet (official CNC111 format)

**Team Information** *(typed, not handwritten, except for the attendance signature)*

| ID | Ordered by ID — Full Name | Attendance Signature [Handwritten] | Final Grade |
|----|---------------------------|------------------------------------|-------------|
| 320250030 | Omar Ahmed Abdellah | | |
| 320250056 | Mohamed Hany | | |

Submission instructions (from the official cover sheet): print one copy of this
cover sheet and attach it to a printed copy of the project documentation. Submit
a CD including softcopies of all documents and the project implementation, OR add
the QR code linked to the materials uploaded to GitHub. Write all names in
English, make sure student IDs are correct, and attend the discussion on time in
your lab session (discussions are scheduled in the last week of the fall
semester, in lab time).

**QR code (on the printed cover sheet) links to the project materials on GitHub: https://github.com/Omar-OMG7/7FC-restaurant**

**Teaching Assistant's Signature:** ______________________________

---

## Table of Contents

1. Introduction
2. Stakeholders
3. Functional Requirements
4. Non-Functional Requirements
5. System Architecture
6. UML Diagrams (6.1 Use Case, 6.2 Class, 6.3 Sequence — Placing an Order)
7. Database Design (ERD and Schema)
8. Validation Design
9. AJAX Design: JSON and XML
10. Interface Design
11. Testing
12. Conclusion
- References

---

## 1. Introduction

7FC (7alteta Fried Chicken) is a web application for a fried-chicken restaurant,
developed for the Network and Web Programming course (CNC111) at E-JUST
University. The system replaces phone-only ordering and paper table bookings
with a single website that serves two kinds of users: customers, who browse the
menu (hovering a dish reveals its story and ingredients), place delivery,
dine-in or pickup orders through step-by-step checkout pages (with saved
delivery addresses, automatic table assignment and a live order tracker),
and leave 0–5 star reviews; and staff members, who log in through the
"Staff Member?" entry to run the Kitchen Display board, the Menu Manager,
reservations, tables and review moderation. The 7alteta logo appears in the header, hero and footer and as the
browser-tab favicon (transparent, no white ring), every dish is shown with
its own distinct food photograph, and a dark/light mode toggle (persisted,
OS-preference default) themes every page.

The project was built with the exact technologies required by the course:
well-formed XHTML for content, an external CSS stylesheet for presentation,
separate modular JavaScript files for behaviour, client-side and server-side
validation with regular expressions, AJAX data interchange in both JSON and
XML, PHP on the server side, and a MySQL database of related tables accessed
through PDO prepared statements. This document describes the requirements,
design (including UML diagrams), database, validation and AJAX design,
interface, and the automated testing that verifies the implementation.

## 2. Stakeholders

| Stakeholder | Interest in the system |
|---|---|
| Customers | Browse the photo menu (hover for story/ingredients) and Today's Special, order for delivery, dine-in or pickup, save delivery addresses, get a table auto-assigned, track the order live, leave 0–5 star reviews, and receive clear confirmations and validation messages. |
| Delivery drivers | See exactly where each delivery order goes (area, street, building, floor, apartment, landmark, phone) and when it is ready to leave. |
| Restaurant staff (cashiers, kitchen, floor staff) | See new orders on the Kitchen Display board and advance them through the kitchen stages, confirm or cancel bookings, keep menu prices/availability/special and table status up to date, and moderate reviews. |
| Restaurant manager / owner | Accurate revenue and order statistics, a menu that can be changed without editing code, and data that cannot be tampered with from the browser. |
| Course teaching team (CNC111) | A project that demonstrably applies XHTML, CSS, JavaScript, validation, AJAX (JSON/XML), PHP and a database, with organised code and documentation for the lab discussion. |
| Development team | Maintainable, well-organised code: separated content/presentation/behaviour, grouped folders, commented files and automated tests. |

## 3. Functional Requirements

| ID | Requirement |
|---|---|
| FR1 | The welcome screen and top nav (white in light mode, charcoal-maroon in dark mode) (Menu, Reviews, Track Order, Cart count, distinct "Staff Member?" entry) lead to hash-routed pages (#menu, #reviews, #track, …) so Back/refresh behave sensibly; hero actions: Explore Menu & Order, See Guest Reviews, Project Docs & UML. |
| FR2 | Customers can view the menu filterable by category (Fried Chicken, Burgers, Sides, Drinks) and search it; hovering/focusing a dish enlarges its photo and floods out a 250px panel with its story, "Made from: ingredients" and "Click to add to cart" (alternating direction; static panel on touch/small screens). Clicking the card or its Add button adds it; sold-out dishes show SOLD OUT and cannot be added. |
| FR3 | Customers can view Today's Special (staff-chosen, exactly one) with photo/story/ingredients/price and an Add Special button, loaded as XML. |
| FR4 | Customers can add items to a cart drawer with an Amazon-style stepper (minus becomes delete at quantity 1), toast notifications, subtotal and Proceed to Checkout. |
| FR5 | Checkout is split into steps: Choose Order Type (summary + Delivery/Dine-In/Pickup choice cards), then the chosen page, then a confirmation page (success badge, order ID/type/customer/total, address or reservation + assigned table, Track Order Live / Rate Your Experience / Order More). Totals and fees are computed server-side. |
| FR5a | Delivery areas and fees: Borg El Arab EGP 20, New Borg El Arab 25, King Mariout 35, Amreya 40, Agami 50, Alexandria (city) 60; the fee is looked up server-side from the zone, never trusted from the browser. |
| FR5b | Customers can save delivery addresses (label Home/Work/Other, area, street, building, floor, apartment, landmark) against their phone number; at checkout the saved addresses are listed beside the form, clicking one auto-fills it (default pre-selected), and customers can delete their own saved addresses. |
| FR6 | Dine-in checkout asks reservation name, number of chairs, date and time, shows a live preview of the auto-assigned table (server AJAX) and the visual floor plan T01–T08 highlighting it. The server assigns the best-fit smallest free table, combines two tables for large groups, and answers Host Waitlist when nothing fits — respecting existing reservations/orders and table status, with no silent double-booking; the final assignment is re-checked at order creation. |
| FR7 | Customers can also reserve a specific table for a date, time and guest count; double-booking, over-capacity and past-date reservations are rejected. |
| FR8 | Staff log in via "Staff Member?" with a username and password (hashed, session-based, no PIN) before accessing any staff function. |
| FR9 | Staff can view dashboard statistics: revenue, total/new/active orders, reservations, menu items, table occupancy, active delivery orders and review average/count. |
| FR10 | Staff run the Kitchen Display board: live tickets with items, type and table/address, one "Mark as <next stage>" button per ticket through New → Frying → Packing → Ready → Served (delivery: Ready → Out for Delivery → Served), or cancel before Ready; illegal transitions are rejected (409). |
| FR11 | Staff can confirm or cancel reservations; cancelling frees the table and its time slot. |
| FR12 | Staff use the Menu Manager: inline price editing, Available/Sold Out toggle, Make Special toggle (exactly one special), and add/edit/delete with name, category, price, photo, description, story and ingredients (items in past orders are hidden, not deleted). |
| FR13 | Staff can change table status, reflected immediately on the customer floor plan and in auto assignment. |
| FR14 | Customers can read guest reviews with star rendering and average rating, and submit their own with a 0–5 star picker (0 allowed), name and optional comment; seeded with Ahmed H. (5) and Salma M. (4). |
| FR15 | Customers can track an order live by order ID + phone (or from the confirmation page), seeing kitchen-stage progress refreshed every 5 seconds without a page reload; a wrong phone is rejected. |
| FR16 | An in-app Project Docs & UML page summarises architecture, UML/ERD and requirements coverage, linking to this PDF documentation. |
| FR17 | Staff can delete a guest review for moderation (authenticated). |

## 4. Non-Functional Requirements

| ID | Category | Requirement and how it is met |
|---|---|---|
| NFR1 | Usability | Friendly inline validation messages under each field; toast confirmations; hash-routed pages with a cart drawer and step-by-step checkout; labelled controls, visible focus states and keyboard-reachable hover panels. |
| NFR2 | Responsiveness + theming | Dark/light mode via CSS variables and a header toggle (saved choice wins, else prefers-color-scheme; set before first render by js/theme.js).  Fluid grids plus CSS media queries; flood panels become static blocks on touch/narrow screens, no horizontal scroll, reduced-motion support; the layout adapts from desktop to mobile. |
| NFR3 | Cross-browser | Standard XHTML/CSS/JavaScript with no framework or CDN dependency, so the site works offline and in any modern browser. |
| NFR4 | Security | PDO prepared statements (SQL injection), htmlspecialchars/escapeHtml output encoding (XSS), password_hash/password_verify, hardened session cookies, server-side re-validation and server-side price calculation. Known limitation: saved addresses are keyed by phone number without a customer account (coursework scope), so anyone who knows a number could list its saved addresses; a production system would add customer accounts. |
| NFR5 | Reliability | Order + line items inserted in one database transaction; idempotent schema creation/seeding; JSON error responses with correct HTTP status codes. |
| NFR6 | Maintainability | Separation of concerns (XHTML/CSS/JS), folders grouped by responsibility, commented and consistently named files, shared validation rules mirrored on client and server. |
| NFR7 | Portability | Runs on XAMPP (Apache + MySQL) as documented for the course; a double-click portable package (bundled Windows PHP runtime, SQLite data travelling with the folder) runs it on any lab PC and on a phone over the same Wi-Fi; anywhere PHP runs via the automatic SQLite fallback with identical tables. Staff login for the demo: admin / 7fc-admin-2026 (hashed in the database). |
| NFR8 | Performance | AJAX updates only the needed part of the page; small JSON/XML payloads; indexed primary/foreign keys. |

## 5. System Architecture

The application follows a layered architecture with a strict separation of
concerns. `index.html` contains only XHTML content; `css/style.css` contains all
presentation; `js/theme.js` (dark/light mode), `js/validation.js` and `js/app.js` contain all behaviour. The
browser communicates with PHP endpoints under `api/` using AJAX: JSON for the
menu, table preview, orders, tracker, reviews, addresses, reservations and
staff actions, and XML for Today's Special. Pages switch SPA-style with hash
routing in `js/app.js`. PHP endpoints share configuration, database access, validation and
helpers from `includes/`, and persist data in MySQL (primary, for XAMPP) with an
automatic SQLite fallback using identical tables.

```text
Presentation Layer (Browser)   index.html (XHTML 1.0 Strict) · css/style.css
            |
Behaviour Layer (Browser)      js/theme.js (dark/light) · js/app.js (hash router, flood menu, tracker) · js/validation.js
            |
AJAX Layer                     JSON via fetch · XML via DOMParser
            |
Server Layer (PHP)             api/*.php · includes/ (config, PDO, validation)
            |
Data Layer                     MySQL 7fc_restaurant · SQLite fallback
```
*Figure 1 — Layered system architecture (drawn in the PDF).*

Project organisation (grouped by responsibility, as delivered): `index.html` at
the root; `images/` for the logo, favicons, hero and per-dish photos; `css/`
for stylesheets; `js/` for behaviour and validation; `includes/` for shared
PHP code (including `delivery.php` zone fees and `tables.php` auto table
assignment); `api/` (with
`api/staff/`) for AJAX endpoints;
`database/` for the MySQL schema; `docs/` for this documentation; `tests/` for
the automated test script; `README.md` explains every folder and file and maps
each rubric item to where it is satisfied.

## 6. UML Diagrams

Three UML views describe the system: the use case diagram (what each actor can
do), the class diagram (the domain model that becomes the database tables), and
a sequence diagram for the most important flow, placing an order. All three are
drawn as vector diagrams in the PDF (Figures 2–4); their content is summarised
here.

### 6.1 Use Case Diagram

Actors: **Customer** and **Staff Member**, inside the system boundary
"7FC Restaurant Web Application".

- Customer use cases: Browse menu / hover flood panel; View Today's Special;
  Place order (delivery / dine-in / pickup checkout); Auto table assignment;
  Track order live; Write a review.
- Staff use cases: Log in (staff); Kitchen Display stages; Menu Manager
  (price / sold-out / special); Confirm/cancel booking; Change table status;
  Moderate reviews.
- Shared included use case: Validate input (client + server) — included by
  checkout, reservation, review and login.

### 6.2 Class Diagram

Classes (attributes abbreviated): `User` (id, username, passwordHash, role;
login/logout), `MenuItem` (id, name, category, price, story, ingredients,
isSpicy, isPopular, isSpecial, available, hidden, image;
create/update/toggleSoldOut/makeSpecial), `RestaurantTable` (id, name
T01–T08, seats, zone, status; changeStatus/isAvailable), `Order` (id,
customerName, phone, orderType, deliveryFee, delivery address snapshot,
totalPrice, status kitchen stage, chairs, assignedTables, createdAt;
place/advanceStatus/cancel), `CustomerAddress`
(id, customerName, phone, label, area, street, building, floor, apartment,
landmark, isDefault; save/list/delete), `OrderItem` (id, quantity, unitPrice;
lineTotal), `Reservation` (id, customerName, phone, date, time, guests,
status; book/confirm/cancel), `Review` (id, customerName, stars 0–5, comment,
createdAt; submit/delete).

Associations: Order 1 — 1..* OrderItem; OrderItem * — 1 MenuItem;
Reservation * — 1 RestaurantTable; Order * — 1 RestaurantTable (optional,
dine-in; a second table may be combined for large groups);
Order * — 1 CustomerAddress (optional, delivery).

### 6.3 Sequence Diagram — Placing an Order

1. Customer submits checkout in the browser.
2. Browser validates name/phone (and the delivery address, for delivery
   orders) with JavaScript regular expressions.
3. Browser sends `POST api/orders.php` (JSON).
4. PHP re-validates server-side with the same regex rules.
5. PHP selects authoritative menu prices with a prepared statement.
6. Database returns the prices.
7. PHP computes the subtotal server-side, adds the delivery fee from the
   server-side zone table (`includes/delivery.php`) and, for dine-in,
   re-checks auto table assignment (`includes/tables.php`).
8. PHP inserts the order, its order_items and any table reservation rows in
   one transaction.
9. Database returns the new order ID.
10. PHP responds `201 JSON {order_id, order_type, subtotal, delivery_fee,
    total, estimated_time, address, assigned_tables, status}`.
11. Browser shows the confirmation page with Track Order Live and
    Rate Your Experience actions.

## 7. Database Design (ERD and Schema)

The MySQL database `7fc_restaurant` (`database/schema.sql`, importable through
phpMyAdmin) contains eight normalised, related tables. Existing databases are migrated
in place by `includes/db.php` (missing delivery/address/photo/story/reviews
columns and tables are added, the Chicken category becomes Fried Chicken and
old order statuses become the kitchen stages), so updating never requires
re-importing or losing orders. Foreign keys enforce the
relationships shown in the ERD (Figure 5 in the PDF); `order_items` is a
separate table (not a JSON blob) so order history stays queryable and price
snapshots are preserved. The same schema is created automatically in SQLite
when MySQL is unavailable, so the application runs anywhere.

| Table | Fields (type, key) | Purpose |
|---|---|---|
| users | id INT PK; username VARCHAR(50) UNIQUE; password_hash VARCHAR(255); role VARCHAR(20); created_at DATETIME | Staff accounts; passwords hashed with password_hash. |
| menu_items | id INT PK; name VARCHAR(100); category VARCHAR(30); price DECIMAL(10,2); description, story, ingredients TEXT; is_spicy, is_popular, is_special, available, hidden TINYINT; image VARCHAR(255) | Dishes in Fried Chicken/Burgers/Sides/Drinks with EGP prices, hover story/ingredients, exactly one is_special, sold-out + hidden flags and a photo in images/menu/. 21 seeded items. |
| customer_addresses | id INT PK; customer_name VARCHAR(60); phone VARCHAR(20); label VARCHAR(20); area VARCHAR(60); street VARCHAR(120); building VARCHAR(30); floor, apartment VARCHAR(10) NULL; landmark VARCHAR(120) NULL; notes TEXT NULL; is_default TINYINT; created_at DATETIME | Saved delivery addresses keyed by phone; area is a delivery zone (fee table in includes/delivery.php). |
| restaurant_tables | id INT PK; name VARCHAR(10) UNIQUE (T01–T08); seats INT; zone VARCHAR(30); status VARCHAR(20) | Floor-plan tables with seat counts, zones and available/reserved/occupied status. |
| orders | id INT PK; customer_name VARCHAR(60); phone VARCHAR(20); table_id, second_table_id INT FK NULL; notes TEXT NULL; total_price DECIMAL(10,2); status VARCHAR(20) kitchen stage; created_at DATETIME; order_type VARCHAR(20); delivery_fee DECIMAL(10,2); address_id INT FK NULL; delivery address snapshot; chairs INT; reservation_date DATE; reservation_time VARCHAR(5); assigned_tables VARCHAR(60) | One row per checkout (dine_in/pickup/delivery); total = subtotal + server fee; dine-in records chairs/date/time and auto-assigned table(s) label; address snapshot preserved. |
| order_items | id INT PK; order_id INT FK; menu_item_id INT FK; quantity INT; unit_price DECIMAL(10,2) | Normalised order lines with quantity and unit-price snapshot. |
| reservations | id INT PK; customer_name VARCHAR(60); phone VARCHAR(20); table_id INT FK; reservation_date DATE; reservation_time VARCHAR(5); guests INT; status VARCHAR(20); created_at DATETIME | Table bookings (including auto-assigned dine-in tables); double-booking prevented server-side. |
| reviews | id INT PK; customer_name VARCHAR(60); stars INT; comment TEXT; created_at DATETIME | Guest reviews, stars a whole number 0–5; seeded Ahmed H. (5) and Salma M. (4); staff can delete. |

Relationships: orders 1—N order_items; menu_items 1—N order_items;
restaurant_tables 1—N reservations; restaurant_tables 1—N orders (optional,
dine-in, primary + optional second combined table); customer_addresses 1—N
orders (optional, delivery).

## 8. Validation Design

Every user input is validated twice with the same regular-expression rules:
first in the browser (`js/validation.js`) for immediate, friendly feedback
under each field, and again on the server (`includes/validation.php`) because
client-side checks can be bypassed. Server failures return HTTP 422 with a JSON
object of per-field messages, which the JavaScript displays in the same places.

| Field | Regular expression / rule | Friendly message (example) |
|---|---|---|
| Full name | `/^[\p{L}][\p{L} .'-]{1,59}$/u` | Please enter a valid name (letters only, 2-60 characters). |
| Egyptian mobile | `/^(?:\+20\|0)?1[0125][0-9]{8}$/` | Please enter a valid Egyptian mobile number, e.g. 01012345678. |
| Reservation date | `/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/` + real date + not in the past | The reservation date cannot be in the past. |
| Reservation time | `/^([01][0-9]\|2[0-3]):[0-5][0-9]$/` + 10:00–23:30 | Reservations are taken between 10:00 and 23:30. |
| Guests | `/^[0-9]+$/` + 1 ≤ guests ≤ table seats | This table seats N guest(s); please choose a larger table. |
| Menu price | `/^[0-9]+(\.[0-9]{1,2})?$/` + greater than zero | Please enter a price greater than zero, e.g. 145 or 145.50. |
| Quantity | `/^[0-9]+$/` + 1–20 | Quantity must be between 1 and 20 per item. |
| Category | One of Fried Chicken, Burgers, Sides, Drinks | Category must be one of: Fried Chicken, Burgers, Sides, Drinks. |
| Order type | One of dine_in, pickup, delivery | Please choose dine-in, pickup or delivery. |
| Delivery area | One of the six served zones (fee table server-side) | Please choose a delivery area we serve: Borg El Arab, … |
| Street | `/^[\p{L}0-9][\p{L}0-9 .,'\/-]{2,99}$/u` | Please enter your street name (3-100 characters). |
| Building | `/^[A-Za-z0-9][A-Za-z0-9 \/-]{0,19}$/` | Please enter your building number or name. |
| Floor / apartment | Optional; `/^[0-9]{1,3}[A-Za-z]?$/` when given | Please enter the floor as a number, e.g. 3. |
| Address label | Home, Work or Other | Address label must be Home, Work or Other. |
| Landmark | Optional, max 100 characters | Landmark must be 100 characters or fewer. |
| Order / delivery notes | Optional, max 300 characters | Notes must be 300 characters or fewer. |
| Dish name / description | Name 2-100 characters (letters, digits, spaces, .,'&()-); description max 300 | Please enter an item name (2-100 characters). / Please enter a description (up to 300 characters). |
| Menu image | Empty or `images/menu/<slug>.jpg` | Image must be a file in images/menu/, e.g. images/menu/classic-crunch-burger.jpg. |
| Chairs | `/^[0-9]+$/` + 1–16 | Number of chairs must be between 1 and 16. |
| Review stars | Whole number 0–5 (0 allowed) | Please choose a rating from 0 to 5 stars. |
| Review comment | Optional, max 500 characters | Your comment must be 500 characters or fewer. |
| Dish story | 10–400 characters | Please enter a brief story for the dish (10-400 characters). |
| Ingredients | 3–300 characters | Please list the ingredients (3-300 characters). |
| Double-booking / waitlist | No free table seats the group at that date + time (409) | Host Waitlist - no free table can seat N guest(s) at that time. |

## 9. AJAX Design: JSON and XML

The page never reloads after the first load. JavaScript `fetch()` calls
exchange JSON with the PHP endpoints (serialised with `JSON.stringify`, parsed
with `response.json()`), while Today's Special is delivered as an XML document
from `api/special.php` and parsed with `DOMParser` — demonstrating both
data-interchange formats required by the course. Errors are JSON objects
`{error, errors}` with meaningful HTTP status codes: 201 created, 401
unauthenticated, 404 not found, 409 conflict, 422 validation failed.

| Method & endpoint | Format | Purpose |
|---|---|---|
| GET api/menu.php?category=&search= | JSON | Menu items incl. sold-out, story and ingredients, optionally filtered/searched. |
| GET api/special.php | XML | Today's Special (staff-flagged is_special, story/ingredients), parsed with DOMParser. |
| GET api/table-preview.php?chairs=&date=&time= | JSON | Auto-assigned table preview (best-fit/combined/waitlist), same logic as order creation. |
| GET api/track.php?id=&phone= | JSON | Live order status and kitchen-stage list; wrong phone returns 404. |
| GET/POST api/reviews.php | JSON | Review list + average; submit a 0–5 star review (validated). |
| GET api/tables.php | JSON | Floor-plan tables T01–T08 with seats, zone, status. |
| POST api/orders.php | JSON | Checkout (delivery/dine-in/pickup): validates, prices + fee server-side, auto-assigns dine-in table(s), stores order + items + snapshot, returns 201 confirmation data. |
| GET api/addresses.php?phone= | JSON | Saved addresses for that phone, plus delivery zones and fees. |
| POST api/addresses.php | JSON | Save a delivery address (validated; optional default). |
| DELETE api/addresses.php | JSON | Delete a saved address; the owning phone is required. |
| GET api/orders.php | JSON | Staff only: Kitchen Display tickets with line items, type, table/address, stage. |
| POST api/reservations.php | JSON | Reserve a table with capacity/past-date/double-booking checks. |
| GET api/reservations.php | JSON | Staff only: all reservations. |
| POST api/login.php / api/logout.php | JSON | Staff session login (password_verify) and logout. |
| GET api/me.php | JSON | Current staff session state (restore after refresh). |
| GET api/staff/dashboard.php | JSON | Staff only: revenue and operational statistics. |
| POST api/staff/order-status.php | JSON | Staff only: kitchen-stage transitions New→Frying→Packing→Ready→(Out for Delivery)→Served (409 on illegal jumps). |
| POST api/staff/reservation-status.php | JSON | Staff only: confirm/cancel reservations, floor plan kept in sync. |
| GET/POST/PUT/DELETE api/staff/menu.php | JSON | Staff only: menu management incl. story/ingredients (create, update, hide/delete). |
| POST api/staff/menu-toggle.php | JSON | Staff only: Available / Sold Out toggle. |
| POST api/staff/menu-special.php | JSON | Staff only: Make Special (exactly one special; XML endpoint reflects it). |
| POST api/staff/menu-price.php | JSON | Staff only: inline price editing. |
| DELETE api/staff/reviews.php | JSON | Staff only: delete a review (moderation). |
| POST api/staff/table-status.php | JSON | Staff only: change table status (floor-plan colour). |

## 10. Interface Design

The interface offers dark and light modes (CSS variables; header toggle
persisted in localStorage, defaulting to the OS preference, applied before
first render by the external js/theme.js): light is clean white/red/gold,
dark is deep charcoal-maroon with warm cream text; both themes were screenshot-checked page by page for readable contrast (header, cards, forms, flood panel, cart, staff portal). The header shows the
logo plus one name (7alteta Fried Chicken, no abbreviation badge). Food
photography is local (`images/`, works offline) with a distinct photo per
dish. The transparent logo (no white sticker ring) is the browser-tab
favicon (`images/favicon.ico` + PNG sizes + apple-touch-icon, cache-busted)
and appears in the header, hero and footer. Layout is built from responsive CSS
grids with no horizontal scroll: the two-column menu (so flood panels always
stay in the viewport) stacks on narrow screens with static story panels, and
the cart is a full-height drawer. The stylesheet demonstrably uses element,
class, id, descendant, child, adjacent-sibling and attribute selectors,
`:hover`/`:focus-within` flood reveal, media queries and
`prefers-reduced-motion` support.

- Welcome page: sticky header (logo + name, Menu, Reviews, Track Order, Cart
  count, dark/light toggle, "Staff Member?"), photo hero with transparent logo,
  "FRESH • CRISPY • MADE TO ORDER", Explore Menu & Order / See Guest Reviews /
  Project Docs & UML actions, Customer/Staff entry cards and feature cards.
- Menu page: Today's Special banner (Add Special), category pills and search,
  two-column photo cards whose 250px flood panel (story, ingredients,
  "Click to add to cart") alternates direction on hover/focus, SOLD OUT
  badges and a name/price/Add row; static panels on small screens.
- Cart drawer with Amazon-style stepper (trash at quantity 1), subtotal and
  Proceed to Checkout; checkout steps with big choice cards, saved-address
  list beside the delivery form, floor plan + live auto-assigned-table
  preview on the dine-in page, and a confirmation page with success badge.
- Reviews page with 0–5 star picker, average and review cards; Live Order
  Tracker with stage progress pills; Project Docs & UML page.
- Staff portal: statistic cards and tabs for Kitchen Board (order tickets
  with "Mark as <next stage>"), Menu Manager (inline price, Available/Sold
  Out, Make Special, add/edit form), Reservations, Tables and Reviews.
- Feedback everywhere: inline field errors, form result lines, and toast
  confirmations for every successful action.

## 11. Testing

Testing is automated and repeatable: `tests/run_tests.sh` starts the
application on a throwaway database and runs 64 checks (TC1–TC32) against the
real HTTP endpoints, including parsing the rendered home page as XML to prove
XHTML well-formedness. The JavaScript was additionally syntax-checked with
Node.js (`node --check`), and every PHP file passes
`php -l`. Latest run: **64 passed, 0 failed** (PHP 8.3, SQLite fallback with
identical tables; the same code paths serve MySQL through PDO).

| ID | Test case | Expected result | Actual |
|---|---|---|---|
| TC1 | Home page markup and separation of concerns | 200; well-formed XHTML 1.0 Strict (XML parse); external CSS/JS linked; no inline style/handlers | Pass |
| TC2 | Menu JSON, category filter, search | 21 items; Burgers filter excludes drinks; search finds Spicy Volcano Burger | Pass |
| TC3 | Today's Special XML | Well-formed XML; seeded special with story/ingredients; no discount price | Pass |
| TC4 | Floor-plan tables endpoint | Tables T01–T08 with seats, zones and statuses | Pass |
| TC5 | Place order (2× Classic Crunch + fries, fake client total sent) | 201; server total 345 EGP; client total ignored | Pass |
| TC6 | Invalid orders: bad phone, empty cart, bad name/unknown item | Each rejected with 422 and field messages | Pass |
| TC7 | Reserve table T03 for a future date/time | 201 with reservation ID | Pass |
| TC8 | Double-book same table/date/time | Rejected with 409 conflict | Pass |
| TC9 | Guests exceed seats; reservation in the past | Each rejected with 422 | Pass |
| TC10 | Staff endpoints without login | Dashboard and order list rejected with 401 | Pass |
| TC11 | Staff login: wrong password, old PIN 1234, correct password | 401, 401, then 200 + session confirmed by api/me.php | Pass |
| TC12 | Kitchen stages and illegal transition | New→Served rejected 409; New→Frying→Packing→Ready→Served succeeds; revenue 345 | Pass |
| TC13 | Confirm then cancel reservation | 200; cancelled slot can be booked again | Pass |
| TC14 | Menu create/update/sold-out/delete incl. story/ingredients; invalid item | CRUD succeeds; sold-out item stays visible with SOLD OUT state; invalid item 422 | Pass |
| TC15 | Staff table status change | T08 becomes available on the floor plan | Pass |
| TC16 | Hash-routed pages, flood menu, Fried Chicken category | All pages + Staff Member?/Track/Docs in markup; flood panel + hash router in JS/CSS; story/ingredients for 21 dishes; exactly one special | Pass |
| TC17 | Favicon, logo, hero and menu photos | Files exist, linked in index.html, served; every menu item photo exists on disk | Pass |
| TC18 | Pickup order (fake client fee sent) | 201; delivery_fee 0; server total 110; 20-minute estimate | Pass |
| TC19 | Delivery order to Agami, save address, fake fee/total sent | 201; fee 50 from server zone table; total 195; address + 45–60 min estimate returned | Pass |
| TC20 | Delivery without address; delivery to unserved area | Each rejected with 422 and field messages | Pass |
| TC21 | Saved addresses: list by phone, save default, delete ownership, invalid address | Saved at checkout listed with zone fees; delete needs owning phone (404 then 200); invalid address 422 | Pass |
| TC22 | Staff delivery view and kitchen stages | Tickets show type/address/fee; Ready→Served rejected 409, Ready→Out for Delivery→Served succeeds | Pass |
| TC23 | Old-schema database migration | Photo/story backfilled; Chicken→Fried Chicken; one special; reviews seeded; pending→New; preview + delivery work without re-import | Pass |
| TC24 | Guest reviews | Seeded average 4.5; 0 stars accepted; 6 stars and invalid name rejected 422 | Pass |
| TC25 | Auto table assignment | Preview best-fit T03; 10 chairs combines tables; 16 waitlist; order matches preview; overlap gets T04; 16-chair order 409; existing reservation blocks | Pass |
| TC26 | Live order tracker | Id+phone shows stages incl. Out for Delivery; wrong phone 404; dine-in shows assigned table, no delivery stage | Pass |
| TC27 | Staff Make Special | Unauthenticated 401; XML special changes; exactly one special remains | Pass |
| TC28 | Inline price + sold-out ordering | Price edit 200; sold-out dish visible as SOLD OUT and order rejected 422 | Pass |
| TC29 | Review moderation | Unauthenticated delete 401; staff delete removes review from public list | Pass |
| TC30 | Cancel guard + dashboard stats | Cancel New order 200; cancelled terminal 409; dashboard reports active orders + review average | Pass |
| TC31 | Logout | Session ended; staff endpoints reject with 401 again | Pass |
| TC32 | XHTML Strict cleanliness, PWA/portable files, hidden dish | No HTML5-only attributes/types or duplicate ids in static markup; manifest/icons/launchers/checklist present; deleted dish in past orders hidden from public menu | Pass |

Portable running: the portable package bundles a Windows PHP runtime; double-click `START-7FC-WINDOWS.bat` (or `start-7fc.sh` / `start-7fc.command`), then open the printed LAN address on a phone on the same Wi-Fi. `START-HERE.txt` gives the 1-minute guide and `REQUIREMENTS-CHECKLIST.md` maps every CNC111 rubric item to its evidence. The page links a web-app manifest (`manifest.webmanifest`, 192/512 icons, theme colour) for Add to Home Screen; no service worker is used, deliberately, so the assessed demo never serves a stale cache. Static markup validates against the XHTML 1.0 Strict DTD; phone keyboards/pickers (tel, date, time, numeric) are applied at runtime by JavaScript progressive enhancement so the static XHTML stays DTD-valid.

## 12. Conclusion

The 7FC (7alteta Fried Chicken) web application delivers a complete, working
restaurant system — welcome screen and hover flood menu, step-by-step
delivery/dine-in/pickup checkout with saved addresses and auto table
assignment, live order tracking, guest reviews, and a staff Kitchen Display
and Menu Manager — using exactly the technologies of the CNC111
course: well-formed XHTML separated from external CSS, modular JavaScript, dual
client/server regex validation with friendly messages, AJAX in both JSON and
XML, PHP server-side logic with secure sessions and prepared statements, and a
related MySQL database. The project is organised into clearly grouped,
commented folders so each part can be explained during the lab discussion, and
61 automated tests verify that every feature works as documented. Future
enhancements could include online payment, email/SMS confirmations, and a
loyalty programme, none of which would require restructuring the current
architecture.

## References

1. W3C, *XHTML 1.0: The Extensible HyperText Markup Language (Second Edition)*, W3C Recommendation, 2002. https://www.w3.org/TR/xhtml1/
2. W3C, *Cascading Style Sheets (CSS) Snapshot and Media Queries*. https://www.w3.org/Style/CSS/
3. MDN Web Docs, *JavaScript, Fetch API, DOMParser, and Regular Expressions*. https://developer.mozilla.org/
4. The PHP Group, *PHP Manual: PDO, password_hash/password_verify, Sessions*. https://www.php.net/manual/en/
5. Oracle, *MySQL 8.0 Reference Manual: InnoDB, Foreign Keys*. https://dev.mysql.com/doc/refman/8.0/en/
6. Apache Friends, *XAMPP (Apache + MariaDB/MySQL + PHP + phpMyAdmin)*. https://www.apachefriends.org/
7. Food photography downloaded into `images/` for offline use; the source page for every dish photo is listed in README §6 (hero/banner photography from Pexels, https://www.pexels.com/; the 7alteta Family Bucket photo is the project team's own branded composite with the team logo printed on the bucket).
8. Object Management Group, *OMG Unified Modeling Language (UML) Specification*. https://www.omg.org/spec/UML/
