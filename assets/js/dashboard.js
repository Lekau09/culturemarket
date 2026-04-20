/**
 * CultureMarket LS — Dashboard JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    initSidebarToggle();
    initDeleteConfirm();
    initStatusUpdate();
    initImagePreview();
    initPromoForm();
});

/* ── Sidebar Toggle ──────────────────────────────────────── */
function initSidebarToggle() {
    const sidebar = document.querySelector('.dash-sidebar');
    const mainContent = document.querySelector('.dash-main');
    const toggleBtn = document.querySelector('.dash-sidebar-toggle');
    let overlay = document.querySelector('.dash-sidebar-overlay');
    
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.className = 'dash-sidebar-overlay';
        document.body.appendChild(overlay);
    }
    
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('collapsed');
            if (mainContent) mainContent.classList.toggle('sidebar-collapsed');
            overlay.classList.toggle('active');
            localStorage.setItem('sidebar-collapsed', sidebar.classList.contains('collapsed'));
        });
        
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('collapsed');
            if (mainContent) mainContent.classList.remove('sidebar-collapsed');
            overlay.classList.remove('active');
            localStorage.setItem('sidebar-collapsed', 'false');
        });
        
        // Close on nav link click (mobile)
        document.querySelectorAll('.dash-nav-link').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth < 768) {
                    sidebar.classList.add('collapsed');
                    if (mainContent) mainContent.classList.add('sidebar-collapsed');
                    overlay.classList.remove('active');
                }
            });
        });
        
        // Restore state
        if (localStorage.getItem('sidebar-collapsed') === 'true' && window.innerWidth >= 768) {
            sidebar.classList.add('collapsed');
            if (mainContent) mainContent.classList.add('sidebar-collapsed');
        }
        
        // Responsive
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                sidebar.classList.remove('collapsed');
                if (mainContent) mainContent.classList.remove('sidebar-collapsed');
                overlay.classList.remove('active');
            }
        });
    }
}

/* ── Delete Confirmation ──────────────────────────────────── */
function initDeleteConfirm() {
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });
}

/* ── Order Status Updates ─────────────────────────────────── */
function initStatusUpdate() {
    document.querySelectorAll('.status-select').forEach(select => {
        select.addEventListener('change', async () => {
            const orderId = select.dataset.orderId;
            const status = select.value;

            try {
                const baseUrl = getBaseUrl();
                const res = await fetch(`${baseUrl}/api/orders.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: orderId, status: status })
                });
                const data = await res.json();

                if (data.success) {
                    showToast(`Order #${orderId} updated to ${status}`, 'success');
                } else {
                    showToast(data.message || 'Error updating order', 'error');
                }
            } catch (err) {
                showToast('Network error', 'error');
            }
        });
    });
}

/* ── Image Preview ────────────────────────────────────────── */
function initImagePreview() {
    const input = document.getElementById('productImage');
    const preview = document.getElementById('imagePreview');
    if (!input || !preview) return;

    input.addEventListener('change', () => {
        const file = input.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = (e) => {
                preview.innerHTML = `<img src="${e.target.result}" style="max-width:200px; border-radius:8px;">`;
            };
            reader.readAsDataURL(file);
        }
    });
}

/* ── Promo Form ───────────────────────────────────────────── */
function initPromoForm() {
    const form = document.getElementById('promoForm');
    if (!form) return;

    form.addEventListener('submit', (e) => {
        const discount = parseInt(form.querySelector('[name="discount_percent"]').value);
        if (discount < 1 || discount > 99) {
            e.preventDefault();
            showToast('Discount must be between 1% and 99%', 'warning');
        }
    });
}

function getBaseUrl() {
    const brand = document.querySelector('.navbar-brand');
    return brand ? brand.getAttribute('href').replace(/\/$/, '') : '/culturemarket';
}
