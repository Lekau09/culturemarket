<?php
/**
 * CultureMarket LS — Checkout Page
 */
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$db = Database::getInstance()->getConnection();

// Get cart items
$stmt = $db->prepare("
    SELECT c.*, p.name, p.slug, p.price, p.image, p.stock
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->execute([currentUserId()]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    setFlash('warning', 'Your cart is empty.');
    redirect(BASE_URL . '/products/');
}

// Get user info
$userStmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->execute([currentUserId()]);
$user = $userStmt->fetch();

$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

// Applied promo
$discount = 0;
$promoCode = $_SESSION['promo_code'] ?? null;
$promoDiscount = $_SESSION['promo_discount'] ?? 0;
if ($promoCode) {
    $discount = $subtotal * ($promoDiscount / 100);
}

$pageTitle = 'Checkout — ' . SITE_NAME;
$extraCss = ['cart.css'];
$extraJs = ['checkout.js'];
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>/">Home</a>
            <span class="separator">/</span>
            <a href="<?= BASE_URL ?>/cart/">Cart</a>
            <span class="separator">/</span>
            <span>Checkout</span>
        </div>
        <h1>Checkout</h1>
    </div>
</div>

<section class="section" style="padding-top:var(--space-xl);">
    <div class="container">
        <form method="POST" action="<?= BASE_URL ?>/checkout/process.php" id="checkoutForm">
            <input type="hidden" id="subtotalValue" value="<?= $subtotal ?>">
            <input type="hidden" id="discountValue" value="<?= $discount ?>">

            <div class="checkout-layout">
                <!-- Checkout Form -->
                <div class="checkout-form">
                    <!-- Delivery Method -->
                    <div class="checkout-section">
                        <h3 class="checkout-section-title">
                            <span class="step-number">1</span>
                            Delivery Method
                        </h3>
                        <div class="option-grid">
                            <label class="option-card">
                                <input type="radio" name="delivery_method" value="pickup">
                                <div class="option-info">
                                    <div class="option-name">🏬 Pickup in Maseru</div>
                                    <div class="option-desc">Collect from our CultureMarket hub in Maseru</div>
                                </div>
                                <span class="option-price" style="color:var(--success);">Free</span>
                            </label>
                            <label class="option-card selected">
                                <input type="radio" name="delivery_method" value="local_delivery" checked>
                                <div class="option-info">
                                    <div class="option-name">🚗 Local Delivery</div>
                                    <div class="option-desc">Delivery within Lesotho and South Africa (3-5 days)</div>
                                </div>
                                <span class="option-price"><?= formatPrice(DELIVERY_FEE_LOCAL) ?></span>
                            </label>
                            <label class="option-card">
                                <input type="radio" name="delivery_method" value="courier">
                                <div class="option-info">
                                    <div class="option-name">✈️ International Courier</div>
                                    <div class="option-desc">International shipping to UK, USA, and more (7-14 days)</div>
                                </div>
                                <span class="option-price"><?= formatPrice(DELIVERY_FEE_COURIER) ?></span>
                            </label>
                        </div>
                    </div>

                    <!-- Shipping Address -->
                    <div class="checkout-section" id="addressFields">
                        <h3 class="checkout-section-title">
                            <span class="step-number">2</span>
                            Shipping Details
                        </h3>
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="shipping_name" class="form-input" value="<?= sanitize($user['name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="phone" class="form-input" placeholder="+266 5800 0000" value="<?= sanitize($user['phone'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Street Address</label>
                            <input type="text" name="shipping_address" class="form-input" placeholder="123 Kingsway Road" value="<?= sanitize($user['address'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">City</label>
                            <input type="text" name="shipping_city" class="form-input" placeholder="Maseru" value="<?= sanitize($user['city'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Order Notes (optional)</label>
                            <textarea name="notes" class="form-textarea" rows="3" placeholder="Any special instructions for delivery..."></textarea>
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div class="checkout-section">
                        <h3 class="checkout-section-title">
                            <span class="step-number">3</span>
                            Payment Method
                        </h3>
                        <div class="option-grid">
                            <label class="option-card">
                                <input type="radio" name="payment_method" value="mpesa" checked>
                                <div class="option-info">
                                    <div class="option-name">📱 M-Pesa</div>
                                    <div class="option-desc">Pay securely via Vodacom M-Pesa mobile money</div>
                                </div>
                            </label>
                            <label class="option-card">
                                <input type="radio" name="payment_method" value="ecocash">
                                <div class="option-info">
                                    <div class="option-name">💚 EcoCash</div>
                                    <div class="option-desc">Pay via Econet EcoCash</div>
                                </div>
                            </label>
                            <label class="option-card">
                                <input type="radio" name="payment_method" value="cod">
                                <div class="option-info">
                                    <div class="option-name">💵 Cash on Delivery</div>
                                    <div class="option-desc">Pay when you receive your order</div>
                                </div>
                            </label>
                        </div>

                        <div id="mpesaInfo" class="payment-info">
                            <strong>M-Pesa Payment Simulation</strong><br>
                            After placing your order, you'll receive a simulated M-Pesa confirmation with a reference number. No real payment will be processed.
                        </div>
                        <div id="ecocashInfo" class="payment-info" style="display:none;">
                            <strong>EcoCash Payment Simulation</strong><br>
                            A simulated EcoCash payment confirmation will be generated. No real payment will be processed.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-accent btn-block btn-lg">
                        Place Order — <?= formatPrice($subtotal - $discount + DELIVERY_FEE_LOCAL) ?>
                    </button>
                </div>

                <!-- Order Summary -->
                <div class="cart-summary">
                    <div class="cart-summary-card">
                        <h3 class="cart-summary-title">Order Summary</h3>

                        <?php foreach ($cartItems as $item): ?>
                            <div class="order-item-mini">
                                <div class="order-item-thumb">
                                    <img src="<?= getImageUrl($item['image']) ?>" alt="<?= sanitize($item['name']) ?>"
                                         onerror="this.style.display='none';">
                                    <span class="order-item-qty"><?= $item['quantity'] ?></span>
                                </div>
                                <div class="order-item-details">
                                    <h4><?= sanitize(truncateText($item['name'], 40)) ?></h4>
                                    <span><?= formatPrice($item['price']) ?> each</span>
                                </div>
                                <span style="font-weight:600; font-size:0.9rem;"><?= formatPrice($item['price'] * $item['quantity']) ?></span>
                            </div>
                        <?php endforeach; ?>

                        <div class="summary-divider" style="margin-top:var(--space-md);"></div>

                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span><?= formatPrice($subtotal) ?></span>
                        </div>
                        <?php if ($discount > 0): ?>
                            <div class="summary-row summary-discount">
                                <span>Discount (<?= $promoDiscount ?>%)</span>
                                <span>-<?= formatPrice($discount) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="summary-row">
                            <span>Delivery</span>
                            <span id="deliveryFeeDisplay"><?= formatPrice(DELIVERY_FEE_LOCAL) ?></span>
                        </div>
                        <div class="summary-divider"></div>
                        <div class="summary-row summary-total">
                            <span>Total</span>
                            <span id="totalDisplay"><?= formatPrice($subtotal - $discount + DELIVERY_FEE_LOCAL) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<script>
// Update option card styling on selection
document.querySelectorAll('.option-card input[type="radio"]').forEach(radio => {
    radio.addEventListener('change', () => {
        const group = radio.closest('.option-grid');
        group.querySelectorAll('.option-card').forEach(c => c.classList.remove('selected'));
        radio.closest('.option-card').classList.add('selected');
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
