<?php
/**
 * CultureMarket LS — Admin Products Management
 */
require_once __DIR__ . '/../includes/functions.php';

requireAdminOrVendor();

$db = Database::getInstance()->getConnection();
$isVendor = isVendor();
$vendorId = $isVendor ? currentUserId() : null;

// Handle delete
if (isset($_GET['delete'])) {
    $deleteId = intval($_GET['delete']);
    
    // Verify ownership if vendor
    if ($isVendor) {
        $check = $db->prepare("SELECT id FROM products WHERE id = ? AND vendor_id = ?");
        $check->execute([$deleteId, $vendorId]);
        if (!$check->fetch()) {
            setFlash('error', 'Access denied. You can only delete your own products.');
            redirect(BASE_URL . '/dashboard/products.php');
        }
    }
    
    $db->prepare("DELETE FROM products WHERE id = ?")->execute([$deleteId]);
    setFlash('success', 'Product deleted.');
    redirect(BASE_URL . '/dashboard/products.php');
}

// Handle status toggle
if (isset($_GET['toggle_status'])) {
    $toggleId = intval($_GET['toggle_status']);
    
    // Verify ownership if vendor
    if ($isVendor) {
        $check = $db->prepare("SELECT id FROM products WHERE id = ? AND vendor_id = ?");
        $check->execute([$toggleId, $vendorId]);
        if (!$check->fetch()) {
            setFlash('error', 'Access denied. You can only toggle your own products.');
            redirect(BASE_URL . '/dashboard/products.php');
        }
    }
    
    $product = $db->prepare("SELECT status FROM products WHERE id = ?");
    $product->execute([$toggleId]);
    $current = $product->fetchColumn();
    $newStatus = $current === 'active' ? 'draft' : 'active';
    $db->prepare("UPDATE products SET status = ? WHERE id = ?")->execute([$newStatus, $toggleId]);
    setFlash('success', 'Product status updated.');
    redirect(BASE_URL . '/dashboard/products.php');
}

// Filters
$search = $_GET['q'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$where = ['1=1'];
$params = [];

// Filter by vendor if vendor user
if ($isVendor) {
    $where[] = 'p.vendor_id = ?';
    $params[] = $vendorId;
}

if ($search) {
    $where[] = "(p.name LIKE ? OR p.slug LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($statusFilter) {
    $where[] = "p.status = ?";
    $params[] = $statusFilter;
}

$whereClause = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM products p WHERE {$whereClause}");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $perPage);

$stmt = $db->prepare("
    SELECT p.*, b.name as brand_name, c.name as category_name,
           COALESCE(SUM(oi.quantity), 0) as total_sold
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN order_items oi ON oi.product_id = p.id
    WHERE {$whereClause}
    GROUP BY p.id
    ORDER BY p.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Products — Admin Dashboard';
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
                <h1>Products</h1>
            </div>
            <div class="dash-header-right">
                <a href="<?= BASE_URL ?>/dashboard/product_form.php" class="btn btn-accent btn-sm">
                    + Add Product
                </a>
            </div>
        </header>

        <div class="dash-content">
            <!-- Filters -->
            <div class="dash-filters">
                <form method="GET" class="dash-search-form">
                    <input type="text" name="q" placeholder="Search products..." class="form-input" value="<?= sanitize($search) ?>" style="max-width:300px;">
                    <select name="status" class="form-select" style="width:auto;">
                        <option value="">All Status</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="out_of_stock" <?= $statusFilter === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
                    </select>
                    <button type="submit" class="btn btn-outline btn-sm">Filter</button>
                </form>
                <span class="text-muted"><?= $total ?> products</span>
            </div>

            <!-- Products Table -->
            <div class="dash-card">
                <div class="dash-table-wrap">
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Brand</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Sold</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($products)): ?>
                                <tr><td colspan="8" style="text-align:center; padding:var(--space-xl); color:var(--text-muted);">No products found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td>
                                            <div class="product-cell">
                                                <div class="product-cell-img">
                                                    <img src="<?= getImageUrl($product['image']) ?>" alt="<?= sanitize($product['name']) ?>"
                                                         onerror="this.style.display='none';">
                                                </div>
                                                <div>
                                                    <strong><?= sanitize(truncateText($product['name'], 30)) ?></strong>
                                                    <?php if ($product['featured']): ?>
                                                        <span class="mini-badge">Featured</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= sanitize($product['brand_name'] ?? '—') ?></td>
                                        <td><?= sanitize($product['category_name'] ?? '—') ?></td>
                                        <td>
                                            <?= formatPrice($product['price']) ?>
                                            <?php if ($product['compare_price']): ?>
                                                <br><span class="text-muted" style="text-decoration:line-through; font-size:0.8rem;"><?= formatPrice($product['compare_price']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="<?= $product['stock'] <= 5 ? 'text-danger' : '' ?>"><?= $product['stock'] ?></span>
                                        </td>
                                        <td><?= $product['total_sold'] ?></td>
                                        <td><?= productStatusBadge($product['status']) ?></td>
                                        <td>
                                            <div class="action-btns">
                                                <a href="<?= BASE_URL ?>/dashboard/product_form.php?id=<?= $product['id'] ?>" class="action-btn action-edit" title="Edit">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                </a>
                                                <a href="<?= BASE_URL ?>/dashboard/products.php?toggle_status=<?= $product['id'] ?>" class="action-btn action-toggle" title="Toggle status">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                </a>
                                                <a href="<?= BASE_URL ?>/dashboard/products.php?delete=<?= $product['id'] ?>" class="action-btn action-delete delete-btn" title="Delete">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination" style="padding:var(--space-md);">
                        <?php
                        $queryParams = $_GET;
                        for ($i = 1; $i <= $totalPages; $i++):
                            $queryParams['page'] = $i;
                            $url = BASE_URL . '/dashboard/products.php?' . http_build_query($queryParams);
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
