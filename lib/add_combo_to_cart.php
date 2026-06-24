<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/database.php';
start_session_once();
header('Content-Type: application/json');

$combo_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$combo_id) { echo json_encode(['ok' => false]); exit; }

$pdo = getPDO();

// Traemos el combo
$stmt = $pdo->prepare("SELECT * FROM combos WHERE id = ? AND active = 1 LIMIT 1");
$stmt->execute([$combo_id]);
$combo = $stmt->fetch();
if (!$combo) { echo json_encode(['ok' => false]); exit; }

// Traemos los productos del combo
$stmt = $pdo->prepare("
    SELECT p.id, p.name, p.price, p.image 
    FROM combo_products cp 
    JOIN products p ON p.id = cp.product_id 
    WHERE cp.combo_id = ?
");
$stmt->execute([$combo_id]);
$products = $stmt->fetchAll();

// Calculamos precio con descuento
$total_original = array_sum(array_column($products, 'price'));
$discount       = $combo['discount_percent'];
$total_final    = round($total_original * (1 - $discount / 100), 2);

// Nombres de productos incluidos
$names = implode(' + ', array_column($products, 'name'));

// Imagen del primer producto
$image = $products[0]['image'] ?? '';

// Clave única para el combo en el carrito
$cart_key = 'combo_' . $combo_id;

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

if (!isset($_SESSION['cart'][$cart_key])) {
    $_SESSION['cart'][$cart_key] = [
        'id'    => $cart_key,
        'name'  => '🔥 ' . $combo['name'] . ' (' . $names . ')',
        'price' => $total_final,
        'image' => $image,
        'qty'   => 1,
        'is_combo' => true,
    ];
} else {
    $_SESSION['cart'][$cart_key]['qty'] += 1;
}

$totalItems = array_sum(array_column($_SESSION['cart'], 'qty'));
echo json_encode(['ok' => true, 'items' => $totalItems]);