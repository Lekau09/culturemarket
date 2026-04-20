<?php
/**
 * CultureMarket LS — Orders API (AJAX - Status Update)
 */
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isAdmin() && !isVendor()) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$orderId = intval($input['order_id'] ?? 0);
$status = $input['status'] ?? '';

$validStatuses = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];

if (!$orderId || !in_array($status, $validStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

$db = Database::getInstance()->getConnection();

// For vendors, verify they own this order
if (isVendor()) {
    $vendorId = currentUserId();
    $checkStmt = $db->prepare("SELECT o.id FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE o.id = ? AND p.vendor_id = ? LIMIT 1");
    $checkStmt->execute([$orderId, $vendorId]);
    if (!$checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }
}

// Get order customer ID before updating
$getOrderStmt = $db->prepare("SELECT user_id FROM orders WHERE id = ?");
$getOrderStmt->execute([$orderId]);
$order = $getOrderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

$stmt = $db->prepare("UPDATE orders SET status = ? WHERE id = ?");
$stmt->execute([$status, $orderId]);

// Create notification for customer
$statusDisplay = ucfirst($status);
$notificationTitle = "Order #{$orderId} {$statusDisplay}";
$notificationMessage = "Your order status has been updated to: {$statusDisplay}";
createNotification($order['user_id'], 'order_status', $notificationTitle, $notificationMessage, $orderId);

echo json_encode(['success' => true, 'message' => "Order #{$orderId} updated to {$status}"]);
