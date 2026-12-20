<?php
require_once '../includes/config.php';
if (isset($_SESSION['customer_id'])) redirect(BASE_URL . '/index.php');

$error = '';
$name = clean($_POST['name'] ?? ''); $email = clean($_POST['email'] ?? ''); $phone = clean($_POST['phone'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif ($phone !== '' && !valid_phone($phone)) {
        $error = 'Invalid phone number.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (db_one($conn, 'SELECT id FROM customers WHERE email = ?', 's', $email)) {
        $error = 'An account with this email already exists.';
    } else {
        db_exec($conn, 'INSERT INTO customers (name, email, phone, password) VALUES (?, ?, ?, ?)', 'ssss',
                $name, $email, $phone, password_hash($password, PASSWORD_DEFAULT));
        $new_id = mysqli_insert_id($conn);

        // Sign the new customer straight in and keep whatever they already put in the cart.
        $guest = $_SESSION['guest_cart'] ?? [];
        $after = $_SESSION['after_login'] ?? '';
        session_regenerate_id(true);
        $_SESSION['customer_id']   = $new_id;
        $_SESSION['customer_name'] = $name;
        $_SESSION['guest_cart']    = $guest;
        cart_merge_guest($conn);
        setFlash('success', 'Welcome to NBOOKS, ' . $name . '!');
        unset($_SESSION['after_login']);
        redirect(local_url($after));
    }
}
$page_title = 'Register — NBOOKS';
require '../includes/head.php';
?>
<body class="auth">
<div class="card">
    <a href="../index.php" class="logo"><i class="mk" aria-hidden="true"></i>NBOOKS</a>
    <div class="tagline">Your online bookstore</div>
    <h2>Create your account</h2>

    <?php if ($error): ?><div class="error" role="alert"><?= e($error) ?></div><?php endif; ?>

    <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group"><label for="name">Full name *</label><input type="text" id="name" name="name" placeholder="e.g. Kavindu Perera" required value="<?= e($name) ?>"></div>
        <div class="form-group"><label for="email">Email address *</label><input type="email" id="email" name="email" placeholder="you@email.com" required value="<?= e($email) ?>"></div>
        <div class="form-group"><label for="phone">Phone (optional)</label><input type="tel" id="phone" name="phone" placeholder="07X XXX XXXX" value="<?= e($phone) ?>"></div>
        <div class="row-2">
            <div class="form-group"><label for="password">Password *</label><input type="password" id="password" name="password" placeholder="At least 6 characters" required></div>
            <div class="form-group"><label for="confirm_password">Confirm password *</label><input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat password" required></div>
        </div>
        <button type="submit" class="btn">Create account</button>
    </form>
    <div class="login-link">Already have an account? <a href="login.php">Login here</a></div>
</div>
</body>
</html>
