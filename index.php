<?php
/**
 * CultureMarket LS — Home Page
 */
require_once __DIR__ . '/includes/functions.php';

$db = Database::getInstance()->getConnection();

// Fetch featured products
$featuredStmt = $db->query("
    SELECT p.*, b.name as brand_name, b.slug as brand_slug,
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.id) as review_count
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    LEFT JOIN reviews r ON r.product_id = p.id
    WHERE p.featured = 1 AND p.status = 'active'
    GROUP BY p.id
    ORDER BY p.created_at DESC
    LIMIT 8
");
$featured = $featuredStmt->fetchAll();

// Fetch categories with product count and first product image
$catStmt = $db->query("
    SELECT c.id, c.name, c.slug, c.description, 
           COUNT(DISTINCT p.id) as product_count,
           (SELECT image FROM products WHERE category_id = c.id AND status = 'active' ORDER BY created_at DESC LIMIT 1) as image
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id AND p.status = 'active'
    GROUP BY c.id
    ORDER BY c.id
");
$categories = $catStmt->fetchAll();

$pageTitle = 'CultureMarket LS — Authentic Basotho Fashion & Heritage Textiles';
$pageDescription = 'Discover authentic Basotho streetwear and heritage eco-textiles. The premier digital marketplace for local brands in Lesotho.';
include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
    <div class="container hero-content">
        <div class="hero-tag">
            <span style="display:inline-flex; align-items:center; gap:8px;"><?= getSvgIcon('mountain', 18) ?> Lesotho's Premier Cultural Marketplace</span>
        </div>
        <h1 class="hero-title">
            Authentic Basotho<br>
            <span>Fashion & Heritage</span>
        </h1>
        <p class="hero-desc">
            Discover premium traditional Basotho streetwear, heritage textiles, 
            and handcrafted artifacts from Lesotho's most talented local artisans and designers.
        </p>
        <div class="hero-actions">
            <a href="<?= BASE_URL ?>/products/" class="btn btn-accent btn-lg">
                Explore Collection
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>
            </a>
            <a href="<?= BASE_URL ?>/products/?category=limited-editions" class="btn btn-outline btn-lg" style="border-color:rgba(255,255,255,0.3);color:white;">
                Limited Editions
            </a>
        </div>
        <div class="hero-stats">
            <div>
                <div class="hero-stat-value">10+</div>
                <div class="hero-stat-label">Local Brands</div>
            </div>
            <div>
                <div class="hero-stat-value">500+</div>
                <div class="hero-stat-label">Products</div>
            </div>
            <div>
                <div class="hero-stat-value">5</div>
                <div class="hero-stat-label">Categories</div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="section">
    <div class="container">
        <h2 class="section-title">Shop by Category</h2>
        <p class="section-subtitle">Explore our curated collections celebrating Basotho culture and craftsmanship</p>

        <div class="category-grid">
            <?php foreach ($categories as $i => $cat): ?>
                <a href="<?= BASE_URL ?>/products/?category=<?= $cat['slug'] ?>" class="category-card animate-fade-in animate-delay-<?= $i + 1 ?>">
                    <img src="<?= getImageUrl($cat['image']) ?>" alt="<?= sanitize($cat['name']) ?>" class="category-card-img"
                         onerror="this.style.background='linear-gradient(135deg, var(--primary), var(--primary-dark))'; this.style.opacity='0.3';">
                    <div class="category-card-overlay">
                        <h3 class="category-card-name"><?= sanitize($cat['name']) ?></h3>
                        <span class="category-card-count"><?= $cat['product_count'] ?> Products</span>
                    </div>
                    <div class="category-card-arrow">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17 17 7M7 7h10v10"/></svg>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Products -->
<section class="section section-dark">
    <div class="container">
        <h2 class="section-title">Featured Products</h2>
        <p class="section-subtitle">Hand-picked pieces that define Basotho fashion and heritage</p>

        <div class="product-grid">
            <?php foreach ($featured as $product): ?>
                <div class="product-card">
                    <a href="<?= BASE_URL ?>/products/detail.php?slug=<?= $product['slug'] ?>" class="product-card-link">
                        <div class="product-card-img-wrap">
                            <img src="<?= getImageUrl($product['image']) ?>" alt="<?= sanitize($product['name']) ?>" class="product-card-img"
                                 onerror="this.parentElement.style.background='linear-gradient(135deg, #2d2d7a, #1a1a5e)'; this.style.display='none';">
                            <div class="product-card-badges">
                                <?php if ($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                                    <span class="product-card-badge badge-sale">
                                        -<?= round((1 - $product['price'] / $product['compare_price']) * 100) ?>%
                                    </span>
                                <?php endif; ?>
                                <?php if ($product['stock'] <= 10 && $product['stock'] > 0): ?>
                                    <span class="product-card-badge badge-limited">Limited</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                    <button class="product-card-quick-add" onclick="addToCart(<?= $product['id'] ?>)">
                        Add to Cart
                    </button>
                    <div class="product-card-info">
                        <a href="<?= BASE_URL ?>/brands/storefront.php?slug=<?= $product['brand_slug'] ?? '' ?>" class="product-card-brand" style="color:var(--accent); text-decoration:none; transition:color var(--transition-fast);">
                            <?= sanitize($product['brand_name'] ?? '') ?>
                        </a>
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

        <div class="text-center mt-2xl">
            <a href="<?= BASE_URL ?>/products/" class="btn btn-outline btn-lg">View All Products</a>
        </div>
    </div>
</section>

<!-- Why CultureMarket -->
<section class="section">
    <div class="container">
        <h2 class="section-title">Why CultureMarket LS?</h2>
        <p class="section-subtitle">More than a marketplace — a movement to celebrate and preserve Basotho culture</p>

        <div class="benefits-grid">
            <div class="benefit-card animate-fade-in animate-delay-1">
                <div class="benefit-icon"><?= getSvgIcon('palette', 32) ?></div>
                <h3 class="benefit-title">100% Authentic</h3>
                <p class="benefit-text">Every product is verified authentic, sourced directly from local Basotho designers and artisan producers.</p>
            </div>
            <div class="benefit-card animate-fade-in animate-delay-2">
                <div class="benefit-icon"><?= getSvgIcon('globe', 32) ?></div>
                <h3 class="benefit-title">Ship Worldwide</h3>
                <p class="benefit-text">Local delivery across Lesotho and South Africa, plus international courier to the UK, USA, and beyond.</p>
            </div>
            <div class="benefit-card animate-fade-in animate-delay-3">
                <div class="benefit-icon"><?= getSvgIcon('lock', 32) ?></div>
                <h3 class="benefit-title">Secure Shopping</h3>
                <p class="benefit-text">Safe checkout with M-Pesa, EcoCash, and Cash on Delivery options. Your data is always protected.</p>
            </div>
            <div class="benefit-card animate-fade-in animate-delay-4">
                <div class="benefit-icon"><?= getSvgIcon('recycle', 32) ?></div>
                <h3 class="benefit-title">Eco-Friendly</h3>
                <p class="benefit-text">Supporting sustainable fashion. Many of our products use eco-friendly materials and ethical production methods.</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA Banner -->
<section class="section" style="padding:0;">
    <div style="background: linear-gradient(135deg, var(--primary), var(--primary-dark)); padding: var(--space-4xl) 0; text-align:center; color:white;">
        <div class="container">
            <h2 style="font-size:2.2rem; color:white; margin-bottom:var(--space-md);">Join the Basotho Fashion Movement</h2>
            <p style="font-size:1.1rem; color:rgba(255,255,255,0.7); max-width:600px; margin:0 auto var(--space-xl);">
                Be the first to know about exclusive drops, cultural stories, and new collections from Lesotho's finest creators.
            </p>
            <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-accent btn-lg">Create Your Account</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
