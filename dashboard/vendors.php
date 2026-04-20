<?php
/**
 * CultureMarket LS — Vendor Management
 * Admin interface to manage vendors
 */
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$db = Database::getInstance()->getConnection();
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Fetch vendors with their info and stats
$stmt = $db->prepare("
    SELECT 
        u.id, u.name, u.email, u.created_at,
        vi.commission_rate, vi.is_verified, vi.total_earnings,
        COUNT(DISTINCT p.id) as product_count,
        COALESCE(SUM(DISTINCT o.total), 0) as total_orders
    FROM users u
    LEFT JOIN vendor_info vi ON u.id = vi.vendor_user_id
    LEFT JOIN products p ON u.id = p.vendor_id
    LEFT JOIN order_items oi ON p.id = oi.product_id
    LEFT JOIN orders o ON oi.order_id = o.id
    WHERE u.role = 'vendor'
    GROUP BY u.id, vi.id
    ORDER BY u.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute();
$vendors = $stmt->fetchAll();

// Count total vendors
$countStmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'vendor'");
$totalVendors = $countStmt->fetchColumn();
$totalPages = ceil($totalVendors / $perPage);

$pageTitle = 'Vendor Management — ' . SITE_NAME;
$extraCss = ['dashboard.css'];
include __DIR__ . '/../includes/header.php';
?>

<div class="dash-container">
    <header class="dash-header">
        <h1>Vendor Management</h1>
        <a href="<?= BASE_URL ?>/dashboard/vendor_form.php" class="btn btn-primary">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Register New Vendor
        </a>
    </header>

    <div class="dash-content">
        <?php if (empty($vendors)): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><?= getSvgIcon('search', 48) ?></div>
                <h3>No vendors yet</h3>
                <p>Start by registering your first vendor.</p>
                <a href="<?= BASE_URL ?>/dashboard/vendor_form.php" class="btn btn-primary">Register Vendor</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>Vendor Name</th>
                            <th>Email</th>
                            <th>Products</th>
                            <th>Order Value</th>
                            <th>Commission Rate</th>
                            <th>Registered</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vendors as $vendor): ?>
                            <tr>
                                <td>
                                    <strong><?= sanitize($vendor['name']) ?></strong>
                                    <?php if ($vendor['is_verified']): ?>
                                        <span class="badge badge-success" style="margin-left:8px;">Verified</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= sanitize($vendor['email']) ?></td>
                                <td><span class="badge badge-info"><?= $vendor['product_count'] ?></span></td>
                                <td><?= formatPrice($vendor['total_orders']) ?></td>
                                <td><?= ($vendor['commission_rate'] ?? 15.00) ?>%</td>
                                <td><?= formatDate($vendor['created_at']) ?></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/dashboard/vendor_form.php?id=<?= $vendor['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination" style="margin-top: 20px;">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?= $i ?>" class="pagination-link <?= $i === $page ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
