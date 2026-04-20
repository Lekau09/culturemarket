<?php
/**
 * CultureMarket LS — Helper Functions
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';

// ── Authentication ──────────────────────────────────

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isLoggedIn() && ($_SESSION['user_role'] ?? '') === 'admin';
}

function isVendor(): bool {
    return isLoggedIn() && ($_SESSION['user_role'] ?? '') === 'vendor';
}

function isCustomer(): bool {
    return isLoggedIn() && ($_SESSION['user_role'] ?? '') === 'customer';
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        setFlash('error', 'Please log in to continue.');
        redirect(BASE_URL . '/auth/login.php');
    }
}

function requireAdmin(): void {
    if (!isAdmin()) {
        setFlash('error', 'Access denied. Admin privileges required.');
        redirect(BASE_URL . '/index.php');
    }
}

function requireVendor(): void {
    if (!isVendor()) {
        setFlash('error', 'Access denied. Vendor privileges required.');
        redirect(BASE_URL . '/index.php');
    }
}

function requireAdminOrVendor(): void {
    if (!isAdmin() && !isVendor()) {
        setFlash('error', 'Access denied.');
        redirect(BASE_URL . '/index.php');
    }
}

function currentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

function currentUserName(): string {
    return $_SESSION['user_name'] ?? 'Guest';
}

function currentUserRole(): string {
    return $_SESSION['user_role'] ?? 'guest';
}

// ── Flash Messages ──────────────────────────────────

function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function displayFlash(): string {
    $flash = getFlash();
    if (!$flash) return '';

    $typeClass = match($flash['type']) {
        'success' => 'flash-success',
        'error'   => 'flash-error',
        'warning' => 'flash-warning',
        'info'    => 'flash-info',
        default   => 'flash-info',
    };

    $icon = match($flash['type']) {
        'success' => '<span style="display:inline-flex; align-items:center;">' . getSvgIcon('check', 16) . '</span>',
        'error'   => '<span style="display:inline-flex; align-items:center;">' . getSvgIcon('close', 16) . '</span>',
        'warning' => '<span style="display:inline-flex; align-items:center;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3.05h16.94a2 2 0 0 0 1.71-3.05L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></span>',
        'info'    => '<span style="display:inline-flex; align-items:center;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg></span>',
        default   => '<span style="display:inline-flex; align-items:center;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg></span>',
    };

    return "<div class='flash-message {$typeClass}' id='flashMessage'>
                <span class='flash-icon'>{$icon}</span>
                <span class='flash-text'>" . htmlspecialchars($flash['message']) . "</span>
                <button class='flash-close' onclick='this.parentElement.remove()'>×</button>
            </div>";
}

// ── Sanitization & Validation ───────────────────────

function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function sanitizeSlug(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9-]/', '-', $text);
    $text = preg_replace('/-+/', '-', $text);
    return trim($text, '-');
}

function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// ── Formatting ──────────────────────────────────────

function formatPrice(float $price): string {
    return CURRENCY . ' ' . number_format($price, 2);
}

function formatDate(string $date): string {
    return date('d M Y', strtotime($date));
}

function formatDateTime(string $datetime): string {
    return date('d M Y, H:i', strtotime($datetime));
}

function timeAgo(string $datetime): string {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}

// ── Navigation & Redirects ──────────────────────────

function redirect(string $url): void {
    header("Location: {$url}");
    exit;
}

function currentPage(): string {
    return basename($_SERVER['PHP_SELF'], '.php');
}

function isCurrentPage(string $page): bool {
    return str_contains($_SERVER['REQUEST_URI'], $page);
}

// ── Cart ────────────────────────────────────────────

function getCartCount(): int {
    $db = Database::getInstance()->getConnection();

    if (isLoggedIn()) {
        $stmt = $db->prepare("SELECT COALESCE(SUM(quantity), 0) as count FROM cart WHERE user_id = ?");
        $stmt->execute([currentUserId()]);
    } else {
        $sessionId = session_id();
        $stmt = $db->prepare("SELECT COALESCE(SUM(quantity), 0) as count FROM cart WHERE session_id = ?");
        $stmt->execute([$sessionId]);
    }

    return (int) $stmt->fetchColumn();
}

function getCartTotal(): float {
    $db = Database::getInstance()->getConnection();

    if (isLoggedIn()) {
        $stmt = $db->prepare("SELECT COALESCE(SUM(c.quantity * p.price), 0) FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
        $stmt->execute([currentUserId()]);
    } else {
        $sessionId = session_id();
        $stmt = $db->prepare("SELECT COALESCE(SUM(c.quantity * p.price), 0) FROM cart c JOIN products p ON c.product_id = p.id WHERE c.session_id = ?");
        $stmt->execute([$sessionId]);
    }

    return (float) $stmt->fetchColumn();
}

// ── Ratings ─────────────────────────────────────────

function renderStars(float $rating): string {
    $html = '<div class="stars">';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= floor($rating)) {
            $html .= '<span class="star filled">★</span>';
        } elseif ($i - 0.5 <= $rating) {
            $html .= '<span class="star half">★</span>';
        } else {
            $html .= '<span class="star empty">★</span>';
        }
    }
    $html .= '</div>';
    return $html;
}

// ── Status Badges ───────────────────────────────────

function orderStatusBadge(string $status): string {
    $class = match($status) {
        'pending'   => 'badge-warning',
        'confirmed' => 'badge-info',
        'shipped'   => 'badge-primary',
        'delivered' => 'badge-success',
        'cancelled' => 'badge-danger',
        default     => 'badge-secondary',
    };
    return "<span class='badge {$class}'>" . ucfirst($status) . "</span>";
}

function productStatusBadge(string $status): string {
    $class = match($status) {
        'active'       => 'badge-success',
        'draft'        => 'badge-warning',
        'out_of_stock' => 'badge-danger',
        default        => 'badge-secondary',
    };
    $label = match($status) {
        'out_of_stock' => 'Out of Stock',
        default        => ucfirst($status),
    };
    return "<span class='badge {$class}'>{$label}</span>";
}

// ── Image Handling ──────────────────────────────────

function getImageUrl(string $path): string {
    if (empty($path)) {
        return ASSETS_URL . '/images/placeholder.jpg';
    }
    // If already a full URL or absolute path, return as-is
    if (str_starts_with($path, 'http') || str_starts_with($path, '/')) {
        return $path;
    }
    // Product and upload images go to /uploads/ directory
    if (str_starts_with($path, 'products/') || str_starts_with($path, 'brands/')) {
        return BASE_URL . '/uploads/' . $path;
    }
    // Other images go to /assets/images/
    return ASSETS_URL . '/images/' . $path;
}

// ── Icon Helpers ────────────────────────────────────

function getSvgIcon(string $name, int $size = 24): string {
    $icons = [
        'mountain' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3l4 8 5-8M3 21h18"/></svg>',
        'search' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>',
        'check' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>',
        'close' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
        'package' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16.5 9.4l-7.51 3.22M6.5 4h11c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2h-11c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/></svg>',
        'palette' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="9" r="1"/><circle cx="20.27" cy="14.27" r="1"/><circle cx="19.16" cy="20.16" r="1"/><circle cx="14.22" cy="20.22" r="1"/><circle cx="9" cy="20" r="1"/><circle cx="4.57" cy="17.97" r="1"/><circle cx="3.46" cy="14.46" r="1"/><circle cx="5" cy="9" r="1.5"/><path d="M12 12c-4 0-7-1.5-7-5s3-5 7-5 7 1.5 7 5-3 5-7 5z"/></svg>',
        'globe' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
        'lock' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
        'recycle' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 0 18.8-4.3M22 12.5a10 10 0 0 0-18.8 4.2"/></svg>',
    ];
    return $icons[$name] ?? '';
}

// ── Misc ────────────────────────────────────────────

function generateOrderNumber(): string {
    return 'CM-' . strtoupper(substr(uniqid(), -8));
}

function truncateText(string $text, int $length = 100): string {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}

// ── Notification Helpers ────────────────────────────────

function createNotification(int $userId, string $type, string $title, string $message, ?int $relatedId = null): bool {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("INSERT INTO notifications (user_id, type, title, message, related_id) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$userId, $type, $title, $message, $relatedId]);
    } catch (PDOException $e) {
        return false;
    }
}

function getUserNotifications(int $userId, int $limit = 10, int $offset = 0): array {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$userId, $limit, $offset]);
        return $stmt->fetchAll() ?? [];
    } catch (PDOException $e) {
        return [];
    }
}

// ── Email Functions ────────────────────────────────────

function sendVendorWelcomeEmail(string $email, string $fullName, string $username, string $password): bool {
    $subject = 'Welcome to CultureMarket LS - Vendor Account';
    
    $message = "<html><body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>";
    $message .= "<div style='max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 5px; padding: 20px;'>";
    $message .= "<h2 style='color: #2d2d7a;'>Welcome to CultureMarket LS!</h2>";
    $message .= "<p>Dear " . htmlspecialchars($fullName) . ",</p>";
    $message .= "<p>Your vendor account has been created successfully. You can now log in to your dashboard using the credentials below:</p>";
    $message .= "<div style='background: #f5f5f5; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    $message .= "<p><strong>Dashboard URL:</strong> " . BASE_URL . "/dashboard/</p>";
    $message .= "<p><strong>Username:</strong> " . htmlspecialchars($username) . "</p>";
    $message .= "<p><strong>Password:</strong> " . htmlspecialchars($password) . "</p>";
    $message .= "</div>";
    $message .= "<p style='color: #e74c3c;'><strong>Important:</strong> Please change your password after your first login for security.</p>";
    $message .= "<p>If you have any questions, please contact our support team at " . SITE_EMAIL . "</p>";
    $message .= "<p style='margin-top: 30px; color: #666; font-size: 12px;'>Best regards,<br/>The CultureMarket LS Team</p>";
    $message .= "</div>";
    $message .= "</body></html>";
    
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . SITE_EMAIL . "\r\n";
    
    return mail($email, $subject, $message, $headers);
}

function getUnreadNotificationCount(int $userId): int {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        return (int) $stmt->fetch()['total'];
    } catch (PDOException $e) {
        return 0;
    }
}

// ── Wishlist Helpers ────────────────────────────────────

function isProductInWishlist(int $userId, int $productId): bool {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        return (bool) $stmt->fetch();
    } catch (PDOException $e) {
        return false;
    }
}

function getUserWishlist(int $userId): array {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT p.* FROM products p
            INNER JOIN wishlist w ON p.id = w.product_id
            WHERE w.user_id = ? AND p.status = 'active'
            ORDER BY w.created_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll() ?? [];
    } catch (PDOException $e) {
        return [];
    }
}

// ── Product Likes Helpers ───────────────────────────────

function getProductLikeCount(int $productId): int {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM product_likes WHERE product_id = ?");
        $stmt->execute([$productId]);
        return (int) $stmt->fetch()['total'];
    } catch (PDOException $e) {
        return 0;
    }
}

function isProductLikedByUser(int $userId, int $productId): bool {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT id FROM product_likes WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        return (bool) $stmt->fetch();
    } catch (PDOException $e) {
        return false;
    }
}
