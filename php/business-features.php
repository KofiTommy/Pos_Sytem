<?php
require_once __DIR__ . '/customer-phone.php';

function ensure_business_features_schema(mysqli $conn): void {
    static $ready = false;
    if ($ready) return;
    $sql = file_get_contents(__DIR__ . '/../sql/customer_returns_migration.sql');
    foreach (explode(';', $sql) as $statement) {
        if (stripos(ltrim($statement), 'CREATE TABLE') === 0) $conn->query($statement);
    }
    $columns = array_column($conn->query('SHOW COLUMNS FROM orders')->fetch_all(MYSQLI_ASSOC), 'Field');
    if (!in_array('customer_id', $columns, true)) $conn->query('ALTER TABLE orders ADD COLUMN customer_id INT NULL');
    if (!in_array('refunded_amount', $columns, true)) $conn->query('ALTER TABLE orders ADD COLUMN refunded_amount DECIMAL(10,2) NOT NULL DEFAULT 0');
    $ready = true;
}

function link_order_customer(mysqli $conn, int $businessId, int $orderId, string $name, string $email, string $phone): ?int {
    $phone = receipt_phone($phone);
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || substr($email, -6) === '.local') $email = '';
    if ($phone === '' && $email === '') return null;
    $identity = $phone !== '' ? 'phone:' . $phone : 'email:' . $email;
    $stmt = $conn->prepare("INSERT INTO customers (business_id,identity_key,name,email,phone) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id),name=VALUES(name),email=IF(VALUES(email)='',email,VALUES(email)),phone=IF(VALUES(phone)='',phone,VALUES(phone))");
    $stmt->bind_param('issss', $businessId, $identity, $name, $email, $phone);
    $stmt->execute();
    $customerId = intval($conn->insert_id);
    $stmt->close();
    $stmt = $conn->prepare('UPDATE orders SET customer_id=? WHERE id=? AND business_id=?');
    $stmt->bind_param('iii', $customerId, $orderId, $businessId);
    $stmt->execute();
    $stmt->close();
    return $customerId;
}
