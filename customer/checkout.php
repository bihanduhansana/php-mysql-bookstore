<?php
require_once '../includes/config.php';

if (cart_is_guest()) {
    setFlash('success', 'Log in or create an account to finish checkout. Your cart will come with you.');
    requireCustomer(parse_url(BASE_URL, PHP_URL_PATH) . '/customer/checkout.php');
}
$customer_id = (int)$_SESSION['customer_id'];

$items = cart_items($conn);
if (!$items) { setFlash('error', 'Your cart is empty.'); redirect(BASE_URL . '/customer/cart.php'); }
$total = cart_total($items);
$customer = db_one($conn, 'SELECT name, email, phone FROM customers WHERE id = ?', 'i', $customer_id);

$error = '';
$address = clean($_POST['address'] ?? '');
$phone   = clean($_POST['phone'] ?? $customer['phone']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($address === '') {
        $error = 'Please enter your delivery address.';
    } elseif (!valid_phone($phone)) {
        $error = 'Please enter a phone number the delivery driver can call (digits, spaces, + and - only).';
    } else {
        $result = place_order($conn, $customer_id, $address, $phone);
        if ($result['ok']) {
            db_exec($conn, 'UPDATE customers SET phone = ? WHERE id = ?', 'si', $phone, $customer_id);
            setFlash('success', "Order #{$result['order_id']} placed. We'll deliver to your address soon.");
            redirect(BASE_URL . '/customer/orders.php');
        }
        $error = $result['error'];
    }
}

$page_title = 'Checkout — NBOOKS';
include '../includes/store_header.php';
?>
<div class="page">
    <div>
        <div class="steps"><div class="step done">Cart</div><div class="step active">Details</div><div class="step todo">Confirm</div></div>
        <h1>Checkout</h1>
        <?php if ($error): ?><div class="error" role="alert"><?= e($error) ?></div><?php endif; ?>

        <form method="POST">
            <?= csrf_field() ?>
            <div class="section-card">
                <h3>Your information</h3>
                <div class="form-group"><label>Full name</label><input type="text" value="<?= e($customer['name']) ?>" disabled></div>
                <div class="form-group"><label>Email</label><input type="email" value="<?= e($customer['email']) ?>" disabled></div>
                <div class="form-group"><label for="phone">Phone number *</label><input type="tel" id="phone" name="phone" placeholder="07X XXX XXXX" required value="<?= e($phone) ?>"></div>
            </div>
            <div class="section-card">
                <h3>Delivery address</h3>
                <div class="form-group"><label for="address">Delivery address *</label><textarea id="address" name="address" placeholder="Hostel, room or street address" required><?= e($address) ?></textarea></div>
            </div>
            <div class="section-card">
                <h3>Payment</h3>
                <div class="cod-note"><strong>Cash on delivery</strong><br>Pay when your books arrive. We accept cash at the door.</div>
            </div>
            <button type="submit" class="btn-place">Place order · LKR <?= number_format($total, 2) ?></button>
        </form>
    </div>

    <aside class="summary">
        <h2>Order summary</h2>
        <?php foreach ($items as $item): ?>
        <div class="sum-item"><span class="name"><?= e(trunc($item['title'], 24)) ?> ×<?= (int)$item['quantity'] ?></span><span>LKR <?= number_format($item['subtotal'], 2) ?></span></div>
        <?php endforeach; ?>
        <hr class="divider">
        <div class="sum-item"><span>Delivery</span><span style="color:var(--forest);font-weight:700;">Free</span></div>
        <hr class="divider">
        <div class="total-row"><span>Total</span><span>LKR <?= number_format($total, 2) ?></span></div>
    </aside>
</div>
<?php include '../includes/store_footer.php'; ?>
