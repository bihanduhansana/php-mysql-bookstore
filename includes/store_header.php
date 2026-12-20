<?php
// Shared storefront header. Set $page_title first. Optional: $search_value to prefill the search box.
require __DIR__ . '/head.php';
$cart_count = getCartCount($conn);
$flash = getFlash();
$search_value = $search_value ?? '';
?>
<body>
<a href="#main" class="skip">Skip to content</a>
<header>
    <div class="header-top">
        <a href="<?= BASE_URL ?>/index.php" class="logo"><i class="mk" aria-hidden="true"></i>NBOOKS</a>
        <form class="search-bar" method="GET" action="<?= BASE_URL ?>/index.php" role="search">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" name="search" placeholder="Search title or author" aria-label="Search books" value="<?= e($search_value) ?>">
            <button type="submit">Search</button>
        </form>
        <nav class="header-actions" aria-label="Account">
            <?php if (isset($_SESSION['customer_id'])): ?>
                <span class="hello">Hi, <?= e($_SESSION['customer_name'] ?? '') ?></span>
                <a href="<?= BASE_URL ?>/customer/orders.php" class="btn-header">My orders</a>
                <a href="<?= BASE_URL ?>/customer/logout.php" class="btn-header">Logout</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/customer/login.php" class="btn-header">Login</a>
                <a href="<?= BASE_URL ?>/customer/register.php" class="btn-header btn-register">Register</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/customer/cart.php" class="cart-btn">Cart <span class="cart-count"><?= $cart_count ?></span></a>
        </nav>
    </div>
</header>
<?php if ($flash): ?>
<div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<div id="main">
