(function(){
 window.adminJson=async function(url,options={}){
  const response=await fetch(url,{cache:'no-store',...options});
  const data=await response.json();
  if(!response.ok||!data.success)throw new Error(data.message||'Unable to complete this request.');
  return data;
 };
 window.renderAdminListPager=function(host,meta,onPage){
  host.replaceChildren();host.classList.add('workspace-list-pager');
  const start=meta.total?(meta.page-1)*meta.per_page+1:0;
  const text=document.createElement('span');text.className='small text-muted';text.setAttribute('role','status');
  text.textContent=`Showing ${start}-${Math.min(meta.page*meta.per_page,meta.total)} of ${meta.total} | Page ${meta.page} of ${meta.total_pages}`;host.append(text);
  const nav=document.createElement('nav');nav.setAttribute('aria-label',host.dataset.label||'List pages');
  const add=(page,label,disabled=false)=>{const button=document.createElement('button');button.type='button';button.className='btn btn-sm '+(page===meta.page&&typeof label==='number'?'btn-primary':'btn-outline-secondary');button.textContent=label;button.disabled=disabled;if(page===meta.page&&typeof label==='number')button.setAttribute('aria-current','page');button.addEventListener('click',()=>onPage(page));nav.append(button);};
  add(meta.page-1,'Previous',meta.page<=1);const pages=new Set([1,meta.total_pages]);
  for(let p=Math.max(1,meta.page-1);p<=Math.min(meta.total_pages,meta.page+1);p++)pages.add(p);
  let previous=0;[...pages].sort((a,b)=>a-b).forEach(p=>{if(previous&&p-previous>1){const gap=document.createElement('span');gap.textContent='...';nav.append(gap);}add(p,p);previous=p;});
  add(meta.page+1,'Next',meta.page>=meta.total_pages);host.append(nav);
 };
 window.adminCell=function(value){const cell=document.createElement('td');cell.textContent=value==null?'':String(value);return cell;};
})();
