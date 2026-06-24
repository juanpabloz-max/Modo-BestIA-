<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/database.php';

start_session_once();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) { echo json_encode(['ok'=>false]); exit; }
$pdo = getPDO();

$stmt = $pdo->prepare('SELECT id, name, price, image FROM products WHERE id = ?');
$stmt->execute([$id]);
$prod = $stmt->fetch();
if (!$prod) { echo json_encode(['ok'=>false]); exit; }

if (!isset($_SESSION['cart'])) $_SESSION['cart']=[];
if (!isset($_SESSION['cart'][$id])) {
    $_SESSION['cart'][$id] = ['id'=>$prod['id'],
    'name'=>$prod['name'],
    'price'=>$prod['price'],
    'image'=>$prod['image'],
    'qty'=>1];
} else {
    $_SESSION['cart'][$id]['qty'] += 1;
}
$totalItems = array_sum(array_column($_SESSION['cart'], 'qty'));
echo json_encode(['ok'=>true,'items'=>$totalItems]);
