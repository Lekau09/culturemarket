<?php
/**
 * CultureMarket LS — Order Detail
 */
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$db = Database::getInstance()->getConnection();

$orderId = intval($_GET['id'] ?? 0);
if (!$orderId) redirect(BASE_URL . '/orders/');

// Get order (admin can see any, customer only their own)
if (isAdmin()) {
    $stmt = $db->prepare("SELECT o.*, u.name as customer_name, u.email as customer_email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
    $stmt->execute([$orderId]);
} else {
    $stmt = $db->prepare("SELECT o.*, u.name as customer_name, u.email as customer_email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ? AND o.user_id = ?");
    $stmt->execute([$orderId, currentUserId()]);
}
$order = $stmt->fetch();

if (!$order) {
    setFlash('error', 'Order not found.');
    redirect(BASE_URL . '/orders/');
}

// Get items
$itemStmt = $db->prepare("
    SELECT oi.*, p.name, p.image, p.slug, b.name as brand_name
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE oi.order_id = ?
");
$itemStmt->execute([$orderId]);
$items = $itemStmt->fetchAll();

$paymentLabels = ['mpesa' => 'M-Pesa', 'ecocash' => 'EcoCash', 'cod' => 'Cash on Delivery'];
$deliveryLabels = ['pickup' => 'Pickup in Maseru', 'local_delivery' => 'Local Delivery', 'courier' => 'International Courier'];

// Status timeline
$statusSteps = ['pending', 'confirmed', 'shipped', 'delivered'];
$currentStepIndex = array_search($order['status'], $statusSteps);
if ($order['status'] === 'cancelled') $currentStepIndex = -1;

$referenceNumber = 'CM-' . strtoupper(substr(md5($orderId . 'culture'), 0, 8));

$pageTitle = 'Order #' . $orderId . ' — ' . SITE_NAME;
$extraCss = ['account.css'];
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>/">Home</a>
            <span class="separator">/</span>
            <a href="<?= BASE_URL ?>/account/">My Account</a>
            <span class="separator">/</span>
            <a href="<?= BASE_URL ?>/orders/">Orders</a>
            <span class="separator">/</span>
            <span>Order #<?= $orderId ?></span>
        </div>
        <h1>Order #<?= $orderId ?></h1>
    </div>
</div>

<section class="section" style="padding-top:var(--space-xl);">
    <div class="container">
        <!-- Status Timeline -->
        <?php if ($order['status'] !== 'cancelled'): ?>
            <div class="order-timeline">
                <?php foreach ($statusSteps as $i => $step): ?>
                    <div class="timeline-step <?= $i <= $currentStepIndex ? 'completed' : '' ?> <?= $i === $currentStepIndex ? 'current' : '' ?>">
                        <div class="timeline-dot">
                            <?php if ($i < $currentStepIndex): ?><span style="color:var(--success);"><?= getSvgIcon('check', 16) ?></span><?php else: ?><?= $i + 1 ?><?php endif; ?>
                        </div>
                        <span class="timeline-label"><?= ucfirst($step) ?></span>
                    </div>
                    <?php if ($i < count($statusSteps) - 1): ?>
                        <div class="timeline-line <?= $i < $currentStepIndex ? 'completed' : '' ?>"></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="flash-message flash-error" style="position:static; animation:none; margin-bottom:var(--space-xl);">
                <span class="flash-icon"><?= getSvgIcon('close', 18) ?></span>
                <span class="flash-text">This order has been cancelled.</span>
            </div>
        <?php endif; ?>

        <div class="order-detail-layout">
            <!-- Order Info -->
            <div class="order-detail-main">
                <!-- Items -->
                <div class="detail-section">
                    <h3>Order Items</h3>
                    <div class="order-items-list">
                        <?php foreach ($items as $item): ?>
                            <div class="order-detail-item">
                                <a href="<?= BASE_URL ?>/products/detail.php?slug=<?= $item['slug'] ?>" class="order-detail-item-img">
                                    <img src="<?= getImageUrl($item['image']) ?>" alt="<?= sanitize($item['name']) ?>"
                                         onerror="this.parentElement.style.background='linear-gradient(135deg, #2d2d7a, #1a1a5e)'; this.style.display='none';">
                                </a>
                                <div class="order-detail-item-info">
                                    <p class="item-brand"><?= sanitize($item['brand_name'] ?? '') ?></p>
                                    <a href="<?= BASE_URL ?>/products/detail.php?slug=<?= $item['slug'] ?>">
                                        <h4><?= sanitize($item['name']) ?></h4>
                                    </a>
                                    <p class="item-qty">Qty: <?= $item['quantity'] ?> × <?= formatPrice($item['unit_price']) ?></p>
                                </div>
                                <span class="item-subtotal"><?= formatPrice($item['subtotal']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Shipping Info -->
                <div class="detail-section">
                    <h3>Delivery Information</h3>
                    <div class="info-grid">
                        <div>
                            <label>Delivery Method</label>
                            <p><?= $deliveryLabels[$order['delivery_method']] ?? $order['delivery_method'] ?></p>
                        </div>
                        <?php if ($order['shipping_address']): ?>
                            <div>
                                <label>Shipping Address</label>
                                <p><?= sanitize($order['shipping_address']) ?>, <?= sanitize($order['shipping_city'] ?? '') ?></p>
                            </div>
                        <?php endif; ?>
                        <?php if ($order['phone']): ?>
                            <div>
                                <label>Phone</label>
                                <p><?= sanitize($order['phone']) ?></p>
                            </div>
                        <?php endif; ?>
                        <?php if ($order['notes']): ?>
                            <div style="grid-column:1/-1;">
                                <label>Order Notes</label>
                                <p><?= sanitize($order['notes']) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Order Summary Sidebar -->
            <div class="order-detail-sidebar">
                <div class="cart-summary-card">
                    <h3 class="cart-summary-title">Order Summary</h3>

                    <div class="order-details-grid" style="grid-template-columns:1fr; gap:var(--space-sm); margin:0 0 var(--space-lg) 0; padding:0;">
                        <div class="order-detail-item-row">
                            <label>Reference</label>
                            <p><strong><?= $referenceNumber ?></strong></p>
                        </div>
                        <div class="order-detail-item-row">
                            <label>Date</label>
                            <p><?= formatDateTime($order['created_at']) ?></p>
                        </div>
                        <div class="order-detail-item-row">
                            <label>Payment</label>
                            <p><?= $paymentLabels[$order['payment_method']] ?? $order['payment_method'] ?></p>
                        </div>
                        <div class="order-detail-item-row">
                            <label>Status</label>
                            <p><?= orderStatusBadge($order['status']) ?></p>
                        </div>
                    </div>

                    <div class="summary-divider"></div>

                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span><?= formatPrice($order['subtotal']) ?></span>
                    </div>
                    <?php if ($order['discount'] > 0): ?>
                        <div class="summary-row summary-discount">
                            <span>Discount<?= $order['promo_code'] ? " ({$order['promo_code']})" : '' ?></span>
                            <span>-<?= formatPrice($order['discount']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="summary-row">
                        <span>Delivery</span>
                        <span><?= $order['delivery_fee'] > 0 ? formatPrice($order['delivery_fee']) : '<span style="color:var(--success);">Free</span>' ?></span>
                    </div>
                    <div class="summary-divider"></div>
                    <div class="summary-row summary-total">
                        <span>Total</span>
                        <span><?= formatPrice($order['total']) ?></span>
                    </div>
                </div>

                <div style="display:flex; flex-direction:column; gap:var(--space-sm); margin-top:var(--space-lg);">
                    <a href="<?= BASE_URL ?>/orders/" class="btn btn-outline btn-block">← Back to Orders</a>
                    <a href="<?= BASE_URL ?>/products/" class="btn btn-ghost btn-block">Continue Shopping</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
