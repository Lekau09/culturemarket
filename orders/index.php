<?php
/**
 * CultureMarket LS — Order History
 */
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$db = Database::getInstance()->getConnection();

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = ORDERS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// Filter
$statusFilter = $_GET['status'] ?? '';

$where = 'o.user_id = ?';
$params = [currentUserId()];

if ($statusFilter && in_array($statusFilter, ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'])) {
    $where .= ' AND o.status = ?';
    $params[] = $statusFilter;
}

// Count
$countStmt = $db->prepare("SELECT COUNT(*) FROM orders o WHERE {$where}");
$countStmt->execute($params);
$totalOrders = $countStmt->fetchColumn();
$totalPages = ceil($totalOrders / $perPage);

// Fetch orders
$stmt = $db->prepare("
    SELECT o.*,
           (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as item_count,
           (SELECT GROUP_CONCAT(p.name SEPARATOR ', ')
            FROM order_items oi2
            JOIN products p ON oi2.product_id = p.id
            WHERE oi2.order_id = o.id
            LIMIT 3) as product_names
    FROM orders o
    WHERE {$where}
    ORDER BY o.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

$deliveryLabels = ['pickup' => 'Pickup', 'local_delivery' => 'Local Delivery', 'courier' => 'International'];
$paymentLabels = ['mpesa' => 'M-Pesa', 'ecocash' => 'EcoCash', 'cod' => 'Cash on Delivery'];

$pageTitle = 'Order History — ' . SITE_NAME;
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
            <span>Orders</span>
        </div>
        <h1>Order History</h1>
    </div>
</div>

<section class="section" style="padding-top:var(--space-xl);">
    <div class="container">
        <!-- Filters -->
        <div class="order-filters">
            <a href="<?= BASE_URL ?>/orders/" class="filter-pill <?= !$statusFilter ? 'active' : '' ?>">All Orders</a>
            <a href="<?= BASE_URL ?>/orders/?status=pending" class="filter-pill <?= $statusFilter === 'pending' ? 'active' : '' ?>">Pending</a>
            <a href="<?= BASE_URL ?>/orders/?status=confirmed" class="filter-pill <?= $statusFilter === 'confirmed' ? 'active' : '' ?>">Confirmed</a>
            <a href="<?= BASE_URL ?>/orders/?status=shipped" class="filter-pill <?= $statusFilter === 'shipped' ? 'active' : '' ?>">Shipped</a>
            <a href="<?= BASE_URL ?>/orders/?status=delivered" class="filter-pill <?= $statusFilter === 'delivered' ? 'active' : '' ?>">Delivered</a>
            <a href="<?= BASE_URL ?>/orders/?status=cancelled" class="filter-pill <?= $statusFilter === 'cancelled' ? 'active' : '' ?>">Cancelled</a>
        </div>

        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📦</div>
                <h3>No orders found</h3>
                <p><?= $statusFilter ? 'No orders with status "' . ucfirst($statusFilter) . '".' : 'You haven\'t placed any orders yet.' ?></p>
                <a href="<?= BASE_URL ?>/products/" class="btn btn-primary btn-lg">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <a href="<?= BASE_URL ?>/orders/detail.php?id=<?= $order['id'] ?>" class="order-card">
                        <div class="order-card-header">
                            <div>
                                <span class="order-number">Order #<?= $order['id'] ?></span>
                                <span class="order-date"><?= formatDate($order['created_at']) ?></span>
                            </div>
                            <?= orderStatusBadge($order['status']) ?>
                        </div>
                        <div class="order-card-body">
                            <div class="order-card-details">
                                <p class="order-products"><?= sanitize(truncateText($order['product_names'] ?? '', 80)) ?></p>
                                <div class="order-meta">
                                    <span><?= $order['item_count'] ?> item<?= $order['item_count'] > 1 ? 's' : '' ?></span>
                                    <span>•</span>
                                    <span><?= $deliveryLabels[$order['delivery_method']] ?? $order['delivery_method'] ?></span>
                                    <span>•</span>
                                    <span><?= $paymentLabels[$order['payment_method']] ?? $order['payment_method'] ?></span>
                                </div>
                            </div>
                            <div class="order-card-total">
                                <span class="order-total-label">Total</span>
                                <span class="order-total-value"><?= formatPrice($order['total']) ?></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php
                    $queryParams = $_GET;
                    for ($i = 1; $i <= $totalPages; $i++):
                        $queryParams['page'] = $i;
                        $url = BASE_URL . '/orders/?' . http_build_query($queryParams);
                    ?>
                        <a href="<?= $url ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
