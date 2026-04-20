<?php
/**
 * CultureMarket LS — Product Likes API
 * Handle product likes/engagement metrics
 */
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$productId = intval($_POST['product_id'] ?? $_GET['product_id'] ?? 0);

if (!$productId) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid product ID']);
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = currentUserId();

try {
    if ($action === 'like') {
        // Add like
        $stmt = $db->prepare("INSERT IGNORE INTO product_likes (user_id, product_id) VALUES (?, ?)");
        $stmt->execute([$userId, $productId]);
        
        $countStmt = $db->prepare("SELECT COUNT(*) as total FROM product_likes WHERE product_id = ?");
        $countStmt->execute([$productId]);
        $count = $countStmt->fetch()['total'];
        
        echo json_encode(['success' => true, 'message' => 'Product liked', 'total_likes' => $count]);
    } elseif ($action === 'unlike') {
        // Remove like
        $stmt = $db->prepare("DELETE FROM product_likes WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        
        $countStmt = $db->prepare("SELECT COUNT(*) as total FROM product_likes WHERE product_id = ?");
        $countStmt->execute([$productId]);
        $count = $countStmt->fetch()['total'];
        
        echo json_encode(['success' => true, 'message' => 'Like removed', 'total_likes' => $count]);
    } elseif ($action === 'toggle') {
        // Toggle like
        $checkStmt = $db->prepare("SELECT id FROM product_likes WHERE user_id = ? AND product_id = ?");
        $checkStmt->execute([$userId, $productId]);
        $exists = $checkStmt->fetch();

        if ($exists) {
            $stmt = $db->prepare("DELETE FROM product_likes WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$userId, $productId]);
            $is_liked = false;
        } else {
            $stmt = $db->prepare("INSERT INTO product_likes (user_id, product_id) VALUES (?, ?)");
            $stmt->execute([$userId, $productId]);
            $is_liked = true;
        }
        
        $countStmt = $db->prepare("SELECT COUNT(*) as total FROM product_likes WHERE product_id = ?");
        $countStmt->execute([$productId]);
        $count = $countStmt->fetch()['total'];
        
        echo json_encode(['success' => true, 'is_liked' => $is_liked, 'total_likes' => $count]);
    } elseif ($action === 'check') {
        // Check if user likes product
        $stmt = $db->prepare("SELECT id FROM product_likes WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        $is_liked = (bool) $stmt->fetch();
        
        $countStmt = $db->prepare("SELECT COUNT(*) as total FROM product_likes WHERE product_id = ?");
        $countStmt->execute([$productId]);
        $count = $countStmt->fetch()['total'];
        
        echo json_encode(['is_liked' => $is_liked, 'total_likes' => $count]);
    } elseif ($action === 'count') {
        // Get like count for product
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM product_likes WHERE product_id = ?");
        $stmt->execute([$productId]);
        $count = $stmt->fetch()['total'];
        
        echo json_encode(['total_likes' => $count]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
