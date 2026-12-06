/*
 * assets/js/login.js
 * Login page: show/hide password, demo account buttons, form check.
 */

document.addEventListener("DOMContentLoaded", function () {

    var emailBox    = document.getElementById("email");
    var passwordBox = document.getElementById("password");
    var toggleBtn   = document.getElementById("togglePassword");
    var form        = document.getElementById("loginForm");

    // Show / hide the password
    toggleBtn.addEventListener("click", function () {
        if (passwordBox.type === "password") {
            passwordBox.type = "text";
            toggleBtn.textContent = "Hide";
        } else {
            passwordBox.type = "password";
            toggleBtn.textContent = "Show";
        }
    });

    // Demo buttons fill in the email (from data-email) and the demo password
    var demoButtons = document.querySelectorAll(".demo-btn");

    for (var i = 0; i < demoButtons.length; i++) {
        demoButtons[i].addEventListener("click", function () {
            emailBox.value = this.getAttribute("data-email");
            passwordBox.value = "123456";
            emailBox.classList.remove("is-invalid");
            passwordBox.classList.remove("is-invalid");
        });
    }

    // Quick check before sending (PHP checks again on the server)
    form.addEventListener("submit", function (event) {
        var ok = true;

        // Email must contain "@" and "."
        var email = emailBox.value.trim();
        if (email === "" || email.indexOf("@") === -1 || email.indexOf(".") === -1) {
            emailBox.classList.add("is-invalid");
            ok = false;
        } else {
            emailBox.classList.remove("is-invalid");
        }

        if (passwordBox.value === "") {
            passwordBox.classList.add("is-invalid");
            ok = false;
        } else {
            passwordBox.classList.remove("is-invalid");
        }

        // Stop the form if something is wrong
        if (!ok) {
            event.preventDefault();
        }
    });
});
