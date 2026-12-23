<?php
header('Content-Type: application/json');
header('Cache-Control: no-store');
require __DIR__ . '/admin-auth.php';
require_roles_api(['owner','sales']);
require __DIR__ . '/db-connection.php';
require_once __DIR__ . '/business-features.php';
try {
    ensure_business_features_schema($conn);
    $businessId = current_business_id();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'POST') {
        if (current_user_role() !== 'owner') throw new RuntimeException('Owner access required.');
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $after = max(0, intval($body['after_id'] ?? 0));
        $stmt = $conn->prepare('SELECT id,customer_name,customer_email,customer_phone FROM orders WHERE business_id=? AND id>? ORDER BY id LIMIT 500');
        $stmt->bind_param('ii', $businessId, $after);
        $stmt->execute();
        $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        $conn->begin_transaction();
        foreach ($orders as $order) {
            link_order_customer($conn,$businessId,intval($order['id']),$order['customer_name'],$order['customer_email'],$order['customer_phone']);
            $after = intval($order['id']);
        }
        $conn->commit();
        echo json_encode(['success'=>true,'next_id'=>$after,'done'=>count($orders)<500]);
        exit();
    }
    if ($method !== 'GET') throw new RuntimeException('Invalid request method.');
    $query = mb_substr(trim((string)($_GET['q'] ?? '')),0,200);
    $customerId = intval($_GET['customer_id'] ?? 0);
    if (current_user_role() !== 'owner') {
        if ($customerId > 0 || mb_strlen($query)<2) throw new RuntimeException('Enter at least two characters to look up a customer.');
    }
    if ($customerId > 0) {
        $stmt=$conn->prepare('SELECT id,name,email,phone FROM customers WHERE id=? AND business_id=?');
        $stmt->bind_param('ii',$customerId,$businessId);$stmt->execute();$customer=$stmt->get_result()->fetch_assoc();$stmt->close();
        if (!$customer) throw new RuntimeException('Customer not found.');
        $stmt=$conn->prepare('SELECT COUNT(*) AS total FROM orders WHERE customer_id=? AND business_id=?');$stmt->bind_param('ii',$customerId,$businessId);$stmt->execute();$total=intval($stmt->get_result()->fetch_assoc()['total']);$stmt->close();
        $pages=max(1,intval(ceil($total/25)));$page=min($pages,max(1,intval($_GET['order_page']??1)));$offset=($page-1)*25;
        $stmt=$conn->prepare('SELECT id,total,refunded_amount,status,payment_status,created_at FROM orders WHERE customer_id=? AND business_id=? ORDER BY id DESC LIMIT 25 OFFSET ?');
        $stmt->bind_param('iii',$customerId,$businessId,$offset);$stmt->execute();$orders=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
        echo json_encode(['success'=>true,'customer'=>$customer,'orders'=>$orders,'pagination'=>['page'=>$page,'per_page'=>25,'total'=>$total,'total_pages'=>$pages]]);exit();
    }
    $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$query).'%';
    $where="business_id=? AND (name LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')";
    $stmt=$conn->prepare('SELECT COUNT(*) AS total FROM customers WHERE '.$where);
    $stmt->bind_param('isss',$businessId,$like,$like,$like);$stmt->execute();$total=intval($stmt->get_result()->fetch_assoc()['total']);$stmt->close();
    $limit=current_user_role()==='owner'?25:10;$pages=max(1,intval(ceil($total/$limit)));$page=min($pages,max(1,intval($_GET['page']??1)));$offset=($page-1)*$limit;
    $stmt=$conn->prepare('SELECT id,name,email,phone FROM customers WHERE '.$where.' ORDER BY name,id LIMIT ? OFFSET ?');
    $stmt->bind_param('isssii',$businessId,$like,$like,$like,$limit,$offset);$stmt->execute();$customers=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
    echo json_encode(['success'=>true,'customers'=>$customers,'pagination'=>['page'=>$page,'total'=>$total,'per_page'=>$limit,'total_pages'=>$pages]]);
} catch(Throwable $e) {
    if(isset($conn))$conn->rollback();
    error_log('customers.php: '.$e->getMessage());http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'Unable to load customer records. Check the search and try again.']);
}
