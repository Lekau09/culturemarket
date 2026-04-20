<?php
/**
 * CultureMarket LS — Product Detail Page
 */
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();

$slug = $_GET['slug'] ?? '';
if (empty($slug)) redirect(BASE_URL . '/products/');

// Fetch product
$stmt = $db->prepare("
    SELECT p.*, b.name as brand_name, b.slug as brand_slug, c.name as category_name, c.slug as category_slug,
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.id) as review_count
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN reviews r ON r.product_id = p.id
    WHERE p.slug = ?
    GROUP BY p.id
");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('error', 'Product not found.');
    redirect(BASE_URL . '/products/');
}

// Fetch reviews
$reviewStmt = $db->prepare("
    SELECT r.*, u.name as user_name
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.product_id = ?
    ORDER BY r.created_at DESC
    LIMIT 10
");
$reviewStmt->execute([$product['id']]);
$reviews = $reviewStmt->fetchAll();

// Check if current user has reviewed
$hasReviewed = false;
if (isLoggedIn()) {
    $checkReview = $db->prepare("SELECT id FROM reviews WHERE user_id = ? AND product_id = ?");
    $checkReview->execute([currentUserId(), $product['id']]);
    $hasReviewed = (bool) $checkReview->fetch();
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    requireLogin();

    $rating = intval($_POST['rating'] ?? 0);
    $comment = sanitize($_POST['comment'] ?? '');

    if ($rating >= 1 && $rating <= 5) {
        try {
            $insertReview = $db->prepare("INSERT INTO reviews (user_id, product_id, rating, comment) VALUES (?, ?, ?, ?)");
            $insertReview->execute([currentUserId(), $product['id'], $rating, $comment]);
            setFlash('success', 'Thank you for your review!');
            redirect(BASE_URL . '/products/detail.php?slug=' . $slug);
        } catch (PDOException $e) {
            setFlash('error', 'You have already reviewed this product.');
        }
    } else {
        setFlash('error', 'Please select a rating (1-5 stars).');
    }
    redirect(BASE_URL . '/products/detail.php?slug=' . $slug);
}

// Related products
$relatedStmt = $db->prepare("
    SELECT p.*, b.name as brand_name
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE p.category_id = ? AND p.id != ? AND p.status = 'active'
    ORDER BY RAND()
    LIMIT 4
");
$relatedStmt->execute([$product['category_id'], $product['id']]);
$related = $relatedStmt->fetchAll();

$pageTitle = sanitize($product['name']) . ' — ' . SITE_NAME;
$pageDescription = truncateText($product['description'], 160);
$extraCss = ['products.css'];
include __DIR__ . '/../includes/header.php';
?>

<section class="section" style="padding-top:var(--space-lg);">
    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb mb-xl">
            <a href="<?= BASE_URL ?>/">Home</a>
            <span class="separator" style="color:var(--text-muted);">/</span>
            <a href="<?= BASE_URL ?>/products/">Shop</a>
            <?php if ($product['category_name']): ?>
                <span class="separator" style="color:var(--text-muted);">/</span>
                <a href="<?= BASE_URL ?>/products/?category=<?= $product['category_slug'] ?>"><?= sanitize($product['category_name']) ?></a>
            <?php endif; ?>
            <span class="separator" style="color:var(--text-muted);">/</span>
            <span style="color:var(--text-secondary);"><?= sanitize($product['name']) ?></span>
        </div>

        <div class="product-detail-layout">
            <!-- Product Image -->
            <div class="product-detail-image">
                <div class="product-detail-img-wrap">
                    <img src="<?= getImageUrl($product['image']) ?>" alt="<?= sanitize($product['name']) ?>" id="mainImage"
                         onerror="this.parentElement.style.background='linear-gradient(135deg, #2d2d7a, #1a1a5e)'; this.style.display='none';">
                    <?php if ($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                        <span class="detail-badge badge-sale">
                            -<?= round((1 - $product['price'] / $product['compare_price']) * 100) ?>% OFF
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Product Info -->
            <div class="product-detail-info">
                <?php if ($product['brand_name']): ?>
                    <p class="product-detail-brand"><?= sanitize($product['brand_name']) ?></p>
                <?php endif; ?>

                <h1 class="product-detail-name"><?= sanitize($product['name']) ?></h1>

                <?php if ($product['avg_rating'] > 0): ?>
                    <div class="product-detail-rating">
                        <?= renderStars($product['avg_rating']) ?>
                        <span class="rating-text"><?= number_format($product['avg_rating'], 1) ?></span>
                        <span class="text-muted">(<?= $product['review_count'] ?> review<?= $product['review_count'] !== 1 ? 's' : '' ?>)</span>
                    </div>
                <?php endif; ?>

                <div class="product-detail-price">
                    <span class="price-current" style="font-size:1.8rem;"><?= formatPrice($product['price']) ?></span>
                    <?php if ($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                        <span class="price-compare" style="font-size:1.1rem;"><?= formatPrice($product['compare_price']) ?></span>
                        <span class="price-discount">Save <?= formatPrice($product['compare_price'] - $product['price']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Stock Status -->
                <div class="product-stock mt-md">
                    <?php if ($product['stock'] > 10): ?>
                        <span class="badge badge-success">In Stock</span>
                    <?php elseif ($product['stock'] > 0): ?>
                        <span class="badge badge-warning">Only <?= $product['stock'] ?> left!</span>
                    <?php else: ?>
                        <span class="badge badge-danger">Out of Stock</span>
                    <?php endif; ?>
                </div>

                <!-- Description -->
                <div class="product-detail-desc mt-lg">
                    <p><?= nl2br(sanitize($product['description'])) ?></p>
                </div>

                <!-- Add to Cart -->
                <?php if ($product['stock'] > 0): ?>
                    <div class="product-detail-actions mt-xl">
                        <div class="quantity-selector">
                            <button class="qty-ctrl" onclick="changeQty(-1)">−</button>
                            <input type="number" id="productQty" value="1" min="1" max="<?= $product['stock'] ?>" class="qty-input" readonly>
                            <button class="qty-ctrl" onclick="changeQty(1)">+</button>
                        </div>
                        <button class="btn btn-accent btn-lg" onclick="addToCart(<?= $product['id'] ?>, parseInt(document.getElementById('productQty').value))" style="flex:1;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                            Add to Cart
                        </button>
                    </div>

                    <!-- Wishlist & Like Actions -->
                    <?php if (isLoggedIn()): 
                        $inWishlist = isProductInWishlist(currentUserId(), $product['id']);
                        $isLiked = isProductLikedByUser(currentUserId(), $product['id']);
                        $likeCount = getProductLikeCount($product['id']);
                    ?>
                        <div style="display:flex; gap:var(--space-md); margin-top:var(--space-lg);">
                            <button onclick="toggleWishlist(<?= $product['id'] ?>, this)" 
                                class="btn btn-outline <?= $inWishlist ? 'active' : '' ?>" 
                                style="flex:1; color:<?= $inWishlist ? 'var(--accent)' : 'var(--text-primary)' ?>;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="<?= $inWishlist ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2">
                                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                                </svg>
                                Save to Wishlist
                            </button>
                            <button onclick="toggleLike(<?= $product['id'] ?>, this)" 
                                class="btn btn-outline <?= $isLiked ? 'active' : '' ?>" 
                                style="flex:1; color:<?= $isLiked ? '#dc3545' : 'var(--text-primary)' ?>;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="<?= $isLiked ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2">
                                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                                </svg>
                                <span class="like-count"><?= $likeCount ?></span>
                            </button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Info badges -->
                <div class="product-info-badges mt-xl">
                    <div class="info-badge"><span>🚚</span> Free pickup in Maseru</div>
                    <div class="info-badge"><span><?= getSvgIcon('lock', 18) ?></span> Secure checkout</div>
                    <div class="info-badge"><span><?= getSvgIcon('globe', 18) ?></span> International shipping available</div>
                    <div class="info-badge"><span><?= getSvgIcon('recycle', 18) ?></span> Eco-friendly packaging</div>
                </div>
            </div>
        </div>

        <!-- Reviews Section -->
        <div class="reviews-section mt-2xl">
            <h2 class="section-title" style="text-align:left;">Customer Reviews</h2>

            <?php if (empty($reviews)): ?>
                <div class="empty-state" style="padding:var(--space-xl);">
                    <p class="text-muted">No reviews yet. Be the first to review this product!</p>
                </div>
            <?php else: ?>
                <div class="reviews-list">
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-card">
                            <div class="review-header">
                                <div class="review-user">
                                    <div class="user-avatar" style="width:36px;height:36px;font-size:0.75rem;">
                                        <?= strtoupper(substr($review['user_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <strong><?= sanitize($review['user_name']) ?></strong>
                                        <span class="text-muted" style="font-size:0.8rem;"> · <?= timeAgo($review['created_at']) ?></span>
                                    </div>
                                </div>
                                <?= renderStars($review['rating']) ?>
                            </div>
                            <?php if ($review['comment']): ?>
                                <p class="review-comment"><?= nl2br(sanitize($review['comment'])) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Write Review -->
            <?php if (isLoggedIn() && !$hasReviewed): ?>
                <div class="write-review mt-lg">
                    <h3>Write a Review</h3>
                    <form method="POST" action="" class="review-form mt-md">
                        <div class="form-group">
                            <label class="form-label">Your Rating</label>
                            <div class="star-rating-input">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" name="rating" value="<?= $i ?>" id="star<?= $i ?>" required>
                                    <label for="star<?= $i ?>">★</label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="comment">Your Review (optional)</label>
                            <textarea id="comment" name="comment" class="form-textarea" rows="4" placeholder="Share your experience with this product..."></textarea>
                        </div>
                        <button type="submit" name="submit_review" class="btn btn-primary">Submit Review</button>
                    </form>
                </div>
            <?php elseif (!isLoggedIn()): ?>
                <div class="mt-lg">
                    <p class="text-muted"><a href="<?= BASE_URL ?>/auth/login.php" style="color:var(--accent);">Log in</a> to write a review.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Related Products -->
        <?php if (!empty($related)): ?>
            <div class="related-products mt-2xl">
                <h2 class="section-title" style="text-align:left;">You May Also Like</h2>
                <div class="product-grid" style="margin-top:var(--space-lg);">
                    <?php foreach ($related as $rp): ?>
                        <div class="product-card">
                            <a href="<?= BASE_URL ?>/products/detail.php?slug=<?= $rp['slug'] ?>" class="product-card-link">
                                <div class="product-card-img-wrap">
                                    <img src="<?= getImageUrl($rp['image']) ?>" alt="<?= sanitize($rp['name']) ?>" class="product-card-img"
                                         onerror="this.parentElement.style.background='linear-gradient(135deg, #2d2d7a, #1a1a5e)'; this.style.display='none';">
                                </div>
                            </a>
                            <button class="product-card-quick-add" onclick="addToCart(<?= $rp['id'] ?>)">Add to Cart</button>
                            <div class="product-card-info">
                                <div class="product-card-brand"><?= sanitize($rp['brand_name'] ?? '') ?></div>
                                <a href="<?= BASE_URL ?>/products/detail.php?slug=<?= $rp['slug'] ?>">
                                    <h3 class="product-card-name"><?= sanitize($rp['name']) ?></h3>
                                </a>
                                <div class="product-card-price">
                                    <span class="price-current"><?= formatPrice($rp['price']) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
function changeQty(delta) {
    const input = document.getElementById('productQty');
    const newVal = parseInt(input.value) + delta;
    const max = parseInt(input.max);
    if (newVal >= 1 && newVal <= max) input.value = newVal;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
