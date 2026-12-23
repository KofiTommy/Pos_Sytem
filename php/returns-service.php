<?php
require_once __DIR__ . '/business-features.php';
require_once __DIR__ . '/compliance-tracking.php';

function money_cents($value): int {
    $value=(string)$value;
    if(!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$value))throw new InvalidArgumentException('Enter a valid refund amount.');
    return intval(round(floatval($value)*100));
}

// The caller owns the transaction and idempotency claim.
function request_sale_return(mysqli $conn,int $businessId,int $actorId,array $body): int {
    $orderId=intval($body['order_id']??0);
    $reason=trim((string)($body['reason']??''));
    if($reason===''||strlen($reason)>1000)throw new InvalidArgumentException('A return reason is required (up to 1000 characters).');
    $refundCents=money_cents($body['refund_amount']??'');
    $stmt=$conn->prepare('SELECT total,refunded_amount,status,payment_status FROM orders WHERE id=? AND business_id=? FOR UPDATE');
    $stmt->bind_param('ii',$orderId,$businessId);$stmt->execute();$order=$stmt->get_result()->fetch_assoc();$stmt->close();
    if(!$order||$order['payment_status']!=='paid'||in_array($order['status'],['cancelled','refunded'],true))throw new RuntimeException('Only a paid order can be returned.');
    $stmt=$conn->prepare("SELECT COALESCE(SUM(refund_amount),0) AS reserved FROM sale_returns WHERE order_id=? AND business_id=? AND status='requested'");
    $stmt->bind_param('ii',$orderId,$businessId);$stmt->execute();$reserved=intval(round(floatval($stmt->get_result()->fetch_assoc()['reserved'])*100));$stmt->close();
    $available=intval(round((floatval($order['total'])-floatval($order['refunded_amount']))*100))-$reserved;
    if($refundCents>$available)throw new RuntimeException('Refund exceeds the unrefunded order amount.');
    $items=$body['items']??[];
    if(!is_array($items)||!$items||count($items)>200)throw new InvalidArgumentException('Select the items being returned.');
    $validated=[];$seen=[];
    foreach($items as $item){
        if(!is_array($item))throw new InvalidArgumentException('Invalid return item.');
        if(is_bool($item['order_item_id']??null)||is_bool($item['quantity']??null)||is_float($item['quantity']??null))throw new InvalidArgumentException('Return quantities must be whole numbers.');
        $itemId=filter_var($item['order_item_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $quantity=filter_var($item['quantity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);
        if($itemId===false||$quantity===false||isset($seen[$itemId]))throw new InvalidArgumentException('Invalid or repeated return item.');
        $seen[$itemId]=true;
        $restock=!empty($item['restock'])?1:0;
        if($restock&&$order['status']==='paid_attention')throw new RuntimeException('Unallocated stock cannot be restocked.');
        $stmt=$conn->prepare('SELECT quantity FROM order_items WHERE id=? AND order_id=? AND business_id=?');
        $stmt->bind_param('iii',$itemId,$orderId,$businessId);$stmt->execute();$original=$stmt->get_result()->fetch_assoc();$stmt->close();
        $stmt=$conn->prepare("SELECT COALESCE(SUM(ri.quantity),0) AS returned FROM sale_return_items ri JOIN sale_returns r ON r.id=ri.return_id WHERE ri.order_item_id=? AND r.business_id=? AND r.status IN ('requested','completed')");
        $stmt->bind_param('ii',$itemId,$businessId);$stmt->execute();$returned=intval($stmt->get_result()->fetch_assoc()['returned']);$stmt->close();
        if(!$original||$quantity>intval($original['quantity'])-$returned)throw new RuntimeException('Return quantity exceeds the remaining purchased quantity.');
        $validated[]=[$itemId,$quantity,$restock];
    }
    $refund=$refundCents/100;
    $stmt=$conn->prepare('INSERT INTO sale_returns (business_id,order_id,reason,refund_amount,created_by) VALUES (?,?,?,?,?)');
    $stmt->bind_param('iisdi',$businessId,$orderId,$reason,$refund,$actorId);$stmt->execute();$returnId=intval($conn->insert_id);$stmt->close();
    foreach($validated as [$itemId,$quantity,$restock]){
        $stmt=$conn->prepare('INSERT INTO sale_return_items (return_id,order_item_id,quantity,restock) VALUES (?,?,?,?)');
        $stmt->bind_param('iiii',$returnId,$itemId,$quantity,$restock);$stmt->execute();$stmt->close();
    }
    tracking_log_business_event($conn,$businessId,'return.request','return',$returnId,['order_id'=>$orderId,'refund_amount'=>$refund,'reason'=>$reason],$actorId,(string)($_SESSION['username']??''));
    return $returnId;
}

function finish_sale_return(mysqli $conn,int $businessId,int $actorId,int $returnId,string $action,string $reference): void {
    $stmt=$conn->prepare('SELECT order_id FROM sale_returns WHERE id=? AND business_id=?');
    $stmt->bind_param('ii',$returnId,$businessId);$stmt->execute();$row=$stmt->get_result()->fetch_assoc();$stmt->close();
    if(!$row)throw new RuntimeException('Return not found.');
    $orderId=intval($row['order_id']);
    $stmt=$conn->prepare('SELECT total,refunded_amount,status,payment_status FROM orders WHERE id=? AND business_id=? FOR UPDATE');
    $stmt->bind_param('ii',$orderId,$businessId);$stmt->execute();$order=$stmt->get_result()->fetch_assoc();$stmt->close();
    $stmt=$conn->prepare('SELECT * FROM sale_returns WHERE id=? AND business_id=? FOR UPDATE');
    $stmt->bind_param('ii',$returnId,$businessId);$stmt->execute();$record=$stmt->get_result()->fetch_assoc();$stmt->close();
    if(!$order||!$record)throw new RuntimeException('Order or return not found.');
    if($record['status']!== 'requested'){
        if(($record['status']==='completed'&&$action==='complete')||($record['status']==='cancelled'&&$action==='cancel'))return;
        throw new RuntimeException('Return has already been processed.');
    }
    if($action==='cancel'){
        $stmt=$conn->prepare("UPDATE sale_returns SET status='cancelled',completed_by=?,completed_at=NOW() WHERE id=? AND business_id=?");
        $stmt->bind_param('iii',$actorId,$returnId,$businessId);$stmt->execute();$stmt->close();
        tracking_log_business_event($conn,$businessId,'return.cancel','return',$returnId,['order_id'=>$orderId],$actorId,(string)($_SESSION['username']??''));return;
    }
    $reference=trim($reference);
    if($action!=='complete'||$reference===''||strlen($reference)>160)throw new RuntimeException('A completed refund reference is required.');
    if($order['payment_status']!=='paid'||floatval($record['refund_amount'])>round(floatval($order['total'])-floatval($order['refunded_amount']),2))throw new RuntimeException('The order payment no longer supports this refund.');
    $stmt=$conn->prepare('SELECT ri.quantity,ri.restock,oi.product_id FROM sale_return_items ri JOIN order_items oi ON oi.id=ri.order_item_id WHERE ri.return_id=? AND oi.business_id=? ORDER BY oi.product_id');
    $stmt->bind_param('ii',$returnId,$businessId);$stmt->execute();$items=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
    foreach($items as $item){
        if(!intval($item['restock']))continue;
        if($order['status']==='paid_attention')throw new RuntimeException('Unallocated orders cannot add stock.');
        $productId=intval($item['product_id']);$quantity=intval($item['quantity']);
        $stmt=$conn->prepare('SELECT stock FROM products WHERE id=? AND business_id=? FOR UPDATE');
        $stmt->bind_param('ii',$productId,$businessId);$stmt->execute();$product=$stmt->get_result()->fetch_assoc();$stmt->close();
        if(!$product)throw new RuntimeException('A product selected for restocking no longer exists. Cancel and recreate the request without restocking.');
        $stmt=$conn->prepare('UPDATE products SET stock=stock+? WHERE id=? AND business_id=?');
        $stmt->bind_param('iii',$quantity,$productId,$businessId);$stmt->execute();$stmt->close();
        tracking_log_inventory_adjustment($conn,$businessId,$productId,$quantity,'customer_return',$orderId,intval($product['stock']),intval($product['stock'])+$quantity,'Return #'.$returnId,$actorId,(string)($_SESSION['username']??''));
    }
    $refunded=round(floatval($order['refunded_amount'])+floatval($record['refund_amount']),2);
    $full=$refunded>=round(floatval($order['total']),2);
    $status=$full?'refunded':$order['status'];$paymentStatus=$full?'refunded':'paid';
    $stmt=$conn->prepare('UPDATE orders SET refunded_amount=?,status=?,payment_status=? WHERE id=? AND business_id=?');
    $stmt->bind_param('dssii',$refunded,$status,$paymentStatus,$orderId,$businessId);$stmt->execute();$stmt->close();
    $stmt=$conn->prepare("UPDATE sale_returns SET status='completed',refund_reference=?,completed_by=?,completed_at=NOW() WHERE id=? AND business_id=?");
    $stmt->bind_param('siii',$reference,$actorId,$returnId,$businessId);$stmt->execute();$stmt->close();
    tracking_log_business_event($conn,$businessId,'return.complete','return',$returnId,['order_id'=>$orderId,'refund_amount'=>$record['refund_amount'],'reference'=>$reference],$actorId,(string)($_SESSION['username']??''));
}
