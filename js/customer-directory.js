(function(){
 const message=document.getElementById('customerDirectoryMessage');let query='',currentPage=1,sequence=0,currentCustomer=0;
 const money=value=>'GHS '+Number(value||0).toFixed(2);
 async function load(page=1){const request=++sequence;try{
  const data=await adminJson(`../../php/customers.php?q=${encodeURIComponent(query)}&page=${page}`);if(request!==sequence)return;currentPage=data.pagination.page;
  const host=document.getElementById('customerDirectoryRows');host.replaceChildren();
  data.customers.forEach(customer=>{const row=document.createElement('tr');row.append(adminCell(customer.name),adminCell(customer.phone||'-'),adminCell(customer.email||'-'));const cell=adminCell('');const button=document.createElement('button');button.className='btn btn-sm btn-outline-primary';button.textContent='View purchases';button.addEventListener('click',()=>history(customer.id));cell.append(button);row.append(cell);host.append(row);});
  if(!data.customers.length){const row=document.createElement('tr');const cell=adminCell('No customers found. Import past orders or save contact details on a new sale.');cell.colSpan=4;row.append(cell);host.append(row);}
  renderAdminListPager(document.getElementById('customerDirectoryPager'),data.pagination,load);
 }catch(error){message.textContent=error.message;}}
 async function history(id,page=1){try{
  const data=await adminJson(`../../php/customers.php?customer_id=${id}&order_page=${page}`);currentCustomer=id;
  document.getElementById('customerHistoryTitle').textContent=data.customer.name+' - Purchase history';
  document.getElementById('customerHistoryContact').textContent=[data.customer.phone,data.customer.email].filter(Boolean).join(' / ');
  const host=document.getElementById('customerHistoryRows');host.replaceChildren();
  data.orders.forEach(order=>{const row=document.createElement('tr');row.append(adminCell('#'+order.id),adminCell(order.created_at),adminCell(money(order.total)),adminCell(money(order.refunded_amount)),adminCell(order.status));host.append(row);});
  renderAdminListPager(document.getElementById('customerHistoryPager'),data.pagination,p=>history(currentCustomer,p));
  const dialog=document.getElementById('customerHistoryDialog');if(!dialog.open)dialog.showModal();
 }catch(error){message.textContent=error.message;}}
 document.getElementById('customerSearchForm').addEventListener('submit',event=>{event.preventDefault();query=document.getElementById('directoryQuery').value.trim();load();});
 document.getElementById('clearDirectorySearch').addEventListener('click',()=>{query='';document.getElementById('directoryQuery').value='';load();});
 document.getElementById('closeCustomerHistory').addEventListener('click',()=>document.getElementById('customerHistoryDialog').close());
 document.getElementById('importOrderCustomers').addEventListener('click',async event=>{const button=event.currentTarget;button.disabled=true;try{let after=0,done=false;while(!done){const data=await adminJson('../../php/customers.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({after_id:after})});after=data.next_id;done=data.done;message.textContent='Importing customer records...';}message.textContent='Past orders imported. Anonymous walk-in sales were skipped.';await load(currentPage);}catch(error){message.textContent=error.message;}finally{button.disabled=false;}});
 load();
})();
