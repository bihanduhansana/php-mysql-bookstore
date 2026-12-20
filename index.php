<?php
require_once 'includes/config.php';

// ---- Filters, sorting, pagination (all values are bound as parameters or whitelisted) ----
$search = clean($_GET['search'] ?? '');
$cat    = (int)($_GET['cat'] ?? 0);
$sorts  = [
    'title'      => ['Title A–Z',          'p.title ASC'],
    'newest'     => ['Newest first',       'p.created_at DESC, p.id DESC'],
    'price_asc'  => ['Price: low to high', 'p.price ASC, p.title ASC'],
    'price_desc' => ['Price: high to low', 'p.price DESC, p.title ASC'],
];
$sort = $_GET['sort'] ?? 'title';
if (!isset($sorts[$sort])) $sort = 'title';
$page = max(1, (int)($_GET['page'] ?? 1));

$where = []; $types = ''; $params = [];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where[] = '(p.title LIKE ? OR p.author LIKE ?)';
    $types .= 'ss'; array_push($params, $like, $like);
}
if ($cat) { $where[] = 'p.category_id = ?'; $types .= 'i'; $params[] = $cat; }
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$count  = (int)db_one($conn, "SELECT COUNT(*) AS n FROM products p $where_sql", $types, ...$params)['n'];
$pages  = max(1, (int)ceil($count / PAGE_SIZE));
$page   = min($page, $pages);
$books  = db_all($conn,
    "SELECT p.* FROM products p $where_sql ORDER BY {$sorts[$sort][1]} LIMIT ? OFFSET ?",
    $types . 'ii', ...[...$params, PAGE_SIZE, ($page - 1) * PAGE_SIZE]);

$cats  = db_all($conn, 'SELECT c.id, c.name FROM categories c JOIN products p ON p.category_id = c.id GROUP BY c.id, c.name ORDER BY c.name');
$shelf = db_all($conn, "SELECT id, title, image FROM products WHERE image IS NOT NULL AND image <> '' ORDER BY created_at DESC LIMIT 4");
$shelf = array_values(array_filter($shelf, fn($b) => is_file(__DIR__ . '/uploads/' . $b['image'])));

/** Build a link that keeps the current filters and changes only what we pass. */
function url_with(array $change): string {
    $q = array_merge($_GET, $change);
    if (!array_key_exists('page', $change)) unset($q['page']);          // any other change restarts at page 1
    foreach (['search', 'cat', 'sort', 'page'] as $k) {
        if (!isset($q[$k]) || $q[$k] === '' || $q[$k] === 0 || $q[$k] === '0' || ($k === 'sort' && $q[$k] === 'title') || ($k === 'page' && (int)$q[$k] === 1)) unset($q[$k]);
    }
    return 'index.php' . ($q ? '?' . http_build_query($q) : '') . '#books';
}

$filtered    = $search !== '' || $cat || $page > 1;
$page_title  = 'NBOOKS — Online Bookstore';
$search_value = $search;
include 'includes/store_header.php';
?>

<?php if (!$filtered): ?>
<section class="hero<?= $shelf ? '' : ' solo' ?>">
    <div class="hero-content">
        <h1>Your semester’s reading, delivered free</h1>
        <p>Textbooks and good reads delivered to your door. Order online and pay cash when your books arrive.</p>
        <div class="hero-btns">
            <a href="#books" class="btn-primary">Browse books</a>
            <?php if (!isset($_SESSION['customer_id'])): ?><a href="customer/register.php" class="btn-secondary">Create an account</a><?php endif; ?>
        </div>
    </div>
    <?php if ($shelf): ?>
    <div class="shelf" aria-label="New arrivals">
        <?php foreach ($shelf as $sb): ?>
        <a href="customer/product.php?id=<?= $sb['id'] ?>" title="<?= e($sb['title']) ?>"><img src="uploads/<?= e($sb['image']) ?>" alt="<?= e($sb['title']) ?>"></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
<div class="facts"><span>Free delivery</span><span>Pay cash on arrival</span><span>Easy online ordering</span></div>
<?php endif; ?>

<main class="container">
    <div class="section">
        <div id="books" class="section-header">
            <h2 class="section-title"><?= $search !== '' ? 'Search results' : 'All <span>books</span>' ?></h2>
            <div class="list-tools">
                <span class="result-count"><?= $count ?> <?= $count === 1 ? 'book' : 'books' ?><?php if ($search !== ''): ?> · <a href="<?= e(url_with(['search' => ''])) ?>" class="inline-link">Clear search</a><?php endif; ?></span>
                <form method="GET" class="sort-form">
                    <?php foreach (['search' => $search, 'cat' => $cat] as $k => $v): if ($v): ?><input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>"><?php endif; endforeach; ?>
                    <label for="sort" class="sr">Sort by</label>
                    <select id="sort" name="sort" onchange="this.form.submit()">
                        <?php foreach ($sorts as $key => [$label]): ?><option value="<?= $key ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                    </select>
                    <noscript><button type="submit" class="btn-update">Sort</button></noscript>
                </form>
            </div>
        </div>

        <?php if ($cats): ?>
        <nav class="chips" aria-label="Filter by category">
            <a class="chip<?= $cat ? '' : ' on' ?>" href="<?= e(url_with(['cat' => ''])) ?>"<?= $cat ? '' : ' aria-current="true"' ?>>All</a>
            <?php foreach ($cats as $c): ?>
            <a class="chip<?= $cat === (int)$c['id'] ? ' on' : '' ?>" href="<?= e(url_with(['cat' => $c['id']])) ?>"<?= $cat === (int)$c['id'] ? ' aria-current="true"' : '' ?>><?= e($c['name']) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>

        <?php if (!$books): ?>
        <div class="empty-state">
            <h3>No books found</h3>
            <p>Try a different search or category.</p>
            <a href="index.php" class="btn-primary" style="margin-top:20px;">View all books</a>
        </div>
        <?php else: ?>
        <div class="books-grid">
            <?php foreach ($books as $book): ?>
            <div class="book-card">
                <div class="book-cover"><a href="customer/product.php?id=<?= $book['id'] ?>" aria-label="<?= e($book['title']) ?>">
                    <?php if ($book['image'] && is_file(__DIR__ . '/uploads/' . $book['image'])): ?>
                        <img src="uploads/<?= e($book['image']) ?>" alt="<?= e($book['title']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="book-cover-placeholder">
                            <div class="book-initial"><?= e(initial($book['title'])) ?></div>
                            <div style="font-size:12px;margin-top:8px;opacity:.6;"><?= e($book['author']) ?></div>
                        </div>
                    <?php endif; ?>
                </a></div>
                <div class="book-body">
                    <a class="book-title" href="customer/product.php?id=<?= $book['id'] ?>"><?= e($book['title']) ?></a>
                    <div class="book-author"><?= e($book['author']) ?></div>
                    <div class="book-footer">
                        <div class="book-price"><small>LKR</small> <?= number_format($book['price'], 2) ?></div>
                        <?php if ($book['stock'] > 0): ?>
                        <form method="POST" action="customer/add_cart.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= $book['id'] ?>">
                            <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                            <button type="submit" class="add-cart-btn">Add to cart</button>
                        </form>
                        <?php else: ?>
                        <span class="oos">Out of stock</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="Pages">
            <?php if ($page > 1): ?><a href="<?= e(url_with(['page' => $page - 1])) ?>" rel="prev">← Previous</a><?php endif; ?>
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a href="<?= e(url_with(['page' => $i])) ?>"<?= $i === $page ? ' class="on" aria-current="page"' : '' ?>><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $pages): ?><a href="<?= e(url_with(['page' => $page + 1])) ?>" rel="next">Next →</a><?php endif; ?>
        </nav>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<?php include 'includes/store_footer.php'; ?>
