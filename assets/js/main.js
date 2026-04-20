/**
 * CultureMarket LS — Main JavaScript
 * Navbar, dark mode, dropdowns, flash messages, search
 */

document.addEventListener('DOMContentLoaded', () => {
    initThemeToggle();
    initNavbar();
    initDropdowns();
    initMobileMenu();
    initLiveSearch();
    initFlashMessages();
    getUnreadNotificationCount();
    
    // Refresh notification count every 30 seconds
    setInterval(getUnreadNotificationCount, 30000);
});

/* ── Theme Toggle ─────────────────────────────────────────── */
function initThemeToggle() {
    const toggle = document.getElementById('themeToggle');
    if (!toggle) return;

    const saved = localStorage.getItem('cm-theme') || 'light';
    document.documentElement.setAttribute('data-theme', saved);

    toggle.addEventListener('click', () => {
        const current = document.documentElement.getAttribute('data-theme');
        const next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('cm-theme', next);
    });
}

/* ── Navbar Scroll Effect ─────────────────────────────────── */
function initNavbar() {
    const navbar = document.getElementById('mainNavbar');
    if (!navbar) return;

    let lastScroll = 0;
    window.addEventListener('scroll', () => {
        const current = window.scrollY;
        if (current > 20) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
        lastScroll = current;
    });
}

/* ── User Dropdown ────────────────────────────────────────── */
function initDropdowns() {
    const btn = document.getElementById('userDropdownBtn');
    const menu = document.getElementById('userDropdown');
    if (!btn || !menu) return;

    btn.addEventListener('click', (e) => {
        e.stopPropagation();
        menu.classList.toggle('active');
    });

    document.addEventListener('click', (e) => {
        if (!menu.contains(e.target)) {
            menu.classList.remove('active');
        }
    });
}

/* ── Mobile Menu ──────────────────────────────────────────── */
function initMobileMenu() {
    const toggle = document.getElementById('navbarToggle');
    const menu = document.getElementById('mobileMenu');
    if (!toggle || !menu) return;

    toggle.addEventListener('click', () => {
        toggle.classList.toggle('active');
        menu.classList.toggle('active');
    });
}

/* ── Live Search ──────────────────────────────────────────── */
function initLiveSearch() {
    const input = document.getElementById('searchInput');
    const results = document.getElementById('searchResults');
    if (!input || !results) return;

    let timeout;

    input.addEventListener('input', () => {
        const query = input.value.trim();
        clearTimeout(timeout);

        if (query.length < 2) {
            results.classList.remove('active');
            return;
        }

        timeout = setTimeout(async () => {
            try {
                const baseUrl = document.querySelector('.navbar-brand').getAttribute('href').replace(/\/$/, '');
                const res = await fetch(`${baseUrl}/api/search.php?q=${encodeURIComponent(query)}`);
                const data = await res.json();

                if (data.length === 0) {
                    results.innerHTML = '<div class="search-result-item"><div class="search-result-info"><h4>No results found</h4></div></div>';
                } else {
                    results.innerHTML = data.map(p => `
                        <a href="${baseUrl}/products/detail.php?slug=${p.slug}" class="search-result-item">
                            <img src="${baseUrl}/assets/images/${p.image}" alt="${p.name}" onerror="this.src='${baseUrl}/assets/images/placeholder.jpg'">
                            <div class="search-result-info">
                                <h4>${p.name}</h4>
                                <span class="price">M${parseFloat(p.price).toFixed(2)}</span>
                            </div>
                        </a>
                    `).join('');
                }
                results.classList.add('active');
            } catch (err) {
                console.error('Search error:', err);
            }
        }, 300);
    });

    // Close on click outside
    document.addEventListener('click', (e) => {
        if (!input.contains(e.target) && !results.contains(e.target)) {
            results.classList.remove('active');
        }
    });

    input.addEventListener('focus', () => {
        if (input.value.trim().length >= 2 && results.innerHTML) {
            results.classList.add('active');
        }
    });
}

/* ── Flash Messages ───────────────────────────────────────── */
function initFlashMessages() {
    const flash = document.getElementById('flashMessage');
    if (flash) {
        setTimeout(() => {
            flash.style.animation = 'fadeOut 0.4s ease forwards';
            setTimeout(() => flash.remove(), 400);
        }, 4500);
    }
}

/* ── Utility: Show Toast ──────────────────────────────────── */
function showToast(message, type = 'success') {
    const existing = document.querySelector('.flash-message');
    if (existing) existing.remove();

    const icons = { 
        success: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>', 
        error: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>', 
        warning: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3.05h16.94a2 2 0 0 0 1.71-3.05L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>', 
        info: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>' 
    };

    const toast = document.createElement('div');
    toast.className = `flash-message flash-${type}`;
    toast.id = 'flashMessage';
    toast.innerHTML = `
        <span class="flash-icon">${icons[type] || icons.info}</span>
        <span class="flash-text">${message}</span>
        <button class="flash-close" onclick="this.parentElement.remove()">×</button>
    `;

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = 'fadeOut 0.4s ease forwards';
        setTimeout(() => toast.remove(), 400);
    }, 4500);
}

/* ── Utility: Add to Cart (AJAX) ──────────────────────────── */
async function addToCart(productId, quantity = 1) {
    try {
        const baseUrl = document.querySelector('.navbar-brand')?.getAttribute('href')?.replace(/\/$/, '') || '/culturemarket';
        const res = await fetch(`${baseUrl}/api/cart.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'add', product_id: productId, quantity: quantity })
        });
        const data = await res.json();

        if (data.success) {
            showToast(data.message || 'Added to cart!', 'success');
            // Update cart badge
            const badge = document.getElementById('cartBadge');
            const cart = document.getElementById('navCart');
            if (badge) {
                badge.textContent = data.cart_count;
                badge.style.animation = 'none';
                badge.offsetHeight; // trigger reflow
                badge.style.animation = 'popIn 0.3s ease';
            } else if (cart && data.cart_count > 0) {
                const newBadge = document.createElement('span');
                newBadge.className = 'cart-badge';
                newBadge.id = 'cartBadge';
                newBadge.textContent = data.cart_count;
                cart.appendChild(newBadge);
            }
        } else {
            showToast(data.message || 'Failed to add to cart', 'error');
        }
    } catch (err) {
        showToast('Network error. Please try again.', 'error');
        console.error('Cart error:', err);
    }
}

/* ── Wishlist Functions ───────────────────────────────────── */
function toggleWishlist(productId, btn) {
    if (!btn) return;
    
    const formData = new FormData();
    formData.append('action', 'toggle');
    formData.append('product_id', productId);

    fetch('/culturemarket/api/wishlist.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            if (data.is_saved) {
                btn.classList.add('active');
                btn.setAttribute('aria-label', 'Remove from wishlist');
            } else {
                btn.classList.remove('active');
                btn.setAttribute('aria-label', 'Add to wishlist');
            }
            showToast(data.message, 'success');
        }
    })
    .catch(err => showToast('Error updating wishlist', 'error'));
}

/* ── Product Likes Functions ──────────────────────────────– */
function toggleLike(productId, btn) {
    if (!btn) return;
    
    const formData = new FormData();
    formData.append('action', 'toggle');
    formData.append('product_id', productId);

    fetch('/culturemarket/api/likes.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            if (data.is_liked) {
                btn.classList.add('active');
                btn.setAttribute('aria-label', 'Unlike product');
            } else {
                btn.classList.remove('active');
                btn.setAttribute('aria-label', 'Like product');
            }
            // Update like count if exists
            const countEl = btn.nextElementSibling;
            if (countEl && countEl.classList.contains('like-count')) {
                countEl.textContent = data.total_likes;
            }
        }
    })
    .catch(err => console.error('Like error:', err));
}

/* ── Notifications Functions ──────────────────────────────– */
function loadNotifications() {
    fetch('/culturemarket/api/notifications.php?action=list')
    .then(res => res.json())
    .then(data => {
        if (data.notifications) {
            displayNotifications(data.notifications);
        }
    })
    .catch(err => console.error('Notification error:', err));
}

function getUnreadNotificationCount() {
    fetch('/culturemarket/api/notifications.php?action=unread_count')
    .then(res => res.json())
    .then(data => {
        if (data.unread_count > 0) {
            const badge = document.querySelector('[data-notification-badge]');
            if (badge) {
                badge.textContent = data.unread_count;
                badge.style.display = 'flex';
            }
        }
    })
    .catch(err => console.error('Error getting notification count:', err));
}

function markNotificationRead(notificationId) {
    const formData = new FormData();
    formData.append('action', 'mark_read');
    formData.append('notification_id', notificationId);

    fetch('/culturemarket/api/notifications.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .catch(err => console.error('Error marking notification:', err));
}

function displayNotifications(notifications) {
    const container = document.querySelector('[data-notifications-container]');
    if (!container) return;

    if (notifications.length === 0) {
        container.innerHTML = '<div style="padding:20px; text-align:center; color:#999;">No notifications</div>';
        return;
    }

    container.innerHTML = notifications.map(notif => `
        <div class="notification-item ${notif.is_read ? '' : 'unread'}" data-notif-id="${notif.id}">
            <div class="notification-content">
                <h4 class="notification-title">${notif.title}</h4>
                <p class="notification-message">${notif.message}</p>
                <small class="notification-time">${new Date(notif.created_at).toLocaleString()}</small>
            </div>
            ${!notif.is_read ? '<button class="notification-mark-read" onclick="markNotificationRead(' + notif.id + ')">Mark as read</button>' : ''}
        </div>
    `).join('');
}

/* ── Newsletter Form ──────────────────────────────────────── */
function initNewsletterForm() {
    const form = document.getElementById('newsletterForm');
    if (!form) return;

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const button = form.querySelector('button');
        const checkIcon = form.querySelector('[data-check-icon]');
        const originalText = button.textContent;
        
        // Change button to show success state
        button.innerHTML = '<span style="display:inline-flex; align-items:center; gap:6px;">' + checkIcon.innerHTML + ' Subscribed</span>';
        button.disabled = true;
        form.querySelector('input').value = '';
        
        // Reset after 3 seconds
        setTimeout(() => {
            button.innerHTML = originalText;
            button.disabled = false;
        }, 3000);
    });
}

// Initialize newsletter form when DOM is ready
document.addEventListener('DOMContentLoaded', initNewsletterForm);
