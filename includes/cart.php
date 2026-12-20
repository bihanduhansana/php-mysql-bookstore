<?php
// Cart logic. Works for guests (stored in the session) and logged-in customers (stored in the database).
// Logging in merges the guest cart into the customer's saved cart.
// Everything is keyed by product id.

function cart_is_guest(): bool { return !isset($_SESSION['customer_id']); }

/** Current cart as a list of rows: product fields + quantity + subtotal. */
function cart_items(mysqli $conn): array {
    if (cart_is_guest()) {
        $ids = array_map('intval', array_keys($_SESSION['guest_cart'] ?? []));
        if (!$ids) return [];
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $rows = db_all($conn, "SELECT * FROM products WHERE id IN ($marks)", str_repeat('i', count($ids)), ...$ids);
        foreach ($rows as &$r) $r['quantity'] = (int)$_SESSION['guest_cart'][$r['id']];
        unset($r);
    } else {
        $rows = db_all($conn,
            'SELECT p.*, c.quantity FROM cart c JOIN products p ON p.id = c.product_id
             WHERE c.customer_id = ? ORDER BY c.id', 'i', $_SESSION['customer_id']);
    }
    foreach ($rows as &$r) $r['subtotal'] = $r['price'] * $r['quantity'];
    return $rows;
}

function cart_total(array $items): float {
    return array_sum(array_column($items, 'subtotal'));
}

function getCartCount(mysqli $conn): int {
    if (cart_is_guest()) return (int)array_sum($_SESSION['guest_cart'] ?? []);
    $row = db_one($conn, 'SELECT COALESCE(SUM(quantity),0) AS n FROM cart WHERE customer_id = ?', 'i', $_SESSION['customer_id']);
    return (int)$row['n'];
}

function cart_quantity(mysqli $conn, int $pid): int {
    if (cart_is_guest()) return (int)($_SESSION['guest_cart'][$pid] ?? 0);
    $row = db_one($conn, 'SELECT quantity FROM cart WHERE customer_id = ? AND product_id = ?', 'ii', $_SESSION['customer_id'], $pid);
    return (int)($row['quantity'] ?? 0);
}

/** Set an exact quantity (0 removes). Always capped at the stock on the shelf. Returns the quantity stored. */
function cart_set(mysqli $conn, int $pid, int $qty): int {
    $product = db_one($conn, 'SELECT stock FROM products WHERE id = ?', 'i', $pid);
    $qty = $product ? max(0, min($qty, (int)$product['stock'])) : 0;

    if (cart_is_guest()) {
        if ($qty > 0) $_SESSION['guest_cart'][$pid] = $qty; else unset($_SESSION['guest_cart'][$pid]);
        return $qty;
    }
    $cid = $_SESSION['customer_id'];
    if ($qty === 0) {
        db_exec($conn, 'DELETE FROM cart WHERE customer_id = ? AND product_id = ?', 'ii', $cid, $pid);
    } elseif (cart_quantity($conn, $pid) > 0) {
        db_exec($conn, 'UPDATE cart SET quantity = ? WHERE customer_id = ? AND product_id = ?', 'iii', $qty, $cid, $pid);
    } else {
        db_exec($conn, 'INSERT INTO cart (customer_id, product_id, quantity) VALUES (?, ?, ?)', 'iii', $cid, $pid, $qty);
    }
    return $qty;
}

/** Add to whatever is already in the cart (capped at stock). Returns the new quantity. */
function cart_add(mysqli $conn, int $pid, int $qty): int {
    return cart_set($conn, $pid, cart_quantity($conn, $pid) + max(1, $qty));
}

function cart_remove(mysqli $conn, int $pid): void { cart_set($conn, $pid, 0); }

/** Call right after a successful login. */
function cart_merge_guest(mysqli $conn): void {
    $guest = $_SESSION['guest_cart'] ?? [];
    unset($_SESSION['guest_cart']);
    foreach ($guest as $pid => $qty) cart_add($conn, (int)$pid, (int)$qty);
}
