<?php
// Admin layout (top half). Pages set $page_title first, then include this file and 'footer.php'.
$current_page = basename($_SERVER['PHP_SELF']);
$css = 'admin';
$page_title_full = ($page_title ?? 'Admin') . ' — NBOOKS Admin';
$flash = getFlash();
$_t = $page_title ?? 'Admin';
$page_title = $page_title_full;
require __DIR__ . '/../includes/head.php';
$page_title = $_t;
?>
<body>

<aside class="sidebar">
    <div class="sidebar-logo">
        <a href="dashboard.php" class="logo"><i class="mk" aria-hidden="true"></i>NBOOKS</a>
        <div class="admin-tag">Admin panel</div>
    </div>

    <div class="nav-section">Main</div>
    <a href="dashboard.php" class="nav-item <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>

    <div class="nav-section">Catalogue</div>
    <a href="products.php" class="nav-item <?= in_array($current_page, ['products.php', 'add_product.php', 'edit_product.php']) ? 'active' : '' ?>">Books</a>
    <a href="categories.php" class="nav-item <?= $current_page === 'categories.php' ? 'active' : '' ?>">Categories</a>

    <div class="nav-section">Sales</div>
    <a href="orders.php" class="nav-item <?= $current_page === 'orders.php' ? 'active' : '' ?>">Orders</a>
    <a href="customers.php" class="nav-item <?= $current_page === 'customers.php' ? 'active' : '' ?>">Customers</a>

    <div class="sidebar-footer">
        <div class="admin-info">Logged in as<strong><?= e($_SESSION['admin_name'] ?? 'Admin') ?></strong></div>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</aside>

<div class="main-wrap">
    <div class="topbar">
        <h1 class="page-title"><?= e($page_title ?? 'Dashboard') ?></h1>
        <div class="topbar-right"><a href="../index.php" target="_blank" class="view-store">View store</a></div>
    </div>
    <div class="content">
<?php if ($flash): ?>
<div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
