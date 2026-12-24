/* ==========================================================================
   7FC Restaurant Web Application - js/validation.js
   --------------------------------------------------------------------------
   CLIENT-SIDE validation (CNC111: validate with JavaScript AND on the
   server; use regular expressions; give clear, friendly messages).

   Every validator is a reusable function that takes parameters and returns
   a result object: { valid: boolean, message: string }.
   The rules mirror includes/validation.php exactly, so both sides agree.
   This file has no DOM dependencies, which keeps it modular and testable.
   ========================================================================== */

"use strict";

/* Wrap a validation outcome in a consistent result object. */
function validationResult(valid, message) {
    return { valid: valid, message: message || "" };
}

/* Person name: letters, spaces, apostrophes, dots and hyphens, 2-60 chars. */
function validateName(name) {
    var pattern = /^[A-Za-z\u00C0-\u024F\u0600-\u06FF][A-Za-z\u00C0-\u024F\u0600-\u06FF .'-]{1,59}$/;
    if (!pattern.test(String(name).trim())) {
        return validationResult(false,
            "Please enter a valid name (letters only, 2-60 characters).");
    }
    return validationResult(true);
}

/*
 * Egyptian mobile number: 010 / 011 / 012 / 015 followed by 8 digits,
 * optionally prefixed with the +20 country code.
 */
function validateEgyptianPhone(phone) {
    var pattern = /^(?:\+20|0)?1[0125][0-9]{8}$/;
    if (!pattern.test(String(phone).trim())) {
        return validationResult(false,
            "Please enter a valid Egyptian mobile number, e.g. 01012345678.");
    }
    return validationResult(true);
}

/* E-mail address (regular expression, same rule as the server side). */
function validateEmail(email) {
    var pattern = /^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/;
    if (!pattern.test(String(email).trim())) {
        return validationResult(false,
            "Please enter a valid e-mail address, e.g. name@example.com.");
    }
    return validationResult(true);
}

/* Today's date as a YYYY-MM-DD string, for past-date comparisons. */
function todayString() {
    var now = new Date();
    var month = String(now.getMonth() + 1).padStart(2, "0");
    var day = String(now.getDate()).padStart(2, "0");
    return now.getFullYear() + "-" + month + "-" + day;
}

/* Reservation date in YYYY-MM-DD form, today or in the future. */
function validateReservationDate(date) {
    var value = String(date).trim();
    if (!/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/.test(value)) {
        return validationResult(false,
            "Please enter the date as YYYY-MM-DD, e.g. 2026-12-25.");
    }
    var parts = value.split("-");
    var parsed = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    var isRealDate = parsed.getFullYear() === Number(parts[0])
        && parsed.getMonth() === Number(parts[1]) - 1
        && parsed.getDate() === Number(parts[2]);
    if (!isRealDate) {
        return validationResult(false, "That is not a real calendar date.");
    }
    if (value < todayString()) {
        return validationResult(false, "The reservation date cannot be in the past.");
    }
    return validationResult(true);
}

/* Reservation time in 24-hour HH:MM form, within opening hours 10:00-23:30. */
function validateReservationTime(time) {
    var value = String(time).trim();
    if (!/^([01][0-9]|2[0-3]):[0-5][0-9]$/.test(value)) {
        return validationResult(false,
            "Please enter the time as HH:MM (24-hour), e.g. 19:30.");
    }
    if (value < "10:00" || value > "23:30") {
        return validationResult(false,
            "Reservations are taken between 10:00 and 23:30.");
    }
    return validationResult(true);
}

/* Guest count: a whole number between 1 and the seats at the chosen table. */
function validateGuests(guests, seats) {
    var value = String(guests).trim();
    if (!/^[0-9]+$/.test(value)) {
        return validationResult(false,
            "Please enter the number of guests as a whole number.");
    }
    var count = parseInt(value, 10);
    if (count < 1) {
        return validationResult(false, "At least one guest is required.");
    }
    if (seats && count > seats) {
        return validationResult(false,
            "This table seats " + seats + " guest(s); please choose a larger table.");
    }
    return validationResult(true);
}

/* Menu price: a positive amount with at most two decimal places. */
function validatePrice(price) {
    var value = String(price).trim();
    if (!/^[0-9]+(\.[0-9]{1,2})?$/.test(value) || parseFloat(value) <= 0) {
        return validationResult(false,
            "Please enter a price greater than zero, e.g. 145 or 145.50.");
    }
    return validationResult(true);
}

/* Item quantity in an order: a whole number from 1 to 20. */
function validateQuantity(quantity) {
    var value = String(quantity).trim();
    if (!/^[0-9]+$/.test(value)) {
        return validationResult(false, "Quantity must be a whole number.");
    }
    var count = parseInt(value, 10);
    if (count < 1 || count > 20) {
        return validationResult(false, "Quantity must be between 1 and 20 per item.");
    }
    return validationResult(true);
}

/* Menu item name for the staff form: 2-100 printable characters. */
function validateMenuItemName(name) {
    var pattern = /^[A-Za-z0-9\u00C0-\u024F\u0600-\u06FF][A-Za-z0-9\u00C0-\u024F\u0600-\u06FF .,'&()-]{1,99}$/;
    if (!pattern.test(String(name).trim())) {
        return validationResult(false,
            "Please enter an item name (2-100 characters).");
    }
    return validationResult(true);
}

/* Menu category must be one of the four fixed categories. */
function validateCategory(category) {
    var allowed = ["Fried Chicken", "Burgers", "Sides", "Drinks"];
    if (allowed.indexOf(category) === -1) {
        return validationResult(false,
            "Category must be one of: " + allowed.join(", ") + ".");
    }
    return validationResult(true);
}

/* Delivery zones and fees (EGP) - display copy only; the PHP server
   recomputes the fee from includes/delivery.php and never trusts this. */
var DELIVERY_ZONES = {
    "Borg El Arab": 20,
    "New Borg El Arab": 25,
    "King Mariout": 35,
    "Amreya": 40,
    "Agami": 50,
    "Alexandria (city)": 60
};

/* Order type must be dine-in, pickup or delivery. */
function validateOrderType(orderType) {
    var allowed = ["dine_in", "pickup", "delivery"];
    if (allowed.indexOf(orderType) === -1) {
        return validationResult(false, "Please choose dine-in, pickup or delivery.");
    }
    return validationResult(true);
}

/* Saved-address label: Home, Work or Other. */
function validateAddressLabel(label) {
    if (["Home", "Work", "Other"].indexOf(label) === -1) {
        return validationResult(false, "Address label must be Home, Work or Other.");
    }
    return validationResult(true);
}

/* Delivery area must be a zone we serve (fee shown from DELIVERY_ZONES). */
function validateDeliveryArea(area) {
    if (!Object.prototype.hasOwnProperty.call(DELIVERY_ZONES, area)) {
        return validationResult(false,
            "Please choose a delivery area we serve: "
            + Object.keys(DELIVERY_ZONES).join(", ") + ".");
    }
    return validationResult(true);
}

/* Street name: 3-100 letters/digits and common punctuation. */
function validateStreet(street) {
    var pattern = /^[A-Za-z0-9\u00C0-\u024F\u0600-\u06FF][A-Za-z0-9\u00C0-\u024F\u0600-\u06FF .,'\/-]{2,99}$/;
    if (!pattern.test(String(street).trim())) {
        return validationResult(false, "Please enter your street name (3-100 characters).");
    }
    return validationResult(true);
}

/* Building number/name: 1-20 letters, digits, hyphens or slashes. */
function validateBuilding(building) {
    if (!/^[A-Za-z0-9][A-Za-z0-9 \/-]{0,19}$/.test(String(building).trim())) {
        return validationResult(false, "Please enter your building number or name.");
    }
    return validationResult(true);
}

/* Floor/apartment: optional, but numeric (or like 3B) when given. */
function validateFloorOrApartment(value, field) {
    var text = String(value).trim();
    if (text === "") {
        return validationResult(true);
    }
    if (!/^[0-9]{1,3}[A-Za-z]?$/.test(text)) {
        return validationResult(false, "Please enter the " + field + " as a number, e.g. 3.");
    }
    return validationResult(true);
}

/* Optional landmark: up to 100 characters. */
function validateLandmark(landmark) {
    if (String(landmark).trim().length > 100) {
        return validationResult(false, "Landmark must be 100 characters or fewer.");
    }
    return validationResult(true);
}

/*
 * Validate a whole delivery address at once. Returns an object mapping
 * field name -> message (empty when all valid), mirroring the PHP rules.
 */
function validateDeliveryAddress(address) {
    var checks = {
        label: validateAddressLabel(address.label || "Home"),
        area: validateDeliveryArea(address.area || ""),
        street: validateStreet(address.street || ""),
        building: validateBuilding(address.building || ""),
        floor: validateFloorOrApartment(address.floor || "", "floor"),
        apartment: validateFloorOrApartment(address.apartment || "", "apartment"),
        landmark: validateLandmark(address.landmark || "")
    };
    var errors = {};
    Object.keys(checks).forEach(function (field) {
        if (!checks[field].valid) {
            errors[field] = checks[field].message;
        }
    });
    return errors;
}

/* Menu image: empty, or a local file under images/menu/ ending in .jpg. */
function validateImageFilename(image) {
    var value = String(image).trim();
    if (value === "") {
        return validationResult(true);
    }
    if (!/^images\/menu\/[a-z0-9][a-z0-9-]*\.jpg$/.test(value)) {
        return validationResult(false,
            "Image must be a file in images/menu/, e.g. images/menu/classic-crunch-burger.jpg.");
    }
    return validationResult(true);
}

/*
 * Validate the name + phone pair used by both checkout and reservations.
 * Returns an object mapping field name -> message (empty when all valid).
 */
function validateCustomerDetails(name, phone) {
    var errors = {};
    var nameCheck = validateName(name);
    if (!nameCheck.valid) {
        errors.customer_name = nameCheck.message;
    }
    var phoneCheck = validateEgyptianPhone(phone);
    if (!phoneCheck.valid) {
        errors.phone = phoneCheck.message;
    }
    return errors;
}

/* Review stars: a whole number from 0 to 5 (0 is a valid rating). */
function validateStars(stars) {
    if (!/^[0-5]$/.test(String(stars))) {
        return validationResult(false, "Please choose a rating from 0 to 5 stars.");
    }
    return validationResult(true);
}

/* Optional review comment: up to 500 characters. */
function validateReviewComment(comment) {
    if (String(comment).trim().length > 500) {
        return validationResult(false, "Your comment must be 500 characters or fewer.");
    }
    return validationResult(true);
}

/* Dine-in chairs (group size) for auto table assignment: 1 to 16. */
function validateChairs(chairs) {
    var value = String(chairs).trim();
    if (!/^[0-9]+$/.test(value)) {
        return validationResult(false,
            "Please enter the number of chairs as a whole number.");
    }
    var count = parseInt(value, 10);
    if (count < 1 || count > 16) {
        return validationResult(false, "Number of chairs must be between 1 and 16.");
    }
    return validationResult(true);
}

/* Dish story (hover panel): 10-400 characters. */
function validateStory(story) {
    var length = String(story).trim().length;
    if (length < 10 || length > 400) {
        return validationResult(false,
            "Please enter a brief story for the dish (10-400 characters).");
    }
    return validationResult(true);
}

/* Dish ingredients (hover panel): 3-300 characters. */
function validateIngredients(ingredients) {
    var length = String(ingredients).trim().length;
    if (length < 3 || length > 300) {
        return validationResult(false, "Please list the ingredients (3-300 characters).");
    }
    return validationResult(true);
}

/* Allow the same file to be unit-tested under Node.js, if available. */
if (typeof module !== "undefined" && module.exports) {
    module.exports = {
        validateName: validateName,
        validateEgyptianPhone: validateEgyptianPhone,
        validateEmail: validateEmail,
        validateReservationDate: validateReservationDate,
        validateReservationTime: validateReservationTime,
        validateGuests: validateGuests,
        validatePrice: validatePrice,
        validateQuantity: validateQuantity,
        validateMenuItemName: validateMenuItemName,
        validateCategory: validateCategory,
        validateOrderType: validateOrderType,
        validateAddressLabel: validateAddressLabel,
        validateDeliveryArea: validateDeliveryArea,
        validateStreet: validateStreet,
        validateBuilding: validateBuilding,
        validateFloorOrApartment: validateFloorOrApartment,
        validateLandmark: validateLandmark,
        validateDeliveryAddress: validateDeliveryAddress,
        validateImageFilename: validateImageFilename,
        validateCustomerDetails: validateCustomerDetails,
        validateStars: validateStars,
        validateReviewComment: validateReviewComment,
        validateChairs: validateChairs,
        validateStory: validateStory,
        validateIngredients: validateIngredients,
        DELIVERY_ZONES: DELIVERY_ZONES
    };
}
