# CNC111 Requirements Checklist — 7FC (7alteta Fried Chicken)

Every item from the official E-JUST CNC111 cover sheet / assessment paper,
mapped to where it is satisfied in this project, what to show the TA, and
how it was verified. Status key: ✅ done and verified · 👤 user/team must
complete (cannot be done in code).

## Submission logistics

| Requirement | Where / what to do | Status |
|---|---|---|
| Print 1 copy of cover sheet attached to printed documentation | Page 1 of `docs/7FC_Project_Documentation.pdf` is the cover sheet in the official format; print the whole PDF and attach | 👤 print it |
| CD with softcopies of all documents + implementation, OR QR on first page linked to GitHub materials | Portable zip + source zip contain everything (code, docs PDF/MD, schema, tests); QR code on PDF page 1 links to https://github.com/Omar-OMG7/7FC-restaurant | ✅ done (CD not needed) |
| Names in English, student ID correct, team typed (not handwritten) ordered by ID | Cover-sheet team table filled in: 320250030 Omar Ahmed Abdellah; 320250056 Mohamed Hany (ordered by ID) | ✅ done — team to double-check spelling/IDs before printing |
| Attend discussion on time in lab; late = lose grades; nothing evaluated after the period | — | 👤 be on time |
| Teaching-Assistant's Signature line | On the cover sheet (PDF page 1) | 👤 TA signs |

## HTML — 2 marks

| Bullet | Satisfied where | Verified by |
|---|---|---|
| Code readability/organisation (indentation, comments) | `index.html` section comments per page; folders grouped by responsibility (`css/ js/ api/ includes/ database/ docs/ tests/ images/`) | Visual inspection; README structure tree |
| Well-formed XHTML (closed tags, lowercase, proper nesting) | `index.html`: XHTML 1.0 Strict doctype + xmlns, lowercase tags/attributes, quoted values, void elements closed (`<br />`, `<input … />`), one root element | XML parse + **XHTML 1.0 Strict DTD validation PASS** (lxml, official W3C DTD); test TC1 + TC32a (no duplicate ids) |
| Validates against W3C XHTML standards | As above; HTML5-only attributes/types (aria-*, autocomplete, tel/date inputs…) are **not** in the static markup — `js/app.js` `enhancePhoneInputs()` adds them at runtime for phone keyboards, so the file itself stays DTD-valid | DTD validation PASS (see above) |
| Separates content (XHTML) from presentation (CSS) | No `<style>` block, no `style=` attributes, no inline handlers in `index.html`; all presentation in `css/style.css` | Test TC1 greps for inline style/handlers |

## CSS — 2 marks

| Bullet | Satisfied where | Verified by |
|---|---|---|
| Separation of CSS from HTML | `index.html` links only `css/style.css` | TC1 |
| External CSS files | `css/style.css` (single external stylesheet, commented sections) | TC1 |
| Responsive design where appropriate | Media queries at 900/640/600px + reduced-motion; fluid grids; flood panel becomes a static block on touch/narrow screens; phone QA at 360/390/430px, no horizontal scroll | Screenshot QA light+dark; scrollWidth checks |
| Selectors: class, id, element, combinators | Element (`body`, `label`), class (`.menu-card`), id (`#site-header`, `#floor-plan`, `#cart-drawer`), descendant (`.menu-card .item-name`), child (`.category-pills > .pill`), adjacent sibling (`label + input`), attribute (`input[type="text"]`), pseudo-classes (`:hover`, `:focus`, `:nth-child`) — documented in the `style.css` header | Grep evidence in `css/style.css` |

## JavaScript — 2 marks

| Bullet | Satisfied where | Verified by |
|---|---|---|
| Functions: declaration, invocation, parameters, return values | `js/validation.js` validators take parameters and return `{valid, message}`; `js/app.js` single-purpose functions (`openPage`, `loadMenu`, `addToCart`, `cartTotal`, `previewAssignedTable`, …); `js/theme.js` theme functions | `node --check` all JS; theme functions unit-checked in tests |
| Separate file for behaviours | `js/theme.js`, `js/validation.js`, `js/app.js` — no script blocks in `index.html` | TC1 |
| Modularity / reusability | Shared validators reused by every form; shared render/escape/fetch helpers; hash router | Code inspection |

## Validation — 2 marks

| Bullet | Satisfied where | Verified by |
|---|---|---|
| Client-side (JavaScript) | `js/validation.js` regex validators on every form: review, delivery, dine-in, pickup, tracker, staff login, menu add/edit/inline price | Tests + screenshot QA |
| Server-side | `includes/validation.php` mirrors the same regex rules; every API endpoint re-validates and returns HTTP 422 with per-field messages — bypassing the browser does not help | Curl tests with invalid payloads (orders, reservations, reviews, addresses, menu, tracker, table preview) |
| Regular expressions | Name, Egyptian mobile `^(?:\+20\|0)?1[0125][0-9]{8}$`, date, time, guests/chairs, price, quantity, street, building, floor/apartment, stars, image filename… (full table in documentation §8) | Documentation §8 vs `validation.js`/`validation.php` |
| Clear, user-friendly messages | Per-field error text under each input, same wording client and server (e.g. "Please enter a valid Egyptian mobile number, e.g. 01012345678.") | Form tests + QA screenshots |

## XML or JSON-based AJAX — 1 mark

| Bullet | Satisfied where | Verified by |
|---|---|---|
| XML data interchange, parsed in JS/AJAX | `api/special.php` returns Today's Special as XML; `loadTodaysSpecial()` in `js/app.js` parses it with `DOMParser` | Tests TC3/TC27 (XML content + Make Special reflected) |
| JSON data interchange, parsed/serialised securely & efficiently | All other endpoints: `fetch` + `JSON.stringify` / `response.json()`; PHP `json_encode`; output escaped (`escapeHtml`/`htmlspecialchars`) | Full API test suite |

## Server side (PHP) — 5 marks

PHP throughout `api/` + `api/staff/` + `includes/`: sessions with
`password_hash`/`password_verify` staff login (admin / 7fc-admin-2026, old
PIN 1234 explicitly rejected), PDO prepared statements everywhere (the only
interpolated SQL is internal DDL/PRAGMA with code-owned table/column names),
server-computed totals and delivery fees, transactions, JSON errors with
201/401/404/409/422. Verified: `php -l` clean on every PHP file; staff
endpoints return 401 unauthenticated (tests).

## Database — 5 marks

MySQL database `7fc_restaurant` (`database/schema.sql`, phpMyAdmin-ready,
clean-install) with 8 related tables — `users`, `menu_items`,
`restaurant_tables`, `customer_addresses`, `orders`, `order_items`,
`reservations`, `reviews` — primary/foreign keys, normalised order lines
(no JSON blob). Identical SQLite fallback + in-place migration in
`includes/db.php` for portability. ERD + schema tables in documentation §7.
Verified: seed equivalence schema.sql ↔ db.php (21 dishes, T01–T08, reviews,
one special, admin hash), migration test TC23, hidden-dish test TC32c.

## Functionality & features — 2 marks

Welcome/hero, hover flood-panel menu (story + ingredients, click to add),
Today's Special, category filters + search, cart drawer (Amazon stepper),
checkout steps (Delivery with saved addresses + zone fees / Dine-In with
auto table assignment + live preview + floor plan / Pickup), 0–5 star
reviews, live order tracker, staff Kitchen Display (New → Frying → Packing
→ Ready → Served, delivery via Out for Delivery), Menu Manager (inline
price, sold-out, Make Special, add/edit/delete-hide), reservations/tables/
reviews management, Docs & UML page, dark/light mode. Verified: automated
suite (TC1–TC32) + screenshot QA. Maintainability/scalability: layered
folders, shared includes, mirrored validation, commented code.

## UX & design — 2 marks

User-friendly/aesthetic: photo hero, per-dish photos, glass header,
transparent logo + favicon, toasts, inline errors, focus states.
Responsive desktop + mobile: phone QA at 360/390/430px in both themes, no
horizontal scroll, ≥44px tap targets, phone keyboards via progressive
enhancement, PWA manifest + icons (Add to Home Screen), safe-area insets.
Cross-browser: standard HTML/CSS/JS only (fetch/DOMParser/localStorage with
guards), no CDN dependencies, works offline.

## Documentation — 2 marks

`docs/7FC_Project_Documentation.pdf` (editable source `.md` +
`generate_pdf.php`): official cover sheet, table of contents with page
numbers, introduction, **stakeholders**, **functional requirements**
(FR1–FR17), **non-functional requirements** (NFR1–NFR8), architecture,
**UML diagrams** (use-case, class, sequence), ERD + schema, validation
design, AJAX design, interface design, testing table with real results,
conclusion, references. Portable-running and phone-access instructions are
in `START-HERE.txt` and the README.

## Portable package (bonus, for the lab discussion)

Double-click `START-7FC-WINDOWS.bat` (bundled PHP runtime, no install),
or `start-7fc.sh` / `start-7fc.command` on Linux/macOS. Prints the PC and
phone (same Wi-Fi) addresses, opens the browser, SQLite data travels in
`data/`. Works from any folder name, offline. See `START-HERE.txt`.
