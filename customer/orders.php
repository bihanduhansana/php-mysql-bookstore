<?php
require_once '../includes/config.php';
requireCustomer(parse_url(BASE_URL, PHP_URL_PATH) . '/customer/orders.php');
$customer_id = (int)$_SESSION['customer_id'];

// Customers can cancel their own order while it is still pending. Stock goes back on the shelf.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    csrf_check();
    $r = set_order_status($conn, (int)$_POST['cancel_order'], 'cancelled', $customer_id);
    setFlash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Order cancelled.' : $r['error']);
    redirect(BASE_URL . '/customer/orders.php');
}

$orders = db_all($conn, 'SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC, id DESC', 'i', $customer_id);
$by_order = [];
foreach (db_all($conn,
    'SELECT oi.order_id, oi.quantity, oi.price, p.title FROM order_items oi
     JOIN products p ON p.id = oi.product_id JOIN orders o ON o.id = oi.order_id WHERE o.customer_id = ?', 'i', $customer_id) as $oi) {
    $by_order[$oi['order_id']][] = $oi;
}

$page_title = 'My Orders — NBOOKS';
include '../includes/store_header.php';
?>
<div class="page">
    <h1>My orders</h1>
    <?php if (!$orders): ?>
    <div class="empty">
        <h2>No orders yet</h2>
        <p>Start browsing and place your first order.</p>
        <a href="../index.php" class="btn-shop" style="margin-top:22px;">Browse books</a>
    </div>
    <?php else: foreach ($orders as $order): ?>
    <div class="order-card">
        <div class="order-header">
            <div>
                <div class="order-id">Order #<?= $order['id'] ?></div>
                <div class="order-date"><?= e(date('d M Y, g:i A', strtotime($order['created_at']))) ?></div>
            </div>
            <span class="badge <?= e($order['status']) ?>"><?= e($order['status']) ?></span>
        </div>
        <div class="order-body">
            <?php foreach ($by_order[$order['id']] ?? [] as $oi): ?>
            <div class="order-item"><span><?= e($oi['title']) ?> × <?= (int)$oi['quantity'] ?></span><span>LKR <?= number_format($oi['price'] * $oi['quantity'], 2) ?></span></div>
            <?php endforeach; ?>
            <div class="order-footer">
                <div class="addr"><?= e(trunc($order['delivery_address'], 70)) ?><?= $order['phone'] ? ' · ' . e($order['phone']) : '' ?></div>
                <div class="total-amt">LKR <?= number_format($order['total_amount'], 2) ?></div>
            </div>
            <?php if ($order['status'] === 'pending'): ?>
            <form method="POST" class="cancel-form" onsubmit="return confirm('Cancel order #<?= (int)$order['id'] ?>?')">
                <?= csrf_field() ?>
                <button type="submit" name="cancel_order" value="<?= $order['id'] ?>" class="btn-cancel-order">Cancel order</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; endif; ?>
</div>
<?php include '../includes/store_footer.php'; ?>
