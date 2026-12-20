<?php
require_once '../includes/config.php';
// The cart is open to guests. Logging in merges it into the customer's saved cart.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['remove'])) {
        cart_remove($conn, (int)$_POST['remove']);
        setFlash('success', 'Item removed from cart.');
    } elseif (isset($_POST['update_qty'])) {
        $capped = false;
        foreach ((array)($_POST['qty'] ?? []) as $pid => $qty) {
            $want = max(1, (int)$qty);
            if (cart_set($conn, (int)$pid, $want) < $want) $capped = true;   // server-side stock check
        }
        setFlash($capped ? 'error' : 'success', $capped ? 'Cart updated. Some quantities were reduced to the copies in stock.' : 'Cart updated.');
    }
    redirect(BASE_URL . '/customer/cart.php');
}

$items = cart_items($conn);
$total = cart_total($items);
$page_title = 'My Cart — NBOOKS';
include '../includes/store_header.php';
?>
<div class="page">
<?php if (!$items): ?>
    <div class="empty-cart">
        <h2>Your cart is empty</h2>
        <p>Browse our collection and find your next great read.</p>
        <a href="../index.php" class="btn-shop">Browse books</a>
    </div>
<?php else: ?>
    <div>
        <h1>My Cart <span style="font-size:16px;font-weight:500;color:var(--muted);">(<?= count($items) ?> item<?= count($items) > 1 ? 's' : '' ?>)</span></h1>
        <form method="POST">
            <?= csrf_field() ?>
            <div class="cart-table">
                <div class="cart-header"><div>Book</div><div>Price</div><div>Qty</div><div>Subtotal</div></div>
                <?php foreach ($items as $item): $short = $item['quantity'] > $item['stock']; ?>
                <div class="cart-row">
                    <div class="book-info">
                        <div class="mini-cover"><?php if ($item['image'] && is_file('../uploads/' . $item['image'])): ?><img src="../uploads/<?= e($item['image']) ?>" alt=""><?php else: ?><?= e(initial($item['title'])) ?><?php endif; ?></div>
                        <div>
                            <a class="book-name" href="product.php?id=<?= $item['id'] ?>" style="text-decoration:none;"><?= e($item['title']) ?></a>
                            <div class="book-by">by <?= e($item['author']) ?></div>
                            <?php if ($short): ?><div class="book-by" style="color:var(--rust);font-weight:700;"><?= $item['stock'] > 0 ? 'Only ' . (int)$item['stock'] . ' left' : 'Out of stock' ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="price-cell">LKR <?= number_format($item['price'], 2) ?></div>
                    <div><input type="number" name="qty[<?= $item['id'] ?>]" value="<?= (int)$item['quantity'] ?>" min="1" max="<?= max(1, (int)$item['stock']) ?>" class="qty-input" aria-label="Quantity for <?= e($item['title']) ?>"></div>
                    <div style="display:flex;align-items:center;gap:16px;">
                        <span class="sub-cell">LKR <?= number_format($item['subtotal'], 2) ?></span>
                        <button type="submit" name="remove" value="<?= $item['id'] ?>" class="remove-btn" title="Remove" aria-label="Remove <?= e($item['title']) ?>" onclick="return confirm('Remove this item?')">×</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="update-bar">
                <a href="../index.php" class="continue">Continue shopping</a>
                <button type="submit" name="update_qty" value="1" class="btn-update">Update cart</button>
            </div>
        </form>
    </div>

    <aside class="summary">
        <h2>Order summary</h2>
        <?php foreach ($items as $item): ?>
        <div class="sum-row">
            <span style="font-size:14px;"><?= e(trunc($item['title'], 24)) ?> ×<?= (int)$item['quantity'] ?></span>
            <span>LKR <?= number_format($item['subtotal'], 2) ?></span>
        </div>
        <?php endforeach; ?>
        <div class="sum-row" style="padding-top:12px;border-top:1px solid var(--line);margin-top:8px;">
            <span>Delivery</span><span style="color:var(--forest);font-weight:700;">Free</span>
        </div>
        <div class="sum-row total"><span>Total</span><span>LKR <?= number_format($total, 2) ?></span></div>
        <a href="checkout.php" class="btn-checkout"><?= cart_is_guest() ? 'Log in to check out' : 'Proceed to checkout' ?></a>
        <p style="font-size:13px;color:var(--muted);text-align:center;margin-top:12px;"><?= cart_is_guest() ? 'Your cart is saved and comes with you when you log in.' : 'Pay cash when your books arrive.' ?></p>
    </aside>
<?php endif; ?>
</div>
<?php include '../includes/store_footer.php'; ?>
