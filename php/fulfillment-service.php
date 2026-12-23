<?php
require_once __DIR__ . '/compliance-tracking.php';
require_once __DIR__ . '/business-features.php';

function fulfill_paid_order(mysqli $conn, int $businessId, int $orderId, int $actorId, string $actorName): void {
    try {
        ensure_phase3_tracking_schema($conn);
        ensure_business_features_schema($conn);
        $conn->begin_transaction();
        $stmt = $conn->prepare('SELECT status, payment_status FROM orders WHERE id = ? AND business_id = ? FOR UPDATE');
        $stmt->bind_param('ii', $orderId, $businessId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$order || $order['status'] !== 'paid_attention' || $order['payment_status'] !== 'paid') throw new RuntimeException('This order does not need stock allocation.');
        $stmt = $conn->prepare("SELECT COUNT(*) FROM sale_returns WHERE order_id=? AND business_id=? AND status IN ('requested','completed')");
        $stmt->bind_param('ii', $orderId, $businessId);
        $stmt->execute();
        $hasReturns = intval($stmt->get_result()->fetch_row()[0]) > 0;
        $stmt->close();
        if ($hasReturns) throw new RuntimeException('An order with active or completed returns cannot allocate its original stock. Resolve the return separately.');
        $stmt = $conn->prepare('SELECT product_id, SUM(quantity) AS quantity FROM order_items WHERE order_id = ? AND business_id = ? GROUP BY product_id ORDER BY product_id');
        $stmt->bind_param('ii', $orderId, $businessId);
        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        if (!$items) throw new RuntimeException('The order has no items.');
        foreach ($items as $item) {
            $productId = intval($item['product_id']);
            $quantity = intval($item['quantity']);
            $stmt = $conn->prepare('SELECT stock FROM products WHERE id = ? AND business_id = ? FOR UPDATE');
            $stmt->bind_param('ii', $productId, $businessId);
            $stmt->execute();
            $product = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$product || $quantity <= 0 || intval($product['stock']) < $quantity) throw new RuntimeException('Some products are missing or still need restocking. No stock was allocated.');
            $stmt = $conn->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND business_id = ?');
            $stmt->bind_param('iii', $quantity, $productId, $businessId);
            $stmt->execute();
            $stmt->close();
            tracking_log_inventory_adjustment($conn, $businessId, $productId, -$quantity, 'payment_recovery_fulfilled', $orderId, intval($product['stock']), intval($product['stock']) - $quantity, 'Owner allocated stock for a confirmed payment', $actorId, $actorName);
        }
        $stmt = $conn->prepare("UPDATE orders SET status = 'processing', notes = CONCAT(COALESCE(notes, ''), ' | Owner allocated stock after restocking.') WHERE id = ? AND business_id = ?");
        $stmt->bind_param('ii', $orderId, $businessId);
        $stmt->execute();
        $stmt->close();
        tracking_log_business_event($conn, $businessId, 'order.recovery_fulfill', 'order', $orderId, ['status' => 'processing'], $actorId, $actorName);
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}
