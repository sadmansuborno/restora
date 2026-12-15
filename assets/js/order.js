/*
 * assets/js/order.js
 * Order page: adds up the total while the customer types quantities,
 * and shows the bKash boxes only when bKash is chosen.
 * The server works out the real total again, this is only for showing.
 */

document.addEventListener("DOMContentLoaded", function () {

    var form = document.getElementById("orderForm");

    // No menu on the page, nothing to do
    if (form === null) {
        return;
    }

    var qtyBoxes   = document.querySelectorAll(".qty-box");
    var totalText  = document.getElementById("orderTotal");
    var cashRadio  = document.getElementById("payCash");
    var bkashRadio = document.getElementById("payBkash");
    var bkashBox   = document.getElementById("bkashBox");

    // Price x quantity for every item, added together
    function updateTotal() {
        var total = 0;

        for (var i = 0; i < qtyBoxes.length; i++) {
            var quantity = parseInt(qtyBoxes[i].value, 10);
            var price    = parseFloat(qtyBoxes[i].getAttribute("data-price"));

            // Empty or wrong box counts as 0
            if (isNaN(quantity) || quantity < 0) {
                quantity = 0;
            }
            total = total + quantity * price;
        }

        // e.g. 1450 -> "৳1,450"
        totalText.textContent = "৳" + Math.round(total).toLocaleString("en-US");
    }

    // bKash boxes visible only for bKash
    function updatePaymentBoxes() {
        if (bkashRadio.checked) {
            bkashBox.style.display = "block";
        } else {
            bkashBox.style.display = "none";
        }
    }

    for (var i = 0; i < qtyBoxes.length; i++) {
        qtyBoxes[i].addEventListener("input", updateTotal);
    }
    cashRadio.addEventListener("change", updatePaymentBoxes);
    bkashRadio.addEventListener("change", updatePaymentBoxes);

    // Run once when the page opens (keeps the values after an error)
    updateTotal();
    updatePaymentBoxes();
});
