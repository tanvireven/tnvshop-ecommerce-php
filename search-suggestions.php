<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=UTF-8');

$query = trim($_GET['q'] ?? '');

if (mb_strlen($query) < 1) {
    echo json_encode([
        'query'   => '',
        'results' => [],
    ]);
    exit;
}

$like   = '%' . $query . '%';
$prefix = $query . '%';

$stmt = $pdo->prepare(
    "SELECT p.id, p.name, p.slug, p.price, p.stock, p.image, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.status = 'active'
       AND (p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)
     ORDER BY
       CASE WHEN p.name LIKE ? THEN 0 ELSE 1 END,
       p.created_at DESC
     LIMIT 6"
);
$stmt->execute([$like, $like, $like, $prefix]);
$rows = $stmt->fetchAll();

$results = [];
foreach ($rows as $row) {
    $results[] = [
        'id'              => (int)$row['id'],
        'name'            => $row['name'],
        'category_name'   => $row['category_name'],
        'price_formatted' => formatPrice($row['price']),
        'stock'           => (int)$row['stock'],
        'image_url'       => getProductImageUrl($row['image']),
        'url'             => BASE_URL . '/product-details.php?slug=' . rawurlencode($row['slug']),
    ];
}

echo json_encode([
    'query'   => $query,
    'results' => $results,
]);