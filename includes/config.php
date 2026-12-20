<?php
// NBOOKS - configuration and shared helpers.
// Edit the five values below to match your local setup.

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'nbooks_db');
define('BASE_URL', 'http://localhost/nbooks');   // no trailing slash

define('PAGE_SIZE', 12);                          // books per page on the storefront

// Throw exceptions on SQL errors instead of failing silently (needed for transactions).
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $ex) {
    http_response_code(500);
    die('<div style="font-family:sans-serif;padding:40px;color:#b3392b;"><h2>Database connection failed</h2>'
      . '<p>Check the settings in <code>includes/config.php</code> and that you imported <code>database/schema.sql</code>.</p></div>');
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ---------- Output escaping ----------
   Store raw text in the database. Escape ONLY when printing, with e(). */
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* ---------- Prepared statements ----------
   db_all($conn, 'SELECT * FROM products WHERE id = ?', 'i', $id)
   Types: i = integer, d = decimal, s = string. Values are sent separately from the SQL,
   so user input can never change the meaning of the query (no SQL injection). */
function db_run(mysqli $conn, string $sql, string $types = '', ...$params): mysqli_stmt {
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    return $stmt;
}
function db_all(mysqli $conn, string $sql, string $types = '', ...$params): array {
    $stmt = db_run($conn, $sql, $types, ...$params);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}
function db_one(mysqli $conn, string $sql, string $types = '', ...$params): ?array {
    return db_all($conn, $sql, $types, ...$params)[0] ?? null;
}
/** Runs INSERT/UPDATE/DELETE. Returns the number of affected rows. */
function db_exec(mysqli $conn, string $sql, string $types = '', ...$params): int {
    $stmt = db_run($conn, $sql, $types, ...$params);
    $n = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $n;
}

/* ---------- Small helpers ---------- */
/* ---------- Text helpers (use mbstring when the server has it, plain PHP otherwise) ---------- */
function initial(string $s): string {
    return function_exists('mb_substr') ? initial($s) : strtoupper(substr($s, 0, 1));
}
function trunc(string $s, int $max): string {
    if (function_exists('mb_strimwidth')) return mb_strimwidth($s, 0, $max, '…');
    return strlen($s) > $max ? substr($s, 0, $max - 1) . '…' : $s;
}

function clean($value): string { return trim((string)$value); }

function redirect(string $url): void {
    header("Location: $url");
    exit();
}

function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function getFlash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/* ---------- CSRF protection ----------
   Every state-changing form includes csrf_field(); every handler calls csrf_check() first.
   A forged request from another site cannot know the token stored in your session. */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function csrf_check(): void {
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        setFlash('error', 'Your session expired. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? BASE_URL . '/index.php');
    }
}

/* ---------- Auth ---------- */
function requireAdmin(): void {
    if (!isset($_SESSION['admin_id'])) redirect(BASE_URL . '/admin/login.php');
}
function requireCustomer(string $returnTo = ''): void {
    if (!isset($_SESSION['customer_id'])) {
        if ($returnTo !== '') $_SESSION['after_login'] = $returnTo;
        redirect(BASE_URL . '/customer/login.php');
    }
}
/** Only follow redirects that stay inside this site (prevents open-redirect tricks). */
function local_url(?string $target, string $fallback = ''): string {
    $fallback = $fallback ?: BASE_URL . '/index.php';
    $base = parse_url(BASE_URL, PHP_URL_PATH) ?: '';
    $path = parse_url((string)$target, PHP_URL_PATH) ?: '';
    $ok = $target && $target[0] === '/' && ($target[1] ?? '') !== '/' && strpos($path, $base . '/') === 0;
    return $ok ? $target : $fallback;
}

/* ---------- Cover image upload ----------
   Returns the saved file name, '' when nothing was uploaded, or null on error (message in $error). */
function save_cover_image(array $file, ?string &$error): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
    if ($file['error'] !== UPLOAD_ERR_OK) { $error = 'Image upload failed. Please try again.'; return null; }
    if ($file['size'] > 4 * 1024 * 1024)  { $error = 'Image is too large (max 4 MB).'; return null; }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($types[$info[2]])) { $error = 'Invalid image. Use a JPG, PNG, WebP or GIF file.'; return null; }
    $name = uniqid('book_') . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $name)) { $error = 'Could not save the image.'; return null; }
    return $name;
}
function delete_cover_image(?string $name): void {
    $path = __DIR__ . '/../uploads/' . basename((string)$name);
    if ($name && is_file($path)) @unlink($path);
}

require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/orders.php';
