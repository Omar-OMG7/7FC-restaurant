/* ==========================================================================
   7FC Restaurant Web Application - js/theme.js
   --------------------------------------------------------------------------
   Dark / light mode. This file is loaded in <head> WITHOUT defer, so it
   runs before the body is shown and sets data-theme on <html> first,
   so the page does not flash in the wrong theme.

   The saved choice (localStorage "7fc-theme") is used first. If there
   is no saved choice, the device setting (prefers-color-scheme) is used. The header toggle in js/app.js calls
   window.SevenFCTheme.toggleTheme(), which flips and saves the choice.
   ========================================================================== */

"use strict";

/* Decide the theme: saved choice first, otherwise the device setting. */
function resolveTheme(storedTheme, prefersDark) {
    if (storedTheme === "dark" || storedTheme === "light") {
        return storedTheme;
    }
    return prefersDark ? "dark" : "light";
}

/* The opposite theme, for the toggle button. */
function nextTheme(currentTheme) {
    return currentTheme === "dark" ? "light" : "dark";
}

/* Browser-only boot (skipped when the file is loaded under Node for
   unit tests of the pure functions above). */
if (typeof window !== "undefined" && typeof document !== "undefined") {
(function () {
    var stored = null;
    try {
        stored = window.localStorage.getItem("7fc-theme");
    } catch (error) {
        stored = null; /* private mode etc. - fall back to the OS choice */
    }
    var prefersDark = Boolean(window.matchMedia
        && window.matchMedia("(prefers-color-scheme: dark)").matches);
    var theme = resolveTheme(stored, prefersDark);
    document.documentElement.setAttribute("data-theme", theme);

    window.SevenFCTheme = {
        resolveTheme: resolveTheme,
        nextTheme: nextTheme,
        currentTheme: function () {
            return document.documentElement.getAttribute("data-theme") || "light";
        },
        /* Flip the theme, remember it, and return the new theme name. */
        toggleTheme: function () {
            var next = nextTheme(this.currentTheme());
            document.documentElement.setAttribute("data-theme", next);
            try {
                window.localStorage.setItem("7fc-theme", next);
            } catch (error) {
                /* Saving is best-effort; the toggle still applies now. */
            }
            return next;
        }
    };
}());
}

if (typeof module !== "undefined" && module.exports) {
    module.exports = { resolveTheme: resolveTheme, nextTheme: nextTheme };
}
