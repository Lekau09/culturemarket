<?php
/**
 * CultureMarket LS — Wishlist Page
 */
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$db = Database::getInstance()->getConnection();
$userId = currentUserId();

// Get user's wishlist
$wishlist = getUserWishlist($userId);

$pageTitle = 'My Wishlist — ' . SITE_NAME;
$extraCss = ['products.css'];
include __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:var(--space-lg);">
    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb mb-xl">
            <a href="<?= BASE_URL ?>/">Home</a>
            <span class="separator">/</span>
            <span>My Wishlist</span>
        </div>

        <h1>My Wishlist</h1>
        <p style="color:var(--text-secondary); margin-bottom:var(--space-xl);">Items you've saved for later</p>

        <?php if (empty($wishlist)): ?>
            <div class="empty-state" style="padding:var(--space-4xl) var(--space-lg); text-align:center;">
                <div class="empty-state-icon" style="color:var(--text-muted); margin-bottom:var(--space-lg);">
                    <svg width="60" height="60" viewBox="0 0 24 24" fill="currentColor" opacity="0.3">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                    </svg>
                </div>
                <h3>Your wishlist is empty</h3>
                <p style="color:var(--text-secondary); margin:var(--space-md) 0;">Browse our products and save items you love to view later.</p>
                <a href="<?= BASE_URL ?>/products/" class="btn btn-primary" style="margin-top:var(--space-lg);">Continue Shopping</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($wishlist as $product): 
                    $likeCount = getProductLikeCount($product['id']);
                    $isLiked = isLoggedIn() ? isProductLikedByUser(currentUserId(), $product['id']) : false;
                ?>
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
                            <div class="product-card-brand"><?= sanitize($product['brand_name'] ?? '') ?></div>
                            <a href="<?= BASE_URL ?>/products/detail.php?slug=<?= $product['slug'] ?>">
                                <h3 class="product-card-name"><?= sanitize($product['name']) ?></h3>
                            </a>
                            <div class="product-card-price">
                                <span class="price-current"><?= formatPrice($product['price']) ?></span>
                                <?php if ($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                                    <span class="price-compare"><?= formatPrice($product['compare_price']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div style="display:flex; gap:var(--space-md); margin-top:var(--space-sm);align-items:center;">
                                <button onclick="toggleLike(<?= $product['id'] ?>, this)" class="btn btn-icon <?= $isLiked ? 'active' : '' ?>" 
                                    style="color:var(--danger); flex:1;" title="Like product">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                                    </svg>
                                    <span class="like-count" style="font-size:0.9rem; margin-left:4px;"><?= $likeCount ?></span>
                                </button>
                                <button onclick="toggleWishlist(<?= $product['id'] ?>, this)" class="btn btn-icon active" 
                                    style="color:var(--accent); flex:1;" title="Remove from wishlist">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
.product-card-img-wrap {
    position: relative;
    overflow: hidden;
    border-radius: var(--radius-md);
    background: var(--bg-secondary);
    aspect-ratio: 1;
    margin-bottom: var(--space-md);
}

.product-card-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform var(--transition-base);
}

.product-card-link:hover .product-card-img {
    transform: scale(1.05);
}

.btn-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    padding: 0;
    border-radius: var(--radius-full);
    border: 1px solid var(--border);
    background: var(--bg-card);
    cursor: pointer;
    transition: all var(--transition-fast);
    font-size: 1.1rem;
}

.btn-icon:hover {
    transform: scale(1.1);
}

.btn-icon.active {
    background: var(--accent-light);
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
