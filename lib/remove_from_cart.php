<?php
require_once __DIR__ . '/helpers.php';
start_session_once();
header('Content-Type: application/json');

$id = $_GET['id'] ?? null;

if ($id !== null && isset($_SESSION['cart'][$id])) {
    if ($_SESSION['cart'][$id]['qty'] > 1) {
        $_SESSION['cart'][$id]['qty']--;
        $action = 'reduced';
    } else {
        unset($_SESSION['cart'][$id]);
        $action = 'removed';
    }

    echo json_encode([
        'ok'      => true,
        'action'  => $action,
        'message' => 'Carrito actualizado'
    ]);
    exit;
}

echo json_encode(['ok' => false, 'message' => 'Producto no encontrado']);