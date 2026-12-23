<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(); }
session_save_path(sys_get_temp_dir());
require_once __DIR__ . '/../php/admin-auth.php';
require_once __DIR__ . '/../php/db-connection.php';
require_once __DIR__ . '/../php/payment-schema.php';
require_once __DIR__ . '/../php/compliance-tracking.php';
require_once __DIR__ . '/../php/paystack-service.php';
require_once __DIR__ . '/../php/checkout-requests.php';
require_once __DIR__ . '/../php/fulfillment-service.php';

function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
function rejects(callable $operation, string $message): void {
    try { $operation(); } catch (Throwable $e) { return; }
    throw new RuntimeException($message);
}
ensure_business_features_schema($conn);
// Shadows real tables for this connection; all fixture writes disappear on exit.
foreach (['orders', 'order_items', 'products', 'payment_intents', 'users', 'businesses', 'business_audit_log', 'inventory_adjustments', 'cash_closures', 'customers', 'sale_returns', 'sale_return_items'] as $table) {
    $ddl = $conn->query("SHOW CREATE TABLE {$table}")->fetch_row()[1];
    $ddl = preg_replace('/,\n\s*CONSTRAINT[^\n]+/', '', $ddl);
    $conn->query(str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $ddl));
}
$conn->query('CREATE TEMPORARY TABLE checkout_requests (business_id INT NOT NULL, request_key VARCHAR(100) NOT NULL, request_hash CHAR(64) NOT NULL, response_json LONGTEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(business_id, request_key)) ENGINE=InnoDB');
ensure_payment_schema($conn);
ensure_phase3_tracking_schema($conn);
$conn->query("INSERT INTO businesses (id, business_code, business_name, business_email) VALUES (777, 'reliability-fixture', 'Test Store', 'test@example.invalid')");
$conn->query("INSERT INTO users (id, business_id, username, email, password, role) VALUES (901,777,'test-staff','staff@example.invalid','unused','sales')");
$_SESSION['user_id']=901;
$_SESSION['business_id']=777;
$_SESSION['role']='sales';
check(is_admin_authenticated(), 'Existing staff must authenticate.');
$conn->query('DELETE FROM users WHERE id=901');
check(!is_admin_authenticated(), 'Deleted staff must immediately lose access.');

$payload=['items'=>[['id'=>1,'quantity'=>1]]];
$key='test-checkout-00000001';
$conn->begin_transaction();
check(claim_checkout_request($conn,777,$key,'pos901',$payload)===null,'First request must be claimed.');
$response=['success'=>true,'order_id'=>123,'summary'=>['total'=>10]];
complete_checkout_request($conn,777,$key,'pos901',$response);
$conn->commit();
$conn->begin_transaction();
check(claim_checkout_request($conn,777,$key,'pos901',$payload)===$response,'A retry must return the original receipt.');
$conn->commit();
$conn->begin_transaction();
rejects(function() use($conn,$key){ claim_checkout_request($conn,777,$key,'pos901',['items'=>[['id'=>1,'quantity'=>2]]]); },'Changed request must be rejected.');
$conn->rollback();
$conn->begin_transaction();
claim_checkout_request($conn,777,'test-rolled-back-0001','cod',$payload);
$conn->rollback();
check(intval($conn->query("SELECT COUNT(*) FROM checkout_requests WHERE request_key='cod:test-rolled-back-0001'")->fetch_row()[0])===0,'Failed checkout claims must roll back.');

$conn->query("INSERT INTO products (id,business_id,name,price,stock) VALUES (1,777,'Fixture Product',10,2)");
function create_intent(mysqli $conn, string $reference, int $quantity): void {
    $cart=json_encode([['id'=>1,'name'=>'Fixture Product','price'=>10,'quantity'=>$quantity]]);
    $total=$quantity*10;
    $stmt=$conn->prepare("INSERT INTO payment_intents (business_id,reference,customer_name,customer_email,customer_phone,address,city,cart_json,subtotal,total) VALUES (777,?,'Customer','customer@example.invalid','0241234567','Test','Test',?,?,?)");
    $stmt->bind_param('ssii',$reference,$cart,$total,$total);
    $stmt->execute();
    $stmt->close();
}
create_intent($conn,'test-paid-shortage',3);
$verified=['reference'=>'test-paid-shortage','status'=>'success','amount'=>3000,'currency'=>'GHS'];
$first=finalize_paystack_intent($conn,'test-paid-shortage',$verified,777);
check($first['requires_attention'],'Short stock must create a paid recovery order.');
check(intval($conn->query('SELECT stock FROM products WHERE id=1')->fetch_row()[0])===2,'Recovery order must not deduct stock.');
$retry=finalize_paystack_intent($conn,'test-paid-shortage',$verified,777);
check($retry['order_id']===$first['order_id'] && $retry['already_processed'],'Duplicate confirmation must reuse order.');
$conn->query("UPDATE payment_intents SET status='pending' WHERE reference='test-paid-shortage'");
$legacyRetry=finalize_paystack_intent($conn,'test-paid-shortage',$verified,777);
check($legacyRetry['order_id']===$first['order_id'] && $legacyRetry['already_processed'],'An existing order must remain idempotent even with stale intent status.');
rejects(function()use($conn,$first){fulfill_paid_order($conn,777,$first['order_id'],901,'owner-test');},'Short stock must reject allocation.');
check(intval($conn->query('SELECT stock FROM products WHERE id=1')->fetch_row()[0])===2,'Rejected allocation must leave stock intact.');
$conn->query('UPDATE products SET stock=5 WHERE id=1');
fulfill_paid_order($conn,777,$first['order_id'],901,'owner-test');
check(intval($conn->query('SELECT stock FROM products WHERE id=1')->fetch_row()[0])===2,'Allocation must deduct exactly once.');
rejects(function()use($conn,$first){fulfill_paid_order($conn,777,$first['order_id'],901,'owner-test');},'A second allocation must be rejected.');
create_intent($conn,'test-paid-normal',1);
$normal=finalize_paystack_intent($conn,'test-paid-normal',['reference'=>'test-paid-normal','status'=>'success','amount'=>1000,'currency'=>'GHS'],777);
check(!$normal['requires_attention'],'Normal payment must fulfil normally.');
check(intval($conn->query('SELECT stock FROM products WHERE id=1')->fetch_row()[0])===1,'Normal payment must deduct stock once.');
create_intent($conn,'test-paid-mismatch',1);
rejects(function()use($conn){finalize_paystack_intent($conn,'test-paid-mismatch',['reference'=>'test-paid-mismatch','status'=>'success','amount'=>1,'currency'=>'GHS'],777);},'Mismatched payment amount must be rejected.');
check(intval($conn->query('SELECT COUNT(*) FROM orders')->fetch_row()[0])===2,'Failed verification must not create an order.');
$conn->query("UPDATE orders SET status='refunded' WHERE id=".intval($normal['order_id']));
$revenue=floatval($conn->query("SELECT SUM(CASE WHEN payment_status='paid' AND status NOT IN ('cancelled','refunded') THEN total ELSE 0 END) FROM orders")->fetch_row()[0]);
check($revenue===30.0,'Revenue must exclude refunded orders.');
$conn->query("INSERT INTO products (id,business_id,name,price,stock) VALUES (2,777,'Second Fixture',20,0)");
create_intent($conn,'test-paid-partial',1);
$partialCart=json_encode([['id'=>1,'name'=>'First','price'=>10,'quantity'=>1],['id'=>2,'name'=>'Second','price'=>20,'quantity'=>1]]);
$stmt=$conn->prepare("UPDATE payment_intents SET cart_json=?, subtotal=30, total=30 WHERE reference='test-paid-partial'");
$stmt->bind_param('s',$partialCart);
$stmt->execute();
$stmt->close();
$partial=finalize_paystack_intent($conn,'test-paid-partial',['reference'=>'test-paid-partial','status'=>'success','amount'=>3000,'currency'=>'GHS'],777);
rejects(function()use($conn,$partial){fulfill_paid_order($conn,777,$partial['order_id'],901,'owner-test');},'Partial allocation must roll back.');
check(intval($conn->query('SELECT stock FROM products WHERE id=1')->fetch_row()[0])===1,'Failure on the second item must roll back the first deduction.');
create_intent($conn,'test-paid-missing',1);
$conn->query('DELETE FROM products WHERE id=1');
$missing=finalize_paystack_intent($conn,'test-paid-missing',['reference'=>'test-paid-missing','status'=>'success','amount'=>1000,'currency'=>'GHS'],777);
check($missing['requires_attention'],'A deleted product must still produce a traceable paid order.');
echo "Passed session revocation, checkout replay/rollback, payment recovery/replay, fulfilment, and revenue checks using temporary tables.\n";
