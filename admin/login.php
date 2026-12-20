<?php
require_once '../includes/config.php';
if (isset($_SESSION['admin_id'])) redirect(BASE_URL . '/admin/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = clean($_POST['username'] ?? '');
    $admin = db_one($conn, 'SELECT id, username, password FROM admins WHERE username = ?', 's', $username);
    if ($admin && password_verify($_POST['password'] ?? '', $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id']   = (int)$admin['id'];
        $_SESSION['admin_name'] = $admin['username'];
        redirect(BASE_URL . '/admin/dashboard.php');
    }
    $error = 'Invalid username or password.';
}
$page_title = 'Admin Login — NBOOKS';
require '../includes/head.php';
?>
<body class="auth">
<div class="card">
    <a href="../index.php" class="logo"><i class="mk" aria-hidden="true"></i>NBOOKS</a>
    <div class="admin-tag" style="display:block;width:max-content;">Admin panel</div>
    <h2>Sign in</h2>
    <?php if ($error): ?><div class="error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group"><label for="username">Username</label><input type="text" id="username" name="username" required autofocus value="<?= e($_POST['username'] ?? '') ?>"></div>
        <div class="form-group"><label for="password">Password</label><input type="password" id="password" name="password" required></div>
        <button type="submit" class="btn dark">Sign in</button>
    </form>
    <a href="../index.php" class="back">← Back to store</a>
</div>
</body>
</html>
