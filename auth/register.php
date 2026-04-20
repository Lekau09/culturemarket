<?php
/**
 * CultureMarket LS — Registration Page
 */
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) redirect(BASE_URL . '/');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $db = Database::getInstance()->getConnection();

        // Check if email exists
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'customer')");
            $stmt->execute([$name, $email, $phone, $hash]);

            $userId = $db->lastInsertId();

            // Auto-login
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = 'customer';

            // Transfer guest cart
            $sessionId = session_id();
            $transferStmt = $db->prepare("UPDATE cart SET user_id = ?, session_id = NULL WHERE session_id = ?");
            $transferStmt->execute([$userId, $sessionId]);

            setFlash('success', 'Welcome to CultureMarket LS, ' . $name . '! Your account has been created.');
            redirect(BASE_URL . '/');
        }
    }
}

$pageTitle = 'Create Account — ' . SITE_NAME;
include __DIR__ . '/../includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <a href="<?= BASE_URL ?>/" class="navbar-brand" style="justify-content:center; margin-bottom:var(--space-lg);">
                <span class="brand-icon"><?= getSvgIcon('mountain', 24) ?></span>
                <span class="brand-text">Culture<span class="brand-accent">Market</span> <sup>LS</sup></span>
            </a>
            <h1>Create Account</h1>
            <p>Join the Basotho fashion marketplace</p>
        </div>

        <?php if ($error): ?>
            <div class="flash-message flash-error" style="position:static; animation:none; margin-bottom:var(--space-lg);">
                <span class="flash-icon"><?= getSvgIcon('close', 18) ?></span>
                <span class="flash-text"><?= sanitize($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label class="form-label" for="name">Full Name *</label>
                <input type="text" id="name" name="name" class="form-input" placeholder="e.g. Lineo Moshoeshoe" 
                       value="<?= sanitize($_POST['name'] ?? '') ?>" required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email Address *</label>
                <input type="email" id="email" name="email" class="form-input" placeholder="you@example.com" 
                       value="<?= sanitize($_POST['email'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" class="form-input" placeholder="+266 5800 0000" 
                       value="<?= sanitize($_POST['phone'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password *</label>
                <input type="password" id="password" name="password" class="form-input" placeholder="At least 6 characters" required>
                <p class="form-hint">Must be at least 6 characters</p>
            </div>

            <div class="form-group">
                <label class="form-label" for="confirm_password">Confirm Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Re-enter your password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">Create Account</button>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="<?= BASE_URL ?>/auth/login.php">Sign In</a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
