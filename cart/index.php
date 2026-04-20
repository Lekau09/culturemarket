<?php
/**
 * CultureMarket LS — Cart Page
 */
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();

// Get cart items
if (isLoggedIn()) {
    $stmt = $db->prepare("
        SELECT c.*, p.name, p.slug, p.price, p.image, p.stock, b.name as brand_name
        FROM cart c
        JOIN products p ON c.product_id = p.id
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE c.user_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([currentUserId()]);
} else {
    $stmt = $db->prepare("
        SELECT c.*, p.name, p.slug, p.price, p.image, p.stock, b.name as brand_name
        FROM cart c
        JOIN products p ON c.product_id = p.id
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE c.session_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([session_id()]);
}

$cartItems = $stmt->fetchAll();
$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

// Check for applied promo
$discount = 0;
$promoCode = $_SESSION['promo_code'] ?? null;
$promoDiscount = $_SESSION['promo_discount'] ?? 0;
if ($promoCode && $subtotal > 0) {
    $discount = $subtotal * ($promoDiscount / 100);
}

$pageTitle = 'Shopping Cart — ' . SITE_NAME;
$extraCss = ['cart.css'];
$extraJs = ['cart.js'];
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>/">Home</a>
            <span class="separator">/</span>
            <span>Shopping Cart</span>
        </div>
        <h1>Shopping Cart</h1>
    </div>
</div>

<section class="section" style="padding-top:var(--space-xl);">
    <div class="container">
        <?php if (empty($cartItems)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">🛒</div>
                <h3>Your cart is empty</h3>
                <p>Looks like you haven't added any products yet. Start exploring!</p>
                <a href="<?= BASE_URL ?>/products/" class="btn btn-primary btn-lg">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <!-- Cart Items -->
                <div class="cart-items">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="cart-item" id="cartItem-<?= $item['id'] ?>">
                            <a href="<?= BASE_URL ?>/products/detail.php?slug=<?= $item['slug'] ?>" class="cart-item-img">
                                <img src="<?= getImageUrl($item['image']) ?>" alt="<?= sanitize($item['name']) ?>"
                                     onerror="this.parentElement.style.background='linear-gradient(135deg, #2d2d7a, #1a1a5e)'; this.style.display='none';">
                            </a>
                            <div class="cart-item-info">
                                <div class="cart-item-top">
                                    <div>
                                        <p class="cart-item-brand"><?= sanitize($item['brand_name'] ?? '') ?></p>
                                        <h3 class="cart-item-name">
                                            <a href="<?= BASE_URL ?>/products/detail.php?slug=<?= $item['slug'] ?>"><?= sanitize($item['name']) ?></a>
                                        </h3>
                                    </div>
                                    <button class="cart-remove-btn" data-cart-id="<?= $item['id'] ?>" title="Remove">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </button>
                                </div>
                                <div class="cart-item-bottom">
                                    <div class="quantity-selector" style="transform:scale(0.9); transform-origin:left;">
                                        <button class="qty-btn qty-ctrl" data-cart-id="<?= $item['id'] ?>" data-action="decrease">−</button>
                                        <span class="qty-display"><?= $item['quantity'] ?></span>
                                        <button class="qty-btn qty-ctrl" data-cart-id="<?= $item['id'] ?>" data-action="increase">+</button>
                                    </div>
                                    <span class="cart-item-price"><?= formatPrice($item['price'] * $item['quantity']) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Cart Summary -->
                <div class="cart-summary">
                    <div class="cart-summary-card">
                        <h3 class="cart-summary-title">Order Summary</h3>

                        <div class="summary-row">
                            <span>Subtotal (<?= count($cartItems) ?> items)</span>
                            <span><?= formatPrice($subtotal) ?></span>
                        </div>

                        <?php if ($discount > 0): ?>
                            <div class="summary-row summary-discount">
                                <span>Discount (<?= $promoCode ?> · <?= $promoDiscount ?>%)</span>
                                <span>-<?= formatPrice($discount) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="summary-row">
                            <span>Delivery</span>
                            <span class="text-muted">Calculated at checkout</span>
                        </div>

                        <div class="summary-divider"></div>

                        <div class="summary-row summary-total">
                            <span>Estimated Total</span>
                            <span><?= formatPrice($subtotal - $discount) ?></span>
                        </div>

                        <!-- Promo Code -->
                        <div class="promo-section mt-lg">
                            <label class="form-label">Promo Code</label>
                            <div class="promo-input-wrap">
                                <input type="text" id="promoInput" class="form-input" placeholder="Enter code" 
                                       value="<?= sanitize($promoCode ?? '') ?>" style="padding:10px 14px;">
                                <button id="applyPromo" class="btn btn-outline btn-sm">Apply</button>
                            </div>
                        </div>

                        <a href="<?= BASE_URL ?>/checkout/" class="btn btn-accent btn-block btn-lg mt-lg">
                            Proceed to Checkout
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>
                        </a>

                        <a href="<?= BASE_URL ?>/products/" class="btn btn-ghost btn-block mt-sm" style="font-size:0.85rem;">
                            ← Continue Shopping
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
