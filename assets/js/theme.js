/*
 * assets/js/theme.js
 * Light / dark mode. The choice is saved in localStorage so every page remembers it.
 * Loaded in <head> so the saved mode is applied before the page shows.
 */

// Use the saved mode (light by default)
var savedTheme = localStorage.getItem("theme");

if (savedTheme !== "dark") {
    savedTheme = "light";
}

document.documentElement.setAttribute("data-bs-theme", savedTheme);

// Sun/moon button: switch the mode and save it
document.addEventListener("DOMContentLoaded", function () {

    var toggleButton = document.getElementById("themeToggle");

    if (toggleButton === null) {
        return;
    }

    toggleButton.addEventListener("click", function () {
        var currentTheme = document.documentElement.getAttribute("data-bs-theme");

        var newTheme;
        if (currentTheme === "dark") {
            newTheme = "light";
        } else {
            newTheme = "dark";
        }

        document.documentElement.setAttribute("data-bs-theme", newTheme);
        localStorage.setItem("theme", newTheme);
    });
});
