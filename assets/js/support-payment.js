(function () {
    var form = document.getElementById('support-form');
    var verifyForm = document.getElementById('verify-form');
    var submitButton = document.getElementById('support-submit');
    var errorBox = document.getElementById('payment-error');
    var amountInput = document.getElementById('amount');
    if (!form || !verifyForm) {
        return;
    }

    var amountButtons = form.querySelectorAll('[data-amount]');

    function submitLabel() {
        var rupees = Number(amountInput.value);
        return amountInput.value !== '' && amountInput.checkValidity()
            ? 'Pay ₹' + rupees.toLocaleString('en-IN') + ' Securely'
            : 'Continue to Secure Payment';
    }

    function markSelectedAmount() {
        amountButtons.forEach(function (button) {
            button.setAttribute('aria-pressed', button.dataset.amount === amountInput.value ? 'true' : 'false');
        });
        submitButton.textContent = submitLabel();
    }

    amountButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            amountInput.value = button.dataset.amount;
            markSelectedAmount();
        });
    });
    amountInput.addEventListener('input', markSelectedAmount);

    function setBusy(busy) {
        submitButton.disabled = busy;
        submitButton.setAttribute('aria-busy', busy ? 'true' : 'false');
        submitButton.textContent = busy ? 'Opening secure payment…' : submitLabel();
    }

    function showError(message) {
        errorBox.textContent = message;
        errorBox.hidden = false;
        setBusy(false);
        errorBox.scrollIntoView({ block: 'center' });
    }

    function openCheckout(order) {
        var options = order.checkout;
        options.name = 'BloodLine';
        options.description = 'Voluntary contribution';
        options.theme = { color: '#c8102e' };
        // Only a preference: Razorpay opens this method first and collects every payment detail itself.
        options.prefill.method = form.elements.method.value;
        options.handler = function (response) {
            // The server checks the signature; nothing is trusted here.
            verifyForm.elements.reference.value = order.reference;
            verifyForm.elements.razorpay_payment_id.value = response.razorpay_payment_id;
            verifyForm.elements.razorpay_signature.value = response.razorpay_signature;
            verifyForm.submit();
        };
        options.modal = {
            ondismiss: function () {
                window.location.href = 'index.php?page=payment-result&ref=' + encodeURIComponent(order.reference);
            }
        };
        new window.Razorpay(options).open();
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        errorBox.hidden = true;
        if (typeof window.Razorpay !== 'function') {
            showError('The Razorpay payment window could not load. Check your connection or ad blocker, then reload this page.');
            return;
        }
        setBusy(true);

        fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } })
            .then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok) {
                        throw new Error(data.message);
                    }
                    openCheckout(data);
                });
            })
            .catch(function (error) {
                var isServerMessage = error instanceof Error && error.name === 'Error' && error.message;
                showError(isServerMessage ? error.message : 'The payment could not be started. No money was taken. Please try again.');
            });
    });

    // Coming back with the browser's Back button must not leave the button disabled.
    window.addEventListener('pageshow', function () {
        setBusy(false);
        markSelectedAmount();
    });
}());
