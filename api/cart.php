<?php
/**
 * CultureMarket LS — Cart API (AJAX)
 */
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$db = Database::getInstance()->getConnection();

switch ($action) {
    case 'add':
        $productId = intval($input['product_id'] ?? 0);
        $quantity = max(1, intval($input['quantity'] ?? 1));

        // Check product exists and has stock
        $product = $db->prepare("SELECT * FROM products WHERE id = ? AND status = 'active'");
        $product->execute([$productId]);
        $p = $product->fetch();

        if (!$p) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }

        if ($p['stock'] < $quantity) {
            echo json_encode(['success' => false, 'message' => 'Not enough stock available']);
            exit;
        }

        // Check if already in cart
        if (isLoggedIn()) {
            $check = $db->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
            $check->execute([currentUserId(), $productId]);
        } else {
            $check = $db->prepare("SELECT * FROM cart WHERE session_id = ? AND product_id = ?");
            $check->execute([session_id(), $productId]);
        }

        $existing = $check->fetch();

        if ($existing) {
            $newQty = $existing['quantity'] + $quantity;
            if ($newQty > $p['stock']) $newQty = $p['stock'];
            $update = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $update->execute([$newQty, $existing['id']]);
        } else {
            if (isLoggedIn()) {
                $insert = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $insert->execute([currentUserId(), $productId, $quantity]);
            } else {
                $insert = $db->prepare("INSERT INTO cart (session_id, product_id, quantity) VALUES (?, ?, ?)");
                $insert->execute([session_id(), $productId, $quantity]);
            }
        }

        echo json_encode([
            'success' => true,
            'message' => 'Added to cart!',
            'cart_count' => getCartCount()
        ]);
        break;

    case 'increase':
        $cartId = intval($input['cart_id'] ?? 0);
        $item = $db->prepare("SELECT c.*, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.id = ?");
        $item->execute([$cartId]);
        $row = $item->fetch();

        if ($row && $row['quantity'] < $row['stock']) {
            $db->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id = ?")->execute([$cartId]);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Maximum stock reached']);
        }
        break;

    case 'decrease':
        $cartId = intval($input['cart_id'] ?? 0);
        $item = $db->prepare("SELECT * FROM cart WHERE id = ?");
        $item->execute([$cartId]);
        $row = $item->fetch();

        if ($row && $row['quantity'] > 1) {
            $db->prepare("UPDATE cart SET quantity = quantity - 1 WHERE id = ?")->execute([$cartId]);
            echo json_encode(['success' => true]);
        } elseif ($row) {
            $db->prepare("DELETE FROM cart WHERE id = ?")->execute([$cartId]);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Item not found']);
        }
        break;

    case 'remove':
        $cartId = intval($input['cart_id'] ?? 0);
        $db->prepare("DELETE FROM cart WHERE id = ?")->execute([$cartId]);
        echo json_encode(['success' => true, 'message' => 'Item removed']);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
