#!/usr/bin/env bash
# ============================================================================
# 7FC - 7alteta Fried Chicken : automated API + XHTML tests
# ----------------------------------------------------------------------------
# Usage:  bash tests/run_tests.sh
# Starts PHP's built-in server on a throwaway SQLite database (identical
# tables to MySQL), exercises every endpoint with curl, and prints a
# pass/fail line per test case (TC1-TC32, as listed in the documentation):
# XHTML/menu/XML/tables, orders, reservations, staff auth, kitchen stages
# (New -> Frying -> Packing -> Ready -> Served, delivery via Out for
# Delivery), menu CRUD, favicon/photos, pickup/delivery/saved addresses,
# reviews, auto table assignment, live tracker, staff special/price/
# sold-out controls, old-database migration and logout.
# Requires: php (with pdo_sqlite), curl.
# ============================================================================
set -u
cd "$(dirname "$0")/.."

PORT=8124
BASE="http://127.0.0.1:${PORT}"
DB_FILE="$(mktemp -u /tmp/7fc-tests-XXXXXX.sqlite)"
COOKIES="$(mktemp /tmp/7fc-cookies-XXXXXX.txt)"
PASS=0
FAIL=0

DB_DRIVER=sqlite SQLITE_PATH="$DB_FILE" php -S "127.0.0.1:${PORT}" >/tmp/7fc-test-server.log 2>&1 &
SERVER_PID=$!
trap 'kill $SERVER_PID 2>/dev/null; rm -f "$DB_FILE" "$COOKIES"' EXIT
sleep 1

# --- helpers -----------------------------------------------------------------
# request METHOD PATH [JSON_BODY] [COOKIE_JAR] -> sets STATUS and BODY
request() {
    local method="$1" path="$2" body="${3:-}" jar="${4:-}"
    local args=(-s -X "$method" -w $'\n%{http_code}')
    if [ -n "$body" ]; then
        args+=(-H 'Content-Type: application/json' -d "$body")
    fi
    if [ -n "$jar" ]; then
        args+=(-b "$jar" -c "$jar")
    fi
    local response
    response="$(curl "${args[@]}" "${BASE}${path}")"
    STATUS="$(printf '%s' "$response" | tail -n 1)"
    BODY="$(printf '%s' "$response" | sed '$d')"
}

check() { # check "TCn description" condition-result(0/1)
    if [ "$2" -eq 0 ]; then
        echo "PASS  $1"
        PASS=$((PASS + 1))
    else
        echo "FAIL  $1"
        FAIL=$((FAIL + 1))
    fi
}

contains() { printf '%s' "$BODY" | grep -q -- "$1"; }

FUTURE_DATE="$(date -d '+7 days' +%F 2>/dev/null || date -v+7d +%F)"

# --- TC1: home page is well-formed XHTML 1.0 Strict, separated concerns -----
request GET /index.html
HOME_OK=1
[ "$STATUS" = "200" ] || HOME_OK=0
printf '%s' "$BODY" | grep -q 'XHTML 1.0 Strict' || HOME_OK=0
printf '%s' "$BODY" | grep -q 'href="css/style.css"' || HOME_OK=0
printf '%s' "$BODY" | grep -q 'src="js/validation.js"' || HOME_OK=0
printf '%s' "$BODY" | grep -q 'src="js/app.js"' || HOME_OK=0
printf '%s' "$BODY" | grep -q 'src="js/theme.js"' || HOME_OK=0
printf '%s' "$BODY" | grep -q '7alteta Fried Chicken' || HOME_OK=0
printf '%s' "$BODY" | grep -qi 'style=' && HOME_OK=0
printf '%s' "$BODY" | grep -qi '<style' && HOME_OK=0
printf '%s' "$BODY" | grep -qE ' on(click|submit|change|input)=' && HOME_OK=0
printf '%s' "$BODY" > /tmp/7fc-home.html
php -r '$d=new DOMDocument(); libxml_use_internal_errors(true);
        exit($d->loadXML(file_get_contents("/tmp/7fc-home.html")) ? 0 : 1);' || HOME_OK=0
[ "$HOME_OK" -eq 1 ]; check "TC1  Home page 200, well-formed XHTML Strict, external CSS/JS, no inline style/handlers" $?

# --- TC2: menu JSON, category filter, search --------------------------------
request GET /api/menu.php
MENU_OK=1
[ "$STATUS" = "200" ] || MENU_OK=0
contains '"count":21' || MENU_OK=0
request GET "/api/menu.php?category=Burgers"
contains 'Classic Crunch Burger' || MENU_OK=0
contains 'Mint Lemonade' && MENU_OK=0
request GET "/api/menu.php?search=volcano"
contains 'Spicy Volcano Burger' || MENU_OK=0
[ "$MENU_OK" -eq 1 ]; check "TC2  Menu JSON returns 21 items; category filter and search work" $?

# --- TC3: Today's Special XML parses (staff-flagged item, story/ingredients) -
request GET /api/special.php
printf '%s' "$BODY" > /tmp/7fc-special.xml
XML_OK=1
[ "$STATUS" = "200" ] || XML_OK=0
php -r '$d=new DOMDocument(); libxml_use_internal_errors(true);
        if (!$d->loadXML(file_get_contents("/tmp/7fc-special.xml"))) exit(1);
        $name = $d->getElementsByTagName("name")->item(0)->textContent;
        $story = $d->getElementsByTagName("story")->item(0)->textContent;
        $ing = $d->getElementsByTagName("ingredients")->item(0)->textContent;
        exit($name === "7alteta Family Bucket" && $story !== "" && $ing !== ""
            && $d->getElementsByTagName("specialPrice")->length === 0 ? 0 : 1);' || XML_OK=0
[ "$XML_OK" -eq 1 ]; check "TC3  Today's Special XML: seeded special with story/ingredients, no discount price" $?

# --- TC4: floor-plan tables T01-T08 ------------------------------------------
request GET /api/tables.php
TABLES_OK=1
for t in T01 T02 T03 T04 T05 T06 T07 T08; do contains "\"name\":\"$t\"" || TABLES_OK=0; done
[ "$TABLES_OK" -eq 1 ]; check "TC4  Tables endpoint returns T01-T08 with seats/zones/status" $?

# --- TC5: order placed, total computed server-side ---------------------------
request POST /api/orders.php '{"customer_name":"Ahmed Samy","phone":"01012345678","table_id":3,"notes":"Less spicy","total":1,"items":[{"menu_item_id":1,"quantity":2},{"menu_item_id":12,"quantity":1}]}'
ORDER_OK=1
[ "$STATUS" = "201" ] || ORDER_OK=0
contains '"total":345' || ORDER_OK=0
contains '"status":"new"' || ORDER_OK=0
contains '"status_label":"New"' || ORDER_OK=0
ORDER_ID="$(printf '%s' "$BODY" | grep -o '"order_id":[0-9]*' | grep -o '[0-9]*')"
[ -n "$ORDER_ID" ] || ORDER_OK=0
[ "$ORDER_OK" -eq 1 ]; check "TC5  Order created (201), server total 2x145+55=345 EGP, fake client total ignored" $?

# --- TC6: invalid orders rejected --------------------------------------------
request POST /api/orders.php '{"customer_name":"Ahmed Samy","phone":"12345","items":[{"menu_item_id":1,"quantity":1}]}'
[ "$STATUS" = "422" ]; check "TC6a Order with invalid Egyptian phone rejected (422)" $?
request POST /api/orders.php '{"customer_name":"Ahmed Samy","phone":"01012345678","items":[]}'
[ "$STATUS" = "422" ]; check "TC6b Order with empty cart rejected (422)" $?
request POST /api/orders.php '{"customer_name":"A1","phone":"01012345678","items":[{"menu_item_id":999,"quantity":1}]}'
[ "$STATUS" = "422" ]; check "TC6c Order with invalid name / unknown item rejected (422)" $?

# --- TC7: reservation success -------------------------------------------------
request POST /api/reservations.php "{\"customer_name\":\"Mona Ali\",\"phone\":\"01112345678\",\"table_id\":3,\"date\":\"$FUTURE_DATE\",\"time\":\"19:30\",\"guests\":4}"
RES_OK=1
[ "$STATUS" = "201" ] || RES_OK=0
RES_ID="$(printf '%s' "$BODY" | grep -o '"reservation_id":[0-9]*' | grep -o '[0-9]*')"
[ -n "$RES_ID" ] || RES_OK=0
[ "$RES_OK" -eq 1 ]; check "TC7  Reservation created for T03 (201)" $?

# --- TC8: double-booking rejected ---------------------------------------------
request POST /api/reservations.php "{\"customer_name\":\"Omar Khaled\",\"phone\":\"01212345678\",\"table_id\":3,\"date\":\"$FUTURE_DATE\",\"time\":\"19:30\",\"guests\":2}"
[ "$STATUS" = "409" ]; check "TC8  Double-booking same table/date/time rejected (409)" $?

# --- TC9: guests > seats and past date rejected --------------------------------
request POST /api/reservations.php "{\"customer_name\":\"Omar Khaled\",\"phone\":\"01212345678\",\"table_id\":1,\"date\":\"$FUTURE_DATE\",\"time\":\"20:00\",\"guests\":5}"
[ "$STATUS" = "422" ]; check "TC9a Guests (5) exceeding T01 seats (2) rejected (422)" $?
request POST /api/reservations.php '{"customer_name":"Omar Khaled","phone":"01212345678","table_id":4,"date":"2020-01-01","time":"20:00","guests":2}'
[ "$STATUS" = "422" ]; check "TC9b Reservation in the past rejected (422)" $?

# --- TC10: staff endpoints require authentication ------------------------------
request GET /api/staff/dashboard.php
[ "$STATUS" = "401" ]; check "TC10a Unauthenticated dashboard request rejected (401)" $?
request GET /api/orders.php
[ "$STATUS" = "401" ]; check "TC10b Unauthenticated staff order list rejected (401)" $?

# --- TC11: login (wrong password and old PIN rejected, correct accepted) -------
request POST /api/login.php '{"username":"admin","password":"wrong-password"}' "$COOKIES"
[ "$STATUS" = "401" ]; check "TC11a Wrong staff password rejected (401)" $?
request POST /api/login.php '{"username":"admin","password":"1234"}' "$COOKIES"
[ "$STATUS" = "401" ]; check "TC11b Old hard-coded PIN 1234 rejected (401)" $?
request POST /api/login.php '{"username":"admin","password":"7fc-admin-2026"}' "$COOKIES"
LOGIN_OK=1
[ "$STATUS" = "200" ] || LOGIN_OK=0
request GET /api/me.php "" "$COOKIES"
contains '"authenticated":true' || LOGIN_OK=0
[ "$LOGIN_OK" -eq 1 ]; check "TC11c Correct staff login starts session; /api/me.php confirms it" $?

# --- TC12: kitchen stages with illegal-transition guard ------------------------
request POST /api/staff/order-status.php "{\"order_id\":$ORDER_ID,\"status\":\"served\"}" "$COOKIES"
[ "$STATUS" = "409" ]; check "TC12a Illegal jump New -> Served rejected (409)" $?
FLOW_OK=1
for next in frying packing ready served; do
    request POST /api/staff/order-status.php "{\"order_id\":$ORDER_ID,\"status\":\"$next\"}" "$COOKIES"
    [ "$STATUS" = "200" ] || FLOW_OK=0
done
contains '"status_label":"Served"' || FLOW_OK=0
request GET /api/staff/dashboard.php "" "$COOKIES"
contains '"revenue":345' || FLOW_OK=0
[ "$FLOW_OK" -eq 1 ]; check "TC12b Kitchen stages New->Frying->Packing->Ready->Served; dashboard revenue 345" $?

# --- TC13: reservation confirm then cancel frees the slot ----------------------
request POST /api/staff/reservation-status.php "{\"reservation_id\":$RES_ID,\"status\":\"confirmed\"}" "$COOKIES"
[ "$STATUS" = "200" ]; check "TC13a Staff confirms reservation (200)" $?
request POST /api/staff/reservation-status.php "{\"reservation_id\":$RES_ID,\"status\":\"cancelled\"}" "$COOKIES"
CANCEL_OK=1
[ "$STATUS" = "200" ] || CANCEL_OK=0
request POST /api/reservations.php "{\"customer_name\":\"Sara Nabil\",\"phone\":\"01512345678\",\"table_id\":3,\"date\":\"$FUTURE_DATE\",\"time\":\"19:30\",\"guests\":3}"
[ "$STATUS" = "201" ] || CANCEL_OK=0
[ "$CANCEL_OK" -eq 1 ]; check "TC13b Cancelling frees the table slot for a new booking" $?

# --- TC14: menu CRUD + validation (story/ingredients included) -----------------
request POST /api/staff/menu.php '{"name":"Test Wings","category":"Fried Chicken","price":99.5,"description":"Temporary test dish.","story":"A temporary test dish with a short story.","ingredients":"Chicken wings, test seasoning.","is_spicy":true,"is_popular":false}' "$COOKIES"
CRUD_OK=1
[ "$STATUS" = "201" ] || CRUD_OK=0
NEW_ID="$(printf '%s' "$BODY" | grep -o '"id":[0-9]*' | grep -o '[0-9]*')"
request PUT /api/staff/menu.php "{\"id\":$NEW_ID,\"name\":\"Test Wings Deluxe\",\"category\":\"Fried Chicken\",\"price\":110,\"description\":\"Updated test dish.\",\"story\":\"An updated temporary test dish story.\",\"ingredients\":\"Chicken wings, deluxe seasoning.\",\"is_spicy\":true,\"is_popular\":true}" "$COOKIES"
[ "$STATUS" = "200" ] || CRUD_OK=0
request POST /api/staff/menu-toggle.php "{\"id\":$NEW_ID,\"available\":false}" "$COOKIES"
[ "$STATUS" = "200" ] || CRUD_OK=0
contains 'Sold Out' || CRUD_OK=0
request GET "/api/menu.php?search=Test%20Wings"
contains 'Test Wings Deluxe' || CRUD_OK=0
contains '"available":false' || CRUD_OK=0
request DELETE /api/staff/menu.php "{\"id\":$NEW_ID}" "$COOKIES"
[ "$STATUS" = "200" ] || CRUD_OK=0
[ "$CRUD_OK" -eq 1 ]; check "TC14a Staff menu create/update/sold-out/delete; sold-out item stays visible with SOLD OUT state" $?
request POST /api/staff/menu.php '{"name":"Bad Dish","category":"Pizza","price":-5,"description":"","story":"x","ingredients":""}' "$COOKIES"
[ "$STATUS" = "422" ]; check "TC14b Invalid menu item (category/price/description/story/ingredients) rejected (422)" $?

# --- TC15: table status change ---------------------------------------------------
request POST /api/staff/table-status.php '{"table_id":8,"status":"available"}' "$COOKIES"
TABLE_STATUS_OK=1
[ "$STATUS" = "200" ] || TABLE_STATUS_OK=0
request GET /api/tables.php
contains '"name":"T08","seats":8,"zone":"VIP Area","status":"available"' || TABLE_STATUS_OK=0
[ "$TABLE_STATUS_OK" -eq 1 ]; check "TC15  Staff table status change reflected on floor plan" $?


# --- TC16: Gemini-experience pages, hash routing, flood menu, docs page -------
request GET /index.html
PAGES_OK=1
for page in page-welcome page-menu page-reviews page-checkout-type \
            page-checkout-delivery page-checkout-dinein page-checkout-pickup \
            page-confirmation page-track page-staff-login page-staff page-docs; do
    contains "id=\"$page\"" || PAGES_OK=0
done
contains 'Staff Member?' || PAGES_OK=0
contains 'Track Order' || PAGES_OK=0
contains 'FRESH' || PAGES_OK=0
contains 'Explore Menu' || PAGES_OK=0
contains 'Project Docs' || PAGES_OK=0
contains 'Requirements Coverage' || PAGES_OK=0
contains 'docs/7FC_Project_Documentation.pdf' || PAGES_OK=0
contains 'Rate Your Experience' || PAGES_OK=0
grep -q 'flood-panel' js/app.js || PAGES_OK=0
grep -q 'flood-right' js/app.js || PAGES_OK=0
grep -q 'flood-left' js/app.js || PAGES_OK=0
grep -q 'hashchange' js/app.js || PAGES_OK=0
grep -q 'checkout-delivery' js/app.js || PAGES_OK=0
grep -q 'delete-button' js/app.js || PAGES_OK=0
grep -q '\.flood-panel' css/style.css || PAGES_OK=0
grep -q 'prefers-reduced-motion' css/style.css || PAGES_OK=0
# Dark/light mode + header branding + original flood geometry
contains 'id="theme-toggle"' || PAGES_OK=0
# aria-pressed is set at runtime by js/theme.js (not in static XHTML Strict markup)
grep -q 'aria-pressed' js/app.js || PAGES_OK=0
contains 'logo-badge' && PAGES_OK=0
grep -q 'data-theme="dark"' css/style.css || PAGES_OK=0
grep -q -- '--flood-bg' css/style.css || PAGES_OK=0
grep -q 'width: 250px' css/style.css || PAGES_OK=0
grep -q 'transform-origin: left center' css/style.css || PAGES_OK=0
grep -q 'scaleX(0.9)' css/style.css || PAGES_OK=0
grep -q 'menu-card-meta' js/app.js || PAGES_OK=0
# Theme contrast repair: white light header, dark header, transparent logo
grep -q -- '--header-bg: rgba(255, 255, 255, 0.97)' css/style.css || PAGES_OK=0
grep -q -- '--header-bg: rgba(34, 20, 15, 0.97)' css/style.css || PAGES_OK=0
grep -q -- '--nav-bg:' css/style.css || PAGES_OK=0
grep -q -- '--footer-bg:' css/style.css || PAGES_OK=0
grep -A6 '#site-header .logo-img,' css/style.css | grep -q 'background-color: transparent' || PAGES_OK=0
grep -q '\.choice-title' css/style.css || PAGES_OK=0
if command -v node >/dev/null 2>&1; then
    node -e "var t=require('./js/theme.js');process.exit(t.resolveTheme('dark',false)==='dark'&&t.resolveTheme(null,true)==='dark'&&t.resolveTheme(null,false)==='light'&&t.resolveTheme('bogus',true)==='dark'&&t.nextTheme('dark')==='light'?0:1)" || PAGES_OK=0
fi
[ "$PAGES_OK" -eq 1 ]; check "TC16a Hash pages + Staff Member?/Track/Docs; theme toggle + dark variables; no 7FC badge; original 250px flood geometry" $?
request GET "/api/menu.php?category=Fried%20Chicken"
FLOOD_OK=1
contains '7alteta Family Bucket' || FLOOD_OK=0
contains 'Mint Lemonade' && FLOOD_OK=0
contains '"story":"The flagship' || FLOOD_OK=0
contains '"ingredients":"Eight chicken pieces' || FLOOD_OK=0
request GET /api/menu.php
[ "$(printf '%s' "$BODY" | grep -o '"is_special":true' | wc -l)" -eq 1 ] || FLOOD_OK=0
[ "$(printf '%s' "$BODY" | grep -o '"story":"' | wc -l)" -eq 21 ] || FLOOD_OK=0
[ "$FLOOD_OK" -eq 1 ]; check "TC16b Fried Chicken category filter; story+ingredients for all 21 dishes; exactly one special" $?

# --- TC17: favicon, logo and menu photos ---------------------------------------
FAVICON_OK=1
for f in images/favicon.ico images/favicon-32x32.png images/favicon-16x16.png \
         images/apple-touch-icon.png images/logo.png images/hero.jpg; do
    [ -s "$f" ] || FAVICON_OK=0
done
request GET /index.html
contains 'rel="icon" type="image/x-icon" href="images/favicon.ico?v=4"' || FAVICON_OK=0
contains 'images/apple-touch-icon.png?v=4' || FAVICON_OK=0
contains 'src="images/logo.png?v=4"' || FAVICON_OK=0
# No white sticker ring: logo/favicon corners must be fully transparent.
if command -v python3 >/dev/null 2>&1; then
    python3 -c "from PIL import Image; [exit(1) for f in ['images/logo.png','images/favicon-32x32.png','images/favicon-16x16.png','images/apple-touch-icon.png'] for im in [Image.open(f)] if im.mode!='RGBA' or im.getpixel((0,0))[3]!=0 or im.getpixel((im.size[0]-1,im.size[1]-1))[3]!=0]" || FAVICON_OK=0
fi
FAVICON_STATUS="$(curl -s -o /dev/null -w '%{http_code}' "${BASE}/images/favicon.ico")"
[ "$FAVICON_STATUS" = "200" ] || FAVICON_OK=0
[ "$FAVICON_OK" -eq 1 ]; check "TC17a Transparent favicon/logo (corner alpha 0), cache-busted links, served" $?
request GET /api/menu.php
IMAGES_OK=1
contains '"image":"images/menu/classic-crunch-burger.jpg"' || IMAGES_OK=0
for img in $(printf '%s' "$BODY" | grep -o '"image":"[^"]*"' | cut -d'"' -f4 | sort -u); do
    [ -s "$img" ] || IMAGES_OK=0
done
# 21 dishes, 21 genuinely different photo files (no reused crops).
[ "$(md5sum images/menu/*.jpg 2>/dev/null | awk '{print $1}' | sort -u | wc -l)" -eq 21 ] || IMAGES_OK=0
[ "$(ls images/menu/*.jpg | wc -l)" -eq 21 ] || IMAGES_OK=0
grep -q 'dishImageUrl' js/app.js || IMAGES_OK=0
[ "$IMAGES_OK" -eq 1 ]; check "TC17b Every dish has its own distinct photo file (21 unique hashes), cache-busted in JS" $?

# --- TC18: pickup order (no table, no address, no fee) --------------------------
request POST /api/orders.php '{"customer_name":"Ahmed Samy","phone":"01012345678","order_type":"pickup","delivery_fee":999,"items":[{"menu_item_id":12,"quantity":2}]}'
PICKUP_OK=1
[ "$STATUS" = "201" ] || PICKUP_OK=0
contains '"order_type":"pickup"' || PICKUP_OK=0
contains '"delivery_fee":0' || PICKUP_OK=0
contains '"total":110' || PICKUP_OK=0
contains '"estimated_time":"20 minutes"' || PICKUP_OK=0
[ "$PICKUP_OK" -eq 1 ]; check "TC18  Pickup order: no fee, server total 2x55=110, 20-minute estimate" $?

# --- TC19: delivery order, fee from server zone table, address saved ------------
request POST /api/orders.php '{"customer_name":"Mona Ali","phone":"01112345678","order_type":"delivery","delivery_fee":0,"total":1,"save_address":true,"address":{"label":"Home","area":"Agami","street":"Corniche Road","building":"12","floor":"3","apartment":"5","landmark":"next to the pharmacy"},"items":[{"menu_item_id":1,"quantity":1}]}'
DELIVERY_OK=1
[ "$STATUS" = "201" ] || DELIVERY_OK=0
contains '"order_type":"delivery"' || DELIVERY_OK=0
contains '"subtotal":145' || DELIVERY_OK=0
contains '"delivery_fee":50' || DELIVERY_OK=0
contains '"total":195' || DELIVERY_OK=0
contains '"estimated_time":"45-60 minutes"' || DELIVERY_OK=0
contains 'Agami' || DELIVERY_OK=0
DELIVERY_ID="$(printf '%s' "$BODY" | grep -o '"order_id":[0-9]*' | grep -o '[0-9]*')"
[ -n "$DELIVERY_ID" ] || DELIVERY_OK=0
[ "$DELIVERY_OK" -eq 1 ]; check "TC19  Delivery order: Agami fee 50 added server-side (fake fee/total ignored), total 195" $?

# --- TC20: delivery validation ---------------------------------------------------
request POST /api/orders.php '{"customer_name":"Mona Ali","phone":"01112345678","order_type":"delivery","items":[{"menu_item_id":1,"quantity":1}]}'
[ "$STATUS" = "422" ]; check "TC20a Delivery order without an address rejected (422)" $?
request POST /api/orders.php '{"customer_name":"Mona Ali","phone":"01112345678","order_type":"delivery","address":{"label":"Home","area":"Cairo","street":"Corniche Road","building":"12"},"items":[{"menu_item_id":1,"quantity":1}]}'
BAD_AREA_OK=1
[ "$STATUS" = "422" ] || BAD_AREA_OK=0
contains '"area"' || BAD_AREA_OK=0
[ "$BAD_AREA_OK" -eq 1 ]; check "TC20b Delivery to an unserved area rejected with area error (422)" $?

# --- TC21: saved addresses system --------------------------------------------------
request GET "/api/addresses.php?phone=01112345678"
SAVED_OK=1
[ "$STATUS" = "200" ] || SAVED_OK=0
contains 'Corniche Road' || SAVED_OK=0
contains '"Agami":50' || SAVED_OK=0
[ "$SAVED_OK" -eq 1 ]; check "TC21a Address saved at checkout is listed by phone, with zone fees" $?
request POST /api/addresses.php '{"customer_name":"Mona Ali","phone":"01112345678","label":"Work","area":"Borg El Arab","street":"University Road","building":"E-JUST","floor":"","apartment":"","landmark":"main gate","is_default":true}'
ADDR_OK=1
[ "$STATUS" = "201" ] || ADDR_OK=0
contains '"delivery_fee":20' || ADDR_OK=0
ADDR_ID="$(printf '%s' "$BODY" | grep -o '"id":[0-9]*' | head -1 | grep -o '[0-9]*')"
request DELETE /api/addresses.php "{\"id\":$ADDR_ID,\"phone\":\"01099999999\"}"
[ "$STATUS" = "404" ] || ADDR_OK=0
request DELETE /api/addresses.php "{\"id\":$ADDR_ID,\"phone\":\"01112345678\"}"
[ "$STATUS" = "200" ] || ADDR_OK=0
[ "$ADDR_OK" -eq 1 ]; check "TC21b Save address (201, fee 20); delete requires owning phone (404 then 200)" $?
request POST /api/addresses.php '{"customer_name":"Mona Ali","phone":"01112345678","label":"Home","area":"Agami","street":"","building":"","floor":"third"}'
[ "$STATUS" = "422" ]; check "TC21c Invalid address (street/building/floor) rejected (422)" $?

# --- TC22: staff sees delivery details; delivery workflow --------------------------
request GET /api/orders.php "" "$COOKIES"
STAFF_DELIVERY_OK=1
contains '"order_type":"delivery"' || STAFF_DELIVERY_OK=0
contains 'Corniche Road' || STAFF_DELIVERY_OK=0
contains '"delivery_fee":50' || STAFF_DELIVERY_OK=0
[ "$STAFF_DELIVERY_OK" -eq 1 ]; check "TC22a Staff order list shows delivery type, address and fee" $?
FLOW2_OK=1
for next in frying packing ready; do
    request POST /api/staff/order-status.php "{\"order_id\":$DELIVERY_ID,\"status\":\"$next\"}" "$COOKIES"
    [ "$STATUS" = "200" ] || FLOW2_OK=0
done
request POST /api/staff/order-status.php "{\"order_id\":$DELIVERY_ID,\"status\":\"served\"}" "$COOKIES"
[ "$STATUS" = "409" ] || FLOW2_OK=0
request POST /api/staff/order-status.php "{\"order_id\":$DELIVERY_ID,\"status\":\"out_for_delivery\"}" "$COOKIES"
[ "$STATUS" = "200" ] || FLOW2_OK=0
contains '"status_label":"Out for Delivery"' || FLOW2_OK=0
request POST /api/staff/order-status.php "{\"order_id\":$DELIVERY_ID,\"status\":\"served\"}" "$COOKIES"
[ "$STATUS" = "200" ] || FLOW2_OK=0
[ "$FLOW2_OK" -eq 1 ]; check "TC22b Delivery stages Ready->Out for Delivery->Served; skipping driver rejected (409)" $?

# --- TC23: existing (old-schema) database is migrated in place ---------------------
OLD_DB="$(mktemp -u /tmp/7fc-old-XXXXXX.sqlite)"
php -r '
$pdo = new PDO("sqlite:" . $argv[1]);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec("CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, username VARCHAR(50) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL DEFAULT '\''staff'\'', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP)");
$pdo->exec("CREATE TABLE menu_items (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(100) NOT NULL, category VARCHAR(30) NOT NULL, price DECIMAL(10,2) NOT NULL, description TEXT NOT NULL, is_spicy TINYINT NOT NULL DEFAULT 0, is_popular TINYINT NOT NULL DEFAULT 0, available TINYINT NOT NULL DEFAULT 1)");
$pdo->exec("CREATE TABLE restaurant_tables (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(10) NOT NULL UNIQUE, seats INT NOT NULL, zone VARCHAR(30) NOT NULL DEFAULT '\''Main Hall'\'', status VARCHAR(20) NOT NULL DEFAULT '\''available'\'')");
$pdo->exec("CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, customer_name VARCHAR(60) NOT NULL, phone VARCHAR(20) NOT NULL, table_id INT NULL, notes TEXT NULL, total_price DECIMAL(10,2) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT '\''pending'\'', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP)");
$pdo->exec("CREATE TABLE order_items (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INT NOT NULL, menu_item_id INT NOT NULL, quantity INT NOT NULL, unit_price DECIMAL(10,2) NOT NULL)");
$pdo->exec("CREATE TABLE reservations (id INTEGER PRIMARY KEY AUTOINCREMENT, customer_name VARCHAR(60) NOT NULL, phone VARCHAR(20) NOT NULL, table_id INT NOT NULL, reservation_date DATE NOT NULL, reservation_time VARCHAR(5) NOT NULL, guests INT NOT NULL, status VARCHAR(20) NOT NULL DEFAULT '\''pending'\'', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP)");
$pdo->exec("INSERT INTO menu_items (name, category, price, description, is_spicy, is_popular) VALUES ('\''Classic Crunch Burger'\'', '\''Burgers'\'', 145, '\''Old row without a photo.'\'', 0, 1)");
$pdo->exec("INSERT INTO menu_items (name, category, price, description, is_spicy, is_popular) VALUES ('\''7alteta Family Bucket'\'', '\''Chicken'\'', 320, '\''Old-category row.'\'', 1, 1)");
$pdo->exec("INSERT INTO restaurant_tables (name, seats, zone, status) VALUES ('\''T01'\'', 2, '\''Window'\'', '\''available'\'')");
$pdo->exec("INSERT INTO orders (customer_name, phone, total_price, status) VALUES ('\''Old Guest'\'', '\''01012345678'\'', 145, '\''pending'\'')");
' "$OLD_DB"
DB_DRIVER=sqlite SQLITE_PATH="$OLD_DB" php -S "127.0.0.1:8125" >/tmp/7fc-old-server.log 2>&1 &
OLD_PID=$!
sleep 1
MIGRATION_OK=1
OLD_BODY="$(curl -s http://127.0.0.1:8125/api/menu.php)"
printf '%s' "$OLD_BODY" | grep -q '"image":"images/menu/classic-crunch-burger.jpg"' || MIGRATION_OK=0
printf '%s' "$OLD_BODY" | grep -q '"category":"Fried Chicken"' || MIGRATION_OK=0
printf '%s' "$OLD_BODY" | grep -q '"category":"Chicken"' && MIGRATION_OK=0
printf '%s' "$OLD_BODY" | grep -q '"story":"The flagship' || MIGRATION_OK=0
printf '%s' "$OLD_BODY" | grep -q '"image":"images/menu/7alteta-family-bucket.jpg"' || MIGRATION_OK=0
[ "$(printf '%s' "$OLD_BODY" | grep -o '"is_special":true' | wc -l)" -eq 1 ] || MIGRATION_OK=0
OLD_REVIEWS="$(curl -s http://127.0.0.1:8125/api/reviews.php)"
printf '%s' "$OLD_REVIEWS" | grep -q 'Ahmed H.' || MIGRATION_OK=0
OLD_TRACK="$(curl -s 'http://127.0.0.1:8125/api/track.php?id=1&phone=01012345678')"
printf '%s' "$OLD_TRACK" | grep -q '"status":"new"' || MIGRATION_OK=0
OLD_PREVIEW="$(curl -s "http://127.0.0.1:8125/api/table-preview.php?chairs=2&date=$FUTURE_DATE&time=19:00")"
printf '%s' "$OLD_PREVIEW" | grep -q '"label":"T01"' || MIGRATION_OK=0
OLD_ORDER="$(curl -s -X POST -H 'Content-Type: application/json' -d '{"customer_name":"Mona Ali","phone":"01112345678","order_type":"delivery","address":{"label":"Home","area":"Borg El Arab","street":"University Road","building":"4"},"items":[{"menu_item_id":1,"quantity":1}]}' http://127.0.0.1:8125/api/orders.php)"
printf '%s' "$OLD_ORDER" | grep -q '"total":165' || MIGRATION_OK=0
kill $OLD_PID 2>/dev/null
rm -f "$OLD_DB"
[ "$MIGRATION_OK" -eq 1 ]; check "TC23  Old DB migrated in place: photo/story backfilled, Chicken->Fried Chicken, one special, reviews seeded, pending->New, preview + delivery work" $?

# --- TC24: guest reviews (0-5 stars, seeded average, validation) ----------------
request GET /api/reviews.php
REVIEWS_OK=1
[ "$STATUS" = "200" ] || REVIEWS_OK=0
contains 'Ahmed H.' || REVIEWS_OK=0
contains 'Salma M.' || REVIEWS_OK=0
contains '"average":4.5' || REVIEWS_OK=0
[ "$REVIEWS_OK" -eq 1 ]; check "TC24a Seeded reviews listed with average 4.5" $?
request POST /api/reviews.php '{"customer_name":"Zero Star","stars":0,"comment":""}'
ZERO_OK=1
[ "$STATUS" = "201" ] || ZERO_OK=0
contains '"stars":0' || ZERO_OK=0
REVIEW_ID="$(printf '%s' "$BODY" | grep -o '"id":[0-9]*' | head -1 | grep -o '[0-9]*')"
[ -n "$REVIEW_ID" ] || ZERO_OK=0
[ "$ZERO_OK" -eq 1 ]; check "TC24b Review with 0 stars accepted (201) - 0 is a valid rating" $?
request POST /api/reviews.php '{"customer_name":"Bad Star","stars":6,"comment":"Too many"}'
[ "$STATUS" = "422" ]; check "TC24c Review with 6 stars rejected (422)" $?
request POST /api/reviews.php '{"customer_name":"A1","stars":5,"comment":"Bad name"}'
[ "$STATUS" = "422" ]; check "TC24d Review with invalid name rejected (422)" $?

# --- TC25: dine-in auto table assignment (preview + final agree) ----------------
request GET "/api/table-preview.php?chairs=4&date=$FUTURE_DATE&time=19:00"
PREVIEW_OK=1
[ "$STATUS" = "200" ] || PREVIEW_OK=0
contains '"available":true' || PREVIEW_OK=0
contains '"label":"T03"' || PREVIEW_OK=0
contains '"combined":false' || PREVIEW_OK=0
[ "$PREVIEW_OK" -eq 1 ]; check "TC25a Table preview: best-fit smallest free table for 4 chairs is T03" $?
request GET "/api/table-preview.php?chairs=10&date=$FUTURE_DATE&time=19:00"
COMBINED_OK=1
contains '"available":true' || COMBINED_OK=0
contains '"combined":true' || COMBINED_OK=0
contains '"seats":10' || COMBINED_OK=0
[ "$COMBINED_OK" -eq 1 ]; check "TC25b Table preview: 10 chairs combines two tables (10 seats)" $?
request GET "/api/table-preview.php?chairs=16&date=$FUTURE_DATE&time=19:00"
WAITLIST_OK=1
contains '"available":false' || WAITLIST_OK=0
contains 'Waitlist' || WAITLIST_OK=0
[ "$WAITLIST_OK" -eq 1 ]; check "TC25c Table preview: 16 chairs gets a clear Host Waitlist answer" $?
request POST /api/orders.php "{\"customer_name\":\"Dine Guest\",\"phone\":\"01012345678\",\"order_type\":\"dine_in\",\"chairs\":4,\"date\":\"$FUTURE_DATE\",\"time\":\"19:00\",\"items\":[{\"menu_item_id\":1,\"quantity\":1}]}"
DINE_OK=1
[ "$STATUS" = "201" ] || DINE_OK=0
contains '"assigned_tables":"T03"' || DINE_OK=0
contains '"status":"new"' || DINE_OK=0
DINE_ID="$(printf '%s' "$BODY" | grep -o '"order_id":[0-9]*' | grep -o '[0-9]*')"
[ -n "$DINE_ID" ] || DINE_OK=0
[ "$DINE_OK" -eq 1 ]; check "TC25d Dine-in order auto-assigned T03, matching the preview (201)" $?
request POST /api/orders.php "{\"customer_name\":\"Second Guest\",\"phone\":\"01098765432\",\"order_type\":\"dine_in\",\"chairs\":4,\"date\":\"$FUTURE_DATE\",\"time\":\"19:00\",\"items\":[{\"menu_item_id\":2,\"quantity\":1}]}"
SECOND_OK=1
[ "$STATUS" = "201" ] || SECOND_OK=0
contains '"assigned_tables":"T04"' || SECOND_OK=0
[ "$SECOND_OK" -eq 1 ]; check "TC25e Overlapping dine-in order gets T04 - no silent double-booking" $?
request POST /api/orders.php "{\"customer_name\":\"Big Group\",\"phone\":\"01055555555\",\"order_type\":\"dine_in\",\"chairs\":16,\"date\":\"$FUTURE_DATE\",\"time\":\"19:00\",\"items\":[{\"menu_item_id\":1,\"quantity\":1}]}"
[ "$STATUS" = "409" ]; check "TC25f Dine-in order for 16 chairs rejected as waitlist (409)" $?
request GET "/api/table-preview.php?chairs=4&date=$FUTURE_DATE&time=19:30"
RES_BLOCK_OK=1
contains '"label":"T04"' || RES_BLOCK_OK=0
[ "$RES_BLOCK_OK" -eq 1 ]; check "TC25g Existing T03 reservation blocks assignment at 19:30 (preview gives T04)" $?

# --- TC26: live order tracker (order id + phone) ---------------------------------
request GET "/api/track.php?id=$DELIVERY_ID&phone=01112345678"
TRACK_OK=1
[ "$STATUS" = "200" ] || TRACK_OK=0
contains '"status_label":"Served"' || TRACK_OK=0
contains '"out_for_delivery"' || TRACK_OK=0
contains 'Out for Delivery' || TRACK_OK=0
[ "$TRACK_OK" -eq 1 ]; check "TC26a Tracker by id+phone shows delivery stages incl. Out for Delivery" $?
request GET "/api/track.php?id=$DELIVERY_ID&phone=01000000000"
[ "$STATUS" = "404" ]; check "TC26b Tracker with wrong phone rejected (404)" $?
request GET "/api/track.php?id=$DINE_ID&phone=01012345678"
DINE_TRACK_OK=1
[ "$STATUS" = "200" ] || DINE_TRACK_OK=0
contains '"assigned_tables":"T03"' || DINE_TRACK_OK=0
contains 'out_for_delivery' && DINE_TRACK_OK=0
[ "$DINE_TRACK_OK" -eq 1 ]; check "TC26c Tracker for dine-in shows assigned table, no delivery stage" $?

# --- TC27: staff-controlled Today's Special ---------------------------------------
request POST /api/staff/menu-special.php '{"id":2}'
[ "$STATUS" = "401" ]; check "TC27a Unauthenticated Make Special rejected (401)" $?
request POST /api/staff/menu-special.php '{"id":2}' "$COOKIES"
SPECIAL_OK=1
[ "$STATUS" = "200" ] || SPECIAL_OK=0
request GET /api/special.php
contains '<name>Spicy Volcano Burger</name>' || SPECIAL_OK=0
request GET /api/menu.php
[ "$(printf '%s' "$BODY" | grep -o '"is_special":true' | wc -l)" -eq 1 ] || SPECIAL_OK=0
request POST /api/staff/menu-special.php '{"id":6}' "$COOKIES"
[ "$SPECIAL_OK" -eq 1 ]; check "TC27b Staff Make Special changes the XML special; exactly one special remains" $?

# --- TC28: Menu Manager inline price + sold-out cannot be ordered ------------------
request POST /api/staff/menu-price.php '{"id":12,"price":60}' "$COOKIES"
PRICE_OK=1
[ "$STATUS" = "200" ] || PRICE_OK=0
contains '"price":60' || PRICE_OK=0
request POST /api/staff/menu-price.php '{"id":12,"price":55}' "$COOKIES"
[ "$PRICE_OK" -eq 1 ]; check "TC28a Inline price editing updates the dish price (200)" $?
request POST /api/staff/menu-toggle.php '{"id":13,"available":false}' "$COOKIES"
SOLD_OK=1
[ "$STATUS" = "200" ] || SOLD_OK=0
request GET "/api/menu.php?search=Cheesy"
contains '"available":false' || SOLD_OK=0
request POST /api/orders.php '{"customer_name":"Late Guest","phone":"01055555555","order_type":"pickup","items":[{"menu_item_id":13,"quantity":1}]}'
[ "$STATUS" = "422" ] || SOLD_OK=0
request POST /api/staff/menu-toggle.php '{"id":13,"available":true}' "$COOKIES"
[ "$SOLD_OK" -eq 1 ]; check "TC28b Sold-out dish shows SOLD OUT state and cannot be ordered (422)" $?

# --- TC29: staff review moderation --------------------------------------------------
request DELETE /api/staff/reviews.php "{\"id\":$REVIEW_ID}"
[ "$STATUS" = "401" ]; check "TC29a Unauthenticated review delete rejected (401)" $?
request DELETE /api/staff/reviews.php "{\"id\":$REVIEW_ID}" "$COOKIES"
MOD_OK=1
[ "$STATUS" = "200" ] || MOD_OK=0
request GET /api/reviews.php
contains 'Zero Star' && MOD_OK=0
[ "$MOD_OK" -eq 1 ]; check "TC29b Staff deletes a review; it leaves the public list" $?

# --- TC30: cancel guard + dashboard stage/review stats -------------------------------
request POST /api/orders.php '{"customer_name":"Cancel Guest","phone":"01077777777","order_type":"pickup","items":[{"menu_item_id":12,"quantity":1}]}'
CANCEL_ID="$(printf '%s' "$BODY" | grep -o '"order_id":[0-9]*' | grep -o '[0-9]*')"
request POST /api/staff/order-status.php "{\"order_id\":$CANCEL_ID,\"status\":\"cancelled\"}" "$COOKIES"
CANCEL2_OK=1
[ "$STATUS" = "200" ] || CANCEL2_OK=0
contains '"status_label":"Cancelled"' || CANCEL2_OK=0
[ "$CANCEL2_OK" -eq 1 ]; check "TC30a Staff can cancel a New order (200)" $?
request POST /api/staff/order-status.php "{\"order_id\":$CANCEL_ID,\"status\":\"frying\"}" "$COOKIES"
TERM_OK=1
[ "$STATUS" = "409" ] || TERM_OK=0
request GET /api/staff/dashboard.php "" "$COOKIES"
contains '"orders_active"' || TERM_OK=0
contains '"reviews_average"' || TERM_OK=0
[ "$TERM_OK" -eq 1 ]; check "TC30b Cancelled is terminal (409); dashboard reports active orders + review average" $?


# --- TC32: XHTML DTD cleanliness, PWA manifest, portable files, hidden dish ---
request GET /index.html
XHTML_OK=1
printf '%s' "$BODY" | grep -qE 'aria-[a-z]+=' && XHTML_OK=0
printf '%s' "$BODY" | grep -qE ' (autocomplete|inputmode|sizes)=' && XHTML_OK=0
printf '%s' "$BODY" | grep -qE 'type="(tel|date|time|number|search)"' && XHTML_OK=0
printf '%s' "$BODY" | grep -q 'rel="manifest"' || XHTML_OK=0
printf '%s' "$BODY" | grep -q 'name="theme-color"' || XHTML_OK=0
php -r '$h=file_get_contents("index.html");
        preg_match_all("/\\bid=\"([^\"]+)\"/", $h, $m);
        exit(count($m[1]) === count(array_unique($m[1])) ? 0 : 1);' || XHTML_OK=0
[ "$XHTML_OK" -eq 1 ]; check "TC32a XHTML Strict clean (no HTML5-only attrs/types, no duplicate ids, manifest linked)" $?

PORTABLE_OK=1
for f in manifest.webmanifest images/icon-192.png images/icon-512.png \
         START-7FC-WINDOWS.bat start-7fc.sh start-7fc.command START-HERE.txt \
         REQUIREMENTS-CHECKLIST.md .htaccess database/.htaccess includes/.htaccess; do
    [ -f "$f" ] || PORTABLE_OK=0
done
php -r '$m=json_decode(file_get_contents("manifest.webmanifest"), true);
        exit(($m && $m["short_name"] === "7FC" && count($m["icons"]) >= 2) ? 0 : 1);' || PORTABLE_OK=0
grep -q '?v=4' js/app.js || PORTABLE_OK=0
[ -s images/menu/7alteta-family-bucket.jpg ] || PORTABLE_OK=0
[ "$PORTABLE_OK" -eq 1 ]; check "TC32b PWA manifest + icons, portable launchers, START-HERE, checklist present" $?

# Seasoned Fries (id 12) was ordered in TC30, so deleting must hide it.
request DELETE /api/staff/menu.php '{"id":12}' "$COOKIES"
HIDDEN_OK=1
[ "$STATUS" = "200" ] || HIDDEN_OK=0
contains '"hidden":true' || HIDDEN_OK=0
request GET "/api/menu.php?search=Seasoned"
contains 'Seasoned Fries' && HIDDEN_OK=0
request GET /api/staff/menu.php "" "$COOKIES"
contains '"hidden":true' || HIDDEN_OK=0
[ "$HIDDEN_OK" -eq 1 ]; check "TC32c Deleted dish in past orders is hidden from public menu, kept for staff/history" $?

# --- TC31: logout ends the session ----------------------------------------------
request POST /api/logout.php '{}' "$COOKIES"
LOGOUT_OK=1
[ "$STATUS" = "200" ] || LOGOUT_OK=0
request GET /api/staff/dashboard.php "" "$COOKIES"
[ "$STATUS" = "401" ] || LOGOUT_OK=0
[ "$LOGOUT_OK" -eq 1 ]; check "TC31  Logout ends session; staff endpoints reject again (401)" $?

echo "-------------------------------------------------------------------"
echo "RESULT: $PASS passed, $FAIL failed"
[ "$FAIL" -eq 0 ]
