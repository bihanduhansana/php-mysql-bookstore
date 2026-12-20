<?php
require_once '../includes/config.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
$product = $id ? db_one($conn, 'SELECT * FROM products WHERE id = ?', 'i', $id) : null;
if (!$product) redirect(BASE_URL . '/admin/products.php');

$page_title = 'Edit Book';
$error = '';
$editing = true;
$categories = db_all($conn, 'SELECT id, name FROM categories ORDER BY name');
$book = $product;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['title', 'author', 'isbn', 'description'] as $f) $book[$f] = clean($_POST[$f] ?? '');
    $book['category_id'] = (int)($_POST['category_id'] ?? 0);
    $book['price'] = (float)($_POST['price'] ?? 0);
    $book['stock'] = max(0, (int)($_POST['stock'] ?? 0));

    if ($book['title'] === '' || $book['author'] === '' || $book['price'] <= 0) {
        $error = 'Title, author and a price above zero are required.';
    } else {
        $image = $product['image'];
        $new = save_cover_image($_FILES['image'] ?? [], $error);
        if ($new !== null) {
            if ($new !== '') { delete_cover_image($image); $image = $new; }
            elseif (isset($_POST['remove_image']) && $image) { delete_cover_image($image); $image = null; }

            db_exec($conn, 'UPDATE products SET title = ?, author = ?, description = ?, price = ?, stock = ?, image = ?, isbn = ?, category_id = ? WHERE id = ?',
                'sssdissii', $book['title'], $book['author'], $book['description'], $book['price'], $book['stock'],
                $image ?: null, $book['isbn'], $book['category_id'] ?: null, $id);
            setFlash('success', '"' . $book['title'] . '" updated.');
            redirect(BASE_URL . '/admin/products.php');
        }
        $book['image'] = $product['image'];
    }
}
include 'header.php';
include '_book_form.php';
include 'footer.php';
