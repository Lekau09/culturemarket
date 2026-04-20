/**
 * CultureMarket LS — Checkout JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    initDeliveryOptions();
    initPaymentOptions();
    initCheckoutForm();
});

/* ── Delivery Options ─────────────────────────────────────── */
function initDeliveryOptions() {
    const options = document.querySelectorAll('input[name="delivery_method"]');
    const feeDisplay = document.getElementById('deliveryFeeDisplay');
    const totalDisplay = document.getElementById('totalDisplay');
    const subtotalVal = parseFloat(document.getElementById('subtotalValue')?.value || 0);
    const discountVal = parseFloat(document.getElementById('discountValue')?.value || 0);

    options.forEach(opt => {
        opt.addEventListener('change', () => {
            const fees = { pickup: 0, local_delivery: 50, courier: 350 };
            const fee = fees[opt.value] || 0;
            if (feeDisplay) feeDisplay.textContent = `M${fee.toFixed(2)}`;
            if (totalDisplay) {
                const total = subtotalVal - discountVal + fee;
                totalDisplay.textContent = `M${total.toFixed(2)}`;
            }

            // Show/hide address fields
            const addressFields = document.getElementById('addressFields');
            if (addressFields) {
                if (opt.value === 'pickup') {
                    addressFields.style.display = 'none';
                } else {
                    addressFields.style.display = 'block';
                }
            }
        });
    });
}

/* ── Payment Options ──────────────────────────────────────── */
function initPaymentOptions() {
    const options = document.querySelectorAll('input[name="payment_method"]');
    const mpesaInfo = document.getElementById('mpesaInfo');
    const ecocashInfo = document.getElementById('ecocashInfo');

    options.forEach(opt => {
        opt.addEventListener('change', () => {
            if (mpesaInfo) mpesaInfo.style.display = opt.value === 'mpesa' ? 'block' : 'none';
            if (ecocashInfo) ecocashInfo.style.display = opt.value === 'ecocash' ? 'block' : 'none';
        });
    });
}

/* ── Form Validation ──────────────────────────────────────── */
function initCheckoutForm() {
    const form = document.getElementById('checkoutForm');
    if (!form) return;

    form.addEventListener('submit', (e) => {
        const delivery = form.querySelector('input[name="delivery_method"]:checked');
        const payment = form.querySelector('input[name="payment_method"]:checked');

        if (!delivery) {
            e.preventDefault();
            showToast('Please select a delivery method', 'warning');
            return;
        }

        if (!payment) {
            e.preventDefault();
            showToast('Please select a payment method', 'warning');
            return;
        }

        if (delivery.value !== 'pickup') {
            const address = form.querySelector('input[name="shipping_address"]');
            const city = form.querySelector('input[name="shipping_city"]');
            const phone = form.querySelector('input[name="phone"]');

            if (!address.value.trim() || !city.value.trim() || !phone.value.trim()) {
                e.preventDefault();
                showToast('Please fill in your delivery details', 'warning');
                return;
            }
        }

        // Show loading state
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Processing...';
        }
    });
}
