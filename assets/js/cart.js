/**
 * CultureMarket LS — Cart Page JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    initCartActions();
    initPromoCode();
});

function getBaseUrl() {
    const brand = document.querySelector('.navbar-brand');
    return brand ? brand.getAttribute('href').replace(/\/$/, '') : '/culturemarket';
}

/* ── Cart Item Actions ────────────────────────────────────── */
function initCartActions() {
    document.querySelectorAll('.qty-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const cartId = btn.dataset.cartId;
            const action = btn.dataset.action;
            await updateCartItem(cartId, action);
        });
    });

    document.querySelectorAll('.cart-remove-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const cartId = btn.dataset.cartId;
            await removeCartItem(cartId);
        });
    });
}

async function updateCartItem(cartId, action) {
    try {
        const baseUrl = getBaseUrl();
        const res = await fetch(`${baseUrl}/api/cart.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: action, cart_id: cartId })
        });
        const data = await res.json();

        if (data.success) {
            location.reload();
        } else {
            showToast(data.message || 'Error updating cart', 'error');
        }
    } catch (err) {
        showToast('Network error', 'error');
    }
}

async function removeCartItem(cartId) {
    try {
        const baseUrl = getBaseUrl();
        const res = await fetch(`${baseUrl}/api/cart.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'remove', cart_id: cartId })
        });
        const data = await res.json();

        if (data.success) {
            location.reload();
        } else {
            showToast(data.message || 'Error removing item', 'error');
        }
    } catch (err) {
        showToast('Network error', 'error');
    }
}

/* ── Promo Code ───────────────────────────────────────────── */
function initPromoCode() {
    const promoBtn = document.getElementById('applyPromo');
    if (!promoBtn) return;

    promoBtn.addEventListener('click', async () => {
        const input = document.getElementById('promoInput');
        const code = input.value.trim();
        if (!code) return;

        try {
            const baseUrl = getBaseUrl();
            const res = await fetch(`${baseUrl}/api/promo.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ code: code })
            });
            const data = await res.json();

            if (data.valid) {
                showToast(`Promo "${code}" applied! ${data.discount}% off`, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(data.message || 'Invalid promo code', 'error');
            }
        } catch (err) {
            showToast('Network error', 'error');
        }
    });
}
