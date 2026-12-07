'use strict';
document.querySelectorAll('[data-open]').forEach(b=>b.addEventListener('click',()=>{
 const dialog=document.getElementById(b.dataset.open);if(!dialog)return;
 const parent=b.closest('dialog');
 if(b.dataset.open.startsWith('pool-status-') && parent?.open){
  parent.close();
  // La fenêtre de statut reste indépendante de la grille devenue inactive.
  document.body.append(dialog);
  dialog.addEventListener('close',()=>{if(parent.isConnected&&!parent.open)parent.showModal();},{once:true});
 }
 if(!dialog.open)dialog.showModal();
}));
document.querySelectorAll('dialog').forEach(d=>{d.querySelectorAll('[data-close]').forEach(b=>b.addEventListener('click',()=>d.close()));if(d.hasAttribute('data-auto-open'))d.showModal();});
document.querySelectorAll('[data-datatable]').forEach(table=>{
 const rows=Array.from(table.tBodies[0].rows), collator=new Intl.Collator('fr',{numeric:true,sensitivity:'base'});let page=0,index=0,direction=1;
 const tools=document.createElement('div');tools.className='datatable-tools';
 const label=document.createElement('label');label.textContent='Rechercher ';const search=document.createElement('input');search.type='search';search.className='form-control';label.append(search);tools.append(label);
 const sizeLabel=document.createElement('label');sizeLabel.textContent='Lignes ';const size=document.createElement('select');size.className='form-control';[10,25,50,100].forEach(n=>size.add(new Option(n,n)));size.value='25';sizeLabel.append(size);tools.append(sizeLabel);table.parentElement.before(tools);
 const footer=document.createElement('div');footer.className='datatable-tools';const status=document.createElement('span');status.setAttribute('aria-live','polite');const prev=document.createElement('button'),next=document.createElement('button');prev.textContent='Précédent';next.textContent='Suivant';[prev,next].forEach(b=>{b.type='button';b.className='btn btn-default btn-sm';});footer.append(status,prev,next);table.parentElement.after(footer);
 const headers=Array.from(table.tHead.rows[0].cells);const ranking=headers.findIndex(h=>h.dataset.key==='ranking');if(ranking>=0)index=ranking;
 function render(){const query=search.value.toLocaleLowerCase('fr');const filtered=rows.filter(r=>r.textContent.toLocaleLowerCase('fr').includes(query));filtered.sort((a,b)=>{const av=a.cells[index].dataset.sort??a.cells[index].textContent.trim(),bv=b.cells[index].dataset.sort??b.cells[index].textContent.trim();if(av==='' || bv==='')return av===bv?0:av===''?1:-1;if(['points','ranking'].includes(headers[index].dataset.key))return direction*(Number(av.replace(',','.'))-Number(bv.replace(',','.')));return direction*collator.compare(av,bv);});rows.forEach(r=>r.hidden=true);const count=Number(size.value);page=Math.min(page,Math.max(0,Math.ceil(filtered.length/count)-1));filtered.forEach((r,i)=>{table.tBodies[0].append(r);r.hidden=i<page*count||i>=(page+1)*count;});status.textContent=filtered.length+' '+(table.dataset.label??'inscrit(s)')+' · page '+(page+1)+' / '+Math.max(1,Math.ceil(filtered.length/count));prev.disabled=page===0;next.disabled=(page+1)*count>=filtered.length;headers.forEach((h,i)=>{if(!h.hasAttribute('data-no-sort'))h.setAttribute('aria-sort',i===index?(direction===1?'ascending':'descending'):'none');});}
 headers.forEach((h,i)=>{if(h.hasAttribute('data-no-sort'))return;const b=document.createElement('button');b.type='button';b.className='sort-button';b.textContent=h.textContent+' ↕';h.textContent='';h.append(b);b.addEventListener('click',()=>{direction=index===i?-direction:1;index=i;render();});});
 search.addEventListener('input',()=>{page=0;render();});size.addEventListener('change',()=>{page=0;render();});prev.addEventListener('click',()=>{page--;render();});next.addEventListener('click',()=>{page++;render();});render();
});
