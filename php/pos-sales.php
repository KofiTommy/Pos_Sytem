<?php
header('Content-Type: application/json');
include 'admin-auth.php';
require_roles_api(['owner', 'sales']);
include 'db-connection.php';
include 'payment-schema.php';
include 'staff-tracking-schema.php';
include 'tenant-context.php';
include_once __DIR__ . '/compliance-tracking.php';
include_once __DIR__ . '/business-features.php';

function respond($success, $message = '', $extra = []) {
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));
    exit();
}

function parse_ymd_date($rawDate) {
    $date = trim((string)$rawDate);
    if ($date === '') {
        return null;
    }

    $dateObj = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dateObj) {
        return null;
    }

    $errors = DateTime::getLastErrors();
    if (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0)) {
        return null;
    }

    if ($dateObj->format('Y-m-d') !== $date) {
        return null;
    }

    return $dateObj;
}

try {
    ensure_payment_schema($conn);
    ensure_staff_tracking_schema($conn);
    ensure_multitenant_schema($conn);
    ensure_phase3_tracking_schema($conn);
    ensure_business_features_schema($conn);
    $businessId = current_business_id();
    if ($businessId <= 0) {
        throw new Exception('Invalid business context. Please sign in again.');
    }
    $actorUserId = tracking_actor_user_id();
    $actorUsername = tracking_actor_username();

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $rawBody = file_get_contents('php://input');
    $body = json_decode($rawBody, true);
    if (!is_array($body)) {
        $body = [];
    }

    if ($method === 'PUT') {
        if (current_user_role() !== 'owner') {
            http_response_code(403);
            respond(false, 'Only the owner can edit or change the status of a sale.');
        }
        $orderId = isset($body['order_id']) ? intval($body['order_id']) : 0;
        $customerName = isset($body['customer_name']) ? trim($body['customer_name']) : '';
        $status = isset($body['status']) ? trim($body['status']) : '';
        $notes = isset($body['notes']) ? trim($body['notes']) : '';

        if ($orderId <= 0) {
            respond(false, 'Invalid order ID');
        }
        if ($customerName === '') {
            respond(false, 'Customer name is required');
        }
        if (strlen($customerName) > 200) {
            respond(false, 'Customer name is too long');
        }

        $allowedStatuses = ['pending', 'paid', 'processing', 'completed', 'cancelled', 'refunded', 'paid_attention'];
        if (!in_array($status, $allowedStatuses, true)) {
            respond(false, 'Invalid status');
        }

        $conn->begin_transaction();
        $currentStmt = $conn->prepare(
            "SELECT id, customer_name, status, payment_status, payment_method, notes
             FROM orders
             WHERE id = ? AND business_id = ?
             LIMIT 1 FOR UPDATE"
        );
        $currentStmt->bind_param('ii', $orderId, $businessId);
        $currentStmt->execute();
        $current = $currentStmt->get_result()->fetch_assoc();
        $currentStmt->close();
        if (!$current) {
            respond(false, 'Sale not found');
        }
        if($status==='refunded'&&$current['status']!=='refunded')respond(false,'Use the Returns page to record refunded quantities and payment confirmation.');
        if($current['payment_status']==='refunded'&&$status!==$current['status'])respond(false,'A refunded order cannot be marked paid again.');
        $returnCheck=$conn->prepare("SELECT COUNT(*) AS total FROM sale_returns WHERE order_id=? AND business_id=? AND status='requested'");
        $returnCheck->bind_param('ii',$orderId,$businessId);$returnCheck->execute();$pendingReturns=intval($returnCheck->get_result()->fetch_assoc()['total']);$returnCheck->close();
        if($pendingReturns&&$status!==$current['status'])respond(false,'Complete or cancel pending returns before changing this order status.');
        if (($current['status'] === 'paid_attention' && $status !== 'paid_attention')
            || ($current['status'] !== 'paid_attention' && $status === 'paid_attention')) {
            respond(false, 'Use Allocate Stock for a paid order needing fulfilment. Contact the customer separately if a refund is required.');
        }
        if ($current['payment_method'] === 'paystack' && $current['payment_status'] !== 'paid' && in_array($status, ['paid', 'processing', 'completed'], true)) {
            respond(false, 'Gateway payment must be verified before confirming this order.');
        }
        $paymentStatus = (string)$current['payment_status'];
        if ($status === 'paid' && $current['payment_method'] !== 'paystack') $paymentStatus = 'paid';

        $stmt = $conn->prepare("UPDATE orders SET customer_name = ?, status = ?, notes = ?, payment_status = ? WHERE id = ? AND business_id = ?");
        $stmt->bind_param('ssssii', $customerName, $status, $notes, $paymentStatus, $orderId, $businessId);
        $stmt->execute();
        $stmt->close();

        tracking_log_business_event(
            $conn,
            $businessId,
            'order.update',
            'order',
            $orderId,
            [
                'before' => [
                    'customer_name' => (string)($current['customer_name'] ?? ''),
                    'status' => (string)($current['status'] ?? ''),
                    'notes' => (string)($current['notes'] ?? '')
                ],
                'after' => [
                    'customer_name' => $customerName,
                    'status' => $status,
                    'notes' => $notes
                ]
            ],
            $actorUserId,
            $actorUsername
        );

        $conn->commit();
        respond(true, 'Sale updated successfully');
    }

    if ($method === 'DELETE') {
        if (current_user_role() !== 'owner') {
            respond(false, 'Only owner can delete sales records');
        }

        $orderId = isset($body['order_id']) ? intval($body['order_id']) : 0;
        if ($orderId <= 0 && isset($_GET['order_id'])) {
            $orderId = intval($_GET['order_id']);
        }
        if ($orderId <= 0) {
            respond(false, 'Invalid order ID');
        }

        $conn->begin_transaction();
        try {
            $orderStmt = $conn->prepare(
                "SELECT id, customer_name, status, payment_status, payment_method, total
                 FROM orders
                 WHERE id = ? AND business_id = ?
                 FOR UPDATE"
            );
            $orderStmt->bind_param('ii', $orderId, $businessId);
            $orderStmt->execute();
            $order = $orderStmt->get_result()->fetch_assoc();
            $orderStmt->close();
            if (!$order) {
                throw new Exception('Sale not found');
            }
            if ($order['payment_method'] === 'paystack') throw new Exception('Gateway orders must be retained for payment reconciliation.');
            $returnCheck=$conn->prepare('SELECT COUNT(*) AS total FROM sale_returns WHERE order_id=? AND business_id=?');
            $returnCheck->bind_param('ii',$orderId,$businessId);$returnCheck->execute();$hasReturns=intval($returnCheck->get_result()->fetch_assoc()['total']);$returnCheck->close();
            if($hasReturns)throw new RuntimeException('Orders with returns must be retained for reconciliation.');

            $itemsStmt = $conn->prepare("SELECT product_id, product_name, quantity FROM order_items WHERE order_id = ? AND business_id = ?");
            $itemsStmt->bind_param('ii', $orderId, $businessId);
            $itemsStmt->execute();
            $itemsResult = $itemsStmt->get_result();
            $items = [];
            while ($row = $itemsResult->fetch_assoc()) {
                $items[] = $row;
            }
            $itemsStmt->close();

            $stockBeforeStmt = $conn->prepare("SELECT stock FROM products WHERE id = ? AND business_id = ? FOR UPDATE");
            $restoreStmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ? AND business_id = ?");
            foreach ($items as $item) {
                $productId = intval($item['product_id'] ?? 0);
                $quantity = intval($item['quantity'] ?? 0);
                if ($productId > 0 && $quantity > 0) {
                    $stockBefore = 0;
                    $stockBeforeStmt->bind_param('ii', $productId, $businessId);
                    $stockBeforeStmt->execute();
                    $stockRow = $stockBeforeStmt->get_result()->fetch_assoc();
                    if ($stockRow) {
                        $stockBefore = intval($stockRow['stock'] ?? 0);
                    }

                    $restoreStmt->bind_param('iii', $quantity, $productId, $businessId);
                    $restoreStmt->execute();

                    $stockAfter = $stockBefore + $quantity;
                    tracking_log_inventory_adjustment(
                        $conn,
                        $businessId,
                        $productId,
                        $quantity,
                        'sale_delete_restore',
                        $orderId,
                        $stockBefore,
                        $stockAfter,
                        'Stock restored after sale deletion',
                        $actorUserId,
                        $actorUsername
                    );
                }
            }
            $stockBeforeStmt->close();
            $restoreStmt->close();

            $deleteStmt = $conn->prepare("DELETE FROM orders WHERE id = ? AND business_id = ?");
            $deleteStmt->bind_param('ii', $orderId, $businessId);
            $deleteStmt->execute();
            $deleted = $deleteStmt->affected_rows;
            $deleteStmt->close();

            if ($deleted <= 0) {
                throw new Exception('Failed to delete sale');
            }

            tracking_log_business_event(
                $conn,
                $businessId,
                'order.delete',
                'order',
                $orderId,
                [
                    'customer_name' => (string)($order['customer_name'] ?? ''),
                    'status' => (string)($order['status'] ?? ''),
                    'payment_status' => (string)($order['payment_status'] ?? ''),
                    'total' => round(floatval($order['total'] ?? 0), 2),
                    'item_count' => count($items)
                ],
                $actorUserId,
                $actorUsername
            );

            $conn->commit();
            respond(true, 'Sale deleted and stock restored');
        } catch (Exception $e) {
            $conn->rollback();
            throw $e;
        }
    }

    $orderId = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

    if ($orderId > 0) {
        $orderStmt = $conn->prepare("SELECT id, customer_name, subtotal, tax, shipping, total, refunded_amount, status, payment_method, payment_status, payment_reference, staff_user_id, staff_username, notes, created_at
                                     FROM orders
                                     WHERE id = ? AND business_id = ?");
        $orderStmt->bind_param('ii', $orderId, $businessId);
        $orderStmt->execute();
        $orderResult = $orderStmt->get_result();
        $order = $orderResult->fetch_assoc();
        $orderStmt->close();

        if (!$order) {
            throw new Exception('Sale not found');
        }

        $itemStmt = $conn->prepare("SELECT id, product_id, product_name, quantity, price
                                    FROM order_items
                                    WHERE order_id = ? AND business_id = ?");
        $itemStmt->bind_param('ii', $orderId, $businessId);
        $itemStmt->execute();
        $itemResult = $itemStmt->get_result();
        $items = [];
        while ($row = $itemResult->fetch_assoc()) {
            $items[] = $row;
        }
        $itemStmt->close();

        respond(true, '', [
            'order' => $order,
            'items' => $items
        ]);
    }

    $startDateRaw = isset($_GET['start_date']) ? trim((string)$_GET['start_date']) : '';
    $endDateRaw = isset($_GET['end_date']) ? trim((string)$_GET['end_date']) : '';
    $legacyDateRaw = isset($_GET['date']) ? trim((string)$_GET['date']) : '';

    $startDateObj = null;
    $endDateObj = null;

    if ($startDateRaw !== '' || $endDateRaw !== '') {
        if ($startDateRaw === '' || $endDateRaw === '') {
            respond(false, 'Both start and end date are required');
        }

        $startDateObj = parse_ymd_date($startDateRaw);
        $endDateObj = parse_ymd_date($endDateRaw);
        if (!$startDateObj || !$endDateObj) {
            respond(false, 'Invalid date format. Use YYYY-MM-DD');
        }

        if ($startDateObj > $endDateObj) {
            respond(false, 'Start date cannot be after end date');
        }
    } else {
        $singleDateObj = parse_ymd_date($legacyDateRaw);
        if (!$singleDateObj) {
            $singleDateObj = new DateTime('today');
        }
        $startDateObj = $singleDateObj;
        $endDateObj = clone $singleDateObj;
    }

    $startDate = $startDateObj->format('Y-m-d');
    $endDate = $endDateObj->format('Y-m-d');
    $rangeStart = $startDate . ' 00:00:00';
    $rangeEnd = (clone $endDateObj)->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
    $attentionFilter = !empty($_GET['attention']) ? " AND status = 'paid_attention'" : '';
    if ($attentionFilter !== '') {
        $rangeStart = '1970-01-01 00:00:00';
        $rangeEnd = '9999-12-31 23:59:59';
    }
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;
    if ($limit <= 0) {
        $limit = 100;
    }
    if ($limit > 500) {
        $limit = 500;
    }

    $stmt = $conn->prepare("SELECT o.id, o.customer_name, o.total, o.status, o.payment_method, o.payment_status, o.payment_reference, o.staff_user_id, o.staff_username, o.created_at,
                                   COUNT(oi.id) AS item_count
                            FROM orders o
                            LEFT JOIN order_items oi ON oi.order_id = o.id AND oi.business_id = o.business_id
                            WHERE o.business_id = ? AND o.created_at >= ? AND o.created_at < ?{$attentionFilter}
                            GROUP BY o.id, o.customer_name, o.total, o.status, o.payment_method, o.payment_status, o.payment_reference, o.staff_user_id, o.staff_username, o.created_at
                            ORDER BY o.id DESC
                            LIMIT ?");
    $stmt->bind_param('issi', $businessId, $rangeStart, $rangeEnd, $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $sales = [];
    while ($row = $result->fetch_assoc()) {
        $sales[] = $row;
    }
    $stmt->close();

    $sumStmt = $conn->prepare("SELECT COUNT(*) AS orders_count, COALESCE(SUM(CASE WHEN payment_status = 'paid' AND status NOT IN ('cancelled', 'refunded') THEN GREATEST(total - refunded_amount, 0) ELSE 0 END), 0) AS gross_total
                               FROM orders
                               WHERE business_id = ? AND created_at >= ? AND created_at < ?{$attentionFilter}");
    $sumStmt->bind_param('iss', $businessId, $rangeStart, $rangeEnd);
    $sumStmt->execute();
    $summaryResult = $sumStmt->get_result();
    $summary = $summaryResult->fetch_assoc();
    $sumStmt->close();

    respond(true, '', [
        'date' => $startDate,
        'start_date' => $startDate,
        'end_date' => $endDate,
        'sales' => $sales,
        'summary' => $summary
    ]);
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    error_log('pos-sales.php: ' . $e->getMessage());
    respond(false, 'Unable to process sales request right now.');
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}
?>
