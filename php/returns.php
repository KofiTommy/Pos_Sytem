<?php
header('Content-Type: application/json');header('Cache-Control: no-store');
require __DIR__.'/admin-auth.php';require_roles_api(['owner']);
require __DIR__.'/db-connection.php';require_once __DIR__.'/returns-service.php';require_once __DIR__.'/checkout-requests.php';
try{
 ensure_business_features_schema($conn);ensure_phase3_tracking_schema($conn);ensure_checkout_requests_schema($conn);
 $businessId=current_business_id();$method=$_SERVER['REQUEST_METHOD']??'GET';
 if($method==='POST'){
  $body=json_decode(file_get_contents('php://input'),true)?:$_POST;$action=(string)($body['action']??'request');
  $conn->begin_transaction();
  if($action==='request'){
   $scope='ret'.intval($_SESSION['user_id']);$key=(string)($body['request_id']??'');
   $previous=claim_checkout_request($conn,$businessId,$key,$scope,$body);
   if($previous!==null){$conn->commit();echo json_encode($previous);exit();}
   $id=request_sale_return($conn,$businessId,intval($_SESSION['user_id']),$body);
   $response=['success'=>true,'return_id'=>$id];complete_checkout_request($conn,$businessId,$key,$scope,$response);
  }else{
   if($action==='complete'&&empty($body['refund_confirmed']))throw new RuntimeException('Confirm that the refund was already paid.');
   finish_sale_return($conn,$businessId,intval($_SESSION['user_id']),intval($body['return_id']??0),$action,(string)($body['refund_reference']??''));$response=['success'=>true];
  }
  $conn->commit();echo json_encode($response);exit();
 }
 if($method!=='GET')throw new RuntimeException('Invalid request method.');
 $orderId=intval($_GET['order_id']??0);
 if($orderId>0){
  $stmt=$conn->prepare('SELECT id,total,refunded_amount,status,payment_status,customer_name,payment_method FROM orders WHERE id=? AND business_id=?');$stmt->bind_param('ii',$orderId,$businessId);$stmt->execute();$order=$stmt->get_result()->fetch_assoc();$stmt->close();
  if(!$order)throw new RuntimeException('Order not found.');
  $stmt=$conn->prepare("SELECT oi.id,oi.product_name,oi.quantity,oi.price,COALESCE((SELECT SUM(ri.quantity) FROM sale_return_items ri JOIN sale_returns r ON r.id=ri.return_id WHERE ri.order_item_id=oi.id AND r.business_id=? AND r.status IN ('requested','completed')),0) AS returned_quantity FROM order_items oi WHERE oi.order_id=? AND oi.business_id=? ORDER BY oi.id");$stmt->bind_param('iii',$businessId,$orderId,$businessId);$stmt->execute();$items=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
  echo json_encode(['success'=>true,'order'=>$order,'items'=>$items]);exit();
 }
 $status=(string)($_GET['status']??'');$where='r.business_id=?';$types='i';$values=[$businessId];
 if(in_array($status,['requested','completed','cancelled'],true)){$where.=' AND r.status=?';$types.='s';$values[]=$status;}
 $stmt=$conn->prepare('SELECT COUNT(*) AS total FROM sale_returns r WHERE '.$where);$stmt->bind_param($types,...$values);$stmt->execute();$total=intval($stmt->get_result()->fetch_assoc()['total']);$stmt->close();
 $limit=25;$pages=max(1,intval(ceil($total/$limit)));$page=min($pages,max(1,intval($_GET['page']??1)));$offset=($page-1)*$limit;
 $stmt=$conn->prepare('SELECT r.*,o.customer_name FROM sale_returns r JOIN orders o ON o.id=r.order_id AND o.business_id=r.business_id WHERE '.$where.' ORDER BY r.id DESC LIMIT ? OFFSET ?');$params=array_merge($values,[$limit,$offset]);$stmt->bind_param($types.'ii',...$params);$stmt->execute();$rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
 echo json_encode(['success'=>true,'returns'=>$rows,'pagination'=>['page'=>$page,'total'=>$total,'per_page'=>$limit,'total_pages'=>$pages]]);
}catch(Throwable $e){if(isset($conn))$conn->rollback();error_log('returns.php: '.$e->getMessage());http_response_code(400);echo json_encode(['success'=>false,'message'=>!($e instanceof mysqli_sql_exception)&&($e instanceof RuntimeException||$e instanceof InvalidArgumentException)?$e->getMessage():'Unable to process the return.']);}
