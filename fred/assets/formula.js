'use strict';
(()=>{const form=document.getElementById('formula-form');if(!form)return;
const list=document.getElementById('formula-rounds'),national=form.dataset.model==='national',mode=form.querySelector('[data-pool-mode]'),minimum=national?2:0;
const attendance=JSON.parse(document.getElementById('formula-attendance-data').textContent);let nextId=100;
const direct=()=>mode?.value==='none';
function createRound(){const template=document.getElementById('round-template'),box=document.createElement('div'),token=nextId++;box.innerHTML=template.innerHTML.replaceAll('__INDEX__',token).replace(/(id|for)="([^"]+)"/g,(match,attr,value)=>attr+'="'+value+'-'+token+'"');const round=box.firstElementChild;
 if(!list.children.length){const participants=round.querySelector('[name$="[participants]"]');if(participants)participants.value='all';}
 if(national)list.insertBefore(round,list.lastElementChild);else list.append(round);
}
function counts(){
 const rounds=Array.from(list.querySelectorAll('[data-round]')),read=(r,key)=>r.querySelector('[name$="['+key+']"]')?.value;
 const definitions=rounds.map(r=>({participants:read(r,'participants')||'all',elimination:read(r,'elimination'),series:Array.from(r.querySelectorAll('[name$="[series][]"]:checked')).map(f=>f.value)}));
 const entries={};form.querySelectorAll('[data-entry-round]').forEach(s=>{const match=s.name.match(/\[entry_rounds\]\[([^\]]+)\]/);if(match)entries[match[1]]=Number(s.value);});
 const results=window.fredFormulaCounts.calculate(attendance,form.dataset.model,definitions,entries,form.querySelector('[data-national-target]')?.value||54);
 results.forEach((result,i)=>{const r=rounds[i],p=r.querySelector('[data-round-estimate]');
  if(p){if(result.qualified===null)p.textContent=result.present===null?'Estimation indisponible : corriger le pourcentage du tour précédent.':result.present+' présents estimés · Saisissez un pourcentage entre 0 et 100.';
   else p.textContent=result.present+' présents dans ce tour'+(i>0?' (estimation)':'')+' · '+result.eliminated+' éliminés · '+result.qualified+' qualifiés'+(result.reduction?' · Tableau préalable : réduction de '+result.reduction+' tireur(s)':'');}
  const separation=Array.from(r.querySelectorAll('[name$="[separation][]"]')).map(s=>s.value).filter(Boolean),summary=r.querySelector('[data-separation-summary]');
  if(summary)summary.textContent='Décalage des poules : '+(separation.map(s=>({club:'Club',league:'Ligue',nation:'Nation'})[s]).join(' → ')||'Aucun');
  const policy=read(r,'pool_policy'),size=r.querySelector('[data-pool-size]');if(size){size.closest('.form-group').hidden=policy!=='fixed';size.disabled=direct()||policy!=='fixed';}
  const distribution=r.querySelector('[data-pool-distribution]');if(distribution){const pools=window.fredFormulaCounts.distribute(result.present,policy,Number(size?.value||7));
   distribution.textContent='Répartition estimée : '+(pools===null?'effectif ou taille à compléter.':!pools.length?'aucune poule.':pools.map(p=>p.count+' poule'+(p.count>1?'s':'')+' de '+p.size+' tireurs').join(' et ')+'.');}
 });
 const hint=form.querySelector('[data-direct-hint]');if(hint){hint.hidden=!direct();hint.textContent=attendance.total+' tireur(s) présent(s) entreront directement dans le tableau, sans tour de poules.';}
}
function update(){const noPools=direct(),noTable=mode?.value==='pools_only';
 const tableSection=form.querySelector('[data-final-section]');if(tableSection){tableSection.hidden=noTable;tableSection.querySelectorAll('input,select,textarea,button').forEach(f=>f.disabled=noTable);}
 form.querySelectorAll('[data-pools-section],[data-pool-ranking],[data-direct-seeding]').forEach(section=>{const hidden=section.hasAttribute('data-direct-seeding')?(!noPools||noTable):(noPools||section.hasAttribute('data-pool-ranking')&&noTable);section.hidden=hidden;section.querySelectorAll('input,select,textarea,button').forEach(f=>f.disabled=hidden);});
 const rounds=Array.from(list.querySelectorAll('[data-round]'));
 rounds.forEach((r,i)=>{r.querySelector('[data-round-title]').textContent='Tour de poules '+(i+1);r.querySelectorAll('[name]').forEach(f=>{f.name=f.name.replace(/rounds\[[^\]]+\]/,'rounds['+i+']');});const kind=r.querySelector('[data-round-kind]');if(kind){kind.hidden=i===0;const select=kind.querySelector('select');select.disabled=noPools||i===0;if(i===0)select.value='qualification';}
 const remove=r.querySelector('[data-remove-round]');if(remove)remove.disabled=noPools||rounds.length<=minimum;});
 document.getElementById('round-count').textContent=noPools?'Sans poules':rounds.length+' tour(s)';
 form.querySelectorAll('[data-entry-round]').forEach(s=>{const old=Number(s.value)||0;s.textContent='';s.add(new Option('En dehors des tours',0));if(s.hasAttribute('data-exempt-entry')){s.add(new Option('Tour '+rounds.length+' (dernier tour)',rounds.length));s.value=old===0?'0':String(rounds.length);}else{rounds.forEach((r,i)=>s.add(new Option('Tour '+(i+1),i+1)));s.value=String(Math.min(old,rounds.length));}});
 const add=document.getElementById('add-round');if(add)add.disabled=noPools||rounds.length>=12;counts();
}
list.addEventListener('click',event=>{const b=event.target.closest('[data-remove-round]');if(b&&list.querySelectorAll('[data-round]').length>minimum){b.closest('[data-round]').remove();if(!list.children.length&&mode)mode.value='none';update();}});
document.getElementById('add-round')?.addEventListener('click',()=>{createRound();update();});
mode?.addEventListener('change',()=>{if(!direct()&&!list.children.length)createRound();update();});
form.querySelectorAll('[data-target]').forEach(b=>b.addEventListener('click',()=>{form.querySelector('[data-national-target]').value=b.dataset.target;counts();}));
form.addEventListener('input',counts);form.addEventListener('change',counts);form.addEventListener('submit',update);update();})();
