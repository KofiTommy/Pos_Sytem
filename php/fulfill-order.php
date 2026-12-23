<?php
header('Content-Type: application/json');
require __DIR__ . '/admin-auth.php';
require_roles_api(['owner']);
require __DIR__ . '/db-connection.php';
require_once __DIR__ . '/fulfillment-service.php';
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new RuntimeException('Invalid request method.');
    $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $orderId = intval($body['order_id'] ?? 0);
    $businessId = current_business_id();
    fulfill_paid_order($conn, $businessId, $orderId, intval($_SESSION['user_id']), (string)$_SESSION['username']);
    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    if (isset($conn)) $conn->rollback();
    http_response_code(400);
    error_log('fulfill-order.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Unable to allocate stock. Confirm the order still needs fulfilment and all products are in stock.']);
}
