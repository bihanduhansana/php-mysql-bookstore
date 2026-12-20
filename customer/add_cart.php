<?php
require_once '../includes/config.php';

// Adding to the cart changes data, so it only accepts POST with a valid CSRF token.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . '/index.php');
csrf_check();

$product_id = (int)($_POST['product_id'] ?? 0);
$quantity   = max(1, (int)($_POST['quantity'] ?? 1));
$action     = ($_POST['action'] ?? 'cart') === 'buy' ? 'buy' : 'cart';
$back       = local_url($_POST['back'] ?? '', BASE_URL . '/customer/product.php?id=' . $product_id);

$product = $product_id ? db_one($conn, 'SELECT id, title, stock FROM products WHERE id = ?', 'i', $product_id) : null;
if (!$product || $product['stock'] < 1) {
    setFlash('error', 'That book is not available right now.');
    redirect(BASE_URL . '/index.php');
}

$already = cart_quantity($conn, $product_id);
$stored  = cart_add($conn, $product_id, $quantity);
if ($stored <= $already) {
    setFlash('error', 'You already have every available copy of "' . $product['title'] . '" in your cart.');
} elseif ($already + $quantity > $stored) {
    setFlash('success', 'Added to cart. Only ' . $stored . ' cop' . ($stored === 1 ? 'y is' : 'ies are') . ' in stock, so that is the most you can order.');
} else {
    setFlash('success', '"' . $product['title'] . '" added to cart.');
}
redirect($action === 'buy' ? BASE_URL . '/customer/cart.php' : $back);
