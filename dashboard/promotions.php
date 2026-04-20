<?php
/**
 * CultureMarket LS — Admin Promotions Management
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
        $check = $db->prepare("SELECT id FROM promotions WHERE id = ? AND vendor_id = ?");
        $check->execute([$deleteId, $vendorId]);
        if (!$check->fetch()) {
            setFlash('error', 'Access denied. You can only delete your own promos.');
            redirect(BASE_URL . '/dashboard/promotions.php');
        }
    }
    
    $db->prepare("DELETE FROM promotions WHERE id = ?")->execute([$deleteId]);
    setFlash('success', 'Promotion deleted.');
    redirect(BASE_URL . '/dashboard/promotions.php');
}

// Handle toggle active
if (isset($_GET['toggle'])) {
    $toggleId = intval($_GET['toggle']);
    
    // Verify ownership if vendor
    if ($isVendor) {
        $check = $db->prepare("SELECT id FROM promotions WHERE id = ? AND vendor_id = ?");
        $check->execute([$toggleId, $vendorId]);
        if (!$check->fetch()) {
            setFlash('error', 'Access denied. You can only toggle your own promos.');
            redirect(BASE_URL . '/dashboard/promotions.php');
        }
    }
    
    $promo = $db->prepare("SELECT active FROM promotions WHERE id = ?");
    $promo->execute([$toggleId]);
    $current = $promo->fetchColumn();
    $db->prepare("UPDATE promotions SET active = ? WHERE id = ?")->execute([$current ? 0 : 1, $toggleId]);
    setFlash('success', 'Promotion status updated.');
    redirect(BASE_URL . '/dashboard/promotions.php');
}

// Handle create
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(sanitize($_POST['code'] ?? ''));
    $discountPercent = intval($_POST['discount_percent'] ?? 0);
    $minOrder = floatval($_POST['min_order'] ?? 0);
    $maxUses = !empty($_POST['max_uses']) ? intval($_POST['max_uses']) : null;
    $expiresAt = $_POST['expires_at'] ?? null;

    if (empty($code) || $discountPercent < 1 || $discountPercent > 99) {
        $error = 'Valid code and discount (1-99%) required.';
    } else {
        try {
            // For vendors, set vendor_id; for admins, use null
            $vendorToUse = $isVendor ? $vendorId : null;
            $stmt = $db->prepare("INSERT INTO promotions (code, discount_percent, min_order, max_uses, active, expires_at, vendor_id) VALUES (?, ?, ?, ?, 1, ?, ?)");
            $stmt->execute([$code, $discountPercent, $minOrder, $maxUses, $expiresAt ?: null, $vendorToUse]);
            setFlash('success', "Promo code \"{$code}\" created!");
            redirect(BASE_URL . '/dashboard/promotions.php');
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = 'A promo code with that name already exists.';
            } else {
                $error = 'Error creating promo: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all promos (filtered by vendor if applicable)
$where = '1=1';
$params = [];
if ($isVendor) {
    $where = 'vendor_id = ?';
    $params[] = $vendorId;
}
$stmt = $db->prepare("SELECT * FROM promotions WHERE {$where} ORDER BY created_at DESC");
$stmt->execute($params);
$promos = $stmt->fetchAll();

$pageTitle = 'Promotions — Admin Dashboard';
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
                <h1>Promotions</h1>
            </div>
        </header>

        <div class="dash-content">
            <div class="dash-grid-2">
                <!-- Create New Promo -->
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h3>Create Promo Code</h3>
                    </div>
                    <div style="padding:var(--space-lg);">
                        <?php if ($error): ?>
                            <div class="flash-message flash-error" style="position:static; animation:none; margin-bottom:var(--space-lg);">
                                <span class="flash-icon"><?= getSvgIcon('close', 18) ?></span>
                                <span class="flash-text"><?= sanitize($error) ?></span>
                            </div>
                        <?php endif; ?>

                        <form method="POST" id="promoForm">
                            <div class="form-group">
                                <label class="form-label" for="code">Promo Code *</label>
                                <input type="text" id="code" name="code" class="form-input" placeholder="e.g. SUMMER25" required
                                       style="text-transform:uppercase;" value="<?= sanitize($_POST['code'] ?? '') ?>">
                            </div>
                            <div class="grid-2">
                                <div class="form-group">
                                    <label class="form-label" for="discount_percent">Discount % *</label>
                                    <input type="number" id="discount_percent" name="discount_percent" class="form-input" min="1" max="99" required
                                           value="<?= $_POST['discount_percent'] ?? '' ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="min_order">Min Order (M)</label>
                                    <input type="number" id="min_order" name="min_order" class="form-input" step="0.01" min="0"
                                           value="<?= $_POST['min_order'] ?? '0' ?>">
                                </div>
                            </div>
                            <div class="grid-2">
                                <div class="form-group">
                                    <label class="form-label" for="max_uses">Max Uses</label>
                                    <input type="number" id="max_uses" name="max_uses" class="form-input" min="1" placeholder="Unlimited"
                                           value="<?= $_POST['max_uses'] ?? '' ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="expires_at">Expires</label>
                                    <input type="date" id="expires_at" name="expires_at" class="form-input"
                                           value="<?= $_POST['expires_at'] ?? '' ?>">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-accent btn-block">Create Promo Code</button>
                        </form>
                    </div>
                </div>

                <!-- Active Promos -->
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h3>All Promotions</h3>
                        <span class="text-muted"><?= count($promos) ?> total</span>
                    </div>
                    <div class="promos-list">
                        <?php if (empty($promos)): ?>
                            <p class="text-muted" style="padding:var(--space-xl); text-align:center;">No promo codes yet.</p>
                        <?php else: ?>
                            <?php foreach ($promos as $promo): ?>
                                <div class="promo-item <?= !$promo['active'] ? 'promo-inactive' : '' ?>">
                                    <div class="promo-main">
                                        <div class="promo-code-display"><?= sanitize($promo['code']) ?></div>
                                        <div class="promo-details">
                                            <span class="promo-discount"><?= $promo['discount_percent'] ?>% off</span>
                                            <?php if ($promo['min_order'] > 0): ?>
                                                <span>Min: <?= formatPrice($promo['min_order']) ?></span>
                                            <?php endif; ?>
                                            <span>Used: <?= $promo['used_count'] ?><?= $promo['max_uses'] ? "/{$promo['max_uses']}" : '' ?></span>
                                            <?php if ($promo['expires_at']): ?>
                                                <span class="<?= strtotime($promo['expires_at']) < time() ? 'text-danger' : '' ?>">
                                                    Exp: <?= formatDate($promo['expires_at']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="promo-actions">
                                        <a href="<?= BASE_URL ?>/dashboard/promotions.php?toggle=<?= $promo['id'] ?>" class="action-btn action-toggle" title="Toggle active">
                                            <?php if ($promo['active']): ?>
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <?php else: ?>
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                            <?php endif; ?>
                                        </a>
                                        <a href="<?= BASE_URL ?>/dashboard/promotions.php?delete=<?= $promo['id'] ?>" class="action-btn action-delete delete-btn" title="Delete">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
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
