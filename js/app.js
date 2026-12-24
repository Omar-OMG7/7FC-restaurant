/* ==========================================================================
   7FC Restaurant Web Application - js/app.js
   --------------------------------------------------------------------------
   Behaviour layer (CNC111: separate file for behaviour; functions with
   declaration, invocation, parameters and return values; modularity).

   SPA-style pages with hash routing (#welcome, #menu, #reviews,
   #checkout-type, #checkout-delivery, #checkout-dinein, #checkout-pickup,
   #confirmation, #track, #staff-login, #staff, #docs).

   AJAX data interchange:
     * JSON - menu, tables, orders, reviews, addresses, tracker and every
       staff action use fetch() with JSON.stringify() / response.json().
     * XML  - Today's Special is fetched from api/special.php as an XML
       document and parsed with DOMParser (see loadTodaysSpecial).

   Client-side validation lives in js/validation.js and runs before every
   submission; the PHP endpoints repeat the same checks server-side.
   All server data inserted into the page is escaped (escapeHtml) - the
   Gemini version's unescaped innerHTML / localStorage state is NOT kept:
   the database is the single source of truth.
   ========================================================================== */

"use strict";

/* ------------------------------ State ----------------------------------- */

var PAGES = ["welcome", "menu", "reviews", "checkout-type",
    "checkout-delivery", "checkout-dinein", "checkout-pickup",
    "confirmation", "track", "staff-login", "staff", "docs"];

var STAGE_LABELS = {
    "new": "New",
    "frying": "Frying",
    "packing": "Packing",
    "ready": "Ready",
    "out_for_delivery": "Out for Delivery",
    "served": "Served",
    "cancelled": "Cancelled"
};

var state = {
    cart: {},              /* menuItemId -> { item: {...}, quantity: n } */
    menuItems: [],         /* last menu response, for add-to-cart lookups */
    staffMenuItems: [],
    tables: [],            /* floor-plan tables T01-T08 */
    assignedTableNames: [],/* auto-assigned table names to highlight */
    category: "All",
    staffUsername: "",
    savedAddresses: [],    /* addresses loaded for the delivery phone */
    selectedAddressId: null,
    reviewRating: 5,
    lastOrder: null,       /* confirmation payload, for the tracker */
    trackTimer: null,      /* live tracker polling interval */
    activePage: "welcome"
};

/* --------------------------- Small helpers ------------------------------ */

/* Shortcut for document.getElementById. */
function el(id) {
    return document.getElementById(id);
}

/* Escape text before inserting it into HTML (prevents XSS). */
function escapeHtml(value) {
    return String(value === null || value === undefined ? "" : value)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

/* Format a number as an Egyptian-pound price string. */
function formatPrice(amount) {
    return "EGP " + Number(amount).toFixed(2);
}

/* Dish photo URL with a cache-busting version, so replaced photos are
   not hidden behind the browser cache of the old file. */
function dishImageUrl(image) {
    var path = image || "images/menu/classic-crunch-burger.jpg";
    return path + (path.indexOf("?") === -1 ? "?v=4" : "&v=4");
}

/* Category name -> CSS-safe slug, e.g. "Fried Chicken" -> "fried-chicken". */
function categorySlug(category) {
    return String(category).toLowerCase().replace(/[^a-z0-9]+/g, "-");
}

/* Show a temporary toast message ("success" green / "error" red). */
function showToast(message, kind) {
    var toast = el("toast");
    toast.textContent = message;
    toast.className = "toast " + (kind === "error" ? "toast-error" : "toast-success");
    window.setTimeout(function () {
        toast.className = "toast hidden";
    }, 3200);
}

/* Display (or clear) a friendly validation message under a field. */
function setFieldError(inputId, errorId, message) {
    var input = inputId ? el(inputId) : null;
    var error = el(errorId);
    if (error) {
        error.textContent = message || "";
    }
    if (input) {
        input.classList.toggle("input-invalid", Boolean(message));
    }
}

/* Show a result line inside a form, styled as success or error. */
function setFormResult(elementId, message, isSuccess) {
    var target = el(elementId);
    if (!target) {
        return;
    }
    target.textContent = message || "";
    target.className = "form-result " + (isSuccess ? "form-result-success" : "form-result-error");
}

/* Run [inputId, errorId, result] validation checks; true when all valid. */
function runChecks(checks) {
    var allValid = true;
    checks.forEach(function (check) {
        setFieldError(check[0], check[1], check[2].valid ? "" : check[2].message);
        if (!check[2].valid) {
            allValid = false;
        }
    });
    return allValid;
}

/* --------------------------- AJAX helpers ------------------------------- */

/*
 * Fetch JSON from a PHP endpoint. Returns a Promise for the parsed object.
 * On an HTTP error the promise rejects with an Error whose .data property
 * holds the server's JSON error payload ({error, errors}).
 */
function fetchJson(url, options) {
    return fetch(url, options || {}).then(function (response) {
        return response.json().catch(function () {
            return {};
        }).then(function (data) {
            if (!response.ok) {
                var error = new Error(data.error || "Something went wrong. Please try again.");
                error.status = response.status;
                error.data = data;
                throw error;
            }
            return data;
        });
    });
}

/* POST/PUT/DELETE a JavaScript object serialised as JSON. */
function sendJson(url, method, payload) {
    return fetchJson(url, {
        method: method,
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
    });
}

/*
 * Map server-side validation errors ({field: message}) onto form fields.
 * fieldMap translates API field names to [inputId, errorId] pairs.
 */
function showServerErrors(errors, fieldMap) {
    if (!errors) {
        return;
    }
    Object.keys(errors).forEach(function (field) {
        var target = fieldMap[field];
        if (target && errors[field]) {
            setFieldError(target[0], target[1], errors[field]);
        }
    });
}

/* ------------------------- Hash page router ----------------------------- */

/* Show one SPA page, update the hash, and load its data. */
function openPage(pageName) {
    if (PAGES.indexOf(pageName) === -1) {
        pageName = "welcome";
    }
    if (pageName === "staff" && !state.staffUsername) {
        pageName = "staff-login";
    }
    state.activePage = pageName;
    PAGES.forEach(function (name) {
        el("page-" + name).classList.toggle("hidden", name !== pageName);
    });
    if (window.location.hash !== "#" + pageName) {
        window.history.replaceState(null, "", "#" + pageName);
    }
    setCartOpen(false);
    window.scrollTo(0, 0);

    if (pageName !== "track") {
        stopTrackPolling();
    }
    if (pageName === "menu") {
        loadTodaysSpecial();
        loadMenu();
    }
    if (pageName === "reviews") {
        loadReviews();
    }
    if (pageName === "checkout-type") {
        renderCheckoutSummary();
    }
    if (pageName === "checkout-delivery") {
        renderDeliveryTotal();
        loadSavedAddresses();
    }
    if (pageName === "checkout-dinein") {
        initDineInDefaults();
        loadTables();
        renderDineInTotal();
    }
    if (pageName === "checkout-pickup") {
        renderPickupTotal();
    }
    if (pageName === "staff") {
        refreshStaffDashboard();
    }
}

/* ------------------------ Today's Special (XML) ------------------------- */

/*
 * Load Today's Special as XML and parse it with DOMParser. Staff choose
 * the special with the is_special flag (Menu Manager "Make Special").
 * This is the XML half of the CNC111 AJAX requirement; everything else
 * in this file uses JSON.
 */
function loadTodaysSpecial() {
    return fetch("api/special.php")
        .then(function (response) {
            if (!response.ok) {
                throw new Error("Special unavailable");
            }
            return response.text();
        })
        .then(function (xmlText) {
            var xml = new DOMParser().parseFromString(xmlText, "application/xml");
            if (xml.getElementsByTagName("parsererror").length > 0) {
                throw new Error("Could not parse the special.");
            }
            var read = function (tag) {
                var node = xml.getElementsByTagName(tag)[0];
                return node ? node.textContent : "";
            };
            var special = {
                id: parseInt(read("id"), 10),
                name: read("name"),
                category: read("category"),
                description: read("description"),
                story: read("story"),
                ingredients: read("ingredients"),
                price: parseFloat(read("price")),
                spicy: read("spicy") === "true",
                available: read("available") !== "false",
                image: read("image") || "images/menu/classic-crunch-burger.jpg"
            };
            renderTodaysSpecial(special);
            return special;
        })
        .catch(function () {
            el("special-card").innerHTML =
                '<p class="special-loading">Today&#8217;s special is unavailable right now.</p>';
        });
}

/* Render the parsed XML special into the banner, with an Add Special button. */
function renderTodaysSpecial(special) {
    var spicyTag = special.spicy ? ' <span class="tag tag-spicy">Spicy</span>' : "";
    var soldOut = special.available ? "" : ' <span class="tag tag-soldout">SOLD OUT</span>';
    el("special-card").innerHTML =
        '<img class="special-image" src="' + escapeHtml(dishImageUrl(special.image))
        + '" alt="' + escapeHtml(special.name) + '" />'
        + '<div class="special-body">'
        + '<p class="special-kicker">TODAY&#8217;S SPECIAL</p>'
        + '<p class="special-name">' + escapeHtml(special.name) + spicyTag + soldOut + '</p>'
        + '<p class="special-description">' + escapeHtml(special.story || special.description) + '</p>'
        + '<p class="special-ingredients"><strong>Made from:</strong> '
        + escapeHtml(special.ingredients) + '</p>'
        + '</div>'
        + '<div class="special-prices">'
        + '<span class="special-new-price">' + formatPrice(special.price) + '</span>'
        + '</div>'
        + '<button type="button" class="special-add-button" id="special-add"'
        + (special.available ? "" : ' disabled="disabled"') + '>'
        + (special.available ? "Add Special to Cart" : "Sold Out") + '</button>';

    el("special-add").addEventListener("click", function () {
        addToCart(special);
        showToast(special.name + " added to your cart.", "success");
    });
}

/* ------------------------------- Menu ----------------------------------- */

/* Build the menu API URL for a category + search combination. */
function menuUrl(category, search) {
    var params = [];
    if (category && category !== "All") {
        params.push("category=" + encodeURIComponent(category));
    }
    if (search) {
        params.push("search=" + encodeURIComponent(search));
    }
    return "api/menu.php" + (params.length ? "?" + params.join("&") : "");
}

/* Fetch the menu as JSON and render the cards. */
function loadMenu() {
    var search = el("menu-search").value.trim();
    return fetchJson(menuUrl(state.category, search))
        .then(function (data) {
            state.menuItems = data.items;
            renderMenu(data.items);
        })
        .catch(function (error) {
            el("menu-grid").innerHTML =
                '<p class="loading-text">' + escapeHtml(error.message) + '</p>';
        });
}

/*
 * Render menu cards with the directional white "flood panel": hovering
 * (or keyboard-focusing) a dish enlarges its photo and floods a white
 * panel out to the side - alternating flood-right / flood-left by
 * position, like the Gemini version - showing the dish's story, its
 * ingredients and "Click to add to cart". Clicking the card adds it;
 * an explicit Add button is kept for touch/accessibility. Sold-out
 * dishes show a SOLD OUT badge and cannot be added. On small screens
 * the panel becomes a static block under the card (see css/style.css).
 */
function renderMenu(items) {
    if (items.length === 0) {
        el("menu-grid").innerHTML =
            '<p class="loading-text">No dishes match your search yet - try another word.</p>';
        return;
    }
    el("menu-grid").innerHTML = items.map(function (item, index) {
        var floodClass = index % 2 === 0 ? "flood-right" : "flood-left";
        var tags = "";
        if (item.is_spicy) {
            tags += '<span class="tag tag-spicy">Spicy</span>';
        }
        if (item.is_popular) {
            tags += '<span class="tag tag-popular">Popular</span>';
        }
        if (item.is_special) {
            tags += '<span class="tag tag-special">&#9733; Special</span>';
        }
        return '<div class="menu-card ' + floodClass
            + (item.available ? "" : " sold-out") + '" tabindex="0" role="button"'
            + ' aria-label="' + escapeHtml(item.name) + ' - '
            + (item.available ? "click to add to cart" : "sold out") + '"'
            + ' data-card-id="' + item.id + '">'
            + '<div class="card-photo">'
            + '<img src="' + escapeHtml(dishImageUrl(item.image))
            + '" alt="' + escapeHtml(item.name) + '" loading="lazy" />'
            + (item.available ? "" : '<span class="sold-badge">SOLD OUT</span>')
            + '</div>'
            + '<div class="menu-card-meta">'
            + '<h3 class="item-name">' + escapeHtml(item.name) + '</h3>'
            + '<span class="item-price">' + formatPrice(item.price) + '</span>'
            + '<button type="button" class="add-button" data-add-id="' + item.id + '"'
            + (item.available ? "" : ' disabled="disabled"') + '>'
            + (item.available ? "Add" : "Sold Out") + '</button>'
            + '</div>'
            + '<div class="flood-panel">'
            + '<h4>' + escapeHtml(item.name) + '</h4>'
            + (tags ? '<p class="flood-tags">' + tags + '</p>' : '')
            + '<p>' + escapeHtml(item.story || item.description) + '</p>'
            + '<p><strong>Made from:</strong> ' + escapeHtml(item.ingredients) + '</p>'
            + '<p class="flood-cta">'
            + (item.available ? "Click to add to cart &#8594;" : "Currently unavailable")
            + '</p></div></div>';
    }).join("");
}

/* Find a menu item by id in the last menu response (or return null). */
function findMenuItem(id) {
    for (var i = 0; i < state.menuItems.length; i++) {
        if (state.menuItems[i].id === id) {
            return state.menuItems[i];
        }
    }
    return null;
}

/* ------------------------------- Cart ----------------------------------- */

/* Add one unit of an item to the cart and refresh the drawer. */
function addToCart(item) {
    if (item.available === false) {
        showToast(item.name + " is sold out right now.", "error");
        return;
    }
    var line = state.cart[item.id];
    if (line) {
        line.quantity = Math.min(line.quantity + 1, 20);
    } else {
        state.cart[item.id] = { item: item, quantity: 1 };
    }
    renderCart();
}

/* Change a cart line's quantity by delta; removes the line at zero. */
function changeCartQuantity(itemId, delta) {
    var line = state.cart[itemId];
    if (!line) {
        return;
    }
    line.quantity += delta;
    if (line.quantity <= 0) {
        delete state.cart[itemId];
        showToast(line.item.name + " removed from your cart.", "success");
    } else if (line.quantity > 20) {
        line.quantity = 20;
    }
    renderCart();
}

/* Remove a cart line completely (the trash button at quantity 1). */
function removeFromCart(itemId) {
    var line = state.cart[itemId];
    if (line) {
        delete state.cart[itemId];
        showToast(line.item.name + " removed from your cart.", "success");
        renderCart();
    }
}

/* Total number of units in the cart (for the header badge). */
function cartUnitCount() {
    return Object.keys(state.cart).reduce(function (sum, id) {
        return sum + state.cart[id].quantity;
    }, 0);
}

/* Cart subtotal in EGP from the shown menu prices. The server recomputes
   this from the database at checkout - this is display only. */
function cartTotal() {
    return Object.keys(state.cart).reduce(function (sum, id) {
        var line = state.cart[id];
        return sum + line.item.price * line.quantity;
    }, 0);
}

/* Cart lines as API items: [{menu_item_id, quantity}, ...]. */
function cartPayloadItems() {
    return Object.keys(state.cart).map(function (id) {
        return { menu_item_id: parseInt(id, 10), quantity: state.cart[id].quantity };
    });
}

/*
 * Render the Amazon-style cart drawer: each line has a stepper where the
 * minus button becomes a delete/trash button at quantity 1.
 */
function renderCart() {
    var count = String(cartUnitCount());
    el("cart-count").textContent = count;
    el("cart-count-inline").textContent = count;
    el("floating-cart-count").textContent = count;

    var ids = Object.keys(state.cart);
    if (ids.length === 0) {
        el("cart-items").innerHTML =
            '<p class="loading-text">Your cart is empty. Click any dish to add it.</p>';
    } else {
        el("cart-items").innerHTML = ids.map(function (id) {
            var line = state.cart[id];
            var minusControl = line.quantity === 1
                ? '<button type="button" class="qty-button delete-button" data-remove-id="'
                    + id + '" title="Delete item" aria-label="Delete '
                    + escapeHtml(line.item.name) + '">&#128465;</button>'
                : '<button type="button" class="qty-button" data-qty-id="' + id
                    + '" data-qty-delta="-1" title="Remove one">-</button>';
            return '<div class="cart-line">'
                + '<span class="line-name">' + escapeHtml(line.item.name) + '</span>'
                + '<span class="stepper">' + minusControl
                + '<span class="qty-value">' + line.quantity + '</span>'
                + '<button type="button" class="qty-button" data-qty-id="' + id
                + '" data-qty-delta="1" title="Add one">+</button></span>'
                + '<span class="line-price">'
                + formatPrice(line.item.price * line.quantity) + '</span>'
                + '</div>';
        }).join("");
    }
    el("cart-subtotal").textContent = formatPrice(cartTotal());
    el("cart-total").textContent = formatPrice(cartTotal());
}

/* Open or close the cart drawer. */
function setCartOpen(open) {
    el("cart-drawer").classList.toggle("hidden", !open);
    el("cart-overlay").classList.toggle("hidden", !open);
}

/* Proceed from the drawer to the Choose Order Type page. */
function proceedToCheckout() {
    if (cartUnitCount() === 0) {
        setFormResult("cart-result", "Add at least one item to checkout.", false);
        showToast("Add at least one item to checkout.", "error");
        return;
    }
    setFormResult("cart-result", "", true);
    openPage("checkout-type");
}

/* ------------------------- Checkout summaries --------------------------- */

/* Order summary lines shared by the checkout pages. */
function summaryHtml() {
    var ids = Object.keys(state.cart);
    if (ids.length === 0) {
        return '<p class="loading-text">Your cart is empty.</p>';
    }
    return ids.map(function (id) {
        var line = state.cart[id];
        return '<div class="cart-line"><span>' + line.quantity + ' x '
            + escapeHtml(line.item.name) + '</span><strong>'
            + formatPrice(line.item.price * line.quantity) + '</strong></div>';
    }).join("");
}

function renderCheckoutSummary() {
    el("checkout-summary").innerHTML = summaryHtml();
    el("checkout-total").textContent = formatPrice(cartTotal());
}

function currentDeliveryFee() {
    var area = el("address-area").value;
    return DELIVERY_ZONES[area] || 0;
}

function renderDeliveryTotal() {
    el("delivery-total").textContent =
        formatPrice(cartTotal() + currentDeliveryFee());
}

function renderDineInTotal() {
    el("dinein-total").textContent = formatPrice(cartTotal());
}

function renderPickupTotal() {
    el("pickup-total").textContent = formatPrice(cartTotal());
}

/* --------------------------- Saved addresses ---------------------------- */

/* Load saved addresses for the delivery phone and render the list. */
function loadSavedAddresses() {
    var phone = el("delivery-phone").value.trim();
    if (!validateEgyptianPhone(phone).valid) {
        return;
    }
    fetchJson("api/addresses.php?phone=" + encodeURIComponent(phone))
        .then(function (data) {
            state.savedAddresses = data.addresses;
            renderSavedAddresses();
            /* Pre-select the default address, if the customer has one. */
            data.addresses.forEach(function (address) {
                if (address.is_default && state.selectedAddressId === null) {
                    applySavedAddress(address);
                }
            });
        })
        .catch(function () {
            /* No saved addresses yet: the new-address form still works. */
        });
}

/* Saved-address cards; clicking one auto-fills the delivery form. */
function renderSavedAddresses() {
    if (state.savedAddresses.length === 0) {
        el("saved-addresses-list").innerHTML =
            '<p class="loading-text">No saved addresses for this phone yet. '
            + 'Enter one and tick "Save this address".</p>';
        return;
    }
    el("saved-addresses-list").innerHTML = state.savedAddresses.map(function (address) {
        var selected = state.selectedAddressId === address.id;
        return '<button type="button" class="saved-addr-btn'
            + (selected ? " saved-addr-selected" : "") + '" data-address-id="'
            + address.id + '"><strong>' + escapeHtml(address.label)
            + (address.is_default ? " (default)" : "") + '</strong>'
            + '<span class="saved-addr-line">' + escapeHtml(address.street)
            + ', Building ' + escapeHtml(address.building)
            + (address.floor ? ', Floor ' + escapeHtml(address.floor) : "")
            + (address.apartment ? ', Apartment ' + escapeHtml(address.apartment) : "")
            + ', ' + escapeHtml(address.area) + '</span>'
            + (address.landmark
                ? '<span class="saved-addr-line">Near ' + escapeHtml(address.landmark) + '</span>'
                : "")
            + '<span class="saved-addr-line">Delivery fee '
            + formatPrice(DELIVERY_ZONES[address.area] || 0) + '</span></button>';
    }).join("");
}

/* Fill the delivery form from a saved address the customer clicked. */
function applySavedAddress(address) {
    state.selectedAddressId = address.id;
    el("delivery-name").value = address.customer_name || el("delivery-name").value;
    el("address-label").value = address.label;
    el("address-area").value = address.area;
    el("address-street").value = address.street;
    el("address-building").value = address.building;
    el("address-floor").value = address.floor || "";
    el("address-apartment").value = address.apartment || "";
    el("address-landmark").value = address.landmark || "";
    if (address.notes) {
        el("delivery-notes").value = address.notes;
    }
    renderSavedAddresses();
    renderDeliveryTotal();
    showToast("Applied saved address: " + address.label, "success");
}

/* Read the delivery address currently typed into the form. */
function collectAddress() {
    return {
        label: el("address-label").value,
        area: el("address-area").value,
        street: el("address-street").value.trim(),
        building: el("address-building").value.trim(),
        floor: el("address-floor").value.trim(),
        apartment: el("address-apartment").value.trim(),
        landmark: el("address-landmark").value.trim()
    };
}

/* --------------------- Floor plan + auto assignment --------------------- */

/* Fetch tables as JSON and render the colour-coded floor plan. */
function loadTables() {
    return fetchJson("api/tables.php")
        .then(function (data) {
            state.tables = data.tables;
            renderFloorPlan();
        })
        .catch(function (error) {
            el("floor-plan").innerHTML =
                '<p class="loading-text">' + escapeHtml(error.message) + '</p>';
        });
}

/* Render T01-T08 as colour-coded table cards, highlighting the assignment. */
function renderFloorPlan() {
    el("floor-plan").innerHTML = state.tables.map(function (table) {
        var assigned = state.assignedTableNames.indexOf(table.name) !== -1;
        return '<div class="floor-table status-' + table.status
            + (assigned ? " table-selected" : "") + '">'
            + '<span class="table-name">' + escapeHtml(table.name) + '</span>'
            + '<span class="table-seats">' + table.seats + ' seats</span>'
            + '<span class="table-zone">' + escapeHtml(table.zone) + '</span>'
            + '<span class="table-zone">' + escapeHtml(table.status) + '</span>'
            + (assigned ? '<span class="table-zone">your table</span>' : "")
            + '</div>';
    }).join("");
}

/* Default dine-in date/time: today at 19:00, then preview the table. */
function initDineInDefaults() {
    if (!el("dinein-date").value) {
        el("dinein-date").value = todayString();
    }
    if (!el("dinein-time").value) {
        el("dinein-time").value = "19:00";
    }
    previewAssignedTable();
}

/*
 * Live preview of the auto-assigned table, from the server endpoint that
 * shares its logic with order creation - preview and confirmation agree.
 */
function previewAssignedTable() {
    var chairs = el("dinein-chairs").value.trim();
    var date = el("dinein-date").value.trim();
    var time = el("dinein-time").value.trim();
    var box = el("table-preview-box");

    if (!validateChairs(chairs).valid
        || !validateReservationDate(date).valid
        || !validateReservationTime(time).valid) {
        box.className = "table-preview table-preview-waiting";
        box.innerHTML = "Table Preview: <strong>enter chairs, date and time "
            + "to see your auto-assigned table.</strong>";
        state.assignedTableNames = [];
        renderFloorPlan();
        return;
    }

    fetchJson("api/table-preview.php?chairs=" + encodeURIComponent(chairs)
        + "&date=" + encodeURIComponent(date)
        + "&time=" + encodeURIComponent(time))
        .then(function (data) {
            if (data.available) {
                box.className = "table-preview";
                box.innerHTML = "Auto-Assigned Table: <strong>"
                    + escapeHtml(data.label) + " (" + data.seats + " seats"
                    + (data.combined ? ", combined tables" : "") + ")</strong>";
                state.assignedTableNames = data.tables.map(function (table) {
                    return table.name;
                });
            } else {
                box.className = "table-preview table-preview-full";
                box.innerHTML = "<strong>" + escapeHtml(data.message) + "</strong>";
                state.assignedTableNames = [];
            }
            renderFloorPlan();
        })
        .catch(function (error) {
            box.className = "table-preview table-preview-full";
            box.innerHTML = "<strong>" + escapeHtml(error.message) + "</strong>";
        });
}

/* --------------------------- Order submission --------------------------- */

/* Shared success path: confirmation page with the server's order details. */
function showConfirmation(data) {
    state.lastOrder = data;
    var typeLabel = { dine_in: "Dine-In", pickup: "Pickup", delivery: "Delivery" }[data.order_type];
    var html = '<p><strong>Order ID:</strong> #' + data.order_id + '</p>'
        + '<p><strong>Type:</strong> ' + escapeHtml(typeLabel) + '</p>'
        + '<p><strong>Customer:</strong> ' + escapeHtml(data.customer_name) + '</p>'
        + '<p><strong>Status:</strong> ' + escapeHtml(data.status_label || "New") + '</p>'
        + '<p><strong>Subtotal:</strong> ' + formatPrice(data.subtotal) + '</p>';
    if (data.order_type === "delivery") {
        html += '<p><strong>Delivery fee:</strong> ' + formatPrice(data.delivery_fee) + '</p>';
    }
    html += '<p><strong>Total:</strong> ' + formatPrice(data.total) + '</p>'
        + '<p><strong>Estimated time:</strong> ' + escapeHtml(data.estimated_time) + '</p>';
    if (data.order_type === "dine_in" && data.assigned_tables) {
        html += '<p><strong>Reservation:</strong> ' + data.chairs + ' chairs on '
            + escapeHtml(data.reservation_date) + ' at '
            + escapeHtml(data.reservation_time) + '</p>'
            + '<p><strong>Assigned Table:</strong> ' + escapeHtml(data.assigned_tables)
            + (data.combined_tables ? " (combined)" : "") + '</p>';
    }
    if (data.order_type === "delivery" && data.address) {
        html += '<p><strong>Deliver to:</strong> '
            + escapeHtml(data.address.formatted) + '</p>';
    }
    el("confirmation-details").innerHTML = html;
    state.cart = {};
    renderCart();
    showToast("Order #" + data.order_id + " placed successfully.", "success");
    openPage("confirmation");
}

/* Validate name/phone/cart shared by the three checkout forms. */
function checkoutBasics(nameId, phoneId, nameErrorId, phoneErrorId) {
    var name = el(nameId).value.trim();
    var phone = el(phoneId).value.trim();
    var valid = runChecks([
        [nameId, nameErrorId, validateName(name)],
        [phoneId, phoneErrorId, validateEgyptianPhone(phone)]
    ]);
    if (cartUnitCount() === 0) {
        showToast("Your cart is empty - add a dish from the menu first.", "error");
        valid = false;
    }
    return { name: name, phone: phone, valid: valid };
}

/* Optional notes length check shared by checkout forms. */
function notesCheck(notes) {
    return notes.length > 300
        ? validationResult(false, "Notes must be 300 characters or fewer.")
        : validationResult(true);
}

/* Delivery checkout: saved address id, or a new (optionally saved) address. */
function submitDeliveryOrder(event) {
    event.preventDefault();
    var basics = checkoutBasics("delivery-name", "delivery-phone",
        "error-delivery-name", "error-delivery-phone");
    var notes = el("delivery-notes").value.trim();
    var notesValid = runChecks([["delivery-notes", "error-delivery-notes", notesCheck(notes)]]);

    var payload = {
        customer_name: basics.name,
        phone: basics.phone,
        order_type: "delivery",
        notes: notes,
        items: cartPayloadItems()
    };

    var addressValid = true;
    if (state.selectedAddressId !== null) {
        payload.address_id = state.selectedAddressId;
    } else {
        var address = collectAddress();
        var addressErrors = validateDeliveryAddress(address);
        ["label", "area", "street", "building", "floor", "apartment", "landmark"]
            .forEach(function (field) {
                setFieldError("address-" + field, "error-address-" + field,
                    addressErrors[field] || "");
            });
        addressValid = Object.keys(addressErrors).length === 0;
        payload.address = address;
        payload.save_address = el("save-address").checked;
    }

    if (!basics.valid || !notesValid || !addressValid) {
        setFormResult("delivery-result", "Please fix the highlighted fields.", false);
        return;
    }

    sendJson("api/orders.php", "POST", payload)
        .then(function (data) {
            setFormResult("delivery-result", "", true);
            showConfirmation(data);
        })
        .catch(function (error) {
            setFormResult("delivery-result", error.message, false);
            showServerErrors(error.data && error.data.errors, {
                customer_name: ["delivery-name", "error-delivery-name"],
                phone: ["delivery-phone", "error-delivery-phone"],
                label: ["address-label", "error-address-label"],
                area: ["address-area", "error-address-area"],
                street: ["address-street", "error-address-street"],
                building: ["address-building", "error-address-building"],
                floor: ["address-floor", "error-address-floor"],
                apartment: ["address-apartment", "error-address-apartment"],
                landmark: ["address-landmark", "error-address-landmark"]
            });
        });
}

/* Dine-in checkout: server auto-assigns (and re-checks) the table(s). */
function submitDineInOrder(event) {
    event.preventDefault();
    var basics = checkoutBasics("dinein-name", "dinein-phone",
        "error-dinein-name", "error-dinein-phone");
    var chairs = el("dinein-chairs").value.trim();
    var date = el("dinein-date").value.trim();
    var time = el("dinein-time").value.trim();
    var notes = el("dinein-notes").value.trim();
    var valid = runChecks([
        ["dinein-chairs", "error-dinein-chairs", validateChairs(chairs)],
        ["dinein-date", "error-dinein-date", validateReservationDate(date)],
        ["dinein-time", "error-dinein-time", validateReservationTime(time)],
        ["dinein-notes", "error-dinein-notes", notesCheck(notes)]
    ]);
    if (!basics.valid || !valid) {
        setFormResult("dinein-result", "Please fix the highlighted fields.", false);
        return;
    }

    sendJson("api/orders.php", "POST", {
        customer_name: basics.name,
        phone: basics.phone,
        order_type: "dine_in",
        chairs: parseInt(chairs, 10),
        date: date,
        time: time,
        notes: notes,
        items: cartPayloadItems()
    }).then(function (data) {
        setFormResult("dinein-result", "", true);
        showConfirmation(data);
    }).catch(function (error) {
        setFormResult("dinein-result", error.message, false);
        showServerErrors(error.data && error.data.errors, {
            customer_name: ["dinein-name", "error-dinein-name"],
            phone: ["dinein-phone", "error-dinein-phone"],
            chairs: ["dinein-chairs", "error-dinein-chairs"],
            date: ["dinein-date", "error-dinein-date"],
            time: ["dinein-time", "error-dinein-time"]
        });
        previewAssignedTable();
    });
}

/* Pickup checkout: no table, no address, no fee. */
function submitPickupOrder(event) {
    event.preventDefault();
    var basics = checkoutBasics("pickup-name", "pickup-phone",
        "error-pickup-name", "error-pickup-phone");
    var notes = el("pickup-notes").value.trim();
    var notesValid = runChecks([["pickup-notes", "error-pickup-notes", notesCheck(notes)]]);
    if (!basics.valid || !notesValid) {
        setFormResult("pickup-result", "Please fix the highlighted fields.", false);
        return;
    }

    sendJson("api/orders.php", "POST", {
        customer_name: basics.name,
        phone: basics.phone,
        order_type: "pickup",
        notes: notes,
        items: cartPayloadItems()
    }).then(function (data) {
        setFormResult("pickup-result", "", true);
        showConfirmation(data);
    }).catch(function (error) {
        setFormResult("pickup-result", error.message, false);
        showServerErrors(error.data && error.data.errors, {
            customer_name: ["pickup-name", "error-pickup-name"],
            phone: ["pickup-phone", "error-pickup-phone"]
        });
    });
}

/* ------------------------------ Reviews --------------------------------- */

/* Star picker: 0-5, 0 allowed. */
function setRating(value) {
    state.reviewRating = value;
    var buttons = el("star-picker").getElementsByClassName("star-val");
    for (var i = 0; i < buttons.length; i++) {
        buttons[i].classList.toggle("star-selected",
            parseInt(buttons[i].value, 10) === value);
    }
    setFieldError(null, "error-review-stars", "");
}

/* Star characters for a 0-5 rating. */
function starString(stars) {
    var filled = "";
    var empty = "";
    for (var i = 0; i < stars; i++) {
        filled += "&#9733;";
    }
    for (var j = stars; j < 5; j++) {
        empty += "&#9734;";
    }
    return filled + empty;
}

/* Load and render guest reviews with the average rating. */
function loadReviews() {
    return fetchJson("api/reviews.php")
        .then(function (data) {
            el("reviews-avg").textContent = Number(data.average).toFixed(1);
            renderReviews(data.reviews, el("reviews-list"), false);
            if (state.staffUsername) {
                renderReviews(data.reviews, el("staff-reviews"), true);
            }
        })
        .catch(function (error) {
            el("reviews-list").innerHTML =
                '<p class="loading-text">' + escapeHtml(error.message) + '</p>';
        });
}

/* Render review cards; staff view adds a delete (moderation) button. */
function renderReviews(reviews, container, staffView) {
    if (!container) {
        return;
    }
    if (reviews.length === 0) {
        container.innerHTML = '<p class="loading-text">No reviews yet - be the first.</p>';
        return;
    }
    container.innerHTML = reviews.map(function (review) {
        return '<div class="review-card">'
            + '<p class="review-heading"><strong>' + escapeHtml(review.customer_name)
            + '</strong> <span class="review-stars">' + starString(review.stars)
            + ' (' + review.stars + '/5)</span></p>'
            + '<p class="review-comment">'
            + escapeHtml(review.comment || "No comment left.") + '</p>'
            + (staffView
                ? '<div class="record-actions"><button type="button" '
                    + 'class="action-button action-button-danger" data-review-delete="'
                    + review.id + '">Delete review</button></div>'
                : "")
            + '</div>';
    }).join("");
}

/* Validate then submit a guest review. */
function submitReview(event) {
    event.preventDefault();
    var name = el("review-name").value.trim();
    var comment = el("review-comment").value.trim();
    var valid = runChecks([
        ["review-name", "error-review-name", validateName(name)],
        [null, "error-review-stars", validateStars(state.reviewRating)],
        ["review-comment", "error-review-comment", validateReviewComment(comment)]
    ]);
    if (!valid) {
        setFormResult("review-result", "Please fix the highlighted fields.", false);
        return;
    }

    sendJson("api/reviews.php", "POST", {
        customer_name: name,
        stars: state.reviewRating,
        comment: comment
    }).then(function (data) {
        setFormResult("review-result", data.message, true);
        showToast(data.message, "success");
        el("review-form").reset();
        setRating(5);
        loadReviews();
    }).catch(function (error) {
        setFormResult("review-result", error.message, false);
        showServerErrors(error.data && error.data.errors, {
            customer_name: ["review-name", "error-review-name"],
            stars: [null, "error-review-stars"],
            comment: ["review-comment", "error-review-comment"]
        });
    });
}

/* --------------------------- Live tracker ------------------------------- */

/* Stop tracker polling (when leaving the tracker page). */
function stopTrackPolling() {
    if (state.trackTimer !== null) {
        window.clearInterval(state.trackTimer);
        state.trackTimer = null;
    }
}

/* Fetch one order's live status by id + phone and render the progress. */
function loadTrackedOrder(orderId, phone) {
    return fetchJson("api/track.php?id=" + encodeURIComponent(orderId)
        + "&phone=" + encodeURIComponent(phone))
        .then(function (data) {
            renderTrackedOrder(data);
            return data;
        });
}

/* Kitchen-stage progress: New -> Frying -> Packing -> Ready -> Served
   (delivery inserts Out for Delivery before Served). */
function renderTrackedOrder(order) {
    var currentIndex = order.stages.indexOf(order.status);
    var progress = order.stages.map(function (stage, index) {
        var cls = "track-stage";
        if (order.status === "cancelled") {
            cls += " track-stage-cancelled";
        } else if (index < currentIndex) {
            cls += " track-stage-done";
        } else if (index === currentIndex) {
            cls += " track-stage-current";
        }
        return '<span class="' + cls + '">' + escapeHtml(order.stage_labels[index]) + '</span>';
    }).join('<span class="track-arrow">&#8594;</span>');

    var typeLabel = { dine_in: "Dine-In", pickup: "Pickup", delivery: "Delivery" }[order.order_type];
    var where = "";
    if (order.order_type === "delivery") {
        where = "Deliver to: " + escapeHtml(order.delivery_address || "");
    } else if (order.order_type === "dine_in") {
        where = "Table " + escapeHtml(order.assigned_tables || "-")
            + (order.reservation_date
                ? " on " + escapeHtml(order.reservation_date)
                    + " at " + escapeHtml(order.reservation_time)
                : "");
    } else {
        where = "Pickup at counter";
    }
    var lines = order.items.map(function (line) {
        return escapeHtml(line.quantity) + " x " + escapeHtml(line.name);
    }).join("<br />");

    el("track-details").innerHTML =
        '<div class="record-card track-card">'
        + '<div class="record-heading"><span class="record-title">Order #'
        + order.order_id + ' - ' + escapeHtml(order.customer_name) + '</span>'
        + '<span class="status-badge badge-' + order.status + '">'
        + escapeHtml(order.status_label) + '</span></div>'
        + '<div class="track-progress">' + progress + '</div>'
        + '<p class="record-meta">' + escapeHtml(typeLabel) + ' - ' + where
        + ' - Estimated time: ' + escapeHtml(order.estimated_time) + '</p>'
        + '<p class="record-items">' + lines + '</p>'
        + '<p class="record-meta">Total: ' + formatPrice(order.total) + '</p>'
        + '<p class="field-hint">This page refreshes automatically every 5 seconds.</p>'
        + '</div>';
}

/* Tracker form: validate, load, then poll every 5 seconds. */
function submitTrack(event) {
    event.preventDefault();
    var orderId = el("track-order-id").value.trim();
    var phone = el("track-phone").value.trim();
    var valid = runChecks([
        ["track-order-id", "error-track-id",
            /^[0-9]+$/.test(orderId) && parseInt(orderId, 10) > 0
                ? validationResult(true)
                : validationResult(false, "Please enter your order number.")],
        ["track-phone", "error-track-phone", validateEgyptianPhone(phone)]
    ]);
    if (!valid) {
        setFormResult("track-result", "Please fix the highlighted fields.", false);
        return;
    }
    startTracking(orderId, phone);
}

/* Load a tracked order now and keep polling while on the tracker page. */
function startTracking(orderId, phone) {
    stopTrackPolling();
    loadTrackedOrder(orderId, phone)
        .then(function () {
            setFormResult("track-result", "", true);
            state.trackTimer = window.setInterval(function () {
                if (state.activePage === "track") {
                    loadTrackedOrder(orderId, phone).catch(function () {
                        /* Keep polling; a transient failure is not fatal. */
                    });
                }
            }, 5000);
        })
        .catch(function (error) {
            setFormResult("track-result", error.message, false);
            el("track-details").innerHTML = "";
        });
}

/* ------------------------------ Staff ----------------------------------- */

/* Validate then submit the staff login form (real server login, no PIN). */
function submitLogin(event) {
    event.preventDefault();
    var username = el("login-username").value.trim();
    var password = el("login-password").value;

    setFieldError("login-username", "error-login-username",
        username === "" ? "Username is required." : "");
    setFieldError("login-password", "error-login-password",
        password === "" ? "Password is required." : "");
    if (username === "" || password === "") {
        return;
    }

    sendJson("api/login.php", "POST", { username: username, password: password })
        .then(function (data) {
            state.staffUsername = data.username;
            setFormResult("login-result", "", true);
            el("login-form").reset();
            showToast(data.message, "success");
            openPage("staff");
        })
        .catch(function (error) {
            setFormResult("login-result", error.message, false);
        });
}

/* End the staff session and return to the welcome page. */
function staffLogout() {
    sendJson("api/logout.php", "POST", {})
        .then(function (data) {
            state.staffUsername = "";
            showToast(data.message, "success");
            openPage("welcome");
        })
        .catch(function (error) {
            showToast(error.message, "error");
        });
}

/* Reload every staff panel (stats, kitchen, menu, reservations, tables, reviews). */
function refreshStaffDashboard() {
    loadDashboardStats();
    loadStaffOrders();
    loadStaffReservations();
    loadStaffMenu();
    loadStaffTables();
    loadReviews();
}

/* Dashboard statistic cards. */
function loadDashboardStats() {
    return fetchJson("api/staff/dashboard.php")
        .then(function (stats) {
            var cards = [
                [formatPrice(stats.revenue), "Revenue (excl. cancelled)"],
                [stats.orders_total, "Total orders"],
                [stats.orders_pending, "New orders"],
                [stats.orders_active, "Active kitchen orders"],
                [stats.reservations_total, "Active reservations"],
                [stats.menu_items, "Menu items available"],
                [stats.tables_available + " / " + stats.tables_total, "Tables available"],
                [stats.delivery_orders || 0, "Active delivery orders"],
                [Number(stats.reviews_average || 0).toFixed(1) + " / 5",
                    "Average review (" + (stats.reviews_total || 0) + ")"]
            ];
            el("stat-cards").innerHTML = cards.map(function (card) {
                return '<div class="stat-card"><span class="stat-value">'
                    + escapeHtml(card[0]) + '</span><span class="stat-label">'
                    + escapeHtml(card[1]) + '</span></div>';
            }).join("");
        })
        .catch(handleStaffError);
}

/* Next kitchen stage for an order (null when finished/cancelled). */
function nextOrderStatus(status, orderType) {
    var flow = { "new": "frying", "frying": "packing", "packing": "ready" };
    if (status === "ready") {
        return orderType === "delivery" ? "out_for_delivery" : "served";
    }
    if (status === "out_for_delivery") {
        return "served";
    }
    return flow[status] || null;
}

/* Kitchen Display board: one ticket per order, one advance button each. */
function loadStaffOrders() {
    return fetchJson("api/orders.php")
        .then(function (data) {
            if (data.orders.length === 0) {
                el("staff-orders").innerHTML =
                    '<p class="loading-text">No active kitchen tickets. New customer orders will appear here.</p>';
                return;
            }
            el("staff-orders").innerHTML = data.orders.map(function (order) {
                var lines = order.items.map(function (line) {
                    return escapeHtml(line.quantity) + " x " + escapeHtml(line.name)
                        + " (" + formatPrice(line.unit_price) + ")";
                }).join("<br />");
                var next = nextOrderStatus(order.status, order.order_type);
                var actions = "";
                if (next) {
                    actions += '<button type="button" class="action-button" '
                        + 'data-order-id="' + order.id + '" data-order-status="' + next + '">'
                        + "Mark as " + STAGE_LABELS[next] + " &#8594;</button>";
                } else if (order.status === "served") {
                    actions += '<span class="record-meta">Completed</span>';
                }
                if (order.status === "new" || order.status === "frying"
                    || order.status === "packing") {
                    actions += '<button type="button" class="action-button action-button-danger" '
                        + 'data-order-id="' + order.id + '" data-order-status="cancelled">'
                        + "Cancel order</button>";
                }
                var typeLabel = { dine_in: "Dine-In", pickup: "Pickup", delivery: "Delivery" }[order.order_type];
                var where = order.order_type === "delivery"
                    ? "Delivery to: " + escapeHtml(order.delivery_address || "")
                        + " (fee " + formatPrice(order.delivery_fee) + ")"
                    : order.order_type === "pickup"
                        ? "Pickup at counter"
                        : (order.assigned_tables
                            ? "Table " + escapeHtml(order.assigned_tables)
                                + (order.reservation_date
                                    ? " on " + escapeHtml(order.reservation_date)
                                        + " at " + escapeHtml(order.reservation_time)
                                    : "")
                            : "Dine-in, no table yet");
                return '<div class="record-card order-card status-' + order.status + '">'
                    + '<div class="record-heading"><span class="record-title">Order #'
                    + order.id + ' - ' + escapeHtml(order.customer_name) + '</span>'
                    + '<span class="status-badge badge-type-' + order.order_type + '">'
                    + escapeHtml(typeLabel) + '</span>'
                    + '<span class="status-badge badge-' + order.status + '">'
                    + escapeHtml(order.status_label || STAGE_LABELS[order.status] || order.status)
                    + '</span>'
                    + '<span>' + formatPrice(order.total_price) + '</span></div>'
                    + '<p class="record-meta">' + escapeHtml(order.phone)
                    + ' - ' + where + ' - ' + escapeHtml(order.created_at) + '</p>'
                    + '<p class="record-items">' + lines + '</p>'
                    + (order.notes
                        ? '<p class="record-meta">Notes: ' + escapeHtml(order.notes) + '</p>' : "")
                    + '<div class="record-actions">' + actions + '</div></div>';
            }).join("");
        })
        .catch(handleStaffError);
}

/* Staff reservations list with confirm/cancel buttons. */
function loadStaffReservations() {
    return fetchJson("api/reservations.php")
        .then(function (data) {
            if (data.reservations.length === 0) {
                el("staff-reservations").innerHTML =
                    '<p class="loading-text">No reservations yet.</p>';
                return;
            }
            el("staff-reservations").innerHTML = data.reservations.map(function (res) {
                var actions = "";
                if (res.status === "pending") {
                    actions += '<button type="button" class="action-button" '
                        + 'data-reservation-id="' + res.id + '" data-reservation-status="confirmed">'
                        + "Confirm</button>";
                }
                if (res.status !== "cancelled") {
                    actions += '<button type="button" class="action-button action-button-danger" '
                        + 'data-reservation-id="' + res.id + '" data-reservation-status="cancelled">'
                        + "Cancel</button>";
                }
                return '<div class="record-card">'
                    + '<div class="record-heading"><span class="record-title">Reservation #'
                    + res.id + ' - Table ' + escapeHtml(res.table_name) + '</span>'
                    + '<span class="status-badge badge-' + res.status + '">'
                    + escapeHtml(res.status) + '</span></div>'
                    + '<p class="record-meta">' + escapeHtml(res.customer_name)
                    + ' - ' + escapeHtml(res.phone) + ' - '
                    + escapeHtml(res.reservation_date) + ' at '
                    + escapeHtml(res.reservation_time) + ' - '
                    + res.guests + ' guest(s)</p>'
                    + '<div class="record-actions">' + actions + '</div></div>';
            }).join("");
        })
        .catch(handleStaffError);
}

/*
 * Menu Manager rows: inline price editing, Available/Sold Out toggle,
 * Make Special toggle, plus Edit/Delete from the full form below.
 */
function loadStaffMenu() {
    return fetchJson("api/staff/menu.php")
        .then(function (data) {
            state.staffMenuItems = data.items;
            el("staff-menu").innerHTML = data.items.map(function (item) {
                var badges = '<span class="status-badge badge-available">'
                    + escapeHtml(item.category) + '</span>';
                if (item.is_special) {
                    badges += ' <span class="tag tag-special">&#9733; Special</span>';
                }
                if (item.is_spicy) {
                    badges += ' <span class="tag tag-spicy">Spicy</span>';
                }
                if (item.is_popular) {
                    badges += ' <span class="tag tag-popular">Popular</span>';
                }
                if (item.hidden) {
                    badges += ' <span class="status-badge badge-hidden">Hidden from menu</span>';
                }
                return '<div class="record-card staff-menu-row">'
                    + '<div class="record-heading">'
                    + '<img class="record-thumb" src="'
                    + escapeHtml(dishImageUrl(item.image))
                    + '" alt="' + escapeHtml(item.name) + '" />'
                    + '<span class="record-title">' + escapeHtml(item.name) + '</span>'
                    + badges + '</div>'
                    + '<p class="record-meta">' + escapeHtml(item.story || item.description) + '</p>'
                    + '<div class="staff-menu-controls">'
                    + '<label class="inline-price-label">EGP '
                    + '<input type="text" class="inline-price" value="'
                    + Number(item.price).toFixed(2) + '" data-price-id="' + item.id
                    + '" aria-label="Price for ' + escapeHtml(item.name) + '" /></label>'
                    + '<button type="button" class="action-button '
                    + (item.available ? "action-button-neutral" : "action-button-danger")
                    + '" data-menu-toggle="' + item.id + '" data-menu-available="'
                    + (item.available ? "0" : "1") + '">'
                    + (item.available ? "Available" : "Sold Out") + '</button>'
                    + '<button type="button" class="action-button '
                    + (item.is_special ? "" : "action-button-neutral")
                    + '" data-menu-special="' + item.id + '">'
                    + (item.is_special ? "&#9733; Special" : "Make Special") + '</button>'
                    + '<button type="button" class="action-button action-button-neutral" '
                    + 'data-menu-edit="' + item.id + '">Edit</button>'
                    + '<button type="button" class="action-button action-button-danger" '
                    + 'data-menu-delete="' + item.id + '">Delete</button>'
                    + '</div></div>';
            }).join("");
        })
        .catch(handleStaffError);
}

/* Staff tables list with status-change buttons. */
function loadStaffTables() {
    return fetchJson("api/tables.php")
        .then(function (data) {
            state.tables = data.tables;
            renderFloorPlan();
            el("staff-tables").innerHTML = data.tables.map(function (table) {
                var actions = ["available", "reserved", "occupied"].map(function (status) {
                    if (status === table.status) {
                        return "";
                    }
                    return '<button type="button" class="action-button action-button-neutral" '
                        + 'data-table-status-id="' + table.id + '" data-table-status="'
                        + status + '">Mark ' + status + '</button>';
                }).join("");
                return '<div class="record-card">'
                    + '<div class="record-heading"><span class="record-title">Table '
                    + escapeHtml(table.name) + '</span>'
                    + '<span class="status-badge badge-' + table.status + '">'
                    + escapeHtml(table.status) + '</span></div>'
                    + '<p class="record-meta">' + table.seats + ' seats - '
                    + escapeHtml(table.zone) + '</p>'
                    + '<div class="record-actions">' + actions + '</div></div>';
            }).join("");
        })
        .catch(handleStaffError);
}

/* Shared staff error handling: expired sessions return to the login page. */
function handleStaffError(error) {
    if (error.status === 401) {
        state.staffUsername = "";
        showToast("Your staff session has expired. Please log in again.", "error");
        openPage("staff-login");
        return;
    }
    showToast(error.message, "error");
}

/* Add or update a menu item from the staff form (client + server checks). */
function submitMenuItem(event) {
    event.preventDefault();
    var id = el("menu-item-id").value;
    var name = el("menu-item-name").value.trim();
    var category = el("menu-item-category").value;
    var price = el("menu-item-price").value.trim();
    var description = el("menu-item-description").value.trim();
    var story = el("menu-item-story").value.trim();
    var ingredients = el("menu-item-ingredients").value.trim();
    var image = el("menu-item-image").value.trim();

    var allValid = runChecks([
        ["menu-item-name", "error-menu-name", validateMenuItemName(name)],
        ["menu-item-category", "error-menu-category", validateCategory(category)],
        ["menu-item-price", "error-menu-price", validatePrice(price)],
        ["menu-item-description", "error-menu-description",
            description === "" || description.length > 300
                ? validationResult(false, "Please enter a description (up to 300 characters).")
                : validationResult(true)],
        ["menu-item-story", "error-menu-story", validateStory(story)],
        ["menu-item-ingredients", "error-menu-ingredients", validateIngredients(ingredients)],
        ["menu-item-image", "error-menu-image", validateImageFilename(image)]
    ]);
    if (!allValid) {
        setFormResult("menu-form-result", "Please fix the highlighted fields.", false);
        return;
    }

    var payload = {
        name: name,
        category: category,
        price: parseFloat(price),
        description: description,
        story: story,
        ingredients: ingredients,
        is_spicy: el("menu-item-spicy").checked,
        is_popular: el("menu-item-popular").checked,
        image: image
    };
    var request = id === ""
        ? sendJson("api/staff/menu.php", "POST", payload)
        : sendJson("api/staff/menu.php", "PUT",
            Object.assign({ id: parseInt(id, 10) }, payload));

    request.then(function (data) {
        showToast(data.message, "success");
        resetMenuForm();
        loadStaffMenu();
        loadDashboardStats();
        loadMenu();
        loadTodaysSpecial();
    }).catch(function (error) {
        setFormResult("menu-form-result", error.message, false);
        showServerErrors(error.data && error.data.errors, {
            name: ["menu-item-name", "error-menu-name"],
            category: ["menu-item-category", "error-menu-category"],
            price: ["menu-item-price", "error-menu-price"],
            description: ["menu-item-description", "error-menu-description"],
            story: ["menu-item-story", "error-menu-story"],
            ingredients: ["menu-item-ingredients", "error-menu-ingredients"],
            image: ["menu-item-image", "error-menu-image"]
        });
    });
}

/* Fill the staff menu form with an existing item for editing. */
function editMenuItem(id) {
    var item = null;
    (state.staffMenuItems || []).forEach(function (candidate) {
        if (candidate.id === id) {
            item = candidate;
        }
    });
    if (!item) {
        return;
    }
    el("menu-item-id").value = String(item.id);
    el("menu-item-name").value = item.name;
    el("menu-item-category").value = item.category;
    el("menu-item-price").value = String(item.price);
    el("menu-item-description").value = item.description;
    el("menu-item-story").value = item.story || "";
    el("menu-item-ingredients").value = item.ingredients || "";
    el("menu-item-image").value = item.image || "";
    el("menu-item-spicy").checked = item.is_spicy;
    el("menu-item-popular").checked = item.is_popular;
    el("menu-form-legend").textContent = "Edit menu item: " + item.name;
    el("menu-form-submit").textContent = "Save changes";
    el("menu-form-cancel").classList.remove("hidden");
    el("menu-item-name").focus();
}

/* Return the staff menu form to "add" mode. */
function resetMenuForm() {
    el("menu-item-form").reset();
    el("menu-item-id").value = "";
    el("menu-form-legend").textContent = "Add New Menu Item";
    el("menu-form-submit").textContent = "Add Dish";
    el("menu-form-cancel").classList.add("hidden");
    setFormResult("menu-form-result", "", true);
}


/* --------------------------- Dark / light mode -------------------------- */

/* Reflect the active theme on the header toggle (icon, label, aria). */
function syncThemeToggle() {
    var theme = window.SevenFCTheme ? window.SevenFCTheme.currentTheme() : "light";
    var isDark = theme === "dark";
    el("theme-toggle-icon").innerHTML = isDark ? "&#9728;" : "&#9790;";
    el("theme-toggle-label").textContent = isDark ? "Light" : "Dark";
    el("theme-toggle").setAttribute("aria-pressed", isDark ? "true" : "false");
    el("theme-toggle").setAttribute("aria-label",
        isDark ? "Switch to light mode" : "Switch to dark mode");
}

/* Flip dark/light, persist the choice, and update the toggle. */
function toggleTheme() {
    if (window.SevenFCTheme) {
        window.SevenFCTheme.toggleTheme();
    }
    syncThemeToggle();
}

/* --------------------------- Event wiring ------------------------------- */

/* Attach every event listener (no inline handlers in the XHTML). */
function bindEvents() {
    el("theme-toggle").addEventListener("click", toggleTheme);
    syncThemeToggle();
    el("nav-home").addEventListener("click", function () { openPage("welcome"); });
    el("nav-menu").addEventListener("click", function () { openPage("menu"); });
    el("nav-reviews").addEventListener("click", function () { openPage("reviews"); });
    el("nav-track").addEventListener("click", function () { openPage("track"); });
    el("nav-staff").addEventListener("click", function () {
        openPage(state.staffUsername ? "staff" : "staff-login");
    });
    el("nav-cart").addEventListener("click", function () { setCartOpen(true); });
    el("floating-cart").addEventListener("click", function () { setCartOpen(true); });
    el("cart-close").addEventListener("click", function () { setCartOpen(false); });
    el("cart-overlay").addEventListener("click", function () { setCartOpen(false); });
    el("cart-checkout").addEventListener("click", proceedToCheckout);

    el("hero-menu").addEventListener("click", function () { openPage("menu"); });
    el("hero-reviews").addEventListener("click", function () { openPage("reviews"); });
    el("hero-docs").addEventListener("click", function () { openPage("docs"); });
    el("enter-customer").addEventListener("click", function () { openPage("menu"); });
    el("enter-staff").addEventListener("click", function () {
        openPage(state.staffUsername ? "staff" : "staff-login");
    });
    el("menu-reviews-button").addEventListener("click", function () { openPage("reviews"); });
    el("menu-cart-button").addEventListener("click", function () { setCartOpen(true); });
    el("reviews-back-menu").addEventListener("click", function () { openPage("menu"); });
    el("track-back-menu").addEventListener("click", function () { openPage("menu"); });
    el("docs-back").addEventListener("click", function () { openPage("welcome"); });
    el("checkout-type-back").addEventListener("click", function () { openPage("menu"); });

    var backButtons = document.getElementsByClassName("back-to-checkout-type");
    for (var b = 0; b < backButtons.length; b++) {
        backButtons[b].addEventListener("click", function () {
            openPage("checkout-type");
        });
    }
    el("choose-delivery").addEventListener("click", function () {
        openPage("checkout-delivery");
    });
    el("choose-dinein").addEventListener("click", function () {
        openPage("checkout-dinein");
    });
    el("choose-pickup").addEventListener("click", function () {
        openPage("checkout-pickup");
    });

    el("confirmation-track").addEventListener("click", function () {
        openPage("track");
        if (state.lastOrder) {
            el("track-order-id").value = String(state.lastOrder.order_id);
            el("track-phone").value = state.lastOrder.phone || "";
            startTracking(state.lastOrder.order_id, state.lastOrder.phone);
        }
    });
    el("confirmation-reviews").addEventListener("click", function () { openPage("reviews"); });
    el("confirmation-menu").addEventListener("click", function () { openPage("menu"); });

    /* Category pills: value attribute carries the category name. */
    el("category-pills").addEventListener("click", function (event) {
        if (event.target.classList.contains("pill")) {
            state.category = event.target.value;
            var pills = el("category-pills").getElementsByClassName("pill");
            for (var i = 0; i < pills.length; i++) {
                pills[i].classList.toggle("pill-active", pills[i] === event.target);
            }
            loadMenu();
        }
    });

    /* Debounced menu search. */
    var searchTimer = null;
    el("menu-search").addEventListener("input", function () {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(loadMenu, 300);
    });

    /* Menu cards: clicking a card (or its Add button) adds to cart.
       Keyboard: Enter/Space on a focused card adds too. */
    el("menu-grid").addEventListener("click", function (event) {
        var addId = event.target.getAttribute("data-add-id");
        var card = event.target.closest("[data-card-id]");
        var id = addId || (card ? card.getAttribute("data-card-id") : null);
        if (id) {
            var item = findMenuItem(parseInt(id, 10));
            if (item && item.available) {
                addToCart(item);
                showToast(item.name + " added to your cart.", "success");
            } else if (item) {
                showToast(item.name + " is sold out right now.", "error");
            }
        }
    });
    el("menu-grid").addEventListener("keydown", function (event) {
        if (event.key !== "Enter" && event.key !== " ") {
            return;
        }
        var card = event.target.closest("[data-card-id]");
        if (card && event.target === card) {
            event.preventDefault();
            var item = findMenuItem(parseInt(card.getAttribute("data-card-id"), 10));
            if (item && item.available) {
                addToCart(item);
                showToast(item.name + " added to your cart.", "success");
            }
        }
    });

    /* Cart stepper: minus, plus, and trash-at-quantity-1. */
    el("cart-items").addEventListener("click", function (event) {
        var removeId = event.target.getAttribute("data-remove-id");
        var qtyId = event.target.getAttribute("data-qty-id");
        var delta = event.target.getAttribute("data-qty-delta");
        if (removeId) {
            removeFromCart(parseInt(removeId, 10));
        } else if (qtyId && delta) {
            changeCartQuantity(parseInt(qtyId, 10), parseInt(delta, 10));
            var line = state.cart[parseInt(qtyId, 10)];
            if (line) {
                showToast(line.item.name + " quantity updated to "
                    + line.quantity + ".", "success");
            }
        }
    });

    /* Delivery: saved addresses load by phone; clicking one auto-fills.
       Typing a different address by hand clears the saved selection. */
    el("delivery-phone").addEventListener("change", loadSavedAddresses);
    el("delivery-phone").addEventListener("blur", loadSavedAddresses);
    el("saved-addresses-list").addEventListener("click", function (event) {
        var button = event.target.closest("[data-address-id]");
        if (!button) {
            return;
        }
        state.savedAddresses.forEach(function (address) {
            if (String(address.id) === button.getAttribute("data-address-id")) {
                applySavedAddress(address);
            }
        });
    });
    ["address-label", "address-area", "address-street", "address-building",
        "address-floor", "address-apartment", "address-landmark"].forEach(function (id) {
        el(id).addEventListener("input", function () {
            if (state.selectedAddressId !== null) {
                state.selectedAddressId = null;
                renderSavedAddresses();
            }
            renderDeliveryTotal();
        });
        el(id).addEventListener("change", renderDeliveryTotal);
    });

    /* Dine-in live table preview as chairs/date/time change. */
    ["dinein-chairs", "dinein-date", "dinein-time"].forEach(function (id) {
        el(id).addEventListener("input", previewAssignedTable);
        el(id).addEventListener("change", previewAssignedTable);
    });

    /* Reviews star picker. */
    el("star-picker").addEventListener("click", function (event) {
        if (event.target.classList.contains("star-val")) {
            setRating(parseInt(event.target.value, 10));
        }
    });

    el("delivery-form").addEventListener("submit", submitDeliveryOrder);
    el("dinein-form").addEventListener("submit", submitDineInOrder);
    el("pickup-form").addEventListener("submit", submitPickupOrder);
    el("review-form").addEventListener("submit", submitReview);
    el("track-form").addEventListener("submit", submitTrack);
    el("login-form").addEventListener("submit", submitLogin);
    el("login-cancel").addEventListener("click", function () { openPage("welcome"); });
    el("staff-logout").addEventListener("click", staffLogout);
    el("menu-item-form").addEventListener("submit", submitMenuItem);
    el("menu-form-cancel").addEventListener("click", resetMenuForm);

    /* Staff tabs: Kitchen Board / Menu Manager / Reservations / Tables / Reviews. */
    el("staff-tabs").addEventListener("click", function (event) {
        if (!event.target.classList.contains("pill")) {
            return;
        }
        var panel = event.target.value;
        var pills = el("staff-tabs").getElementsByClassName("pill");
        for (var i = 0; i < pills.length; i++) {
            pills[i].classList.toggle("pill-active", pills[i] === event.target);
        }
        ["kitchen", "menu", "reservations", "tables", "reviews"].forEach(function (name) {
            el("staff-panel-" + name).classList.toggle("hidden", name !== panel);
        });
        if (panel === "reviews") {
            loadReviews();
        }
    });

    /* Kitchen Display advance / cancel buttons. */
    el("staff-orders").addEventListener("click", function (event) {
        var id = event.target.getAttribute("data-order-id");
        var status = event.target.getAttribute("data-order-status");
        if (id && status) {
            sendJson("api/staff/order-status.php", "POST", {
                order_id: parseInt(id, 10), status: status
            }).then(function (data) {
                showToast(data.message, "success");
                loadStaffOrders();
                loadDashboardStats();
            }).catch(handleStaffError);
        }
    });

    /* Staff reservation confirm/cancel buttons. */
    el("staff-reservations").addEventListener("click", function (event) {
        var id = event.target.getAttribute("data-reservation-id");
        var status = event.target.getAttribute("data-reservation-status");
        if (id && status) {
            sendJson("api/staff/reservation-status.php", "POST", {
                reservation_id: parseInt(id, 10), status: status
            }).then(function (data) {
                showToast(data.message, "success");
                loadStaffReservations();
                loadDashboardStats();
                loadTables();
            }).catch(handleStaffError);
        }
    });

    /* Menu Manager: edit / Available-Sold Out / Make Special / delete. */
    el("staff-menu").addEventListener("click", function (event) {
        var editId = event.target.getAttribute("data-menu-edit");
        var toggleId = event.target.getAttribute("data-menu-toggle");
        var specialId = event.target.getAttribute("data-menu-special");
        var deleteId = event.target.getAttribute("data-menu-delete");
        if (editId) {
            editMenuItem(parseInt(editId, 10));
        } else if (toggleId) {
            sendJson("api/staff/menu-toggle.php", "POST", {
                id: parseInt(toggleId, 10),
                available: event.target.getAttribute("data-menu-available") === "1"
            }).then(function (data) {
                showToast(data.message, "success");
                loadStaffMenu();
                loadMenu();
                loadTodaysSpecial();
            }).catch(handleStaffError);
        } else if (specialId) {
            sendJson("api/staff/menu-special.php", "POST", {
                id: parseInt(specialId, 10)
            }).then(function (data) {
                showToast(data.message, "success");
                loadStaffMenu();
                loadMenu();
                loadTodaysSpecial();
            }).catch(handleStaffError);
        } else if (deleteId) {
            if (!window.confirm("Delete this menu item?")) {
                return;
            }
            sendJson("api/staff/menu.php", "DELETE", { id: parseInt(deleteId, 10) })
                .then(function (data) {
                    showToast(data.message, "success");
                    loadStaffMenu();
                    loadMenu();
                    loadTodaysSpecial();
                }).catch(handleStaffError);
        }
    });

    /* Menu Manager inline price editing (saves on change). */
    el("staff-menu").addEventListener("change", function (event) {
        var priceId = event.target.getAttribute("data-price-id");
        if (!priceId) {
            return;
        }
        var check = validatePrice(event.target.value.trim());
        if (!check.valid) {
            showToast(check.message, "error");
            loadStaffMenu();
            return;
        }
        sendJson("api/staff/menu-price.php", "POST", {
            id: parseInt(priceId, 10),
            price: parseFloat(event.target.value)
        }).then(function (data) {
            showToast(data.message, "success");
            loadStaffMenu();
            loadMenu();
            loadTodaysSpecial();
        }).catch(handleStaffError);
    });

    /* Staff review moderation. */
    el("staff-reviews").addEventListener("click", function (event) {
        var deleteId = event.target.getAttribute("data-review-delete");
        if (deleteId) {
            if (!window.confirm("Delete this review?")) {
                return;
            }
            sendJson("api/staff/reviews.php", "DELETE", { id: parseInt(deleteId, 10) })
                .then(function (data) {
                    showToast(data.message, "success");
                    loadReviews();
                    loadDashboardStats();
                }).catch(handleStaffError);
        }
    });

    /* Staff table status buttons. */
    el("staff-tables").addEventListener("click", function (event) {
        var id = event.target.getAttribute("data-table-status-id");
        var status = event.target.getAttribute("data-table-status");
        if (id && status) {
            sendJson("api/staff/table-status.php", "POST", {
                table_id: parseInt(id, 10), status: status
            }).then(function (data) {
                showToast(data.message, "success");
                loadStaffTables();
                loadDashboardStats();
            }).catch(handleStaffError);
        }
    });

    /* Back/forward buttons and manual hash edits. */
    window.addEventListener("hashchange", function () {
        var page = window.location.hash.replace("#", "");
        if (page && page !== state.activePage) {
            openPage(page);
        }
    });
}

/* ------------------------------ Start-up -------------------------------- */

/*
 * Progressive enhancement for phones. The static markup is XHTML 1.0
 * Strict (which has no tel/date/time/number input types and no
 * autocomplete/inputmode attributes), so JavaScript upgrades the inputs
 * at runtime: phones then show the right keyboard and native date/time
 * pickers, while index.html still validates against the XHTML DTD.
 */
function enhancePhoneInputs() {
    var upgrades = {
        "menu-search": { type: "search" },
        "review-name": { autocomplete: "name" },
        "delivery-name": { autocomplete: "name" },
        "delivery-phone": { type: "tel", autocomplete: "tel", inputmode: "tel" },
        "address-street": { autocomplete: "street-address" },
        "address-floor": { inputmode: "numeric" },
        "address-apartment": { inputmode: "numeric" },
        "dinein-name": { autocomplete: "name" },
        "dinein-phone": { type: "tel", autocomplete: "tel", inputmode: "tel" },
        "dinein-chairs": { type: "number", min: "1", max: "16", inputmode: "numeric" },
        "dinein-date": { type: "date" },
        "dinein-time": { type: "time" },
        "pickup-name": { autocomplete: "name" },
        "pickup-phone": { type: "tel", autocomplete: "tel", inputmode: "tel" },
        "track-order-id": { inputmode: "numeric", autocomplete: "off" },
        "track-phone": { type: "tel", autocomplete: "tel", inputmode: "tel" },
        "login-username": { autocomplete: "username" },
        "login-password": { autocomplete: "current-password" },
        "menu-item-price": { type: "number", min: "0", step: "0.01", inputmode: "decimal" }
    };
    Object.keys(upgrades).forEach(function (id) {
        var input = el(id);
        if (!input) {
            return;
        }
        Object.keys(upgrades[id]).forEach(function (attribute) {
            input.setAttribute(attribute, upgrades[id][attribute]);
        });
    });
    /* Theme toggle state for assistive technology (set at runtime for
       the same XHTML 1.0 Strict reason). */
    var toggle = el("theme-toggle");
    if (toggle) {
        toggle.setAttribute("aria-label", "Switch colour theme");
    }
}

/* Initialise: bind events, restore staff session, open the hash page. */
function init() {
    enhancePhoneInputs();
    bindEvents();
    renderCart();
    setRating(5);
    fetchJson("api/me.php").then(function (data) {
        if (data.authenticated) {
            state.staffUsername = data.username;
        }
    }).catch(function () {
        /* Not logged in: customer pages work without a session. */
    }).then(function () {
        var initial = window.location.hash.replace("#", "");
        openPage(PAGES.indexOf(initial) !== -1 ? initial : "welcome");
        /* Preload menu/tables so the cart and floor plan are warm. */
        loadTodaysSpecial();
        loadMenu();
        loadTables();
    });
}

document.addEventListener("DOMContentLoaded", init);
