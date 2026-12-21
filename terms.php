<?php
require_once __DIR__ . '/includes/config.php';
$page_title = 'Terms of service | NBOOKS';
include __DIR__ . '/includes/store_header.php';
?>
<main class="container" style="max-width:720px;padding-top:40px;padding-bottom:64px;">
    <h1 style="margin-bottom:16px;">Terms of service</h1>
    <p style="color:#5d6a62;margin-bottom:24px;">Draft for review. Have the shop owner check this wording before launch.</p>
    <h2 style="margin:24px 0 8px;font-size:22px;">Orders</h2>
    <p>An order is a request to buy the books in your cart. Prices are shown in LKR and delivery is free.</p>
    <h2 style="margin:24px 0 8px;font-size:22px;">Payment</h2>
    <p>You pay in cash when your books are delivered.</p>
    <h2 style="margin:24px 0 8px;font-size:22px;">Cancellations</h2>
    <p>You can cancel an order from My orders while its status is pending. Once an order has moved on, contact the shop.</p>
    <h2 style="margin:24px 0 8px;font-size:22px;">Availability</h2>
    <p>Stock is limited. A book that is out of stock cannot be added to your cart.</p>
    <p style="margin-top:32px;"><a class="inline-link" href="<?= BASE_URL ?>/landing.php">Back to the home page</a></p>
</main>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
