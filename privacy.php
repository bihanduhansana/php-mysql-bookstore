<?php
require_once __DIR__ . '/includes/config.php';
$page_title = 'Privacy policy | NBOOKS';
include __DIR__ . '/includes/store_header.php';
?>
<main class="container" style="max-width:720px;padding-top:40px;padding-bottom:64px;">
    <h1 style="margin-bottom:16px;">Privacy policy</h1>
    <p style="color:#5d6a62;margin-bottom:24px;">Draft for review. Have the shop owner check this wording before launch.</p>
    <h2 style="margin:24px 0 8px;font-size:22px;">What we collect</h2>
    <p>When you register we store your name, email address, phone number and a hashed password. When you place an order we store the delivery address and phone number you enter, and the items ordered.</p>
    <h2 style="margin:24px 0 8px;font-size:22px;">How we use it</h2>
    <p>We use this information only to run your account, deliver your orders and contact you about them. Payment is cash on delivery, so we do not collect card details.</p>
    <h2 style="margin:24px 0 8px;font-size:22px;">Cookies</h2>
    <p>The site uses a session cookie to keep you logged in and to remember your cart. It is not used for advertising.</p>
    <h2 style="margin:24px 0 8px;font-size:22px;">Your choices</h2>
    <p>To correct or delete your account details, contact the shop.</p>
    <p style="margin-top:32px;"><a class="inline-link" href="<?= BASE_URL ?>/landing.php">Back to the home page</a></p>
</main>
<?php include __DIR__ . '/includes/store_footer.php'; ?>
