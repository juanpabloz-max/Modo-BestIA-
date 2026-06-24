<?php
require_once __DIR__ . '/helpers.php';
start_session_once();
header('Content-Type: application/json');

$id  = $_GET['id'] ?? null;
$qty = isset($_GET['qty']) ? (int)$_GET['qty'] : 0;

if (!$id || !isset($_SESSION['cart'][$id])) {
    echo json_encode(['ok' => false, 'message' => 'Producto no encontrado']);
    exit;
}

if ($qty <= 0) {
    unset($_SESSION['cart'][$id]);
} else {
    $_SESSION['cart'][$id]['qty'] = $qty;
}

$totalItems = array_sum(array_column($_SESSION['cart'], 'qty'));
echo json_encode(['ok' => true, 'items' => $totalItems]);