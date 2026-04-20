<?php
/**
 * CultureMarket LS — Process Order
 */
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . '/checkout/');

$db = Database::getInstance()->getConnection();

// Get cart items
$stmt = $db->prepare("
    SELECT c.*, p.price, p.stock, p.name
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->execute([currentUserId()]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    setFlash('error', 'Your cart is empty.');
    redirect(BASE_URL . '/products/');
}

// Validate
$deliveryMethod = $_POST['delivery_method'] ?? 'local_delivery';
$paymentMethod = $_POST['payment_method'] ?? 'cod';
$shippingAddress = sanitize($_POST['shipping_address'] ?? '');
$shippingCity = sanitize($_POST['shipping_city'] ?? '');
$phone = sanitize($_POST['phone'] ?? '');
$notes = sanitize($_POST['notes'] ?? '');

// Calculate totals
$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$deliveryFees = [
    'pickup' => DELIVERY_FEE_PICKUP,
    'local_delivery' => DELIVERY_FEE_LOCAL,
    'courier' => DELIVERY_FEE_COURIER,
];
$deliveryFee = $deliveryFees[$deliveryMethod] ?? DELIVERY_FEE_LOCAL;

// Apply promo
$discount = 0;
$promoCode = $_SESSION['promo_code'] ?? null;
$promoDiscount = $_SESSION['promo_discount'] ?? 0;
if ($promoCode) {
    $discount = $subtotal * ($promoDiscount / 100);

    // Update promo used count
    $updatePromo = $db->prepare("UPDATE promotions SET used_count = used_count + 1 WHERE code = ?");
    $updatePromo->execute([$promoCode]);
}

$total = $subtotal - $discount + $deliveryFee;

try {
    $db->beginTransaction();

    // Create order
    $orderStmt = $db->prepare("
        INSERT INTO orders (user_id, status, delivery_method, payment_method, subtotal, delivery_fee, discount, total, shipping_address, shipping_city, phone, notes, promo_code)
        VALUES (?, 'pending', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $orderStmt->execute([
        currentUserId(), $deliveryMethod, $paymentMethod,
        $subtotal, $deliveryFee, $discount, $total,
        $shippingAddress, $shippingCity, $phone, $notes, $promoCode
    ]);
    $orderId = $db->lastInsertId();

    // Create order items
    $itemStmt = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
    $updateStock = $db->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");

    foreach ($cartItems as $item) {
        $itemSubtotal = $item['price'] * $item['quantity'];
        $itemStmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price'], $itemSubtotal]);

        // Decrease stock
        $updateStock->execute([$item['quantity'], $item['product_id'], $item['quantity']]);
    }

    // Clear cart
    $clearCart = $db->prepare("DELETE FROM cart WHERE user_id = ?");
    $clearCart->execute([currentUserId()]);

    // Clear promo session
    unset($_SESSION['promo_code'], $_SESSION['promo_discount']);

    $db->commit();

    // Redirect to confirmation
    redirect(BASE_URL . '/orders/confirmation.php?id=' . $orderId);

} catch (Exception $e) {
    $db->rollBack();
    setFlash('error', 'Failed to place order. Please try again. ' . $e->getMessage());
    redirect(BASE_URL . '/checkout/');
}
