<?php
/**
 * CultureMarket LS — Header Include
 * Common HTML head, navbar
 */
if (!isset($pageTitle)) $pageTitle = SITE_NAME;
if (!isset($pageDescription)) $pageDescription = SITE_TAGLINE;
if (!isset($extraCss)) $extraCss = [];
$cartCount = getCartCount();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= sanitize($pageDescription) ?>">
    <title><?= sanitize($pageTitle) ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- Core CSS -->
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/globals.css">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/bootstrap-enhancements.css">
    <?php foreach ($extraCss as $css): ?>
        <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/<?= $css ?>">
    <?php endforeach; ?>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%235a7c7f'><path d='M8 3l4 8 5-8M3 21h18'/></svg>">
</head>
<body>
    <!-- Flash Messages -->
    <?= displayFlash() ?>

    <!-- Navigation -->
    <nav class="navbar" id="mainNavbar">
        <div class="container navbar-content">
            <a href="<?= BASE_URL ?>/" class="navbar-brand">
                <span class="brand-icon"><?= getSvgIcon('mountain', 24) ?></span>
                <span class="brand-text">Culture<span class="brand-accent">Market</span></span>
            </a>

            <!-- Main Menu -->
            <div class="navbar-menu">
                <a href="<?= BASE_URL ?>/products/" class="nav-menu-item">Shop All</a>
                <a href="<?= BASE_URL ?>/products/?category=streetwear" class="nav-menu-item">Streetwear</a>
                <a href="<?= BASE_URL ?>/products/?category=heritage-textiles" class="nav-menu-item">Heritage</a>
                <a href="<?= BASE_URL ?>/products/?category=accessories" class="nav-menu-item">Accessories</a>
                <a href="<?= BASE_URL ?>/products/?category=limited-editions" class="nav-menu-item">Limited <span class="hot-badge">NEW</span></a>
                <a href="#" class="nav-menu-item">About</a>
                <a href="#" class="nav-menu-item">Contact</a>
            </div>

            <!-- Right Side Actions -->
            <div class="navbar-actions">
                <div class="navbar-search" id="navSearch">
                    <form action="<?= BASE_URL ?>/products/" method="GET" class="search-form">
                        <input type="text" name="q" placeholder="Search..." class="search-input" id="searchInput" autocomplete="off">
                        <button type="submit" class="search-btn">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        </button>
                    </form>
                    <div class="search-results" id="searchResults"></div>
                </div>

                <?php if (isLoggedIn()): ?>
                    <!-- Notifications -->
                    <a href="<?= BASE_URL ?>/account/notifications.php" class="nav-icon-btn" title="Notifications">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <span class="notification-badge" data-notification-badge style="display:none;"></span>
                    </a>

                    <!-- Wishlist -->
                    <a href="<?= BASE_URL ?>/wishlist/" class="nav-icon-btn" title="Wishlist">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    </a>
                <?php endif; ?>

                <!-- Icons Section -->
                <div class="navbar-icons">
                    <a href="<?= BASE_URL ?>/cart/" class="nav-cart" id="navCart" title="Shopping Cart">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                        <?php if ($cartCount > 0): ?>
                            <span class="cart-badge" id="cartBadge"><?= $cartCount ?></span>
                        <?php endif; ?>
                    </a>

                    <?php if (isLoggedIn()): ?>
                        <div class="nav-user-dropdown">
                            <button class="nav-user-btn" id="userDropdownBtn">
                                <div class="user-avatar"><?= strtoupper(substr(currentUserName(), 0, 1)) ?></div>
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div class="dropdown-menu" id="userDropdown">
                                <a href="<?= BASE_URL ?>/account/" class="dropdown-item">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    My Account
                                </a>
                                <a href="<?= BASE_URL ?>/orders/" class="dropdown-item">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                    My Orders
                                </a>
                                <?php if (isAdmin()): ?>
                                    <div class="dropdown-divider"></div>
                                    <a href="<?= BASE_URL ?>/dashboard/" class="dropdown-item dropdown-item-accent">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                                        Admin Dashboard
                                    </a>
                                <?php endif; ?>
                                <div class="dropdown-divider"></div>
                                <a href="<?= BASE_URL ?>/auth/logout.php" class="dropdown-item dropdown-item-danger">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                    Logout
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Auth Section (for non-logged in users) -->
                <?php if (!isLoggedIn()): ?>
                    <div class="navbar-auth">
                        <a href="<?= BASE_URL ?>/auth/login.php" class="nav-auth-link">Log In</a>
                        <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm">Sign Up</a>
                    </div>
                <?php endif; ?>

                <button class="navbar-toggle" id="navbarToggle" aria-label="Toggle menu">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div class="mobile-menu" id="mobileMenu">
            <div class="mobile-menu-content">
                <a href="<?= BASE_URL ?>/products/" class="mobile-link">Shop All</a>
                <a href="<?= BASE_URL ?>/products/?category=streetwear" class="mobile-link">Streetwear</a>
                <a href="<?= BASE_URL ?>/products/?category=heritage-textiles" class="mobile-link">Heritage Textiles</a>
                <a href="<?= BASE_URL ?>/products/?category=accessories" class="mobile-link">Accessories</a>
                <a href="<?= BASE_URL ?>/products/?category=limited-editions" class="mobile-link">Limited Editions</a>
                <a href="#" class="mobile-link">About</a>
                <a href="#" class="mobile-link">Contact</a>
                <?php if (isLoggedIn()): ?>
                    <div class="mobile-divider"></div>
                    <a href="<?= BASE_URL ?>/account/" class="mobile-link">My Account</a>
                    <a href="<?= BASE_URL ?>/orders/" class="mobile-link">My Orders</a>
                    <?php if (isAdmin()): ?>
                        <a href="<?= BASE_URL ?>/dashboard/" class="mobile-link mobile-link-accent">Admin Dashboard</a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/auth/logout.php" class="mobile-link mobile-link-danger">Logout</a>
                <?php else: ?>
                    <div class="mobile-divider"></div>
                    <a href="<?= BASE_URL ?>/auth/login.php" class="mobile-link">Log In</a>
                    <a href="<?= BASE_URL ?>/auth/register.php" class="mobile-link">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
