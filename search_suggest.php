<?php
/**
 * Live search for the header search box (assets/js/main.js, .nav-search).
 * GET ?q=word  ->  JSON { results: [ {name, category, price, image, url, in_stock} ], total: N }
 * Same matching as products.php (active products, name or description), names that start
 * with the word come first. Read-only and public, like the product list itself.
 */
require_once __DIR__ . '/includes/init.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$q = trim((string)($_GET['q'] ?? ''));
if (function_exists('mb_substr')) $q = mb_substr($q, 0, 100, 'UTF-8');
if ($q === '') { echo json_encode(['results' => [], 'total' => 0]); exit; }

// Escape LIKE wildcards so typing "%" or "_" searches for those characters literally.
$like = '%' . addcslashes($q, '%_\\') . '%';
$starts = addcslashes($q, '%_\\') . '%';

$where = "e.status = 'active' AND (e.name LIKE ? OR e.description LIKE ?)";
$st = $pdo->prepare("SELECT COUNT(*) FROM equipment e WHERE $where");
$st->execute([$like, $like]);
$total = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT e.equipment_id, e.name, e.price, e.image_url, e.stock_quantity, c.name AS category_name
                     FROM equipment e JOIN category c ON c.category_id = e.category_id
                     WHERE $where
                     ORDER BY (e.name LIKE ?) DESC, (e.name LIKE ?) DESC, e.name
                     LIMIT 6");
$st->execute([$like, $like, $starts, $like]);

$results = [];
foreach ($st->fetchAll() as $p) {
    $results[] = [
        'name'     => $p['name'],
        'category' => $p['category_name'],
        'price'    => peso($p['price']),
        'image'    => product_image($p['image_url']),
        'url'      => url('product.php?id=' . (int)$p['equipment_id']),
        'in_stock' => (int)$p['stock_quantity'] > 0,
    ];
}
echo json_encode(['results' => $results, 'total' => $total], JSON_UNESCAPED_UNICODE);
