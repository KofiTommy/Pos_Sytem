(function(){
 const message=document.getElementById('returnsMessage');let order=null,items=[],page=1,status='',sequence=0,completing=0;
 const money=value=>'GHS '+Number(value||0).toFixed(2);
 const scope='return:'+document.getElementById('workspaceContent').dataset.store;
 async function load(next=1){const request=++sequence;try{
  const data=await adminJson(`../../php/returns.php?page=${next}&status=${encodeURIComponent(status)}`);if(request!==sequence)return;page=data.pagination.page;
  const host=document.getElementById('returnsRows');host.replaceChildren();
  data.returns.forEach(record=>{const row=document.createElement('tr');row.append(adminCell('#'+record.id),adminCell('#'+record.order_id+' / '+record.customer_name),adminCell(money(record.refund_amount)),adminCell(record.status),adminCell(record.reason));const actions=adminCell('');
   if(record.status==='requested'){
    const complete=document.createElement('button');complete.type='button';complete.className='btn btn-sm btn-outline-primary me-2';complete.textContent='Record refund';complete.addEventListener('click',()=>{completing=Number(record.id);document.getElementById('completeReturnAmount').textContent='Return #'+record.id+' - '+money(record.refund_amount);document.getElementById('refundReference').value=Number(record.refund_amount)===0?'NO_REFUND':'';document.getElementById('refundConfirmed').checked=false;document.getElementById('completeReturnDialog').showModal();});
    const cancel=document.createElement('button');cancel.type='button';cancel.className='btn btn-sm btn-outline-danger';cancel.textContent='Cancel';cancel.addEventListener('click',async()=>{if(!confirm('Cancel this return request? No refund or stock adjustment will be recorded.'))return;cancel.disabled=true;try{await adminJson('../../php/returns.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'cancel',return_id:record.id})});await load(page);}catch(error){message.textContent=error.message;cancel.disabled=false;}});actions.append(complete,cancel);
   }else actions.textContent=record.refund_reference||'-';row.append(actions);host.append(row);
  });
  if(!data.returns.length){const row=document.createElement('tr');const cell=adminCell('No returns match this filter.');cell.colSpan=6;row.append(cell);host.append(row);}
  renderAdminListPager(document.getElementById('returnsPager'),data.pagination,load);
 }catch(error){message.textContent=error.message;}}
 async function lookup(){try{
  const id=Number(document.getElementById('returnOrderId').value);const data=await adminJson('../../php/returns.php?order_id='+id);order=data.order;items=data.items;
  if(order.payment_status!=='paid')throw new Error('Only confirmed paid orders can be returned.');
  const host=document.getElementById('returnItemRows');host.replaceChildren();
  items.forEach(item=>{const remaining=Math.max(0,Number(item.quantity)-Number(item.returned_quantity));const row=document.createElement('tr');row.append(adminCell(item.product_name),adminCell(remaining));const qtyCell=adminCell('');const qty=document.createElement('input');qty.type='number';qty.className='form-control';qty.min='0';qty.max=String(remaining);qty.step='1';qty.value='0';qty.dataset.item=String(item.id);qty.setAttribute('aria-label','Return quantity for '+item.product_name);qty.disabled=remaining===0;qty.addEventListener('input',suggestAmount);qtyCell.append(qty);row.append(qtyCell);const stockCell=adminCell('');const label=document.createElement('label');const stock=document.createElement('input');stock.type='checkbox';stock.className='form-check-input me-2';stock.dataset.restock=String(item.id);stock.disabled=order.status==='paid_attention'||remaining===0;stock.checked=false;label.append(stock,document.createTextNode(order.status==='paid_attention'?'Not allocated':'Resalable goods'));stockCell.append(label);row.append(stockCell);host.append(row);});
  document.getElementById('returnOrderSummary').textContent=order.customer_name+' / Order #'+order.id+' / Remaining paid amount: '+money(Number(order.total)-Number(order.refunded_amount));document.getElementById('returnRefundAmount').value='0.00';document.getElementById('returnRequestForm').hidden=false;message.textContent='';
 }catch(error){document.getElementById('returnRequestForm').hidden=true;message.textContent=error.message;}}
 function suggestAmount(){if(!order)return;let amount=0;items.forEach(item=>{amount+=Number(document.querySelector(`[data-item="${Number(item.id)}"]`).value||0)*Number(item.price);});document.getElementById('returnRefundAmount').value=Math.min(amount,Number(order.total)-Number(order.refunded_amount)).toFixed(2);}
 document.getElementById('returnOrderLookup').addEventListener('submit',event=>{event.preventDefault();lookup();});
 document.getElementById('returnRequestForm').addEventListener('submit',async event=>{event.preventDefault();const button=event.submitter||event.target.querySelector('[type=submit]');button.disabled=true;try{
  const selected=items.map(item=>({order_item_id:Number(item.id),quantity:Number(document.querySelector(`[data-item="${Number(item.id)}"]`).value||0),restock:document.querySelector(`[data-restock="${Number(item.id)}"]`).checked})).filter(item=>item.quantity>0);
  if(!selected.length)throw new Error('Select at least one item to return.');
  const body={action:'request',order_id:Number(order.id),reason:document.getElementById('returnReason').value.trim(),refund_amount:document.getElementById('returnRefundAmount').value,items:selected};body.request_id=checkoutRequest(scope,body);
  const data=await adminJson('../../php/returns.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});clearCheckoutRequest(scope);message.textContent='Return #'+data.return_id+' saved. Arrange the agreed refund, then record it below.';document.getElementById('returnRequestForm').hidden=true;await load();
 }catch(error){message.textContent=error.message;}finally{button.disabled=false;}});
 document.getElementById('completeReturnForm').addEventListener('submit',async event=>{event.preventDefault();const button=event.submitter||event.target.querySelector('[type=submit]');button.disabled=true;try{
  await adminJson('../../php/returns.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'complete',return_id:completing,refund_reference:document.getElementById('refundReference').value.trim(),refund_confirmed:document.getElementById('refundConfirmed').checked})});document.getElementById('completeReturnDialog').close();message.textContent='Refund recorded. Only the inspected items selected for restocking were added to inventory.';await load(page);
 }catch(error){document.getElementById('completeReturnAmount').textContent=error.message;}finally{button.disabled=false;}});
 document.getElementById('closeReturnDialog').addEventListener('click',()=>document.getElementById('completeReturnDialog').close());
 document.getElementById('returnStatusFilter').addEventListener('change',event=>{status=event.target.value;load();});
 const orderId=Number(new URLSearchParams(location.search).get('order_id'));if(orderId>0){document.getElementById('newReturnPanel').open=true;document.getElementById('returnOrderId').value=orderId;lookup();}
 load();
})();
