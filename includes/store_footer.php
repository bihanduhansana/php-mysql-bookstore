</div><!-- /#main -->
<footer>
    <div class="footer-grid">
        <div class="footer-brand">
            <a href="<?= BASE_URL ?>/index.php" class="logo"><i class="mk" aria-hidden="true"></i>NBOOKS</a>
            <p>Affordable textbooks, reference materials and good reads in one place, supporting your studies every step of the way.</p>
        </div>
        <div class="footer-col">
            <h4>Account</h4>
            <?php if (isset($_SESSION['customer_id'])): ?>
                <a href="<?= BASE_URL ?>/customer/orders.php">My orders</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/customer/register.php">Register</a>
                <a href="<?= BASE_URL ?>/customer/login.php">Login</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/customer/cart.php">My cart</a>
        </div>
    </div>
    <div class="footer-bottom">
        <span>© <?= date('Y') ?> NBOOKS. All rights reserved.</span>
        <span>Free delivery · pay on arrival</span>
    </div>
</footer>
</body>
</html>
