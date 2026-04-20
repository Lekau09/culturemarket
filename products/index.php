<?php
/**
 * CultureMarket LS — Product Listing Page
 */
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();

// Get filter parameters
$categorySlug = $_GET['category'] ?? '';
$brandSlug = $_GET['brand'] ?? '';
$search = $_GET['q'] ?? '';
$sort = $_GET['sort'] ?? 'newest';
$minPrice = $_GET['min_price'] ?? '';
$maxPrice = $_GET['max_price'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = PRODUCTS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// Build query
$where = ["p.status = 'active'"];
$params = [];

if ($categorySlug) {
    $where[] = "c.slug = ?";
    $params[] = $categorySlug;
}

if ($brandSlug) {
    $where[] = "b.slug = ?";
    $params[] = $brandSlug;
}

if ($search) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ? OR b.name LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($minPrice !== '') {
    $where[] = "p.price >= ?";
    $params[] = (float) $minPrice;
}

if ($maxPrice !== '') {
    $where[] = "p.price <= ?";
    $params[] = (float) $maxPrice;
}

$whereClause = implode(' AND ', $where);

$orderBy = match($sort) {
    'price_low' => 'p.price ASC',
    'price_high' => 'p.price DESC',
    'name' => 'p.name ASC',
    'rating' => 'avg_rating DESC',
    default => 'p.created_at DESC',
};

// Count total
$countStmt = $db->prepare("
    SELECT COUNT(DISTINCT p.id)
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE {$whereClause}
");
$countStmt->execute($params);
$totalProducts = $countStmt->fetchColumn();
$totalPages = ceil($totalProducts / $perPage);

// Fetch products
$stmt = $db->prepare("
    SELECT p.*, b.name as brand_name, b.slug as brand_slug, c.name as category_name,
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.id) as review_count
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN reviews r ON r.product_id = p.id
    WHERE {$whereClause}
    GROUP BY p.id
    ORDER BY {$orderBy}
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$products = $stmt->fetchAll();

// Fetch categories for sidebar
$catStmt = $db->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id AND p.status = 'active'
    GROUP BY c.id
    ORDER BY c.name
");
$categories = $catStmt->fetchAll();

// Fetch brands for sidebar
$brandStmt = $db->query("
    SELECT b.*, COUNT(DISTINCT p.id) as product_count
    FROM brands b
    LEFT JOIN products p ON p.brand_id = b.id AND p.status = 'active'
    GROUP BY b.id
    ORDER BY b.name
");
$brands = $brandStmt->fetchAll();

// Page title
$categoryName = '';
if ($categorySlug) {
    foreach ($categories as $cat) {
        if ($cat['slug'] === $categorySlug) {
            $categoryName = $cat['name'];
            break;
        }
    }
}

$pageTitle = ($categoryName ?: ($search ? "Search: {$search}" : 'Shop All')) . ' — ' . SITE_NAME;
$extraCss = ['products.css'];
include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>/">Home</a>
            <span class="separator">/</span>
            <?php if ($categoryName): ?>
                <a href="<?= BASE_URL ?>/products/">Shop</a>
                <span class="separator">/</span>
                <span><?= sanitize($categoryName) ?></span>
            <?php elseif ($search): ?>
                <span>Search: "<?= sanitize($search) ?>"</span>
            <?php else: ?>
                <span>Shop All</span>
            <?php endif; ?>
        </div>
        <h1><?= $categoryName ?: ($search ? 'Search Results' : 'Shop All Products') ?></h1>
    </div>
</div>

<section class="section" style="padding-top:var(--space-xl);">
    <div class="container">
        <!-- Floating Filters Sidebar Overlay -->
        <aside class="shop-sidebar-overlay" id="shopSidebar">
            <div class="sidebar-overlay-header">
                <h3>Filters</h3>
                <button class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Close filters">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
                <div class="filter-section">
                    <h4 class="filter-heading">Categories</h4>
                    <ul class="filter-list">
                        <li>
                            <a href="<?= BASE_URL ?>/products/" class="filter-link <?= !$categorySlug ? 'active' : '' ?>">
                                All Products
                            </a>
                        </li>
                        <?php foreach ($categories as $cat): ?>
                            <li>
                                <a href="<?= BASE_URL ?>/products/?category=<?= $cat['slug'] ?>" 
                                   class="filter-link <?= $categorySlug === $cat['slug'] ? 'active' : '' ?>">
                                    <?= sanitize($cat['name']) ?>
                                    <span class="filter-count">(<?= $cat['product_count'] ?>)</span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="filter-section">
                    <h4 class="filter-heading">Brands</h4>
                    <ul class="filter-list">
                        <li>
                            <a href="<?= BASE_URL ?>/products/" class="filter-link <?= !$brandSlug ? 'active' : '' ?>">
                                All Brands
                            </a>
                        </li>
                        <?php foreach ($brands as $brand): ?>
                            <li>
                                <a href="<?= BASE_URL ?>/products/?brand=<?= $brand['slug'] ?>" 
                                   class="filter-link <?= $brandSlug === $brand['slug'] ? 'active' : '' ?>">
                                    <?= sanitize($brand['name']) ?>
                                    <span class="filter-count">(<?= $brand['product_count'] ?>)</span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="filter-section">
                    <h4 class="filter-heading">Price Range</h4>
                    <form method="GET" action="<?= BASE_URL ?>/products/">
                        <?php if ($categorySlug): ?>
                            <input type="hidden" name="category" value="<?= sanitize($categorySlug) ?>">
                        <?php endif; ?>
                        <?php if ($search): ?>
                            <input type="hidden" name="q" value="<?= sanitize($search) ?>">
                        <?php endif; ?>
                        <div class="price-range-inputs">
                            <input type="number" name="min_price" placeholder="Min" class="form-input" style="padding:8px 12px;" 
                                   value="<?= sanitize($minPrice) ?>">
                            <span style="color:var(--text-muted);">—</span>
                            <input type="number" name="max_price" placeholder="Max" class="form-input" style="padding:8px 12px;" 
                                   value="<?= sanitize($maxPrice) ?>">
                        </div>
                        <button type="submit" class="btn btn-outline btn-sm btn-block mt-md">Apply Filter</button>
                    </form>
                </div>
            </aside>
            <!-- Overlay Backdrop -->
            <div class="sidebar-overlay-backdrop" id="sidebarBackdrop"></div>

            <!-- Products Grid -->
            <div class="shop-main">
                <!-- Toolbar -->
                <div class="shop-toolbar">
                    <button class="toolbar-filters-btn" id="toolbarFiltersBtn" aria-label="Open filters">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                        </svg>
                        <span>Filters</span>
                    </button>
                    <p class="shop-count">
                        Showing <strong><?= count($products) ?></strong> of <strong><?= $totalProducts ?></strong> products
                    </p>
                    <div class="shop-sort">
                        <label>Sort by:</label>
                        <select class="form-select" style="width:auto; padding:8px 36px 8px 12px;" onchange="updateSort(this.value)">
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                            <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                            <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name A-Z</option>
                        </select>
                    </div>
                </div>

                <?php if (empty($products)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon" style="color:var(--text-muted);"><?= getSvgIcon('search', 40) ?></div>
                        <h3>No products found</h3>
                        <p>Try adjusting your filters or search terms.</p>
                        <a href="<?= BASE_URL ?>/products/" class="btn btn-primary">View All Products</a>
                    </div>
                <?php else: ?>
                    <div class="product-grid">
                        <?php foreach ($products as $product): ?>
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
                                <button class="product-card-quick-add" onclick="addToCart(<?= $product['id'] ?>)">Add to Cart</button>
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

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php
                            $queryParams = $_GET;
                            for ($i = 1; $i <= $totalPages; $i++):
                                $queryParams['page'] = $i;
                                $url = BASE_URL . '/products/?' . http_build_query($queryParams);
                            ?>
                                <a href="<?= $url ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
function updateSort(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', val);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

// Floating Sidebar Overlay Functionality
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('shopSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toolbarFiltersBtn = document.getElementById('toolbarFiltersBtn');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    
    if (!sidebar || !toolbarFiltersBtn) return;
    
    // Open sidebar
    function openSidebar() {
        sidebar.classList.add('active');
        backdrop.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    // Close sidebar
    function closeSidebar() {
        sidebar.classList.remove('active');
        backdrop.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    // Event listeners
    toolbarFiltersBtn.addEventListener('click', openSidebar);
    sidebarCloseBtn?.addEventListener('click', closeSidebar);
    backdrop.addEventListener('click', closeSidebar);
    
    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar.classList.contains('active')) {
            closeSidebar();
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
