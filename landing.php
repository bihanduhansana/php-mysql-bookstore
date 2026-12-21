<?php
require_once __DIR__ . '/includes/config.php';

// ---- Live data: everything on this page that is a fact comes from the database ----
$stats = db_one($conn, 'SELECT COUNT(*) AS books FROM products WHERE stock > 0') ?: ['books' => 0];
$book_count = (int)$stats['books'];
$cats = db_all($conn,
    'SELECT c.id, c.name, COUNT(p.id) AS n FROM categories c JOIN products p ON p.category_id = c.id AND p.stock > 0 GROUP BY c.id, c.name ORDER BY c.name');
$cat_count = count($cats);

$with_cover = fn(array $b): bool => !empty($b['image']) && is_file(__DIR__ . '/uploads/' . $b['image']);
$recent = db_all($conn, "SELECT id, title, author, price, image FROM products WHERE stock > 0 AND image IS NOT NULL AND image <> '' ORDER BY created_at DESC, id DESC LIMIT 16");
$recent = array_values(array_filter($recent, $with_cover));
$shelf    = array_slice($recent, 0, 4);   // hero fan
$featured = array_slice($recent, 4, 6);   // featured grid
if (count($featured) < 3) $featured = array_slice($recent, 0, 6);

$logged_in  = isset($_SESSION['customer_id']);
$cart_count = getCartCount($conn);
$shop_url   = BASE_URL . '/index.php#books';
$cta_label  = $book_count > 0 ? 'Browse ' . $book_count . ' books' : 'Browse books';

$faq = [
    ['Is delivery really free?', 'Yes. Delivery is free on every order placed through NBOOKS.'],
    ['How do I pay?', 'You pay cash when your books arrive. There is no card payment at checkout, so you never pay before the books are in your hands.'],
    ['Do I need an account to start shopping?', 'No. You can search, filter and fill your cart as a guest. You create an account or log in when you check out, and your cart carries over.'],
    ['What do I need to give at checkout?', 'A delivery address and a phone number. That is all we ask for.'],
    ['Can I cancel an order?', 'Yes, while it is still pending. Open My orders, cancel it, and the books go back on the shelf.'],
    ['How do I find a specific book?', 'Search by title or author, filter by category, and sort by title, newest or price.'],
    ['What if a book is out of stock?', 'It is marked as out of stock and cannot be added to your cart. Check back later, since the shop adds new titles regularly.'],
];

$page_title = 'NBOOKS | Textbooks and good reads, delivered free';
$meta_desc  = 'Order textbooks and good reads online, get free delivery to your door and pay cash when your books arrive.';
$og_image   = $shelf ? BASE_URL . '/uploads/' . rawurlencode($shelf[0]['image']) : '';
$words      = explode(' ', 'Find the book you need, order it in a minute, and pay only when it reaches your door.');
?>
<!DOCTYPE html>
<html lang="en" class="no-js">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?></title>
    <meta name="description" content="<?= e($meta_desc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($page_title) ?>">
    <meta property="og:description" content="<?= e($meta_desc) ?>">
    <meta property="og:url" content="<?= e(BASE_URL . '/landing.php') ?>">
    <?php if ($og_image): ?><meta property="og:image" content="<?= e($og_image) ?>"><?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <script>document.documentElement.className='js'</script>
    <link rel="preload" href="<?= BASE_URL ?>/assets/fonts/manrope-600.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/vendor/phosphor/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/landing.css">
    <link rel="icon" href="<?= BASE_URL ?>/assets/img/favicon.svg" type="image/svg+xml">
    <script type="application/ld+json"><?= json_encode([
        '@context' => 'https://schema.org', '@type' => 'FAQPage',
        'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faq),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
</head>
<body>
<a href="#main" class="skip button-sm">Skip to content</a>

<!-- Floating navigation -->
<header class="nav-wrap">
    <nav class="nav" id="nav" aria-label="Main">
        <a href="<?= BASE_URL ?>/landing.php" class="logo title-2"><i class="mk" aria-hidden="true"></i>NBOOKS</a>
        <div class="nav-links">
            <a href="#benefits" class="nav-link body-5">Why NBOOKS</a>
            <a href="#how" class="nav-link body-5">How it works</a>
            <a href="#faq" class="nav-link body-5">FAQ</a>
        </div>
        <div class="nav-actions">
            <?php if ($logged_in): ?>
                <a href="<?= BASE_URL ?>/customer/orders.php" class="nav-link body-5">My orders</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/customer/login.php" class="nav-link body-5">Log in</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/customer/cart.php" class="nav-link body-5 nav-cart" aria-label="Cart, <?= $cart_count ?> items"><i class="ph ph-shopping-cart" aria-hidden="true"></i><span class="cart-badge caption-3"><?= $cart_count ?></span></a>
            <a href="<?= e($shop_url) ?>" class="btn btn-sm button-sm">Browse books</a>
        </div>
        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="mobileMenu"><span></span><span></span></button>
    </nav>
</header>
<div class="mobile-menu" id="mobileMenu" aria-hidden="true">
    <div class="mobile-links">
        <a href="#benefits" class="title-1" style="--i:0">Why NBOOKS</a>
        <a href="#how" class="title-1" style="--i:1">How it works</a>
        <a href="#faq" class="title-1" style="--i:2">FAQ</a>
        <?php if ($logged_in): ?>
            <a href="<?= BASE_URL ?>/customer/orders.php" class="title-1" style="--i:3">My orders</a>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/customer/login.php" class="title-1" style="--i:3">Log in</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/customer/cart.php" class="title-1" style="--i:4">Cart (<?= $cart_count ?>)</a>
        <a href="<?= e($shop_url) ?>" class="btn btn-lg button-lg" style="--i:5"><?= e($cta_label) ?></a>
    </div>
</div>

<main id="main">

<!-- 1. Hero -->
<section class="hero container" id="top">
    <div class="hero-copy">
        <p class="eyebrow caption-1"><i class="ph ph-truck" aria-hidden="true"></i>Free delivery, pay on arrival</p>
        <h1 class="heading-1 hero-title">Your reading list,<br class="lg"> delivered free<br class="lg"> to your door</h1>
        <p class="hero-sub body-3">Order textbooks and good reads online, then pay cash when they arrive. No card needed, and nothing to pay up front.</p>
        <div class="hero-actions">
            <a href="<?= e($shop_url) ?>" class="btn btn-md button-md"><?= e($cta_label) ?><i class="ph ph-arrow-right" aria-hidden="true"></i></a>
        </div>
        <?php if ($book_count > 0): ?>
        <p class="proof caption-1"><i class="ph ph-books" aria-hidden="true"></i><?= $book_count ?> <?= $book_count === 1 ? 'title' : 'titles' ?> in stock across <?= $cat_count ?> <?= $cat_count === 1 ? 'category' : 'categories' ?></p>
        <?php endif; ?>
    </div>
    <div class="hero-visual" aria-label="New arrivals">
        <?php if ($shelf): ?>
        <div class="fan">
            <?php foreach ($shelf as $i => $b): ?>
            <a class="fan-book fan-<?= $i ?>" href="<?= BASE_URL ?>/customer/product.php?id=<?= (int)$b['id'] ?>" title="<?= e($b['title']) ?>"><img src="<?= BASE_URL ?>/uploads/<?= e($b['image']) ?>" alt="Cover of <?= e($b['title']) ?>" <?= $i === 0 ? '' : 'loading="lazy"' ?>></a>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="fan">
            <?php foreach (['N', 'B', 'K'] as $i => $ch): ?><div class="fan-book fan-<?= $i ?> fan-blank"><span class="heading-2"><?= $ch ?></span></div><?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- 2. Tagline reveal -->
<section class="tagline" aria-labelledby="tagline-h">
    <div class="container">
        <h2 class="heading-2 tagline-text" id="tagline-h" data-reveal-words>
            <span class="sr"><?= e(implode(' ', $words)) ?></span>
            <span aria-hidden="true"><?php foreach ($words as $w): ?><span class="word"><?= e($w) ?></span> <?php endforeach; ?></span>
        </h2>
    </div>
</section>

<!-- 3. Problem to solution -->
<section class="section container reveal" aria-labelledby="ps-h">
    <div class="section-head">
        <h2 class="heading-3" id="ps-h">Buying books should not mean chasing shops</h2>
        <p class="body-3 muted">Course lists are long and time is short. NBOOKS puts the whole catalogue in one place and brings your order to you.</p>
    </div>
    <div class="ps-grid">
        <article class="card ps-card">
            <h3 class="title-1">Without NBOOKS</h3>
            <ul class="ticks">
                <li class="body-3"><i class="ph ph-x" aria-hidden="true"></i>Visiting several shops to find one title</li>
                <li class="body-3"><i class="ph ph-x" aria-hidden="true"></i>Paying before you have seen the book</li>
                <li class="body-3"><i class="ph ph-x" aria-hidden="true"></i>Carrying a stack home yourself</li>
            </ul>
        </article>
        <article class="card ps-card ps-yes">
            <h3 class="title-1">With NBOOKS</h3>
            <ul class="ticks">
                <li class="body-3"><i class="ph ph-check" aria-hidden="true"></i>Search by title or author in one catalogue</li>
                <li class="body-3"><i class="ph ph-check" aria-hidden="true"></i>Pay cash only when the books arrive</li>
                <li class="body-3"><i class="ph ph-check" aria-hidden="true"></i>Free delivery to your door</li>
            </ul>
        </article>
    </div>
</section>

<!-- 4. Benefits -->
<section class="section container reveal" id="benefits" aria-labelledby="ben-h">
    <div class="section-head">
        <h2 class="heading-3" id="ben-h">Everything you need to order with confidence</h2>
    </div>
    <div class="benefits">
        <article class="card"><i class="ph ph-truck icon" aria-hidden="true"></i><h3 class="title-2">Free delivery</h3><p class="body-6 muted">There is no delivery charge on any order, whatever the size.</p></article>
        <article class="card"><i class="ph ph-hand-coins icon" aria-hidden="true"></i><h3 class="title-2">Pay on arrival</h3><p class="body-6 muted">Cash on delivery means you hand over payment when the books are in your hands.</p></article>
        <article class="card"><i class="ph ph-magnifying-glass icon" aria-hidden="true"></i><h3 class="title-2">Find a title fast</h3><p class="body-6 muted">Search by title or author, filter by category and sort by price or newest.</p></article>
        <article class="card"><i class="ph ph-shopping-cart icon" aria-hidden="true"></i><h3 class="title-2">Cart before login</h3><p class="body-6 muted">Fill your cart as a guest. It merges into your account when you log in.</p></article>
        <article class="card"><i class="ph ph-arrow-counter-clockwise icon" aria-hidden="true"></i><h3 class="title-2">Cancel while pending</h3><p class="body-6 muted">Change your mind before it ships and cancel from My orders. Stock goes back on the shelf.</p></article>
        <article class="card"><i class="ph ph-tag icon" aria-hidden="true"></i><h3 class="title-2">Clear prices</h3><p class="body-6 muted">Every price is shown in LKR on the book page, so there are no surprises at the door.</p></article>
    </div>
</section>

<!-- 5. Featured books -->
<section class="section container reveal" id="books" aria-labelledby="feat-h">
    <div class="section-head row">
        <h2 class="heading-3" id="feat-h">On the shelf now</h2>
        <a href="<?= e($shop_url) ?>" class="link body-4">See all books<i class="ph ph-arrow-right" aria-hidden="true"></i></a>
    </div>
    <?php if ($featured): ?>
    <div class="books">
        <?php foreach ($featured as $b): ?>
        <a class="book card-link" href="<?= BASE_URL ?>/customer/product.php?id=<?= (int)$b['id'] ?>">
            <div class="cover"><img src="<?= BASE_URL ?>/uploads/<?= e($b['image']) ?>" alt="Cover of <?= e($b['title']) ?>" loading="lazy"></div>
            <h3 class="title-3 clamp"><?= e($b['title']) ?></h3>
            <p class="caption-2 muted clamp1"><?= e($b['author']) ?></p>
            <p class="body-4 price">LKR <?= number_format((float)$b['price'], 2) ?></p>
        </a>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty card">
        <i class="ph ph-books icon" aria-hidden="true"></i>
        <h3 class="title-1">The shelves are being stocked</h3>
        <p class="body-6 muted">New titles are added regularly. Check the catalogue for what is available today.</p>
        <a href="<?= e($shop_url) ?>" class="btn btn-md button-md">Open the catalogue</a>
    </div>
    <?php endif; ?>
</section>

<!-- 6. How it works -->
<section class="section container reveal" id="how" aria-labelledby="how-h">
    <div class="section-head">
        <h2 class="heading-3" id="how-h">From search to doorstep in three steps</h2>
    </div>
    <ol class="steps">
        <li class="card"><span class="step-n heading-5">1</span><h3 class="title-2">Find your books</h3><p class="body-6 muted">Search by title or author, or browse a category. Add what you need to your cart.</p></li>
        <li class="card"><span class="step-n heading-5">2</span><h3 class="title-2">Check out in a minute</h3><p class="body-6 muted">Log in or register, then give a delivery address and a phone number.</p></li>
        <li class="card"><span class="step-n heading-5">3</span><h3 class="title-2">Pay when they arrive</h3><p class="body-6 muted">Your books come to your door free of charge. You pay cash on delivery.</p></li>
    </ol>
</section>

<!-- 7. Categories as proof of range -->
<?php if ($cats): ?>
<section class="section container reveal" aria-labelledby="cat-h">
    <div class="section-head">
        <h2 class="heading-3" id="cat-h">Browse by category</h2>
        <p class="body-3 muted">Course books, reference titles and good reads, sorted so you can go straight to the shelf you need.</p>
    </div>
    <div class="cats">
        <?php foreach ($cats as $c): ?>
        <a class="cat card-link" href="<?= BASE_URL ?>/index.php?cat=<?= (int)$c['id'] ?>#books"><span class="title-3"><?= e($c['name']) ?></span><span class="caption-2 muted"><?= (int)$c['n'] ?> <?= (int)$c['n'] === 1 ? 'book' : 'books' ?></span></a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- 8. FAQ -->
<section class="section container reveal" id="faq" aria-labelledby="faq-h">
    <div class="section-head">
        <h2 class="heading-3" id="faq-h">Questions, answered</h2>
    </div>
    <div class="faq">
        <?php foreach ($faq as $i => [$q, $a]): ?>
        <details class="faq-item"<?= $i === 0 ? ' open' : '' ?>>
            <summary class="title-2"><?= e($q) ?><i class="ph ph-plus" aria-hidden="true"></i></summary>
            <p class="body-6 muted"><?= e($a) ?></p>
        </details>
        <?php endforeach; ?>
    </div>
</section>

<!-- 9 + 10. Risk reversal and final CTA -->
<section class="section container reveal" aria-labelledby="final-h">
    <div class="final">
        <h2 class="heading-3" id="final-h">Nothing to pay until your books arrive</h2>
        <p class="body-3">Order today, pay cash on delivery, and cancel from My orders if your plans change before the order ships.</p>
        <a href="<?= e($shop_url) ?>" class="btn btn-md button-md btn-light"><?= e($cta_label) ?><i class="ph ph-arrow-right" aria-hidden="true"></i></a>
    </div>
</section>

</main>

<footer class="footer">
    <div class="container footer-inner">
        <div class="footer-brand">
            <a href="<?= BASE_URL ?>/landing.php" class="logo title-2"><i class="mk" aria-hidden="true"></i>NBOOKS</a>
            <p class="body-6 muted">Textbooks, reference materials and good reads, delivered free.</p>
        </div>
        <nav class="footer-links" aria-label="Footer">
            <a href="<?= e($shop_url) ?>" class="body-5">All books</a>
            <a href="<?= BASE_URL ?>/customer/cart.php" class="body-5">Cart</a>
            <?php if ($logged_in): ?><a href="<?= BASE_URL ?>/customer/orders.php" class="body-5">My orders</a>
            <?php else: ?><a href="<?= BASE_URL ?>/customer/register.php" class="body-5">Register</a><?php endif; ?>
            <a href="<?= BASE_URL ?>/privacy.php" class="body-5">Privacy policy</a>
            <a href="<?= BASE_URL ?>/terms.php" class="body-5">Terms</a>
        </nav>
    </div>
    <div class="container footer-bottom caption-2 muted"><span>© <?= date('Y') ?> NBOOKS. All rights reserved.</span><span>Free delivery. Pay on arrival.</span></div>
</footer>

<script src="<?= BASE_URL ?>/assets/js/landing.js" defer></script>
</body>
</html>
