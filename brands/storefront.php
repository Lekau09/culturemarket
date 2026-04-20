<?php
/**
 * CultureMarket LS — Brand/Vendor Storefront Page
 */
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();

$brandSlug = $_GET['slug'] ?? '';
if (empty($brandSlug)) redirect(BASE_URL . '/products/');

// Fetch brand/vendor information
$brandStmt = $db->prepare("
    SELECT b.*, 
           COUNT(p.id) as product_count,
           COALESCE(AVG(r.rating), 0) as avg_rating
    FROM brands b
    LEFT JOIN products p ON p.brand_id = b.id AND p.status = 'active'
    LEFT JOIN reviews r ON r.product_id = p.id
    WHERE b.slug = ?
    GROUP BY b.id
");
$brandStmt->execute([$brandSlug]);
$brand = $brandStmt->fetch();

if (!$brand) {
    setFlash('error', 'Brand not found.');
    redirect(BASE_URL . '/products/');
}

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = PRODUCTS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// Fetch brand products
$stmt = $db->prepare("
    SELECT p.*, 
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.id) as review_count
    FROM products p
    LEFT JOIN reviews r ON r.product_id = p.id
    WHERE p.brand_id = ? AND p.status = 'active'
    GROUP BY p.id
    ORDER BY p.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$brand['id'], $perPage, $offset]);
$products = $stmt->fetchAll();

// Count total products
$countStmt = $db->prepare("SELECT COUNT(*) as total FROM products WHERE brand_id = ? AND status = 'active'");
$countStmt->execute([$brand['id']]);
$totalProducts = $countStmt->fetch()['total'];
$totalPages = ceil($totalProducts / $perPage);

$pageTitle = sanitize($brand['name']) . ' — Shop ' . SITE_NAME;
$pageDescription = 'Shop ' . sanitize($brand['name']) . ' on ' . SITE_NAME . '. ' . $totalProducts . ' authentic products.';
$extraCss = ['products.css'];
include __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <!-- Brand Header -->
        <div class="brand-header" style="background:var(--bg-secondary); border-radius:var(--radius-lg); padding:var(--space-2xl); margin-bottom:var(--space-2xl); text-align:center;">
            <?php if ($brand['logo']): ?>
                <img src="<?= getImageUrl($brand['logo']) ?>" alt="<?= sanitize($brand['name']) ?>" 
                     style="max-width:120px; height:auto; margin-bottom:var(--space-lg); border-radius:var(--radius-md);">
            <?php endif; ?>
            
            <h1 style="font-size:2.5rem; margin:0 0 var(--space-md) 0;"><?= sanitize($brand['name']) ?></h1>
            
            <?php if ($brand['description']): ?>
                <p style="font-size:1.05rem; color:var(--text-secondary); margin:0 0 var(--space-lg) 0;">
                    <?= sanitize($brand['description']) ?>
                </p>
            <?php endif; ?>
            
            <div style="display:flex; justify-content:center; gap:var(--space-2xl); font-size:0.95rem;">
                <div>
                    <span style="font-weight:600; font-size:1.3rem; color:var(--accent);"><?= $totalProducts ?></span>
                    <p style="margin:var(--space-xs) 0 0 0; color:var(--text-muted);">Products</p>
                </div>
                <?php if ($brand['avg_rating'] > 0): ?>
                    <div>
                        <span style="font-weight:600; font-size:1.3rem; color:var(--accent);"><?= number_format($brand['avg_rating'], 1) ?></span>
                        <p style="margin:var(--space-xs) 0 0 0; color:var(--text-muted);">Avg Rating</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Breadcrumb -->
        <div class="breadcrumb mb-xl">
            <a href="<?= BASE_URL ?>/">Home</a>
            <span class="separator">/</span>
            <a href="<?= BASE_URL ?>/products/">Shop</a>
            <span class="separator">/</span>
            <span><?= sanitize($brand['name']) ?></span>
        </div>

        <!-- Products -->
        <?php if (empty($products)): ?>
            <div class="empty-state" style="padding:var(--space-4xl) var(--space-lg); text-align:center;">
                <p class="text-muted">No products available from this brand.</p>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <a href="<?= BASE_URL ?>/products/detail.php?slug=<?= $product['slug'] ?>" class="product-card-link">
                            <div class="product-card-img-wrap">
                                <img src="<?= getImageUrl($product['image']) ?>" alt="<?= sanitize($product['name']) ?>" class="product-card-img"
                                     onerror="this.parentElement.style.background='linear-gradient(135deg, var(--primary), var(--primary-dark))'; this.style.display='none';">
                                <div class="product-card-badges">
                                    <?php if ($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                                        <span class="product-card-badge badge-sale">
                                            -<?= round((1 - $product['price'] / $product['compare_price']) * 100) ?>%
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                        <button class="product-card-quick-add" onclick="addToCart(<?= $product['id'] ?>)">Add to Cart</button>
                        <div class="product-card-info">
                            <div class="product-card-brand"><?= sanitize($brand['name']) ?></div>
                            <a href="<?= BASE_URL ?>/products/detail.php?slug=<?= $product['slug'] ?>">
                                <h3 class="product-card-name"><?= sanitize($product['name']) ?></h3>
                            </a>
                            <div class="product-card-price">
                                <span class="price-current"><?= formatPrice($product['price']) ?></span>
                                <?php if ($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                                    <span class="price-compare"><?= formatPrice($product['compare_price']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($product['avg_rating'] > 0): ?>
                                <div class="product-card-rating">
                                    <?= renderStars($product['avg_rating']) ?>
                                    <span class="text-muted">(<?= $product['review_count'] ?>)</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination" style="margin-top:var(--space-3xl);">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?slug=<?= $brandSlug ?>&page=<?= $i ?>" 
                           class="page-link <?= $i === $page ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
