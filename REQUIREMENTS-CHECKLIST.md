# CNC111 Requirements Checklist - 7FC (7alteta Fried Chicken)

This list goes through the CNC111 assessment paper item by item and says
where each one is done in our project.

## Cover sheet and submission

| Requirement | Notes | Status |
|---|---|---|
| Print 1 copy of cover sheet attached to printed documentation | Page 1 of `docs/7FC_Project_Documentation.pdf` is the cover sheet. Print the PDF and attach it | To do: print it |
| CD with soft copies, OR QR code on first page linking to GitHub | QR code on page 1 of the PDF links to https://github.com/Omar-OMG7/7FC-restaurant, where the code, documentation and zip files are uploaded | Done, no CD needed |
| Names in English, student ID correct, team typed (not handwritten) ordered by ID | Cover-sheet team table filled in: 320250030 Omar Ahmed Abdellah; 320250056 Mohamed Hany (ordered by ID) | Done |
| Attend the discussion on time in the lab | Late students lose grades | To do |
| Teaching Assistant signature | Line on the cover sheet (page 1) | Signed at the discussion |

## HTML (2 marks)

| Requirement | Where it is done | How we checked it |
|---|---|---|
| Code readability/organisation (indentation, comments) | `index.html` section comments per page; folders grouped by type (`css/ js/ api/ includes/ database/ docs/ tests/ images/`) | Visual inspection; README structure tree |
| Well-formed XHTML (closed tags, lowercase, proper nesting) | `index.html`: XHTML 1.0 Strict doctype + xmlns, lowercase tags/attributes, quoted values, void elements closed (`<br />`, `<input … />`), one root element | Checked against the XHTML 1.0 Strict DTD; also checked in tests/run_tests.sh |
| Validates against W3C XHTML standards | As above; HTML5-only attributes/types (aria-*, autocomplete, tel/date inputs…) are **not** in the static markup — `js/app.js` `enhancePhoneInputs()` adds them at runtime for phone keyboards, so the file itself stays DTD-valid | Checked against the DTD |
| Separates content (XHTML) from presentation (CSS) | No `<style>` block, no `style=` attributes, no inline handlers in `index.html`; all presentation in `css/style.css` | Checked in the test script |

## CSS (2 marks)

| Requirement | Where it is done | How we checked it |
|---|---|---|
| Separation of CSS from HTML | `index.html` links only `css/style.css` | TC1 |
| External CSS files | `css/style.css` (single external stylesheet, commented sections) | TC1 |
| Responsive design where appropriate | Media queries at 900/640/600px + reduced-motion; fluid grids; flood panel becomes a static block on touch/narrow screens; we tested it at phone widths (360, 390 and 430px) with no horizontal scrolling | Tested in the browser at those widths, light and dark mode |
| Selectors: class, id, element, combinators | Element (`body`, `label`), class (`.menu-card`), id (`#site-header`, `#floor-plan`, `#cart-drawer`), descendant (`.menu-card .item-name`), child (`.category-pills > .pill`), adjacent sibling (`label + input`), attribute (`input[type="text"]`), pseudo-classes (`:hover`, `:focus`, `:nth-child`) (listed at the top of `style.css`) | Search in `css/style.css` |

## JavaScript (2 marks)

| Requirement | Where it is done | How we checked it |
|---|---|---|
| Functions: declaration, invocation, parameters, return values | `js/validation.js` validators take parameters and return `{valid, message}`; `js/app.js` single-purpose functions (`openPage`, `loadMenu`, `addToCart`, `cartTotal`, `previewAssignedTable`, …); `js/theme.js` theme functions | `node --check` on the JS files |
| Separate file for behaviours | `js/theme.js`, `js/validation.js`, `js/app.js` — no script blocks in `index.html` | TC1 |
| Modularity / reusability | Shared validators reused by every form; shared helper functions; hash router | Code inspection |

## Validation (2 marks)

| Requirement | Where it is done | How we checked it |
|---|---|---|
| Client-side (JavaScript) | `js/validation.js` regex validators on every form: review, delivery, dine-in, pickup, tracker, staff login, menu add/edit/inline price | Tested in the browser and the test script |
| Server-side | `includes/validation.php` mirrors the same regex rules; every API endpoint checks the input again and returns HTTP 422 with a message for each wrong field | Sending wrong data to the endpoints in the test script |
| Regular expressions | Name, Egyptian mobile `^(?:\+20\|0)?1[0125][0-9]{8}$`, date, time, guests/chairs, price, quantity, street, building, floor/apartment, stars, image filename… (full table in documentation §8) | Documentation §8 vs `validation.js`/`validation.php` |
| Clear, user-friendly messages | Per-field error text under each input, same wording client and server (e.g. "Please enter a valid Egyptian mobile number, e.g. 01012345678.") | Trying the forms with wrong input |

## XML or JSON AJAX (1 mark)

| Requirement | Where it is done | How we checked it |
|---|---|---|
| XML data interchange, parsed in JS/AJAX | `api/special.php` returns Today's Special as XML; `loadTodaysSpecial()` in `js/app.js` parses it with `DOMParser` | Test script checks the XML and the Make Special change |
| JSON data interchange, parsed/serialised securely & efficiently | All other endpoints: `fetch` + `JSON.stringify` / `response.json()`; PHP `json_encode`; output escaped (`escapeHtml`/`htmlspecialchars`) | Test script |

## Server side, PHP (5 marks)

PHP throughout `api/` + `api/staff/` + `includes/`: Staff login uses sessions with `password_hash`/`password_verify`
(admin / 7fc-admin-2026). We used PDO prepared statements for the SQL,
and totals and delivery fees are calculated on the server. Errors are
returned as JSON with status codes 201/401/404/409/422. All PHP files
pass `php -l`, and staff endpoints return 401 if you are not logged in.

## Database (5 marks)

MySQL database `7fc_restaurant` (`database/schema.sql`, imported through
phpMyAdmin) with 8 related tables: `users`, `menu_items`,
`restaurant_tables`, `customer_addresses`, `orders`, `order_items`,
`reservations` and `reviews`, linked with primary and foreign keys.
Order items are in their own table. If MySQL is not available, the same
tables are created in SQLite (`includes/db.php`). The ERD is in section 7
of the documentation.

## Functionality and features (2 marks)

Welcome page, menu with hover panel (story and ingredients, click to add),
Today's Special, category filters + search, cart drawer,
checkout steps (Delivery with saved addresses + zone fees / Dine-In with
auto table assignment + live preview + floor plan / Pickup), 0–5 star
reviews, live order tracker, staff Kitchen Display (New → Frying → Packing
→ Ready → Served, delivery via Out for Delivery), Menu Manager (inline
price, sold-out, Make Special, add/edit/delete-hide), reservations/tables/
reviews management, Docs & UML page and dark/light mode. We tested these
with the script in `tests/run_tests.sh`. The code is split into folders
with shared files in `includes/`, and the same validation rules are used
in JavaScript and PHP.

## UX and design (2 marks)

The site has a photo hero, a photo for every dish, the transparent logo
and favicon, small confirmation messages and inline error messages.
We tested it on desktop and at phone widths (360, 390 and 430px) in light
and dark mode. Buttons are big enough to tap on a phone, and the site can
be added to the home screen. We only used standard HTML, CSS and
JavaScript, and all files are local so it works offline.

## Documentation (2 marks)

`docs/7FC_Project_Documentation.pdf` (editable source `.md` +
`generate_pdf.php`): official cover sheet, table of contents with page
numbers, introduction, **stakeholders**, **functional requirements**
(FR1–FR17), **non-functional requirements** (NFR1–NFR8), architecture,
**UML diagrams** (use-case, class, sequence), ERD + schema, validation
design, AJAX design, interface design, conclusion and references.
How to run it (including on a phone) is explained in `START-HERE.txt`
and the README.

## Portable package

Double-click `START-7FC-WINDOWS.bat` on Windows (PHP is included in the
package), or run `start-7fc.sh` / `start-7fc.command` on Linux/macOS.
It opens the site in the browser and prints the address to open on a
phone on the same Wi-Fi. See `START-HERE.txt`.
