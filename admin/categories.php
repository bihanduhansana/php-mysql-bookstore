<?php
require_once '../includes/config.php';
requireAdmin();
$page_title = 'Categories';
$error = '';
$name = clean($_POST['name'] ?? '');
$desc = clean($_POST['description'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['add'])) {
        if ($name === '') {
            $error = 'Category name is required.';
        } elseif (db_one($conn, 'SELECT id FROM categories WHERE name = ?', 's', $name)) {
            $error = 'A category with that name already exists.';
        } else {
            db_exec($conn, 'INSERT INTO categories (name, description) VALUES (?, ?)', 'ss', $name, $desc);
            setFlash('success', 'Category added.');
            redirect(BASE_URL . '/admin/categories.php');
        }
    } elseif (isset($_POST['delete'])) {
        $id = (int)$_POST['delete'];
        db_exec($conn, 'UPDATE products SET category_id = NULL WHERE category_id = ?', 'i', $id);   // books stay, just uncategorised
        db_exec($conn, 'DELETE FROM categories WHERE id = ?', 'i', $id);
        setFlash('success', 'Category deleted. Its books are now uncategorised.');
        redirect(BASE_URL . '/admin/categories.php');
    }
}

$categories = db_all($conn, 'SELECT c.*, COUNT(p.id) AS book_count FROM categories c LEFT JOIN products p ON p.category_id = c.id GROUP BY c.id ORDER BY c.name');
include 'header.php';
?>
<div class="layout">
    <table>
        <thead><tr><th>Category</th><th>Description</th><th>Books</th><th>Action</th></tr></thead>
        <tbody>
        <?php if (!$categories): ?>
        <tr><td colspan="4" style="text-align:center;padding:48px;color:var(--muted);">No categories yet.</td></tr>
        <?php else: foreach ($categories as $c): ?>
        <tr>
            <td><strong><?= e($c['name']) ?></strong></td>
            <td style="color:var(--muted);"><?= e(trunc((string)$c['description'], 60)) ?></td>
            <td><strong><?= (int)$c['book_count'] ?></strong></td>
            <td>
                <form method="POST" onsubmit="return confirm('Delete this category? Its books will become uncategorised.')">
                    <?= csrf_field() ?>
                    <button type="submit" name="delete" value="<?= $c['id'] ?>" class="btn-danger btn-sm">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <div class="form-card">
        <h3>Add category</h3>
        <?php if ($error): ?><div class="error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="POST">
            <?= csrf_field() ?>
            <div class="form-group"><label for="name">Name *</label><input type="text" id="name" name="name" placeholder="e.g. History" required value="<?= e($name) ?>"></div>
            <div class="form-group"><label for="description">Description</label><textarea id="description" name="description" placeholder="Brief description"><?= e($desc) ?></textarea></div>
            <button type="submit" name="add" value="1" class="btn-primary btn">Add category</button>
        </form>
    </div>
</div>
<?php include 'footer.php'; ?>
