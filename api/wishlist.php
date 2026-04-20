<?php
/**
 * CultureMarket LS — Wishlist API
 * Handle adding/removing products from user wishlist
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
    if ($action === 'add') {
        // Add to wishlist
        $stmt = $db->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $stmt->execute([$userId, $productId]);
        echo json_encode(['success' => true, 'message' => 'Added to wishlist', 'action' => 'added']);
    } elseif ($action === 'remove') {
        // Remove from wishlist
        $stmt = $db->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        echo json_encode(['success' => true, 'message' => 'Removed from wishlist', 'action' => 'removed']);
    } elseif ($action === 'toggle') {
        // Toggle wishlist status
        $checkStmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
        $checkStmt->execute([$userId, $productId]);
        $exists = $checkStmt->fetch();

        if ($exists) {
            $stmt = $db->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$userId, $productId]);
            echo json_encode(['success' => true, 'message' => 'Removed from wishlist', 'action' => 'removed', 'is_saved' => false]);
        } else {
            $stmt = $db->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
            $stmt->execute([$userId, $productId]);
            echo json_encode(['success' => true, 'message' => 'Added to wishlist', 'action' => 'added', 'is_saved' => true]);
        }
    } elseif ($action === 'check') {
        // Check if product is in wishlist
        $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        $exists = (bool) $stmt->fetch();
        echo json_encode(['is_saved' => $exists]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
