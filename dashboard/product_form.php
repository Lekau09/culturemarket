<?php
/**
 * CultureMarket LS — Add/Edit Product Form
 */
require_once __DIR__ . '/../includes/functions.php';

requireAdminOrVendor();

$db = Database::getInstance()->getConnection();
$isVendor = isVendor();
$vendorId = $isVendor ? currentUserId() : null;

// Check if editing
$editId = intval($_GET['id'] ?? 0);
$product = null;
$isEdit = false;

if ($editId) {
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$editId]);
    $product = $stmt->fetch();
    if (!$product) {
        setFlash('error', 'Product not found.');
        redirect(BASE_URL . '/dashboard/products.php');
    }
    
    // Verify vendor owns this product
    if ($isVendor && $product['vendor_id'] != $vendorId) {
        setFlash('error', 'Access denied. You can only edit your own products.');
        redirect(BASE_URL . '/dashboard/products.php');
    }
    
    $isEdit = true;
}

// Get brands and categories
$brands = $db->query("SELECT * FROM brands ORDER BY name")->fetchAll();
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $slug = sanitizeSlug($name);
    $description = sanitize($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $comparePrice = $_POST['compare_price'] ? floatval($_POST['compare_price']) : null;
    $stock = intval($_POST['stock'] ?? 0);
    
    // Handle brand - either get existing or create new
    $brandId = null;
    $brandInput = sanitize($_POST['brand_name'] ?? '');
    if (!empty($brandInput)) {
        $brandStmt = $db->prepare("SELECT id FROM brands WHERE name = ?");
        $brandStmt->execute([$brandInput]);
        $existingBrand = $brandStmt->fetch();
        
        if ($existingBrand) {
            $brandId = $existingBrand['id'];
        } else {
            // Create new brand
            $brandSlug = sanitizeSlug($brandInput);
            try {
                $insertBrand = $db->prepare("INSERT INTO brands (name, slug, description, logo) VALUES (?, ?, ?, ?)");
                $insertBrand->execute([$brandInput, $brandSlug, '', '']);
                $brandId = $db->lastInsertId();
            } catch (PDOException $e) {
                $brandStmt2 = $db->prepare("SELECT id FROM brands WHERE name = ?");
                $brandStmt2->execute([$brandInput]);
                $brand2 = $brandStmt2->fetch();
                $brandId = $brand2 ? $brand2['id'] : null;
            }
        }
    }
    
    $categoryId = intval($_POST['category_id'] ?? 0) ?: null;
    $status = $_POST['status'] ?? 'active';
    $featured = isset($_POST['featured']) ? 1 : 0;

    if (empty($name) || $price <= 0) {
        $error = 'Product name and valid price are required.';
    } else {
        // Handle image upload
        $imagePath = $product['image'] ?? '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = ROOT_PATH . '/uploads/products/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = $slug . '-' . time() . '.' . $ext;
            $dest = $uploadDir . $filename;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $imagePath = 'products/' . $filename;
            }
        }

        // Make slug unique
        if (!$isEdit || $slug !== $product['slug']) {
            $slugCheck = $db->prepare("SELECT id FROM products WHERE slug = ? AND id != ?");
            $slugCheck->execute([$slug, $editId]);
            if ($slugCheck->fetch()) {
                $slug .= '-' . time();
            }
        } else {
            $slug = $product['slug'];
        }

        try {
            if ($isEdit) {
                $stmt = $db->prepare("
                    UPDATE products SET name=?, slug=?, description=?, price=?, compare_price=?, stock=?, 
                    brand_id=?, category_id=?, status=?, featured=?, image=? WHERE id=?
                ");
                $stmt->execute([$name, $slug, $description, $price, $comparePrice, $stock, $brandId, $categoryId, $status, $featured, $imagePath, $editId]);
                setFlash('success', 'Product updated successfully!');
            } else {
                // For new products, set vendor_id if user is vendor
                $vendorToUse = $isVendor ? $vendorId : null;
                $stmt = $db->prepare("
                    INSERT INTO products (name, slug, description, price, compare_price, stock, brand_id, category_id, status, featured, image, vendor_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $slug, $description, $price, $comparePrice, $stock, $brandId, $categoryId, $status, $featured, $imagePath, $vendorToUse]);
                setFlash('success', 'Product created successfully!');
            }
            redirect(BASE_URL . '/dashboard/products.php');
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

$pageTitle = ($isEdit ? 'Edit Product' : 'Add Product') . ' — Admin Dashboard';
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
                <h1><?= $isEdit ? 'Edit Product' : 'Add Product' ?></h1>
            </div>
            <div class="dash-header-right">
                <a href="<?= BASE_URL ?>/dashboard/products.php" class="btn btn-ghost btn-sm">← Back to Products</a>
            </div>
        </header>

        <div class="dash-content">
            <div class="dash-card" style="max-width:800px;">
                <div style="padding:var(--space-xl);">
                    <?php if ($error): ?>
                        <div class="flash-message flash-error" style="position:static; animation:none; margin-bottom:var(--space-lg);">
                            <span class="flash-icon"><?= getSvgIcon('close', 18) ?></span>
                            <span class="flash-text"><?= sanitize($error) ?></span>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label class="form-label" for="name">Product Name *</label>
                            <input type="text" id="name" name="name" class="form-input" required
                                   value="<?= sanitize($product['name'] ?? $_POST['name'] ?? '') ?>">
                        </div>

                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label" for="brand_name">Brand</label>
                                <input type="text" id="brand_name" name="brand_name" class="form-input" placeholder="Type brand name..." 
                                       list="brand-list" value="<?= ($product['brand_id'] && isset($brands)) ? (array_reduce($brands, function($c, $b) use ($product) { return $b['id'] == $product['brand_id'] ? $b['name'] : $c; }, '')) : '' ?>">
                                <datalist id="brand-list">
                                    <?php foreach ($brands as $brand): ?>
                                        <option value="<?= sanitize($brand['name']) ?>">
                                    <?php endforeach; ?>
                                </datalist>
                                <p class="form-hint" style="margin-top:8px; font-size:0.85rem; color:#999;">Type to search or create new brand</p>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="category_id">Category</label>
                                <select id="category_id" name="category_id" class="form-select">
                                    <option value="">— No Category —</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= ($product['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="description">Description</label>
                            <textarea id="description" name="description" class="form-textarea" rows="5"><?= sanitize($product['description'] ?? $_POST['description'] ?? '') ?></textarea>
                        </div>

                        <div class="grid-3">
                            <div class="form-group">
                                <label class="form-label" for="price">Price (M) *</label>
                                <input type="number" id="price" name="price" class="form-input" step="0.01" min="0" required
                                       value="<?= $product['price'] ?? $_POST['price'] ?? '' ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="compare_price">Compare Price (M)</label>
                                <input type="number" id="compare_price" name="compare_price" class="form-input" step="0.01" min="0"
                                       value="<?= $product['compare_price'] ?? $_POST['compare_price'] ?? '' ?>">
                                <p class="form-hint">Original price for showing discount</p>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="stock">Stock Quantity *</label>
                                <input type="number" id="stock" name="stock" class="form-input" min="0" required
                                       value="<?= $product['stock'] ?? $_POST['stock'] ?? '0' ?>">
                            </div>
                        </div>

                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label" for="status">Status</label>
                                <select id="status" name="status" class="form-select">
                                    <option value="active" <?= ($product['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="draft" <?= ($product['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                                    <option value="out_of_stock" <?= ($product['status'] ?? '') === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">&nbsp;</label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="featured" value="1" <?= ($product['featured'] ?? 0) ? 'checked' : '' ?>>
                                    <span>Featured product (shown on home page)</span>
                                </label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="productImage">Product Image</label>
                            <input type="file" id="productImage" name="image" accept="image/*" class="form-input">
                            <div id="imagePreview" class="mt-md">
                                <?php if ($isEdit && $product['image']): ?>
                                    <img src="<?= getImageUrl($product['image']) ?>" style="max-width:200px; border-radius:8px;"
                                         onerror="this.style.display='none';">
                                <?php endif; ?>
                            </div>
                        </div>

                        <div style="display:flex; gap:var(--space-md); margin-top:var(--space-xl);">
                            <button type="submit" class="btn btn-primary btn-lg"><?= $isEdit ? 'Update Product' : 'Add Product' ?></button>
                            <a href="<?= BASE_URL ?>/dashboard/products.php" class="btn btn-ghost btn-lg">Cancel</a>
                        </div>
                    </form>
                </div>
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
