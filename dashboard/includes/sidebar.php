<?php
/**
 * CultureMarket LS — Dashboard Sidebar
 */

// Get current page for active state
$currentDashPage = basename($_SERVER['PHP_SELF'], '.php');
$isVendor = isVendor();
?>
<aside class="dash-sidebar" id="dashSidebar">
    <div class="dash-sidebar-header">
        <a href="<?= BASE_URL ?>/" class="navbar-brand">
            <span class="brand-icon"><?= getSvgIcon('mountain', 24) ?></span>
            <span class="brand-text">Culture<span class="brand-accent">Market</span> <sup>LS</sup></span>
        </a>
        <span class="dash-role-badge"><?= ucfirst(currentUserRole()) ?></span>
    </div>

    <nav class="dash-nav">
        <div class="dash-nav-section">
            <span class="dash-nav-label">Overview</span>
            <a href="<?= BASE_URL ?>/dashboard/<?= $isVendor ? 'vendor.php' : '' ?>" class="dash-nav-link <?= ($isVendor && $currentDashPage === 'vendor') || (!$isVendor && $currentDashPage === 'index') ? 'active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                Dashboard
            </a>
        </div>

        <div class="dash-nav-section">
            <span class="dash-nav-label">Management</span>
            <a href="<?= BASE_URL ?>/dashboard/products.php" class="dash-nav-link <?= $currentDashPage === 'products' || $currentDashPage === 'product_form' ? 'active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                Products
            </a>
            <a href="<?= BASE_URL ?>/dashboard/orders.php" class="dash-nav-link <?= $currentDashPage === 'orders' ? 'active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                Orders
            </a>
            <a href="<?= BASE_URL ?>/dashboard/promotions.php" class="dash-nav-link <?= $currentDashPage === 'promotions' ? 'active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><line x1="12" y1="22" x2="12" y2="7"/><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/></svg>
                Promotions
            </a>
        </div>

        <?php if (isAdmin()): ?>
        <div class="dash-nav-section">
            <span class="dash-nav-label">Admin Controls</span>
            <a href="<?= BASE_URL ?>/dashboard/vendors.php" class="dash-nav-link <?= $currentDashPage === 'vendors' || $currentDashPage === 'vendor_form' ? 'active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Vendor Management
            </a>
        </div>
        <?php endif; ?>

        <div class="dash-nav-section">
            <span class="dash-nav-label">Quick Links</span>
            <a href="<?= BASE_URL ?>/" class="dash-nav-link">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                View Store
            </a>
            <a href="<?= BASE_URL ?>/auth/logout.php" class="dash-nav-link dash-nav-link-danger">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Logout
            </a>
        </div>
    </nav>
</aside>
