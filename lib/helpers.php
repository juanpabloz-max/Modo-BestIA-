<?php
// lib/helpers.php
require_once __DIR__ . '/../config/config.php';
function start_session_once() {
    if (session_status() === PHP_SESSION_NONE) session_start();
}
function money_ar($value) {
    if (!is_numeric($value)) $value = 0;
    return '$ ' . number_format((float)$value, 2, ',', '.');
}
function base_url() {
    if (defined('BASE_URL') && BASE_URL !== '') return rtrim(BASE_URL, '/');
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = trim(dirname($_SERVER['SCRIPT_NAME']), '/');
    $dir = $dir ? '/' . $dir : '';
    return $protocol . $host . $dir;
}
function asset($path) {
    return base_url() . '/' . ltrim($path, '/');
}
function url($path) {
    return base_url() . '/' . ltrim($path, '/');
}
function total_cart_items() {
    start_session_once();
    if (!isset($_SESSION['cart'])) return 0;
    return array_sum(array_map(function($item){ return $item['qty'] ?? 0; }, $_SESSION['cart']));
}

function product_url($product) {
    return base_url() . '/product.php?id=' . $product['id'];
}