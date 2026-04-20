<?php
/**
 * CultureMarket LS — Admin Dashboard Home
 */
require_once __DIR__ . '/../includes/functions.php';

requireAdminOrVendor();

$db = Database::getInstance()->getConnection();
$isVendor = isVendor();
$vendorId = $isVendor ? currentUserId() : null;

// Stats - filtered by vendor if applicable
if ($isVendor) {
    $stmt = $db->prepare("SELECT COALESCE(SUM(o.total), 0) FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.vendor_id = ? AND o.status != 'cancelled'");
    $stmt->execute([$vendorId]);
    $totalRevenue = $stmt->fetchColumn();
    
    $stmt = $db->prepare("SELECT COUNT(DISTINCT o.id) FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.vendor_id = ?");
    $stmt->execute([$vendorId]);
    $totalOrders = $stmt->fetchColumn();
    
    $stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE vendor_id = ?");
    $stmt->execute([$vendorId]);
    $totalProducts = $stmt->fetchColumn();
    
    $totalCustomers = 0; // Not applicable for vendors
    
    $stmt = $db->prepare("SELECT COUNT(DISTINCT o.id) FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.vendor_id = ? AND o.status = 'pending'");
    $stmt->execute([$vendorId]);
    $pendingOrders = $stmt->fetchColumn();
    
    $stmt = $db->prepare("SELECT COALESCE(SUM(o.total), 0) FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.vendor_id = ? AND o.status != 'cancelled' AND MONTH(o.created_at) = MONTH(CURDATE()) AND YEAR(o.created_at) = YEAR(CURDATE())");
    $stmt->execute([$vendorId]);
    $monthRevenue = $stmt->fetchColumn();
    
    $stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE vendor_id = ? AND stock <= 5 AND status = 'active'");
    $stmt->execute([$vendorId]);
    $lowStock = $stmt->fetchColumn();

    // Recent orders for vendor
    $stmt = $db->prepare("
        SELECT DISTINCT o.*, u.name as customer_name,
               (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as item_count
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE p.vendor_id = ?
        ORDER BY o.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$vendorId]);
    $recentOrders = $stmt->fetchAll();

    // Top products for vendor
    $stmt = $db->prepare("
        SELECT p.*, b.name as brand_name,
               COALESCE(SUM(oi.quantity), 0) as total_sold,
               COALESCE(SUM(oi.subtotal), 0) as total_revenue
        FROM products p
        LEFT JOIN brands b ON p.brand_id = b.id
        LEFT JOIN order_items oi ON oi.product_id = p.id
        WHERE p.vendor_id = ?
        GROUP BY p.id
        ORDER BY total_sold DESC
        LIMIT 5
    ");
    $stmt->execute([$vendorId]);
    $topProducts = $stmt->fetchAll();
} else {
    // Admin stats (all data)
    $totalRevenue = $db->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
    $totalOrders = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $totalProducts = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $totalCustomers = $db->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

    $pendingOrders = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
    $monthRevenue = $db->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status != 'cancelled' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetchColumn();
    $lowStock = $db->query("SELECT COUNT(*) FROM products WHERE stock <= 5 AND status = 'active'")->fetchColumn();

    // Recent orders
    $recentOrders = $db->query("
        SELECT o.*, u.name as customer_name,
               (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as item_count
        FROM orders o
        JOIN users u ON o.user_id = u.id
        ORDER BY o.created_at DESC
        LIMIT 10
    ")->fetchAll();

    // Top products
    $topProducts = $db->query("
        SELECT p.*, b.name as brand_name,
               COALESCE(SUM(oi.quantity), 0) as total_sold,
               COALESCE(SUM(oi.subtotal), 0) as total_revenue
        FROM products p
        LEFT JOIN brands b ON p.brand_id = b.id
        LEFT JOIN order_items oi ON oi.product_id = p.id
        GROUP BY p.id
        ORDER BY total_sold DESC
        LIMIT 5
    ")->fetchAll();
}

$pageTitle = ($isVendor ? 'Vendor' : 'Admin') . ' Dashboard — ' . SITE_NAME;
$extraCss = ['dashboard.css'];
$extraJs = ['dashboard.js'];
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/globals.css">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/dashboard.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%235a7c7f'><path d='M8 3l4 8 5-8M3 21h18'/></svg>">
</head>
<body class="dash-body">
    <?= displayFlash() ?>

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="dash-main">
        <header class="dash-header">
            <div class="dash-header-left">
                <button class="dash-sidebar-toggle" id="sidebarToggle">
                    <span></span><span></span><span></span>
                </button>
                <h1>Dashboard</h1>
            </div>
            <div class="dash-header-right">
                <span class="text-muted">Welcome, <?= sanitize(currentUserName()) ?></span>
                <div class="user-avatar" style="width:36px;height:36px;font-size:0.8rem;">
                    <?= strtoupper(substr(currentUserName(), 0, 1)) ?>
                </div>
            </div>
        </header>

        <div class="dash-content">
            <!-- Stats Grid -->
            <div class="dash-stats-grid">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background:linear-gradient(135deg, #d4a843, #c4963a);">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </div>
                    <div class="dash-stat-info">
                        <span class="dash-stat-label">Total Revenue</span>
                        <span class="dash-stat-value"><?= formatPrice($totalRevenue) ?></span>
                        <span class="dash-stat-sub">This month: <?= formatPrice($monthRevenue) ?></span>
                    </div>
                </div>
                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background:linear-gradient(135deg, #1a1a5e, #2d2d7a);">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    </div>
                    <div class="dash-stat-info">
                        <span class="dash-stat-label">Total Orders</span>
                        <span class="dash-stat-value"><?= $totalOrders ?></span>
                        <span class="dash-stat-sub"><?= $pendingOrders ?> pending</span>
                    </div>
                </div>
                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background:linear-gradient(135deg, #2ecc71, #27ae60);">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                    </div>
                    <div class="dash-stat-info">
                        <span class="dash-stat-label">Products</span>
                        <span class="dash-stat-value"><?= $totalProducts ?></span>
                        <span class="dash-stat-sub <?= $lowStock > 0 ? 'text-danger' : '' ?>"><?= $lowStock ?> low stock</span>
                    </div>
                </div>
                <?php if (!$isVendor): ?>
                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background:linear-gradient(135deg, #c4563a, #b04530);">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                    <div class="dash-stat-info">
                        <span class="dash-stat-label">Customers</span>
                        <span class="dash-stat-value"><?= $totalCustomers ?></span>
                        <span class="dash-stat-sub">Registered accounts</span>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="dash-grid-2">
                <!-- Recent Orders -->
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h3>Recent Orders</h3>
                        <a href="<?= BASE_URL ?>/dashboard/orders.php" class="btn btn-outline btn-sm">View All</a>
                    </div>
                    <div class="dash-table-wrap">
                        <table class="dash-table">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td><strong>#<?= $order['id'] ?></strong></td>
                                        <td><?= sanitize($order['customer_name']) ?></td>
                                        <td><?= $order['item_count'] ?></td>
                                        <td><?= formatPrice($order['total']) ?></td>
                                        <td>
                                            <select class="status-select status-select-sm" data-order-id="<?= $order['id'] ?>">
                                                <?php foreach (['pending','confirmed','shipped','delivered','cancelled'] as $s): ?>
                                                    <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Top Products -->
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h3>Top Products</h3>
                        <a href="<?= BASE_URL ?>/dashboard/products.php" class="btn btn-outline btn-sm">Manage</a>
                    </div>
                    <div class="top-products-list">
                        <?php foreach ($topProducts as $i => $tp): ?>
                            <div class="top-product-item">
                                <span class="top-rank"><?= $i + 1 ?></span>
                                <div class="top-product-info">
                                    <strong><?= sanitize(truncateText($tp['name'], 35)) ?></strong>
                                    <span class="text-muted"><?= sanitize($tp['brand_name'] ?? 'No brand') ?></span>
                                </div>
                                <div class="top-product-stats">
                                    <span class="top-product-sold"><?= $tp['total_sold'] ?> sold</span>
                                    <span class="top-product-rev"><?= formatPrice($tp['total_revenue']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($topProducts)): ?>
                            <p class="text-muted" style="padding:var(--space-lg); text-align:center;">No sales data yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= ASSETS_URL ?>/js/main.js"></script>
    <script src="<?= ASSETS_URL ?>/js/dashboard.js"></script>
    <script>
        // Sidebar toggle for mobile
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.getElementById('dashSidebar')?.classList.toggle('active');
        });
    </script>
</body>
</html>
