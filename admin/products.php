<?php
require_once '../includes/config.php';
requireAdmin();
$page_title = 'Manage Books';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    csrf_check();
    $id = (int)$_POST['delete'];
    $row = db_one($conn, 'SELECT title, image FROM products WHERE id = ?', 'i', $id);
    if ($row) {
        try {
            db_exec($conn, 'DELETE FROM products WHERE id = ?', 'i', $id);
            delete_cover_image($row['image']);
            setFlash('success', '"' . $row['title'] . '" deleted.');
        } catch (mysqli_sql_exception $ex) {
            // order_items keeps a reference to every book that was ever sold
            setFlash('error', '"' . $row['title'] . '" appears in past orders, so it cannot be deleted. Set its stock to 0 instead.');
        }
    }
    redirect(BASE_URL . '/admin/products.php');
}

$search = clean($_GET['s'] ?? '');
$low_stock = isset($_GET['low_stock']);
$where = []; $types = ''; $params = [];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(p.title LIKE ? OR p.author LIKE ?)'; $types .= 'ss'; array_push($params, $like, $like);
}
if ($low_stock) $where[] = 'p.stock <= 3';
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$products = db_all($conn, "SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id $w ORDER BY p.created_at DESC, p.id DESC", $types, ...$params);

include 'header.php';
?>
<div class="toolbar">
    <form method="GET" style="display:contents;">
        <input type="text" name="s" class="search-input" placeholder="Search books or authors" aria-label="Search books" value="<?= e($search) ?>">
        <?php if ($low_stock): ?><input type="hidden" name="low_stock" value="1"><?php endif; ?>
        <button type="submit" class="btn btn-edit">Search</button>
    </form>
    <a href="products.php?low_stock=1" class="btn btn-edit">Low stock</a>
    <span class="count-badge"><?= count($products) ?> books</span>
    <a href="add_product.php" class="btn btn-primary" style="margin-left:auto;">+ Add new book</a>
</div>

<table>
    <thead><tr><th>Book</th><th>Category</th><th>Price (LKR)</th><th>Stock</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$products): ?>
    <tr><td colspan="5" style="text-align:center;padding:48px;color:var(--muted);">No books found. <a href="add_product.php" style="color:var(--forest);font-weight:700;">Add your first book →</a></td></tr>
    <?php else: foreach ($products as $p): ?>
    <tr>
        <td>
            <div style="display:flex;gap:12px;align-items:center;">
                <?php if ($p['image'] && is_file('../uploads/' . $p['image'])): ?>
                    <div class="mini-cover"><img src="../uploads/<?= e($p['image']) ?>" alt=""></div>
                <?php else: ?>
                    <div class="mini-cover"><?= e(initial($p['title'])) ?></div>
                <?php endif; ?>
                <div>
                    <div class="book-title"><?= e($p['title']) ?></div>
                    <div class="book-author">by <?= e($p['author']) ?></div>
                    <?php if ($p['isbn']): ?><div style="font-size:12px;color:var(--muted);">ISBN: <?= e($p['isbn']) ?></div><?php endif; ?>
                </div>
            </div>
        </td>
        <td><span class="cat-badge"><?= e($p['cat_name'] ?? '—') ?></span></td>
        <td><strong><?= number_format($p['price'], 2) ?></strong></td>
        <td>
            <?php if ((int)$p['stock'] === 0): ?><span class="stock-zero">Out of stock</span>
            <?php elseif ($p['stock'] <= 3): ?><span class="stock-low">Low: <?= (int)$p['stock'] ?> left</span>
            <?php else: ?><span class="stock-ok"><?= (int)$p['stock'] ?> copies</span><?php endif; ?>
        </td>
        <td>
            <div class="actions">
                <a href="../customer/product.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-edit">View</a>
                <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn btn-edit">Edit</a>
                <form method="POST" data-title="<?= e($p['title']) ?>" onsubmit="return confirm('Delete &quot;' + this.dataset.title + '&quot;? This cannot be undone.')">
                    <?= csrf_field() ?>
                    <button type="submit" name="delete" value="<?= $p['id'] ?>" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>
<?php include 'footer.php'; ?>
