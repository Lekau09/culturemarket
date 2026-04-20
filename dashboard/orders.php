<?php
/**
 * CultureMarket LS — Admin Orders Management
 */
require_once __DIR__ . '/../includes/functions.php';

requireAdminOrVendor();

$db = Database::getInstance()->getConnection();
$isVendor = isVendor();
$vendorId = $isVendor ? currentUserId() : null;

// Filters
$statusFilter = $_GET['status'] ?? '';
$search = $_GET['q'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$where = ['1=1'];
$params = [];

// Filter by vendor if vendor user (only show orders for their products)
if ($isVendor) {
    $where[] = "o.id IN (SELECT DISTINCT o2.id FROM orders o2 JOIN order_items oi ON o2.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.vendor_id = ?)";
    $params[] = $vendorId;
}

if ($statusFilter && in_array($statusFilter, ['pending','confirmed','shipped','delivered','cancelled'])) {
    $where[] = "o.status = ?";
    $params[] = $statusFilter;
}

if ($search) {
    $where[] = "(u.name LIKE ? OR u.email LIKE ? OR o.id LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$whereClause = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON o.user_id = u.id WHERE {$whereClause}");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $perPage);

$stmt = $db->prepare("
    SELECT o.*, u.name as customer_name, u.email as customer_email,
           (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as item_count
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE {$whereClause}
    ORDER BY o.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Status counts - also vendor filtered if applicable
$statusCountWhere = 1;
$statusCountParams = [];
if ($isVendor) {
    $statusCountWhere = "o.id IN (SELECT DISTINCT o2.id FROM orders o2 JOIN order_items oi ON o2.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.vendor_id = ?)";
    $statusCountParams[] = $vendorId;
}
$statusCounts = [];
$countQuery = $db->prepare("SELECT status, COUNT(*) as cnt FROM orders o WHERE {$statusCountWhere} GROUP BY status");
$countQuery->execute($statusCountParams);
while ($row = $countQuery->fetch()) {
    $statusCounts[$row['status']] = $row['cnt'];
}

$deliveryLabels = ['pickup' => 'Pickup', 'local_delivery' => 'Local', 'courier' => 'International'];
$paymentLabels = ['mpesa' => 'M-Pesa', 'ecocash' => 'EcoCash', 'cod' => 'COD'];

$pageTitle = 'Orders — Admin Dashboard';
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
                <h1>Orders</h1>
            </div>
        </header>

        <div class="dash-content">
            <!-- Status Tabs -->
            <div class="dash-status-tabs">
                <a href="<?= BASE_URL ?>/dashboard/orders.php" class="status-tab <?= !$statusFilter ? 'active' : '' ?>">
                    All <span class="tab-count"><?= $total ?></span>
                </a>
                <?php foreach (['pending','confirmed','shipped','delivered','cancelled'] as $s): ?>
                    <a href="<?= BASE_URL ?>/dashboard/orders.php?status=<?= $s ?>" class="status-tab <?= $statusFilter === $s ? 'active' : '' ?>">
                        <?= ucfirst($s) ?> <span class="tab-count"><?= $statusCounts[$s] ?? 0 ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Search -->
            <div class="dash-filters">
                <form method="GET" class="dash-search-form">
                    <?php if ($statusFilter): ?>
                        <input type="hidden" name="status" value="<?= sanitize($statusFilter) ?>">
                    <?php endif; ?>
                    <input type="text" name="q" placeholder="Search by customer or order #..." class="form-input" value="<?= sanitize($search) ?>" style="max-width:350px;">
                    <button type="submit" class="btn btn-outline btn-sm">Search</button>
                </form>
            </div>

            <!-- Orders Table -->
            <div class="dash-card">
                <div class="dash-table-wrap">
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Delivery</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($orders)): ?>
                                <tr><td colspan="8" style="text-align:center; padding:var(--space-xl); color:var(--text-muted);">No orders found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= BASE_URL ?>/orders/detail.php?id=<?= $order['id'] ?>" style="color:var(--accent); font-weight:600;">
                                                #<?= $order['id'] ?>
                                            </a>
                                        </td>
                                        <td>
                                            <div>
                                                <strong><?= sanitize($order['customer_name']) ?></strong><br>
                                                <span class="text-muted" style="font-size:0.8rem;"><?= sanitize($order['customer_email']) ?></span>
                                            </div>
                                        </td>
                                        <td><?= $order['item_count'] ?></td>
                                        <td><strong><?= formatPrice($order['total']) ?></strong></td>
                                        <td><?= $paymentLabels[$order['payment_method']] ?? $order['payment_method'] ?></td>
                                        <td><?= $deliveryLabels[$order['delivery_method']] ?? $order['delivery_method'] ?></td>
                                        <td><span class="text-muted"><?= formatDate($order['created_at']) ?></span></td>
                                        <td>
                                            <select class="status-select" data-order-id="<?= $order['id'] ?>">
                                                <?php foreach (['pending','confirmed','shipped','delivered','cancelled'] as $s): ?>
                                                    <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <div class="pagination" style="padding:var(--space-md);">
                        <?php
                        $queryParams = $_GET;
                        for ($i = 1; $i <= $totalPages; $i++):
                            $queryParams['page'] = $i;
                            $url = BASE_URL . '/dashboard/orders.php?' . http_build_query($queryParams);
                        ?>
                            <a href="<?= $url ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="<?= ASSETS_URL ?>/js/main.js"></script>
    <script src="<?= ASSETS_URL ?>/js/dashboard.js"></script>
    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.getElementById('dashSidebar')?.classList.toggle('active');
        });
    </script>
</body>
</html>
