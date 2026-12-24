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
a CD including soft copies of all documents and the project implementation, OR add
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
11. Conclusion
- References

---

## 1. Introduction

7FC (7alteta Fried Chicken) is a web application for a fried-chicken restaurant,
developed for the Network and Web Programming course (CNC111) at E-JUST
University. The system lets customers order online instead of only by phone, and book tables
without paper records. There are two kinds of users: customers, who browse the
menu (hovering a dish reveals its story and ingredients), place delivery,
dine-in or pickup orders through step-by-step checkout pages (with saved
delivery addresses, automatic table assignment and a live order tracker),
and leave 0–5 star reviews; and staff members, who log in through the
"Staff Member?" entry to run the Kitchen Display board, the Menu Manager,
reservations, tables and review moderation. The 7alteta logo appears in the header, hero and footer and as the
browser-tab favicon (transparent, no white ring), every dish is shown with
its own different food photo, and there is a dark/light mode toggle. The choice is saved, and by
default it follows the device setting.

We built the project with the technologies required in the course:
well-formed XHTML for content, an external CSS stylesheet for presentation,
separate modular JavaScript files for behaviour, client-side and server-side
validation with regular expressions, AJAX data interchange in both JSON and
XML, PHP on the server side, and a MySQL database of related tables accessed
through PDO prepared statements. This document describes the requirements,
design (including UML diagrams), database, validation and AJAX design,
and interface design.

## 2. Stakeholders

| Stakeholder | Interest in the system |
|---|---|
| Customers | Browse the photo menu (hover for story/ingredients) and Today's Special, order for delivery, dine-in or pickup, save delivery addresses, get a table auto-assigned, track the order live, leave 0–5 star reviews, and receive clear confirmations and validation messages. |
| Delivery drivers | See where each delivery order goes (area, street, building, floor, apartment, landmark, phone) and when it is ready to leave. |
| Restaurant staff (cashiers, kitchen, floor staff) | See new orders on the Kitchen Display board and advance them through the kitchen stages, confirm or cancel bookings, keep menu prices/availability/special and table status up to date, and moderate reviews. |
| Restaurant manager / owner | Accurate revenue and order statistics, a menu that can be changed without editing code, and data that cannot be tampered with from the browser. |
| Course teaching team (CNC111) | A project that uses XHTML, CSS, JavaScript, validation, AJAX (JSON/XML), PHP and a database, with organised code and documentation for the lab discussion. |
| Development team | Code that is easy to understand and change: HTML, CSS and JavaScript in separate files, grouped folders and comments. |

## 3. Functional Requirements

| ID | Requirement |
|---|---|
| FR1 | The welcome screen and top nav (white in light mode, charcoal-maroon in dark mode) (Menu, Reviews, Track Order, Cart count, "Staff Member?" button) lead to hash-routed pages (#menu, #reviews, #track, …) so the Back button and refresh still work; hero actions: Explore Menu & Order, See Guest Reviews, Project Docs & UML. |
| FR2 | Customers can view the menu filtered by category (Fried Chicken, Burgers, Sides, Drinks) and search it; hovering/focusing a dish enlarges its photo and opens a 250px panel beside it with its story, "Made from: ingredients" and "Click to add to cart" (opens to the right or left; shown under the card on small screens). Clicking the card or its Add button adds it; sold-out dishes show SOLD OUT and cannot be added. |
| FR3 | Customers can view Today's Special (chosen by staff, only one at a time) with photo/story/ingredients/price and an Add Special button, loaded as XML. |
| FR4 | Customers can add items to a cart drawer with an quantity buttons (minus becomes delete at quantity 1), small confirmation messages, subtotal and Proceed to Checkout. |
| FR5 | Checkout is split into steps: Choose Order Type (summary + Delivery/Dine-In/Pickup options), then the chosen page, then a confirmation page (order ID/type/customer/total, address or reservation + assigned table, Track Order Live / Rate Your Experience / Order More). Totals and fees are computed server-side. |
| FR5a | Delivery areas and fees: Borg El Arab EGP 20, New Borg El Arab 25, King Mariout 35, Amreya 40, Agami 50, Alexandria (city) 60; the fee is looked up server-side from the zone, never trusted from the browser. |
| FR5b | Customers can save delivery addresses (label Home/Work/Other, area, street, building, floor, apartment, landmark) against their phone number; at checkout the saved addresses are listed beside the form, clicking one auto-fills it (default pre-selected), and customers can delete their own saved addresses. |
| FR6 | Dine-in checkout asks reservation name, number of chairs, date and time, shows a live preview of the auto-assigned table (server AJAX) and the visual floor plan T01–T08 highlighting it. The server assigns the best-fit smallest free table, combines two tables for large groups, and answers Host Waitlist when nothing fits — respecting existing reservations/orders and table status, with no silent double-booking; the final assignment is re-checked at order creation. |
| FR7 | Customers can also reserve a specific table for a date, time and guest count; double-booking, over-capacity and past-date reservations are rejected. |
| FR8 | Staff log in via "Staff Member?" with a username and password (hashed, session-based, no PIN) before accessing any staff function. |
| FR9 | Staff can view dashboard statistics: revenue, total/new/active orders, reservations, menu items, table occupancy, active delivery orders and review average/count. |
| FR10 | Staff run the Kitchen Display board: live tickets with items, type and table/address, one "Mark as <next stage>" button per ticket through New → Frying → Packing → Ready → Served (delivery: Ready → Out for Delivery → Served), or cancel before Ready; illegal transitions are rejected (409). |
| FR11 | Staff can confirm or cancel reservations; cancelling frees the table and its time slot. |
| FR12 | Staff use the Menu Manager: inline price editing, Available/Sold Out toggle, Make Special button (only one special), and add/edit/delete with name, category, price, photo, description, story and ingredients (items in past orders are hidden, not deleted). |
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
| NFR4 | Security | PDO prepared statements (SQL injection), htmlspecialchars/escapeHtml output encoding (XSS), password_hash/password_verify, session cookies with secure settings, server-side re-validation and server-side price calculation. Known limitation: saved addresses are keyed by phone number without a customer account (coursework scope), so anyone who knows a number could list its saved addresses; a production system would add customer accounts. |
| NFR5 | Reliability | Order + line items inserted in one database transaction; the tables and seed data are created automatically if they do not exist; JSON error responses with correct HTTP status codes. |
| NFR6 | Maintainability | Separation of concerns (XHTML/CSS/JS), folders grouped by responsibility, commented and consistently named files, shared validation rules mirrored on client and server. |
| NFR7 | Portability | Runs on XAMPP (Apache + MySQL) as documented for the course; a double-click portable package (bundled Windows PHP runtime, SQLite data travelling with the folder) runs it on any lab PC and on a phone over the same Wi-Fi; anywhere PHP runs via the automatic SQLite fallback with identical tables. Staff login for the demo: admin / 7fc-admin-2026 (hashed in the database). |
| NFR8 | Performance | AJAX updates only the needed part of the page; small JSON/XML payloads; indexed primary/foreign keys. |

## 5. System Architecture

The application follows a layered architecture with a clear separation of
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
5. PHP reads the menu prices from the database with a prepared statement.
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
old order statuses become the kitchen stages), so updating does not require
re-importing or losing orders. Foreign keys enforce the
relationships shown in the ERD (Figure 5 in the PDF); `order_items` is a
separate table (not a JSON blob) so order history stays queryable and price
snapshots are preserved. The same schema is created automatically in SQLite
when MySQL is unavailable, so the application runs anywhere.

| Table | Fields (type, key) | Purpose |
|---|---|---|
| users | id INT PK; username VARCHAR(50) UNIQUE; password_hash VARCHAR(255); role VARCHAR(20); created_at DATETIME | Staff accounts; passwords hashed with password_hash. |
| menu_items | id INT PK; name VARCHAR(100); category VARCHAR(30); price DECIMAL(10,2); description, story, ingredients TEXT; is_spicy, is_popular, is_special, available, hidden TINYINT; image VARCHAR(255) | Dishes in Fried Chicken/Burgers/Sides/Drinks with EGP prices, hover story/ingredients, only one dish has is_special, sold-out + hidden flags and a photo in images/menu/. 21 seeded items. |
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

The page does not reload after the first load. JavaScript `fetch()` calls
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
dark is deep charcoal-maroon with warm cream text; we checked that the text is readable in both themes on all pages. The header shows the
logo plus one name (7alteta Fried Chicken, no abbreviation badge). Food
photography is local (`images/`, works offline) with a different photo for each
dish. The transparent logo is also the browser-tab favicon
(`images/favicon.ico`, PNG sizes and apple-touch-icon) and appears in the
header, hero and footer. The layout uses CSS grids and changes with the
screen size, so there is no horizontal scrolling. On narrow screens the
menu cards stack and the story panel is shown under the card. The cart
opens as a drawer from the side. The stylesheet uses element,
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
- Cart drawer with quantity buttons (the minus button becomes delete at
  quantity 1), subtotal and Proceed to Checkout. Checkout is split into
  steps, with saved addresses beside the delivery form and the floor plan
  with the assigned table on the dine-in page.
- Reviews page with 0–5 star picker, average and review cards; Live Order
  Tracker with stage progress pills; Project Docs & UML page.
- Staff portal: statistic cards and tabs for Kitchen Board (order tickets
  with "Mark as <next stage>"), Menu Manager (inline price, Available/Sold
  Out, Make Special, add/edit form), Reservations, Tables and Reviews.
On a phone, the header buttons wrap onto two lines and the menu cards take
the full width of the screen. The story and ingredients are shown under
each dish instead of in a hover panel, because phones do not have a mouse.
Buttons and form fields are tall enough to tap, and the cart button stays
at the bottom corner of the screen so it is easy to reach while scrolling
the menu. The checkout forms use the phone keyboard for phone numbers and
dates. We tested the main pages at phone widths in both light and dark
mode to make sure nothing is cut off and the text can be read.

- Error messages are shown under the fields, and a small message appears
  when an action succeeds.

Running the portable package: it includes PHP for Windows. Double-click
`START-7FC-WINDOWS.bat` (or `start-7fc.sh` / `start-7fc.command`), then open
the printed address on a phone on the same Wi-Fi. `START-HERE.txt` explains
how to run it, and `REQUIREMENTS-CHECKLIST.md` shows where each CNC111
requirement is done. The page links a web-app manifest
(`manifest.webmanifest`, 192/512 icons, theme colour) for Add to Home
Screen. We did not add a service worker, so the browser always loads the
newest files. The HTML file is valid XHTML 1.0 Strict. JavaScript adds the
phone input types (tel, date, time) when the page loads, so phones show the
right keyboard but the file itself stays valid XHTML.

## 11. Conclusion

Our 7FC (7alteta Fried Chicken) website has a welcome page, a menu with a
hover panel for each dish, checkout for delivery, dine-in and pickup, saved
delivery addresses, automatic table assignment, order tracking, guest
reviews, and staff pages for the kitchen and the menu. We used the
technologies from the CNC111 course: XHTML with external CSS, JavaScript in
separate files, validation with regular expressions on the client and the
server, AJAX with JSON and XML, PHP on the server, and a MySQL database
with related tables. The files are grouped in folders so we can explain
each part in the lab discussion. In the future we could add online
payment, email or SMS confirmations, and a loyalty programme.

Working on this project helped us practise how the parts of a website fit
together: the page the user sees, the JavaScript that reacts to clicks and
checks the input, the PHP code on the server, and the database tables
behind it. The hardest parts were the automatic table assignment, because
the preview and the final booking must give the same answer, and keeping
the validation rules the same in JavaScript and PHP. Splitting the work
between the two of us and keeping the files organised made these parts
easier to finish and to explain.

## References

1. W3C, *XHTML 1.0: The Extensible HyperText Markup Language (Second Edition)*, W3C Recommendation, 2002. https://www.w3.org/TR/xhtml1/
2. W3C, *Cascading Style Sheets (CSS) Snapshot and Media Queries*. https://www.w3.org/Style/CSS/
3. MDN Web Docs, *JavaScript, Fetch API, DOMParser, and Regular Expressions*. https://developer.mozilla.org/
4. The PHP Group, *PHP Manual: PDO, password_hash/password_verify, Sessions*. https://www.php.net/manual/en/
5. Oracle, *MySQL 8.0 Reference Manual: InnoDB, Foreign Keys*. https://dev.mysql.com/doc/refman/8.0/en/
6. Apache Friends, *XAMPP (Apache + MariaDB/MySQL + PHP + phpMyAdmin)*. https://www.apachefriends.org/
7. Food photography downloaded into `images/` for offline use; the source page for every dish photo is listed in README §6 (hero/banner photography from Pexels, https://www.pexels.com/; the 7alteta Family Bucket photo is the we added our logo to the bucket photo ourselves).
8. Object Management Group, *OMG Unified Modeling Language (UML) Specification*. https://www.omg.org/spec/UML/
