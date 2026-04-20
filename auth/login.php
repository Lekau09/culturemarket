<?php
/**
 * CultureMarket LS — Login Page
 */
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) redirect(BASE_URL . '/');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];

            // Transfer guest cart to user cart
            $sessionId = session_id();
            $transferStmt = $db->prepare("UPDATE cart SET user_id = ?, session_id = NULL WHERE session_id = ?");
            $transferStmt->execute([$user['id'], $sessionId]);

            setFlash('success', 'Welcome back, ' . $user['name'] . '!');

            // Redirect based on role
            if ($user['role'] === 'vendor') {
                $redirect = BASE_URL . '/dashboard/vendor.php';
            } elseif ($user['role'] === 'admin') {
                $redirect = BASE_URL . '/dashboard/';
            } else {
                $redirect = $_SESSION['redirect_after_login'] ?? BASE_URL . '/';
            }
            unset($_SESSION['redirect_after_login']);
            redirect($redirect);
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Login — ' . SITE_NAME;
include __DIR__ . '/../includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <a href="<?= BASE_URL ?>/" class="navbar-brand" style="justify-content:center; margin-bottom:var(--space-lg);">
                <span class="brand-icon"><?= getSvgIcon('mountain', 24) ?></span>
                <span class="brand-text">Culture<span class="brand-accent">Market</span> <sup>LS</sup></span>
            </a>
            <h1>Welcome Back</h1>
            <p>Sign in to your account to continue shopping</p>
        </div>

        <?php if ($error): ?>
            <div class="flash-message flash-error" style="position:static; animation:none; margin-bottom:var(--space-lg);">
                <span class="flash-icon"><?= getSvgIcon('close', 18) ?></span>
                <span class="flash-text"><?= sanitize($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-input" placeholder="you@example.com" 
                       value="<?= sanitize($_POST['email'] ?? '') ?>" required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-input" placeholder="Enter your password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">Sign In</button>
        </form>

        <div class="auth-footer">
            Don't have an account? <a href="<?= BASE_URL ?>/auth/register.php">Sign Up</a>
        </div>

        <div style="margin-top:var(--space-lg); padding-top:var(--space-lg); border-top:1px solid var(--border); text-align:center;">
            <p style="font-size:0.8rem; color:var(--text-muted); margin-bottom:var(--space-sm);">Demo Credentials</p>
            <p style="font-size:0.8rem; color:var(--text-secondary);">
                Admin: admin@culturemarket.co.ls / admin123<br>
                Customer: lineo@gmail.com / customer123
            </p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
