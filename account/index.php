<?php
/**
 * CultureMarket LS — Account Dashboard
 */
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$db = Database::getInstance()->getConnection();
$userId = currentUserId();

// Get user info
$userStmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

// Count orders
$totalOrders = $db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
$totalOrders->execute([$userId]);
$totalOrdersCount = $totalOrders->fetchColumn();

$pendingOrders = $db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status IN ('pending', 'confirmed')");
$pendingOrders->execute([$userId]);
$pendingCount = $pendingOrders->fetchColumn();

$deliveredOrders = $db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'delivered'");
$deliveredOrders->execute([$userId]);
$deliveredCount = $deliveredOrders->fetchColumn();

// Total spent
$totalSpent = $db->prepare("SELECT COALESCE(SUM(total), 0) FROM orders WHERE user_id = ? AND status != 'cancelled'");
$totalSpent->execute([$userId]);
$totalSpentAmount = $totalSpent->fetchColumn();

// Recent orders
$recentStmt = $db->prepare("
    SELECT o.*, 
           (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as item_count
    FROM orders o
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
    LIMIT 5
");
$recentStmt->execute([$userId]);
$recentOrders = $recentStmt->fetchAll();

// Recent reviews
$reviewStmt = $db->prepare("
    SELECT r.*, p.name as product_name, p.slug as product_slug
    FROM reviews r
    JOIN products p ON r.product_id = p.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
    LIMIT 3
");
$reviewStmt->execute([$userId]);
$recentReviews = $reviewStmt->fetchAll();

$pageTitle = 'My Account — ' . SITE_NAME;
$extraCss = ['account.css'];
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>/">Home</a>
            <span class="separator">/</span>
            <span>My Account</span>
        </div>
        <h1>My Account</h1>
    </div>
</div>

<section class="section" style="padding-top:var(--space-xl);">
    <div class="container">
        <!-- Welcome Header -->
        <div class="account-welcome">
            <div class="account-avatar-large">
                <?= strtoupper(substr($user['name'], 0, 1)) ?>
            </div>
            <div class="account-welcome-text">
                <h2>Welcome, <?= sanitize($user['name']) ?>!</h2>
                <p class="text-muted">Member since <?= formatDate($user['created_at']) ?></p>
            </div>
            <a href="<?= BASE_URL ?>/account/profile.php" class="btn btn-outline">Edit Profile</a>
        </div>

        <!-- Stats Cards -->
        <div class="account-stats">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(212,168,67,0.15); color:var(--accent);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?= $totalOrdersCount ?></span>
                    <span class="stat-label">Total Orders</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(255,193,7,0.15); color:#ffc107;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?= $pendingCount ?></span>
                    <span class="stat-label">Pending</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(46,204,113,0.15); color:var(--success);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?= $deliveredCount ?></span>
                    <span class="stat-label">Delivered</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(26,26,94,0.15); color:var(--primary);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?= formatPrice($totalSpentAmount) ?></span>
                    <span class="stat-label">Total Spent</span>
                </div>
            </div>
        </div>

        <div class="account-grid">
            <!-- Recent Orders -->
            <div class="account-section">
                <div class="section-header">
                    <h3>Recent Orders</h3>
                    <a href="<?= BASE_URL ?>/orders/" class="btn btn-outline btn-sm">View All</a>
                </div>
                <?php if (empty($recentOrders)): ?>
                    <div class="empty-state" style="padding:var(--space-xl);">
                        <div class="empty-state-icon">📦</div>
                        <h3>No orders yet</h3>
                        <p>Your order history will appear here once you make a purchase.</p>
                        <a href="<?= BASE_URL ?>/products/" class="btn btn-primary">Start Shopping</a>
                    </div>
                <?php else: ?>
                    <div class="orders-table-wrap">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Date</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <tr onclick="window.location='<?= BASE_URL ?>/orders/detail.php?id=<?= $order['id'] ?>'" style="cursor:pointer;">
                                        <td><strong>#<?= $order['id'] ?></strong></td>
                                        <td><?= formatDate($order['created_at']) ?></td>
                                        <td><?= $order['item_count'] ?> item<?= $order['item_count'] > 1 ? 's' : '' ?></td>
                                        <td><?= formatPrice($order['total']) ?></td>
                                        <td><?= orderStatusBadge($order['status']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Reviews -->
            <div class="account-section">
                <div class="section-header">
                    <h3>My Reviews</h3>
                </div>
                <?php if (empty($recentReviews)): ?>
                    <div class="empty-state" style="padding:var(--space-lg);">
                        <p class="text-muted">You haven't written any reviews yet.</p>
                    </div>
                <?php else: ?>
                    <div class="review-list-mini">
                        <?php foreach ($recentReviews as $review): ?>
                            <div class="review-mini-card">
                                <a href="<?= BASE_URL ?>/products/detail.php?slug=<?= $review['product_slug'] ?>" class="review-product-name">
                                    <?= sanitize($review['product_name']) ?>
                                </a>
                                <div style="display:flex; align-items:center; gap:var(--space-sm); margin-top:var(--space-xs);">
                                    <?= renderStars($review['rating']) ?>
                                    <span class="text-muted" style="font-size:0.8rem;"><?= timeAgo($review['created_at']) ?></span>
                                </div>
                                <?php if ($review['comment']): ?>
                                    <p class="review-mini-comment"><?= sanitize(truncateText($review['comment'], 100)) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="quick-links">
            <a href="<?= BASE_URL ?>/account/profile.php" class="quick-link-card">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <h4>Edit Profile</h4>
                <p>Update your personal information</p>
            </a>
            <a href="<?= BASE_URL ?>/orders/" class="quick-link-card">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                <h4>Order History</h4>
                <p>Track and manage your orders</p>
            </a>
            <a href="<?= BASE_URL ?>/cart/" class="quick-link-card">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                <h4>Shopping Cart</h4>
                <p>View items in your cart</p>
            </a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
