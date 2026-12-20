<?php
require_once '../includes/config.php';
requireAdmin();
$page_title = 'Orders';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    csrf_check();
    $oid = (int)$_POST['order_id'];
    $new = $_POST['status'] ?? '';
    $r = set_order_status($conn, $oid, $new);     // cancelling returns the books to stock
    if (!$r['ok'])                setFlash('error', $r['error']);
    elseif (!empty($r['unchanged'])) setFlash('success', "Order #$oid is already " . $new . '.');
    else                          setFlash('success', "Order #$oid is now " . $new . ($new === 'cancelled' ? '. Stock was restored.' : '.'));
    redirect(BASE_URL . '/admin/orders.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$statuses = ['pending', 'confirmed', 'delivered', 'cancelled'];
$status_filter = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';

$orders = db_all($conn,
    'SELECT o.*, c.name AS customer_name, c.email AS customer_email FROM orders o
     LEFT JOIN customers c ON o.customer_id = c.id ' . ($status_filter ? 'WHERE o.status = ? ' : '') . 'ORDER BY o.created_at DESC, o.id DESC',
    $status_filter ? 's' : '', ...($status_filter ? [$status_filter] : []));

$counts = array_fill_keys($statuses, 0);
foreach (db_all($conn, 'SELECT status, COUNT(*) AS n FROM orders GROUP BY status') as $row) $counts[$row['status']] = (int)$row['n'];

$items_by_order = [];
foreach (db_all($conn, 'SELECT oi.order_id, oi.quantity, p.title FROM order_items oi JOIN products p ON p.id = oi.product_id') as $oi) {
    $items_by_order[$oi['order_id']][] = $oi;
}
include 'header.php';
?>
<div style="display:flex;gap:12px;align-items:center;margin-bottom:20px;">
    <label for="status-filter" style="margin:0;color:var(--muted);">Filter by status</label>
    <form method="GET">
        <select id="status-filter" name="status" class="status-select" onchange="this.form.submit()">
            <option value="">All orders</option>
            <?php foreach ($statuses as $s): ?><option value="<?= $s ?>"<?= $status_filter === $s ? ' selected' : '' ?>><?= ucfirst($s) ?> (<?= $counts[$s] ?>)</option><?php endforeach; ?>
        </select>
    </form>
</div>

<table>
    <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Delivery</th><th>Status</th><th>Update</th></tr></thead>
    <tbody>
    <?php if (!$orders): ?>
    <tr><td colspan="7" style="text-align:center;padding:48px;color:var(--muted);">No orders found.</td></tr>
    <?php else: foreach ($orders as $o): ?>
    <tr>
        <td><strong>#<?= $o['id'] ?></strong><div class="book-author"><?= e(date('d M Y, g:i A', strtotime($o['created_at']))) ?></div></td>
        <td><strong><?= e($o['customer_name'] ?? 'Deleted customer') ?></strong><div class="book-author"><?= e($o['customer_email'] ?? '') ?></div></td>
        <td><div class="items-list"><?php foreach ($items_by_order[$o['id']] ?? [] as $oi): ?><div><?= e(trunc($oi['title'], 24)) ?> ×<?= (int)$oi['quantity'] ?></div><?php endforeach; ?></div></td>
        <td><strong>LKR <?= number_format($o['total_amount'], 2) ?></strong></td>
        <td class="addr-cell"><?= e($o['delivery_address']) ?><?php if ($o['phone']): ?><div><strong><?= e($o['phone']) ?></strong></div><?php endif; ?></td>
        <td><span class="badge <?= e($o['status']) ?>"><?= e($o['status']) ?></span></td>
        <td>
            <?php if ($o['status'] === 'cancelled'): ?>
                <span class="book-author">Closed</span>
            <?php else: ?>
            <form method="POST" style="display:flex;gap:6px;align-items:center;">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                <select name="status" class="status-select" aria-label="Status for order <?= $o['id'] ?>">
                    <?php foreach ($statuses as $s): ?><option value="<?= $s ?>"<?= $o['status'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
                </select>
                <button type="submit" name="update_status" value="1" class="btn-sm">Save</button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>
<?php include 'footer.php'; ?>
