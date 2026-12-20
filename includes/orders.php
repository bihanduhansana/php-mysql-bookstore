<?php
// Order lifecycle. Every stock change happens inside a transaction so stock and orders can never disagree.

/**
 * Turn the logged-in customer's cart into an order.
 * Returns ['ok' => true, 'order_id' => n] or ['ok' => false, 'error' => '...'].
 */
function place_order(mysqli $conn, int $customer_id, string $address, string $phone): array {
    mysqli_begin_transaction($conn);
    try {
        // Read the cart inside the transaction so prices and quantities are the ones we charge.
        $items = db_all($conn,
            'SELECT p.id, p.title, p.price, c.quantity FROM cart c JOIN products p ON p.id = c.product_id
             WHERE c.customer_id = ?', 'i', $customer_id);
        if (!$items) { mysqli_rollback($conn); return ['ok' => false, 'error' => 'Your cart is empty.']; }

        $total = 0;
        foreach ($items as $it) $total += $it['price'] * $it['quantity'];

        db_exec($conn, "INSERT INTO orders (customer_id, total_amount, delivery_address, phone, status) VALUES (?, ?, ?, ?, 'pending')",
                'idss', $customer_id, $total, $address, $phone);
        $order_id = mysqli_insert_id($conn);

        foreach ($items as $it) {
            // Conditional update: only succeeds while enough copies remain. Prevents overselling.
            $taken = db_exec($conn, 'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?', 'iii', $it['quantity'], $it['id'], $it['quantity']);
            if ($taken !== 1) {
                mysqli_rollback($conn);
                return ['ok' => false, 'error' => '"' . $it['title'] . '" does not have enough copies left. Please update your cart.'];
            }
            db_exec($conn, 'INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)',
                    'iiid', $order_id, $it['id'], $it['quantity'], $it['price']);
        }
        db_exec($conn, 'DELETE FROM cart WHERE customer_id = ?', 'i', $customer_id);
        mysqli_commit($conn);
        return ['ok' => true, 'order_id' => $order_id];
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        return ['ok' => false, 'error' => 'Something went wrong placing your order. Nothing was charged. Please try again.'];
    }
}

/**
 * Change an order's status. Cancelling puts the books back on the shelf.
 * $only_customer: when set, the order must belong to that customer and still be pending (customer self-service).
 */
function set_order_status(mysqli $conn, int $order_id, string $new, ?int $only_customer = null): array {
    if (!in_array($new, ['pending', 'confirmed', 'delivered', 'cancelled'], true)) return ['ok' => false, 'error' => 'Unknown status.'];
    mysqli_begin_transaction($conn);
    try {
        $order = db_one($conn, 'SELECT id, customer_id, status FROM orders WHERE id = ? FOR UPDATE', 'i', $order_id);
        if (!$order || ($only_customer !== null && (int)$order['customer_id'] !== $only_customer)) {
            mysqli_rollback($conn); return ['ok' => false, 'error' => 'Order not found.'];
        }
        $old = $order['status'];
        if ($old === $new) { mysqli_rollback($conn); return ['ok' => true, 'unchanged' => true]; }
        if ($only_customer !== null && $old !== 'pending') {
            mysqli_rollback($conn); return ['ok' => false, 'error' => 'This order is already being processed, so it can no longer be cancelled here. Please contact the store.'];
        }
        if ($old === 'cancelled') { mysqli_rollback($conn); return ['ok' => false, 'error' => 'A cancelled order cannot be reopened. Ask the customer to place a new one.']; }
        if ($old === 'delivered' && $new === 'cancelled') { mysqli_rollback($conn); return ['ok' => false, 'error' => 'A delivered order cannot be cancelled.']; }

        if ($new === 'cancelled') {
            foreach (db_all($conn, 'SELECT product_id, quantity FROM order_items WHERE order_id = ?', 'i', $order_id) as $it) {
                db_exec($conn, 'UPDATE products SET stock = stock + ? WHERE id = ?', 'ii', $it['quantity'], $it['product_id']);
            }
        }
        db_exec($conn, 'UPDATE orders SET status = ? WHERE id = ?', 'si', $new, $order_id);
        mysqli_commit($conn);
        return ['ok' => true];
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        return ['ok' => false, 'error' => 'Could not update the order. Please try again.'];
    }
}

function valid_phone(string $phone): bool {
    return (bool)preg_match('/^\+?[0-9 ()-]{7,20}$/', $phone) && strlen(preg_replace('/\D/', '', $phone)) >= 7;
}
