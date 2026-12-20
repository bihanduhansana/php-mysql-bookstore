<?php
require_once '../includes/config.php';

$id = (int)($_GET['id'] ?? 0);
$book = $id ? db_one($conn, 'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ?', 'i', $id) : null;
if (!$book) redirect(BASE_URL . '/index.php');

// Related: same category first, then anything else.
$related = db_all($conn, 'SELECT * FROM products WHERE id <> ? ORDER BY (category_id <=> ?) DESC, RAND() LIMIT 4', 'ii', $id, $book['category_id']);
$in_cart = cart_quantity($conn, $id);

$page_title = $book['title'] . ' — NBOOKS';
include '../includes/store_header.php';
?>
<div class="breadcrumb">
    <a href="../index.php">Home</a> ›
    <?php if ($book['category_id']): ?><a href="../index.php?cat=<?= (int)$book['category_id'] ?>#books"><?= e($book['category_name']) ?></a> › <?php endif; ?>
    <?= e($book['title']) ?>
</div>

<div class="product-section">
    <div class="book-visual">
        <?php if ($book['image'] && is_file('../uploads/' . $book['image'])): ?>
            <img src="../uploads/<?= e($book['image']) ?>" alt="Cover of <?= e($book['title']) ?>">
        <?php else: ?>
            <div class="book-visual-placeholder">
                <div class="book-initial-lg"><?= e(initial($book['title'])) ?></div>
                <div style="font-size:14px;opacity:.5;margin-top:8px;"><?= e($book['author']) ?></div>
            </div>
        <?php endif; ?>
    </div>

    <div>
        <h1 class="book-title-lg"><?= e($book['title']) ?></h1>
        <p class="book-author-lg">by <strong><?= e($book['author']) ?></strong></p>

        <div class="meta-row">
            <?php if ($book['category_name']): ?><div class="meta-item"><div class="label">Category</div><div class="value"><?= e($book['category_name']) ?></div></div><?php endif; ?>
            <?php if ($book['isbn']): ?><div class="meta-item"><div class="label">ISBN</div><div class="value"><?= e($book['isbn']) ?></div></div><?php endif; ?>
            <div class="meta-item"><div class="label">Stock</div><div class="value"><?= (int)$book['stock'] ?> copies</div></div>
        </div>

        <div class="price-row"><span class="price-currency">LKR</span><span class="price-big"><?= number_format($book['price'], 2) ?></span></div>

        <?php if ($book['stock'] > 0): ?>
            <div class="stock-badge in-stock">In stock</div>
            <form action="add_cart.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= $book['id'] ?>">
                <div class="qty-row">
                    <label for="qty">Quantity</label>
                    <button type="button" class="qty-btn" onclick="changeQty(-1)" aria-label="Decrease">−</button>
                    <input type="number" name="quantity" id="qty" class="qty-input" value="1" min="1" max="<?= (int)$book['stock'] ?>">
                    <button type="button" class="qty-btn" onclick="changeQty(1)" aria-label="Increase">+</button>
                </div>
                <?php if ($in_cart): ?><p class="hint" style="margin:-8px 0 16px;"><?= $in_cart ?> already in your cart.</p><?php endif; ?>
                <button type="submit" name="action" value="cart" class="btn-add-cart">Add to cart</button>
                <button type="submit" name="action" value="buy" class="btn-buy-now">Buy now</button>
            </form>
        <?php else: ?>
            <div class="stock-badge out-stock">Out of stock</div>
        <?php endif; ?>

        <div class="desc-section">
            <h3>About this book</h3>
            <p><?= nl2br(e($book['description'] ?: 'No description available.')) ?></p>
        </div>
    </div>
</div>

<?php if ($related): ?>
<div class="related-section">
    <h2 class="section-title">You may also like</h2>
    <div class="related-grid">
        <?php foreach ($related as $rel): ?>
        <a href="product.php?id=<?= $rel['id'] ?>" class="rel-card">
            <div class="rel-cover"><?php if ($rel['image'] && is_file('../uploads/' . $rel['image'])): ?><img src="../uploads/<?= e($rel['image']) ?>" alt=""><?php else: ?><?= e(initial($rel['title'])) ?><?php endif; ?></div>
            <div class="rel-body">
                <div class="rel-title"><?= e($rel['title']) ?></div>
                <div class="rel-author">by <?= e($rel['author']) ?></div>
                <div class="rel-price">LKR <?= number_format($rel['price'], 2) ?></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<script>
function changeQty(delta) {
    const input = document.getElementById('qty');
    const max = parseInt(input.max, 10);
    input.value = Math.max(1, Math.min(max, (parseInt(input.value, 10) || 1) + delta));
}
</script>
<?php include '../includes/store_footer.php'; ?>
