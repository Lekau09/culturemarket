<?php
/**
 * CultureMarket LS — Search API (AJAX)
 */
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$query = $_GET['q'] ?? '';
if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

$db = Database::getInstance()->getConnection();
$searchTerm = "%{$query}%";

$stmt = $db->prepare("
    SELECT p.name, p.slug, p.price, p.image
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE p.status = 'active' AND (p.name LIKE ? OR p.description LIKE ? OR b.name LIKE ?)
    ORDER BY p.featured DESC, p.name ASC
    LIMIT 8
");
$stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
$results = $stmt->fetchAll();

echo json_encode($results);
