<?php
require_once '../includes/config.php';
requireAdmin();
$page_title = 'Customers';

$customers = mysqli_query($conn,"
    SELECT c.*, COUNT(o.id) as order_count, SUM(o.total_amount) as total_spent
    FROM customers c
    LEFT JOIN orders o ON c.id=o.customer_id
    GROUP BY c.id
    ORDER BY c.created_at DESC
");

include 'header.php';
?>

<table>
    <thead>
        <tr>
            <th>Customer</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Orders</th>
            <th>Total Spent</th>
            <th>Joined</th>
        </tr>
    </thead>
    <tbody>
    <?php if(mysqli_num_rows($customers)===0): ?>
    <tr><td colspan="6" style="text-align:center;padding:48px;color:var(--muted);">No customers yet.</td></tr>
    <?php else: ?>
    <?php while($c=mysqli_fetch_assoc($customers)): ?>
    <tr>
        <td>
            <div style="display:flex;gap:10px;align-items:center;">
                <div class="avatar"><?= strtoupper(substr($c['name'],0,1)) ?></div>
                <strong><?= e($c['name']) ?></strong>
            </div>
        </td>
        <td><?= e($c['email']) ?></td>
        <td><?= e($c['phone'] ?? '—') ?></td>
        <td><strong><?= $c['order_count'] ?></strong></td>
        <td><strong style="color:var(--amber);"><?= $c['total_spent'] ? 'LKR '.number_format($c['total_spent'],2) : '—' ?></strong></td>
        <td style="color:var(--muted);"><?= date('d M Y',strtotime($c['created_at'])) ?></td>
    </tr>
    <?php endwhile; ?>
    <?php endif; ?>
    </tbody>
</table>

<?php include 'footer.php'; ?>
