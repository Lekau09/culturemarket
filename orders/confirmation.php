<?php
/**
 * CultureMarket LS — Order Confirmation
 */
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$db = Database::getInstance()->getConnection();

$orderId = intval($_GET['id'] ?? 0);
if (!$orderId) redirect(BASE_URL . '/orders/');

$stmt = $db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$orderId, currentUserId()]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('error', 'Order not found.');
    redirect(BASE_URL . '/orders/');
}

// Get items
$itemStmt = $db->prepare("
    SELECT oi.*, p.name, p.image, p.slug
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$itemStmt->execute([$orderId]);
$items = $itemStmt->fetchAll();

$paymentLabels = ['mpesa' => 'M-Pesa', 'ecocash' => 'EcoCash', 'cod' => 'Cash on Delivery'];
$deliveryLabels = ['pickup' => 'Pickup in Maseru', 'local_delivery' => 'Local Delivery', 'courier' => 'International Courier'];
$referenceNumber = 'CM-' . strtoupper(substr(md5($orderId . 'culture'), 0, 8));

$pageTitle = 'Order Confirmed — ' . SITE_NAME;
$extraCss = ['cart.css'];
include __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="confirmation-card">
            <div class="confirmation-icon" style="color:var(--success);"><?= getSvgIcon('check', 48) ?></div>
            <h1 style="font-size:1.8rem; margin-bottom:var(--space-sm);">Order Placed Successfully!</h1>
            <p class="text-muted">Thank you for your purchase. Your order has been received and is being processed.</p>

            <?php if ($order['payment_method'] === 'mpesa' || $order['payment_method'] === 'ecocash'): ?>
                <div class="payment-info mt-lg" style="text-align:left;">
                    <strong>📱 <?= $paymentLabels[$order['payment_method']] ?> Payment Confirmation (Simulated)</strong><br>
                    Reference: <strong><?= $referenceNumber ?></strong><br>
                    Amount: <strong><?= formatPrice($order['total']) ?></strong><br>
                    Status: <span style="color:var(--success); font-weight:600; display:inline-flex; align-items:center; gap:6px;"><?= getSvgIcon('check', 18) ?> Confirmed</span>
                </div>
            <?php endif; ?>

            <div class="order-details-grid">
                <div class="order-detail-item">
                    <label>Order Number</label>
                    <p>#<?= $orderId ?></p>
                </div>
                <div class="order-detail-item">
                    <label>Reference</label>
                    <p><?= $referenceNumber ?></p>
                </div>
                <div class="order-detail-item">
                    <label>Payment Method</label>
                    <p><?= $paymentLabels[$order['payment_method']] ?? $order['payment_method'] ?></p>
                </div>
                <div class="order-detail-item">
                    <label>Delivery</label>
                    <p><?= $deliveryLabels[$order['delivery_method']] ?? $order['delivery_method'] ?></p>
                </div>
                <div class="order-detail-item">
                    <label>Status</label>
                    <p><?= orderStatusBadge($order['status']) ?></p>
                </div>
                <div class="order-detail-item">
                    <label>Total</label>
                    <p style="color:var(--accent); font-size:1.2rem;"><?= formatPrice($order['total']) ?></p>
                </div>
            </div>

            <!-- Order Items -->
            <div style="margin-top:var(--space-xl); text-align:left;">
                <h3 style="margin-bottom:var(--space-md);">Items Ordered</h3>
                <?php foreach ($items as $item): ?>
                    <div class="order-item-mini" style="padding:var(--space-sm) 0; border-bottom:1px solid var(--border);">
                        <div class="order-item-thumb">
                            <img src="<?= getImageUrl($item['image']) ?>" alt="<?= sanitize($item['name']) ?>"
                                 onerror="this.style.display='none';">
                        </div>
                        <div class="order-item-details">
                            <h4><?= sanitize($item['name']) ?></h4>
                            <span>Qty: <?= $item['quantity'] ?> × <?= formatPrice($item['unit_price']) ?></span>
                        </div>
                        <span style="font-weight:600;"><?= formatPrice($item['subtotal']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-top:var(--space-xl); display:flex; gap:var(--space-md); justify-content:center; flex-wrap:wrap;">
                <a href="<?= BASE_URL ?>/orders/" class="btn btn-primary">View All Orders</a>
                <a href="<?= BASE_URL ?>/products/" class="btn btn-outline">Continue Shopping</a>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
