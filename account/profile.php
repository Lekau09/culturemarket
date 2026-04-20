<?php
/**
 * CultureMarket LS — Edit Profile
 */
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$db = Database::getInstance()->getConnection();

// Get current user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([currentUserId()]);
$user = $stmt->fetch();

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($name)) {
        $error = 'Name is required.';
    } else {
        // Update profile
        $updateStmt = $db->prepare("UPDATE users SET name = ?, phone = ?, address = ?, city = ? WHERE id = ?");
        $updateStmt->execute([$name, $phone, $address, $city, currentUserId()]);

        // Update password if provided
        if (!empty($newPassword)) {
            if (strlen($newPassword) < 6) {
                $error = 'New password must be at least 6 characters.';
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'Passwords do not match.';
            } else {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $passStmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $passStmt->execute([$hash, currentUserId()]);
            }
        }

        if (empty($error)) {
            // Update session name
            $_SESSION['user_name'] = $name;

            // Refresh user data
            $stmt->execute([currentUserId()]);
            $user = $stmt->fetch();

            $success = true;
            setFlash('success', 'Profile updated successfully!');
            redirect(BASE_URL . '/account/profile.php');
        }
    }
}

$pageTitle = 'Edit Profile — ' . SITE_NAME;
$extraCss = ['account.css'];
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>/">Home</a>
            <span class="separator">/</span>
            <a href="<?= BASE_URL ?>/account/">My Account</a>
            <span class="separator">/</span>
            <span>Edit Profile</span>
        </div>
        <h1>Edit Profile</h1>
    </div>
</div>

<section class="section" style="padding-top:var(--space-xl);">
    <div class="container" style="max-width:700px;">
        <div class="profile-card">
            <?php if ($error): ?>
                <div class="flash-message flash-error" style="position:static; animation:none; margin-bottom:var(--space-lg);">
                    <span class="flash-icon"><?= getSvgIcon('close', 18) ?></span>
                    <span class="flash-text"><?= sanitize($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="profile-section">
                    <h3 class="profile-section-title">Personal Information</h3>
                    <div class="form-group">
                        <label class="form-label" for="name">Full Name *</label>
                        <input type="text" id="name" name="name" class="form-input" value="<?= sanitize($user['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="email">Email Address</label>
                        <input type="email" class="form-input" value="<?= sanitize($user['email']) ?>" disabled>
                        <p class="form-hint">Email cannot be changed</p>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" class="form-input" placeholder="+266 5800 0000" value="<?= sanitize($user['phone'] ?? '') ?>">
                    </div>
                </div>

                <div class="profile-section">
                    <h3 class="profile-section-title">Delivery Address</h3>
                    <div class="form-group">
                        <label class="form-label" for="address">Street Address</label>
                        <input type="text" id="address" name="address" class="form-input" placeholder="123 Kingsway Road" value="<?= sanitize($user['address'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="city">City</label>
                        <input type="text" id="city" name="city" class="form-input" placeholder="Maseru" value="<?= sanitize($user['city'] ?? '') ?>">
                    </div>
                </div>

                <div class="profile-section">
                    <h3 class="profile-section-title">Change Password</h3>
                    <p class="text-muted" style="margin-bottom:var(--space-md); font-size:0.85rem;">Leave blank to keep your current password</p>
                    <div class="form-group">
                        <label class="form-label" for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-input" placeholder="At least 6 characters">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Re-enter new password">
                    </div>
                </div>

                <div style="display:flex; gap:var(--space-md); align-items:center;">
                    <button type="submit" class="btn btn-primary btn-lg">Save Changes</button>
                    <a href="<?= BASE_URL ?>/account/" class="btn btn-ghost">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
