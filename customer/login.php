<?php
require_once '../includes/config.php';
if (isset($_SESSION['customer_id'])) redirect(BASE_URL . '/index.php');

$error = '';
$email = clean($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $password = $_POST['password'] ?? '';
    $customer = $email !== '' ? db_one($conn, 'SELECT id, name, password FROM customers WHERE email = ?', 's', $email) : null;

    if ($customer && password_verify($password, $customer['password'])) {
        $guest = $_SESSION['guest_cart'] ?? [];
        $after = $_SESSION['after_login'] ?? '';
        session_regenerate_id(true);                         // new session id after login (prevents session fixation)
        $_SESSION['customer_id']   = (int)$customer['id'];
        $_SESSION['customer_name'] = $customer['name'];
        $_SESSION['guest_cart']    = $guest;
        cart_merge_guest($conn);                             // guest cart joins the saved cart
        setFlash('success', 'Welcome back, ' . $customer['name'] . '!');
        unset($_SESSION['after_login']);
        redirect(local_url($after));
    }
    $error = 'Invalid email or password.';
}
$flash = getFlash();
$page_title = 'Login — NBOOKS';
require '../includes/head.php';
?>
<body class="auth">
<div class="card">
    <a href="../index.php" class="logo"><i class="mk" aria-hidden="true"></i>NBOOKS</a>
    <div class="tagline">Your online bookstore</div>
    <h2>Welcome back</h2>

    <?php if ($error): ?><div class="error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($flash): ?><div class="<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>

    <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group"><label for="email">Email address</label><input type="email" id="email" name="email" placeholder="you@email.com" required autofocus value="<?= e($email) ?>"></div>
        <div class="form-group"><label for="password">Password</label><input type="password" id="password" name="password" placeholder="Your password" required></div>
        <button type="submit" class="btn">Login</button>
    </form>
    <div class="links">New here? <a href="register.php">Create a free account</a></div>
</div>
</body>
</html>
