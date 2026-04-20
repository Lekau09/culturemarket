<?php
/**
 * CultureMarket LS — Vendor Registration/Edit Form
 * Admin interface to register and manage vendor accounts
 */
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$db = Database::getInstance()->getConnection();
$vendor = null;
$errors = [];
$vendorId = intval($_GET['id'] ?? 0);
$isEdit = $vendorId > 0;

// Fetch vendor if editing
if ($isEdit) {
    $stmt = $db->prepare("
        SELECT u.*, vi.commission_rate, vi.is_verified, vi.shop_description, vi.shop_banner
        FROM users u
        LEFT JOIN vendor_info vi ON u.id = vi.vendor_user_id
        WHERE u.id = ? AND u.role = 'vendor'
    ");
    $stmt->execute([$vendorId]);
    $vendor = $stmt->fetch();
    
    if (!$vendor) {
        setFlash('error', 'Vendor not found.');
        redirect(BASE_URL . '/dashboard/vendors.php');
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $commissionRate = floatval($_POST['commission_rate'] ?? 15.00);
    $shopDescription = trim($_POST['shop_description'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');
    
    // Validation
    if (empty($fullName)) $errors[] = 'Full name is required.';
    if (empty($email) || !isValidEmail($email)) $errors[] = 'Valid email is required.';
    if ($commissionRate < 0 || $commissionRate > 100) $errors[] = 'Commission rate must be between 0 and 100.';
    
    if (!$isEdit) {
        if (empty($password) || strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirmPassword) $errors[] = 'Passwords do not match.';
        
        // Check if email exists
        $checkStmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->fetchColumn()) {
            $errors[] = 'Email already exists.';
        }
    }
    
    if (empty($errors)) {
        try {
            if (!$isEdit) {
                // Create new vendor user
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("
                    INSERT INTO users (name, email, password, role, created_at)
                    VALUES (?, ?, ?, 'vendor', NOW())
                ");
                $stmt->execute([$fullName, $email, $passwordHash]);
                $newVendorId = $db->lastInsertId();
                
                // Create brand for vendor (required by vendor_info schema)
                $brandSlug = strtolower(str_replace(' ', '-', $fullName)) . '-' . time();
                $stmt = $db->prepare("
                    INSERT INTO brands (vendor_id, name, slug, created_at)
                    VALUES (?, ?, ?, NOW())
                ");
                $stmt->execute([$newVendorId, $fullName, $brandSlug]);
                $brandId = $db->lastInsertId();
                
                // Create vendor info
                $stmt = $db->prepare("
                    INSERT INTO vendor_info (brand_id, vendor_user_id, commission_rate, shop_description, created_at)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$brandId, $newVendorId, $commissionRate, $shopDescription]);
                
                // Send welcome email
                sendVendorWelcomeEmail($email, $fullName, $email, $password);
                
                setFlash('success', "Vendor '{$fullName}' registered successfully! Welcome email sent to {$email}");
                redirect(BASE_URL . '/dashboard/vendors.php');
            } else {
                // Update existing vendor
                $stmt = $db->prepare("
                    UPDATE users
                    SET name = ?, email = ?
                    WHERE id = ?
                ");
                $stmt->execute([$fullName, $email, $vendorId]);
                
                // Update vendor info
                $stmt = $db->prepare("
                    UPDATE vendor_info
                    SET commission_rate = ?, shop_description = ?
                    WHERE vendor_user_id = ?
                ");
                $stmt->execute([$commissionRate, $shopDescription, $vendorId]);
                
                setFlash('success', "Vendor updated successfully!");
                redirect(BASE_URL . '/dashboard/vendors.php');
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

$pageTitle = ($isEdit ? 'Edit Vendor' : 'Register Vendor') . ' — ' . SITE_NAME;
$extraCss = ['dashboard.css'];
include __DIR__ . '/../includes/header.php';
?>

<div class="dash-container">
    <header class="dash-header">
        <h1><?= $isEdit ? 'Edit Vendor' : 'Register New Vendor' ?></h1>
        <a href="<?= BASE_URL ?>/dashboard/vendors.php" class="btn btn-outline">Back to Vendors</a>
    </header>

    <div class="dash-content">
        <div style="max-width: 600px;">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" style="margin-bottom: 20px;">
                    <strong>Errors:</strong>
                    <ul style="margin: 10px 0 0 20px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?= sanitize($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" class="form-group" style="background: var(--bg-card); padding: 20px; border-radius: var(--radius-lg); border: 1px solid var(--border);">
                <div style="margin-bottom: 20px;">
                    <label for="full_name" class="form-label">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" class="form-input" 
                           value="<?= sanitize($vendor['name'] ?? $_POST['full_name'] ?? '') ?>" required>
                </div>

                <div style="margin-bottom: 20px;">
                    <label for="email" class="form-label">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-input" 
                           value="<?= sanitize($vendor['email'] ?? $_POST['email'] ?? '') ?>" required>
                </div>

                <?php if (!$isEdit): ?>
                    <div style="margin-bottom: 20px;">
                        <label for="password" class="form-label">Password *</label>
                        <input type="password" id="password" name="password" class="form-input" 
                               placeholder="Minimum 6 characters" required>
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label for="confirm_password" class="form-label">Confirm Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input" required>
                    </div>
                <?php endif; ?>

                <div style="margin-bottom: 20px;">
                    <label for="commission_rate" class="form-label">Commission Rate (%) *</label>
                    <input type="number" id="commission_rate" name="commission_rate" class="form-input" 
                           step="0.1" min="0" max="100"
                           value="<?= sanitize($vendor['commission_rate'] ?? $_POST['commission_rate'] ?? '15') ?>" required>
                    <small style="color: var(--text-muted);">Percentage of order value taken as commission (default 15%)</small>
                </div>

                <div style="margin-bottom: 20px;">
                    <label for="shop_description" class="form-label">Shop Description</label>
                    <textarea id="shop_description" name="shop_description" class="form-input" rows="4" 
                              placeholder="Brief description of the vendor's shop and products"><?= sanitize($vendor['shop_description'] ?? $_POST['shop_description'] ?? '') ?></textarea>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <?= $isEdit ? 'Update Vendor' : 'Register Vendor' ?>
                    </button>
                    <a href="<?= BASE_URL ?>/dashboard/vendors.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>

            <?php if ($isEdit): ?>
                <div style="margin-top: 30px; padding: 15px; background: #f0f4ff; border-radius: var(--radius-lg); border-left: 4px solid var(--primary);">
                    <p style="margin: 0; color: var(--text-muted); font-size: 14px;">
                        <strong>Note:</strong> To change the vendor's password, they can use the "Forgot Password" feature on the login page.
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
