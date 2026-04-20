<?php
/**
 * CultureMarket LS — Promo Code API (AJAX)
 */
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$code = strtoupper(trim($input['code'] ?? ''));

if (empty($code)) {
    echo json_encode(['valid' => false, 'message' => 'Please enter a promo code']);
    exit;
}

$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT * FROM promotions 
    WHERE code = ? AND active = 1 
    AND (expires_at IS NULL OR expires_at >= CURDATE())
    AND (max_uses IS NULL OR used_count < max_uses)
");
$stmt->execute([$code]);
$promo = $stmt->fetch();

if ($promo) {
    // Check min order
    $cartTotal = getCartTotal();
    if ($cartTotal < $promo['min_order']) {
        echo json_encode([
            'valid' => false,
            'message' => "Minimum order of " . formatPrice($promo['min_order']) . " required for this code"
        ]);
        exit;
    }

    // Store in session
    $_SESSION['promo_code'] = $promo['code'];
    $_SESSION['promo_discount'] = $promo['discount_percent'];

    echo json_encode([
        'valid' => true,
        'discount' => $promo['discount_percent'],
        'code' => $promo['code']
    ]);
} else {
    // Clear any existing promo
    unset($_SESSION['promo_code'], $_SESSION['promo_discount']);
    echo json_encode(['valid' => false, 'message' => 'Invalid or expired promo code']);
}
