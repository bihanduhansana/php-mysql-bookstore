<?php
require_once '../includes/config.php';
requireAdmin();
$page_title = 'Add New Book';
$error = '';
$editing = false;
$categories = db_all($conn, 'SELECT id, name FROM categories ORDER BY name');
$book = ['title' => '', 'author' => '', 'isbn' => '', 'category_id' => 0, 'price' => '', 'stock' => '0', 'description' => '', 'image' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['title', 'author', 'isbn', 'description'] as $f) $book[$f] = clean($_POST[$f] ?? '');
    $book['category_id'] = (int)($_POST['category_id'] ?? 0);
    $book['price'] = (float)($_POST['price'] ?? 0);
    $book['stock'] = max(0, (int)($_POST['stock'] ?? 0));

    if ($book['title'] === '' || $book['author'] === '' || $book['price'] <= 0) {
        $error = 'Title, author and a price above zero are required.';
    } else {
        $image = save_cover_image($_FILES['image'] ?? [], $error);
        if ($image !== null) {
            db_exec($conn, 'INSERT INTO products (title, author, description, price, stock, image, isbn, category_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                'sssdissi', $book['title'], $book['author'], $book['description'], $book['price'], $book['stock'],
                $image ?: null, $book['isbn'], $book['category_id'] ?: null);
            setFlash('success', '"' . $book['title'] . '" added.');
            redirect(BASE_URL . '/admin/products.php');
        }
    }
}
include 'header.php';
include '_book_form.php';
include 'footer.php';
