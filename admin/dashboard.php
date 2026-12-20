<?php
require_once '../includes/config.php';
requireAdmin();
$page_title = 'Dashboard';

// Stats
$total_books = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM products"))['c'];
$total_orders = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM orders"))['c'];
$total_customers = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM customers"))['c'];
$total_revenue = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(total_amount) as s FROM orders WHERE status != 'cancelled'"))['s'] ?? 0;
$pending_orders = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM orders WHERE status='pending'"))['c'];
$low_stock = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM products WHERE stock <= 3"))['c'];

// Recent orders
$recent_orders = mysqli_query($conn,"
    SELECT o.*, c.name as customer_name FROM orders o 
    LEFT JOIN customers c ON o.customer_id = c.id 
    ORDER BY o.created_at DESC LIMIT 5
");

// Top books
$top_books = mysqli_query($conn,"
    SELECT p.title, SUM(oi.quantity) as sold
    FROM order_items oi JOIN products p ON oi.product_id = p.id
    GROUP BY p.id ORDER BY sold DESC LIMIT 5
");

include 'header.php';
?>

<?php if($pending_orders > 0): ?>
<div class="alert warn">You have <strong><?= $pending_orders ?> pending order<?= $pending_orders>1?'s':'' ?></strong> awaiting confirmation. <a href="orders.php" style="color:inherit;font-weight:700;">Review now →</a></div>
<?php endif; ?>

<?php if($low_stock > 0): ?>
<div class="alert warn"><strong><?= $low_stock ?> book<?= $low_stock>1?'s':'' ?></strong> have low stock (≤3 copies). <a href="products.php?low_stock=1" style="color:inherit;font-weight:700;">View →</a></div>
<?php endif; ?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card amber">
        
        <div class="stat-value">LKR <?= number_format($total_revenue,0) ?></div>
        <div class="stat-label">Total Revenue</div>
    </div>
    <div class="stat-card sage">
        
        <div class="stat-value"><?= $total_orders ?></div>
        <div class="stat-label">Total Orders</div>
        <?php if($pending_orders): ?><div class="stat-sub warn"><?= $pending_orders ?> pending</div><?php endif; ?>
    </div>
    <div class="stat-card ink">
        
        <div class="stat-value"><?= $total_books ?></div>
        <div class="stat-label">Books in Catalogue</div>
        <?php if($low_stock): ?><div class="stat-sub warn"><?= $low_stock ?> low stock</div><?php endif; ?>
    </div>
    <div class="stat-card rust">
        
        <div class="stat-value"><?= $total_customers ?></div>
        <div class="stat-label">Registered Customers</div>
    </div>
</div>

<!-- Tables -->
<div class="grid-2">
    <div class="card">
        <h3>Recent Orders</h3>
        <?php if(mysqli_num_rows($recent_orders) === 0): ?>
            <p style="color:var(--muted);font-size:14px;">No orders yet.</p>
        <?php else: ?>
        <table>
            <tr><th>Order</th><th>Customer</th><th>Amount</th><th>Status</th></tr>
            <?php while($o = mysqli_fetch_assoc($recent_orders)): ?>
            <tr>
                <td><strong>#<?= $o['id'] ?></strong><br><span style="font-size:11px;color:var(--muted);"><?= date('d M',strtotime($o['created_at'])) ?></span></td>
                <td><?= e($o['customer_name'] ?? 'Guest') ?></td>
                <td><strong>LKR <?= number_format($o['total_amount'],0) ?></strong></td>
                <td><span class="badge <?= $o['status'] ?>"><?= $o['status'] ?></span></td>
            </tr>
            <?php endwhile; ?>
        </table>
        <div style="margin-top:16px;"><a href="orders.php" class="btn-sm">View All Orders</a></div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Top Selling Books</h3>
        <?php if(mysqli_num_rows($top_books) === 0): ?>
            <p style="color:var(--muted);font-size:14px;">No sales data yet.</p>
        <?php else: ?>
        <table>
            <tr><th>Book</th><th>Copies Sold</th></tr>
            <?php while($b = mysqli_fetch_assoc($top_books)): ?>
            <tr>
                <td><?= e(substr($b['title'],0,30)).(strlen($b['title'])>30?'...':'') ?></td>
                <td><strong style="color:var(--amber);"><?= $b['sold'] ?></strong></td>
            </tr>
            <?php endwhile; ?>
        </table>
        <div style="margin-top:16px;"><a href="products.php" class="btn-sm">Manage Books</a></div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
