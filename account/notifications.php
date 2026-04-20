<?php
/**
 * CultureMarket LS — Notifications Center
 */
require_once dirname(__DIR__) . '/includes/functions.php';

requireLogin();

$userId = currentUserId();
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$notifications = getUserNotifications($userId, $perPage, $offset);

// Mark all as read if viewing page
if (!empty($notifications)) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
}

$pageTitle = 'Notifications — ' . SITE_NAME;
include dirname(__DIR__) . '/includes/header.php';
?>

<section class="section" style="padding-top:var(--space-lg);">
    <div class="container" style="max-width:700px;">
        <h1>Notifications</h1>

        <?php if (empty($notifications)): ?>
            <div class="empty-state" style="padding:var(--space-4xl) var(--space-lg); text-align:center;">
                <div class="empty-state-icon" style="color:var(--text-muted); margin-bottom:var(--space-lg);">
                    <svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                </div>
                <h3>No notifications yet</h3>
                <p style="color:var(--text-secondary);">Your notifications will appear here</p>
            </div>
        <?php else: ?>
            <div style="background:var(--bg-card); border-radius:var(--radius-lg);">
                <?php foreach ($notifications as $notif): ?>
                    <div class="notification-item" style="padding:var(--space-lg); border-bottom:1px solid var(--border); display:flex; gap:var(--space-md);">
                        <div style="flex:1;">
                            <h4 style="margin:0 0 var(--space-xs) 0; font-weight:600; color:var(--text-primary);">
                                <?= sanitize($notif['title']) ?>
                            </h4>
                            <p style="margin:0 0 var(--space-sm) 0; color:var(--text-secondary); font-size:0.9rem;">
                                <?= sanitize($notif['message']) ?>
                            </p>
                            <small style="color:var(--text-muted);">
                                <?= date('M d, Y \a\t h:i A', strtotime($notif['created_at'])) ?>
                            </small>
                        </div>
                        <div style="display:flex; gap:var(--space-sm); align-items:flex-start;">
                            <?php if ($notif['type'] === 'order_status'): ?>
                                <a href="<?= BASE_URL ?>/orders/detail.php?id=<?= $notif['related_id'] ?>" 
                                   class="btn btn-sm btn-outline">View Order</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
