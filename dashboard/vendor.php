<?php
/**
 * CultureMarket LS — Vendor Dashboard
 * Professional dashboard for vendors to manage their own products, orders, and promotions
 */
require_once __DIR__ . '/../includes/functions.php';

requireVendor();

$db = Database::getInstance()->getConnection();
$vendorId = currentUserId();

// Get vendor stats - ONLY their own products and orders
$stmt = $db->prepare("SELECT COUNT(*) as cnt FROM products WHERE vendor_id = ?");
$stmt->execute([$vendorId]);
$totalProducts = $stmt->fetch()['cnt'] ?? 0;

$stmt = $db->prepare("SELECT COUNT(DISTINCT o.id) as cnt FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.vendor_id = ?");
$stmt->execute([$vendorId]);
$totalOrders = $stmt->fetch()['cnt'] ?? 0;

$stmt = $db->prepare("SELECT COUNT(DISTINCT o.id) as cnt FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.vendor_id = ? AND o.status = 'pending'");
$stmt->execute([$vendorId]);
$pendingOrders = $stmt->fetch()['cnt'] ?? 0;

$stmt = $db->prepare("SELECT COALESCE(SUM(o.total), 0) as amt FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.vendor_id = ? AND o.status IN ('confirmed', 'shipped', 'delivered')");
$stmt->execute([$vendorId]);
$totalRevenue = $stmt->fetch()['amt'] ?? 0;

$stmt = $db->prepare("SELECT COUNT(*) as cnt FROM product_likes WHERE product_id IN (SELECT id FROM products WHERE vendor_id = ?)");
$stmt->execute([$vendorId]);
$totalLikes = $stmt->fetch()['cnt'] ?? 0;

$stmt = $db->prepare("SELECT COUNT(*) as cnt FROM wishlist WHERE product_id IN (SELECT id FROM products WHERE vendor_id = ?)");
$stmt->execute([$vendorId]);
$totalWishlist = $stmt->fetch()['cnt'] ?? 0;

$stmt = $db->prepare("SELECT COALESCE(AVG(rating), 0) as rating FROM reviews WHERE product_id IN (SELECT id FROM products WHERE vendor_id = ?)");
$stmt->execute([$vendorId]);
$avgRating = $stmt->fetch()['rating'] ?? 0;

$stmt = $db->prepare("SELECT COALESCE(SUM(o.total), 0) as amt FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.vendor_id = ? AND o.status IN ('confirmed', 'shipped', 'delivered') AND MONTH(o.created_at) = MONTH(CURDATE()) AND YEAR(o.created_at) = YEAR(CURDATE())");
$stmt->execute([$vendorId]);
$thisMonthRevenue = $stmt->fetch()['amt'] ?? 0;

// Get recent orders for this vendor
$stmt = $db->prepare("
    SELECT DISTINCT o.*, u.name as customer_name,
           (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as item_count
    FROM orders o
    JOIN users u ON o.user_id = u.id
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    WHERE p.vendor_id = ?
    ORDER BY o.created_at DESC
    LIMIT 8
");
$stmt->execute([$vendorId]);
$recentOrders = $stmt->fetchAll() ?? [];

// Get top products for this vendor with engagement metrics
$stmt = $db->prepare("
    SELECT p.id, p.name, p.slug, p.price, p.image, p.stock,
           (SELECT COUNT(*) FROM product_likes WHERE product_id = p.id) as like_count,
           (SELECT COUNT(*) FROM wishlist WHERE product_id = p.id) as wishlist_count,
           (SELECT COUNT(*) FROM reviews WHERE product_id = p.id) as review_count,
           (SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE product_id = p.id) as avg_rating,
           (SELECT COALESCE(SUM(quantity), 0) FROM order_items WHERE product_id = p.id) as total_sold,
           (SELECT COALESCE(SUM(subtotal), 0) FROM order_items WHERE product_id = p.id) as revenue
    FROM products p
    WHERE p.vendor_id = ?
    ORDER BY p.created_at DESC
    LIMIT 12
");
$stmt->execute([$vendorId]);
$topProducts = $stmt->fetchAll() ?? [];

$pageTitle = 'Vendor Dashboard — ' . SITE_NAME;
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
    <style>
        .vendor-product-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .vendor-product-card:hover {
            border-color: var(--accent);
            box-shadow: 0 4px 16px rgba(90, 124, 127, 0.1);
        }

        .vendor-product-image {
            position: relative;
            width: 100%;
            aspect-ratio: 1;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .vendor-product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .vendor-product-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-md);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .vendor-product-card:hover .vendor-product-overlay {
            opacity: 1;
        }

        .vendor-action-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--accent);
            color: white;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .vendor-action-btn:hover {
            background: var(--accent-dark);
            transform: scale(1.1);
        }

        .vendor-action-btn.active {
            background: var(--danger);
        }

        .vendor-product-content {
            padding: var(--space-lg);
        }

        .vendor-product-name {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: var(--space-sm);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .vendor-product-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-sm);
            margin-bottom: var(--space-lg);
        }

        .vendor-stat-item {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .vendor-stat-value {
            display: block;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .vendor-engagement-row {
            display: flex;
            gap: var(--space-lg);
            padding-top: var(--space-lg);
            border-top: 1px solid var(--border);
            font-size: 0.9rem;
        }

        .engagement-item {
            flex: 1;
            text-align: center;
            color: var(--text-secondary);
        }

        .engagement-count {
            display: block;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--accent);
            margin-bottom: 2px;
        }

        @media (max-width: 768px) {
            .vendor-product-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="dash-body">
    <?= displayFlash() ?>

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="dash-main">
        <header class="dash-header" style="background:#fff; border-bottom:1px solid #e5e7eb; padding:20px 0; margin-bottom:32px;">
            <div class="dash-header-left" style="display:flex; align-items:center; gap:20px;">
                <button class="dash-sidebar-toggle" id="sidebarToggle">
                    <span></span><span></span><span></span>
                </button>
                <h1 style="font-size:24px; font-weight:700; color:#000; margin:0;">Dashboard</h1>
            </div>
            <div class="dash-header-right" style="display:flex; align-items:center; gap:12px;">
                <span style="font-size:13px; color:#6b7280;">Welcome, <strong style="color:#000;"><?= sanitize(currentUserName()) ?></strong></span>
                <div class="user-avatar" style="width:36px; height:36px; border-radius:6px; background:#e5e7eb; display:flex; align-items:center; justify-content:center; font-size:13px; font-weight:600; color:#374151;">
                    <?= strtoupper(substr(currentUserName(), 0, 1)) ?>
                </div>
            </div>
        </header>

        <div class="dash-content">
            <!-- Primary Stats Grid -->
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:16px; margin-bottom:32px;">
                <div style="background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:24px;">
                    <div style="font-size:11px; color:#6b7280; font-weight:600; letter-spacing:0.5px; text-transform:uppercase; margin-bottom:12px;">Total Products</div>
                    <div style="font-size:32px; font-weight:700; color:#000; margin-bottom:8px;"><?= $totalProducts ?></div>
                    <div style="font-size:12px; color:#9ca3af;">Active items available for sale</div>
                </div>

                <div style="background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:24px;">
                    <div style="font-size:11px; color:#6b7280; font-weight:600; letter-spacing:0.5px; text-transform:uppercase; margin-bottom:12px;">Pending Orders</div>
                    <div style="font-size:32px; font-weight:700; color:#dc2626; margin-bottom:8px;"><?= $pendingOrders ?></div>
                    <div style="font-size:12px; color:#9ca3af;">Requires your action</div>
                </div>

                <div style="background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:24px;">
                    <div style="font-size:11px; color:#6b7280; font-weight:600; letter-spacing:0.5px; text-transform:uppercase; margin-bottom:12px;">Total Revenue</div>
                    <div style="font-size:32px; font-weight:700; color:#000; margin-bottom:8px;"><?= formatPrice($totalRevenue) ?></div>
                    <div style="font-size:12px; color:#9ca3af;">Month: <?= formatPrice($thisMonthRevenue) ?></div>
                </div>

                <div style="background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:24px;">
                    <div style="font-size:11px; color:#6b7280; font-weight:600; letter-spacing:0.5px; text-transform:uppercase; margin-bottom:12px;">Engagement</div>
                    <div style="font-size:32px; font-weight:700; color:#000; margin-bottom:8px;"><?= $totalLikes + $totalWishlist ?></div>
                    <div style="font-size:12px; color:#9ca3af;"><?= $totalLikes ?> likes · <?= $totalWishlist ?> saves</div>
                </div>

                <div style="background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:24px;">
                    <div style="font-size:11px; color:#6b7280; font-weight:600; letter-spacing:0.5px; text-transform:uppercase; margin-bottom:12px;">Customer Rating</div>
                    <div style="font-size:32px; font-weight:700; color:#000; margin-bottom:8px;"><?= number_format($avgRating, 1) ?></div>
                    <div style="font-size:12px; color:#9ca3af;">Out of 5 stars</div>
                </div>

                <div style="background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:24px;">
                    <div style="font-size:11px; color:#6b7280; font-weight:600; letter-spacing:0.5px; text-transform:uppercase; margin-bottom:12px;">Total Orders</div>
                    <div style="font-size:32px; font-weight:700; color:#000; margin-bottom:8px;"><?= $totalOrders ?></div>
                    <div style="font-size:12px; color:#9ca3af;">All time</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <section style="margin-bottom:40px;">
                <div style="margin-bottom:24px;">
                    <h2 style="font-size:14px; font-weight:700; color:#000; text-transform:uppercase; letter-spacing:0.5px; margin:0;">Actions</h2>
                </div>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(120px, 1fr)); gap:12px;">
                    <a href="<?= BASE_URL ?>/dashboard/product_form.php" style="display:block; padding:14px 20px; border:1px solid #e5e7eb; border-radius:6px; text-decoration:none; color:#374151; text-align:center; font-size:13px; font-weight:500; background:#fff; transition:all 0.15s ease; cursor:pointer;" onmouseover="this.style.backgroundColor='#f9fafb'; this.style.borderColor='#d1d5db';" onmouseout="this.style.backgroundColor='#fff'; this.style.borderColor='#e5e7eb';">
                        New Product
                    </a>
                    <a href="<?= BASE_URL ?>/dashboard/products.php" style="display:block; padding:14px 20px; border:1px solid #e5e7eb; border-radius:6px; text-decoration:none; color:#374151; text-align:center; font-size:13px; font-weight:500; background:#fff; transition:all 0.15s ease; cursor:pointer;" onmouseover="this.style.backgroundColor='#f9fafb'; this.style.borderColor='#d1d5db';" onmouseout="this.style.backgroundColor='#fff'; this.style.borderColor='#e5e7eb';">
                        Products
                    </a>
                    <a href="<?= BASE_URL ?>/dashboard/orders.php" style="display:block; padding:14px 20px; border:1px solid #e5e7eb; border-radius:6px; text-decoration:none; color:#374151; text-align:center; font-size:13px; font-weight:500; background:#fff; transition:all 0.15s ease; cursor:pointer;" onmouseover="this.style.backgroundColor='#f9fafb'; this.style.borderColor='#d1d5db';" onmouseout="this.style.backgroundColor='#fff'; this.style.borderColor='#e5e7eb';">
                        Orders
                    </a>
                    <a href="<?= BASE_URL ?>/dashboard/promotions.php" style="display:block; padding:14px 20px; border:1px solid #e5e7eb; border-radius:6px; text-decoration:none; color:#374151; text-align:center; font-size:13px; font-weight:500; background:#fff; transition:all 0.15s ease; cursor:pointer;" onmouseover="this.style.backgroundColor='#f9fafb'; this.style.borderColor='#d1d5db';" onmouseout="this.style.backgroundColor='#fff'; this.style.borderColor='#e5e7eb';">
                        Promotions
                    </a>
                </div>
            </section>

            <!-- Recent Orders Section -->
            <section>
                <div style="margin-bottom:24px;">
                    <h2 style="font-size:14px; font-weight:700; color:#000; text-transform:uppercase; letter-spacing:0.5px; margin:0;">Recent Orders</h2>
                </div>
                <div style="background:#fff; border:1px solid #e5e7eb; border-radius:8px; overflow:hidden;">
                    <table style="width:100%; border-collapse:collapse;">
                        <thead style="background:#f9fafb; border-bottom:1px solid #e5e7eb;">
                            <tr>
                                <th style="padding:14px 20px; text-align:left; font-weight:600; font-size:11px; color:#6b7280; text-transform:uppercase; letter-spacing:0.3px;">Order ID</th>
                                <th style="padding:14px 20px; text-align:left; font-weight:600; font-size:11px; color:#6b7280; text-transform:uppercase; letter-spacing:0.3px;">Customer</th>
                                <th style="padding:14px 20px; text-align:center; font-weight:600; font-size:11px; color:#6b7280; text-transform:uppercase; letter-spacing:0.3px;">Items</th>
                                <th style="padding:14px 20px; text-align:right; font-weight:600; font-size:11px; color:#6b7280; text-transform:uppercase; letter-spacing:0.3px;">Amount</th>
                                <th style="padding:14px 20px; text-align:center; font-weight:600; font-size:11px; color:#6b7280; text-transform:uppercase; letter-spacing:0.3px;">Status</th>
                                <th style="padding:14px 20px; text-align:left; font-weight:600; font-size:11px; color:#6b7280; text-transform:uppercase; letter-spacing:0.3px;">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentOrders)): ?>
                                <?php foreach ($recentOrders as $order): ?>
                                    <?php
                                    $statusMap = [
                                        'pending' => ['bg' => '#fef2f2', 'color' => '#991b1b', 'text' => 'Pending'],
                                        'confirmed' => ['bg' => '#f0f9ff', 'color' => '#1e40af', 'text' => 'Confirmed'],
                                        'shipped' => ['bg' => '#f0fdfa', 'color' => '#134e4a', 'text' => 'Shipped'],
                                        'delivered' => ['bg' => '#ecfdf5', 'color' => '#065f46', 'text' => 'Delivered'],
                                        'cancelled' => ['bg' => '#fef2f2', 'color' => '#991b1b', 'text' => 'Cancelled']
                                    ];
                                    $status = $statusMap[$order['status']] ?? $statusMap['pending'];
                                    ?>
                                    <tr style="border-bottom:1px solid #e5e7eb; transition:background 0.15s ease;" onmouseover="this.style.backgroundColor='#fafbfc';" onmouseout="this.style.backgroundColor='transparent';">
                                        <td style="padding:14px 20px;">
                                            <a href="<?= BASE_URL ?>/orders/detail.php?id=<?= $order['id'] ?>" style="color:#2563eb; text-decoration:none; font-weight:600; font-size:13px;">#<?= $order['id'] ?></a>
                                        </td>
                                        <td style="padding:14px 20px; color:#374151; font-size:13px;"><?= sanitize($order['customer_name']) ?></td>
                                        <td style="padding:14px 20px; text-align:center; color:#6b7280; font-size:13px;"><?= $order['item_count'] ?></td>
                                        <td style="padding:14px 20px; text-align:right; color:#000; font-weight:600; font-size:13px;"><?= formatPrice($order['total']) ?></td>
                                        <td style="padding:14px 20px; text-align:center;">
                                            <span style="display:inline-block; padding:4px 10px; border-radius:4px; font-size:11px; font-weight:600; background:<?= $status['bg'] ?>; color:<?= $status['color'] ?>;">
                                                <?= $status['text'] ?>
                                            </span>
                                        </td>
                                        <td style="padding:14px 20px; color:#6b7280; font-size:13px;"><?= date('M d, Y', strtotime($order['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="padding:32px 20px; text-align:center; color:#9ca3af; font-size:13px;">
                                        No orders yet
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Top Products Section with Like & Wishlist -->
            <section>
                <h2 style="font-size: 1.3rem; font-weight: 700; margin-bottom: var(--space-lg); color: var(--text-primary);">Your Top Products</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: var(--space-lg);">
                    <?php if (!empty($topProducts)): ?>
                        <?php foreach ($topProducts as $product): ?>
                            <div class="vendor-product-card">
                                <!-- Product Image Section -->
                                <div class="vendor-product-image">
                                    <img src="<?= getImageUrl($product['image']) ?>" 
                                         alt="<?= sanitize($product['name']) ?>"
                                         onerror="this.style.display='none';">
                                    <div class="vendor-product-overlay">
                                        <button class="vendor-action-btn like-btn" data-product-id="<?= $product['id'] ?>" title="Like Product">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                                        </button>
                                        <button class="vendor-action-btn wishlist-btn" data-product-id="<?= $product['id'] ?>" title="Add to Wishlist">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- Product Content -->
                                <div class="vendor-product-content">
                                    <h3 class="vendor-product-name">
                                        <a href="<?= BASE_URL ?>/products/detail.php?slug=<?= $product['slug'] ?>" 
                                           style="color: var(--text-primary); text-decoration: none;">
                                            <?= sanitize($product['name']) ?>
                                        </a>
                                    </h3>

                                    <div class="vendor-product-stats">
                                        <div class="vendor-stat-item">
                                            <span class="vendor-stat-value"><?= formatPrice($product['price']) ?></span>
                                            <span>Price</span>
                                        </div>
                                        <div class="vendor-stat-item">
                                            <span class="vendor-stat-value"><?= $product['stock'] ?></span>
                                            <span>In Stock</span>
                                        </div>
                                        <div class="vendor-stat-item">
                                            <span class="vendor-stat-value"><?= $product['total_sold'] ?? 0 ?></span>
                                            <span>Sold</span>
                                        </div>
                                        <div class="vendor-stat-item">
                                            <span class="vendor-stat-value"><?= formatPrice($product['revenue'] ?? 0) ?></span>
                                            <span>Revenue</span>
                                        </div>
                                    </div>

                                    <div class="vendor-engagement-row">
                                        <div class="engagement-item">
                                            <span class="engagement-count"><?= $product['like_count'] ?></span>
                                            <span>Likes</span>
                                        </div>
                                        <div class="engagement-item">
                                            <span class="engagement-count"><?= $product['wishlist_count'] ?></span>
                                            <span>Saved</span>
                                        </div>
                                        <div class="engagement-item">
                                            <span class="engagement-count"><?= $product['review_count'] ?></span>
                                            <span>Reviews</span>
                                        </div>
                                        <div class="engagement-item">
                                            <span class="engagement-count"><?= number_format($product['avg_rating'] ?? 0, 1) ?></span>
                                            <span>★ Rating</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="grid-column: 1 / -1; text-align: center; padding: var(--space-3xl); color: var(--text-muted);">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom: var(--space-lg); opacity: 0.5;">
                                <box x="3" y="3" width="18" height="18" rx="2" ry="2"/><path d="M9 11l3 3L22 4"/>
                            </svg>
                            <p style="font-size: 1rem;">No products yet. <a href="<?= BASE_URL ?>/dashboard/product_form.php" style="color: var(--accent);">Create one now</a></p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>

    <script>
    /**
     * Vendor Dashboard Interactions
     */
    document.addEventListener('DOMContentLoaded', () => {
        initProductInteractions();
        initSidebarToggle();
    });

    function initProductInteractions() {
        // Like button interactions
        document.querySelectorAll('.like-btn').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.preventDefault();
                const productId = btn.dataset.productId;
                await toggleLike(productId, btn);
            });
        });

        // Wishlist button interactions
        document.querySelectorAll('.wishlist-btn').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.preventDefault();
                const productId = btn.dataset.productId;
                await toggleWishlist(productId, btn);
            });
        });
    }

    async function toggleLike(productId, btn) {
        try {
            const response = await fetch('<?= BASE_URL ?>/api/likes.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'toggle',
                    product_id: productId
                })
            });

            const data = await response.json();
            if (data.success) {
                btn.classList.toggle('active');
                // Update the like count in the adjacent engagement-item
                const card = btn.closest('.vendor-product-card');
                const likeCount = card.querySelector('.engagement-count');
                if (likeCount && likeCount.parentElement.querySelector('span:last-child').textContent.includes('Likes')) {
                    likeCount.textContent = data.total_likes || '0';
                }
                showNotification('Like updated', 'success');
            }
        } catch (error) {
            console.error('Error toggling like:', error);
            showNotification('Error updating like', 'error');
        }
    }

    async function toggleWishlist(productId, btn) {
        try {
            const response = await fetch('<?= BASE_URL ?>/api/wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'toggle',
                    product_id: productId
                })
            });

            const data = await response.json();
            if (data.success) {
                btn.classList.toggle('active', data.is_saved);
                // Update the wishlist count
                const card = btn.closest('.vendor-product-card');
                const engagementItems = card.querySelectorAll('.engagement-count');
                if (engagementItems.length > 1) {
                    const wishlistCount = engagementItems[1];
                    wishlistCount.textContent = data.is_saved ? 
                        (parseInt(wishlistCount.textContent) + 1) :
                        (parseInt(wishlistCount.textContent) - 1);
                }
                const message = data.is_saved ? 'Added to wishlist' : 'Removed from wishlist';
                showNotification(message, 'success');
            }
        } catch (error) {
            console.error('Error toggling wishlist:', error);
            showNotification('Error updating wishlist', 'error');
        }
    }

    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 20px;
            background: ${type === 'success' ? 'var(--success)' : 'var(--danger)'};
            color: white;
            border-radius: var(--radius-md);
            font-size: 0.9rem;
            font-weight: 500;
            z-index: 9999;
            animation: slideIn 0.3s ease;
        `;
        notification.textContent = message;
        document.body.appendChild(notification);
        setTimeout(() => notification.remove(), 3000);
    }

    function initSidebarToggle() {
        const toggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('dashSidebar');
        if (toggle && sidebar) {
            toggle.addEventListener('click', () => {
                sidebar.style.transform = sidebar.style.transform === 'translateX(-100%)' ? 'translateX(0)' : 'translateX(-100%)';
            });
        }
    }
    </script>

    <style>
        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @media (max-width: 768px) {
            .dash-sidebar {
                transform: translateX(-100%);
            }

            .dash-stats-grid {
                grid-template-columns: 1fr!important;
            }
        }
    </style>
    <script src="<?= ASSETS_URL ?>/js/dashboard.js"></script>
</body>
</html>
