<?php
// Shared by add_product.php and edit_product.php.
// Expects: $book (array of current field values), $categories, $editing (bool), $error.
?>
<?php if ($error): ?><div class="error" role="alert"><?= e($error) ?></div><?php endif; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;gap:12px;flex-wrap:wrap;">
    <p style="color:var(--muted);"><?= $editing ? 'Editing: <strong>' . e($book['title']) . '</strong>' : 'Fill in the details to add a new book to the catalogue.' ?></p>
    <a href="products.php" style="color:var(--forest);text-decoration:none;font-size:14px;font-weight:700;">← Back to books</a>
</div>

<div class="form-card">
    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group full"><label for="title">Book title *</label><input type="text" id="title" name="title" placeholder="e.g. Atomic Habits" required value="<?= e($book['title']) ?>"></div>
            <div class="form-group"><label for="author">Author *</label><input type="text" id="author" name="author" placeholder="e.g. James Clear" required value="<?= e($book['author']) ?>"></div>
            <div class="form-group"><label for="isbn">ISBN</label><input type="text" id="isbn" name="isbn" placeholder="978-XXXXXXXXXX" value="<?= e($book['isbn']) ?>"></div>
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <option value="0">No category</option>
                    <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"<?= (int)$book['category_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                </select>
                <?php if (!$categories): ?><div class="hint">No categories yet. <a href="categories.php" style="color:var(--forest);font-weight:700;">Create one</a>.</div><?php endif; ?>
            </div>
            <div class="form-group"><label for="price">Price (LKR) *</label><input type="number" id="price" name="price" step="0.01" min="0.01" placeholder="1500.00" required value="<?= e($book['price']) ?>"></div>
            <div class="form-group"><label for="stock">Stock (copies)</label><input type="number" id="stock" name="stock" min="0" value="<?= e($book['stock']) ?>"></div>
            <div class="form-group full"><label for="description">Description</label><textarea id="description" name="description" placeholder="A brief description of the book"><?= e($book['description']) ?></textarea></div>
            <div class="form-group full">
                <label for="image">Cover image <?= $editing ? '' : '(optional)' ?></label>
                <?php if ($editing): ?>
                <div class="current-img">
                    <?php if ($book['image'] && is_file('../uploads/' . $book['image'])): ?><img src="../uploads/<?= e($book['image']) ?>" alt="Current cover">
                    <?php else: ?><div class="placeholder"><?= e(initial($book['title'])) ?></div><?php endif; ?>
                </div>
                <?php endif; ?>
                <input type="file" id="image" name="image" accept="image/*" onchange="previewImg(this)">
                <div class="hint">JPG, PNG, WebP or GIF, up to 4 MB. Around 300×450 px works well.<?= $editing ? ' Uploading a new image replaces the current one.' : '' ?></div>
                <?php if (!$editing): ?><div class="img-preview" id="preview">No image selected</div><?php endif; ?>
                <?php if ($editing && $book['image']): ?>
                <label class="remove-cb"><input type="checkbox" name="remove_image"> Remove current image</label>
                <?php endif; ?>
            </div>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Save changes' : 'Add book' ?></button>
            <a href="products.php" class="btn btn-cancel">Cancel</a>
        </div>
    </form>
</div>
<script>
function previewImg(input) {
    const preview = document.getElementById('preview');
    if (!preview || !input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = ev => { preview.innerHTML = ''; const img = new Image(); img.src = ev.target.result; img.alt = 'Preview'; preview.appendChild(img); };
    reader.readAsDataURL(input.files[0]);
}
</script>
