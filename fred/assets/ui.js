'use strict';
const popupQueue=[];let popupActive=false;
window.fredPopup=function(content,isHtml=false){popupQueue.push({content,isHtml});if(popupActive)return;nextPopup();};
function nextPopup(){if(!popupQueue.length){popupActive=false;return;}popupActive=true;const item=popupQueue.shift(),d=document.createElement('dialog');d.className='fred-dialog fred-notification';d.setAttribute('aria-label','Notification');const body=document.createElement('div');if(item.isHtml)body.innerHTML=item.content;else body.textContent=item.content;const close=document.createElement('button');close.type='button';close.className='btn btn-primary';close.textContent='Fermer';close.addEventListener('click',()=>d.close());d.append(body,close);document.body.append(d);d.addEventListener('close',()=>{d.remove();nextPopup();});d.showModal();}
const shown=new Set();document.querySelectorAll('template[data-popup]').forEach(t=>{const key=t.content.textContent.trim();if(!shown.has(key)){shown.add(key);window.fredPopup(t.innerHTML,true);}t.remove();});
document.addEventListener('submit',async event=>{
 const form=event.target,button=event.submitter,action=button?.name==='action'?button.value:form.querySelector('input[name="action"]')?.value;
 if(!['set_presence','all_absent','all_present'].includes(action))return;
 event.preventDefault();const data=new FormData(form);data.set('action',action);data.set('_ajax','1');if(button)button.disabled=true;
 try{
  // Un contrôle name="action" masque form.action dans le DOM des formulaires.
  const endpoint=new URL(form.getAttribute('action')||window.location.href,document.baseURI);
  const response=await fetch(endpoint.href,{method:'POST',body:data,credentials:'same-origin',headers:{Accept:'application/json'}});
  if(!(response.headers.get('Content-Type')||'').toLowerCase().includes('application/json'))throw new Error('Le serveur a renvoyé une réponse inattendue. Rechargez la page pour actualiser votre session, puis réessayez.');
  const result=await response.json();if(!response.ok||!result.ok)throw new Error(result.error||'La présence n’a pas pu être enregistrée.');
  const forms=action!=='set_presence'?document.querySelectorAll('.presence-form'):[form];forms.forEach(f=>{const input=f.querySelector('[name="presence"]'),b=f.querySelector('button'),present=result.presence==='yes';input.value=present?'no':'yes';b.textContent=present?'Oui':'Non';b.classList.toggle('btn-success',present);b.classList.toggle('btn-default',!present);const cell=f.closest('td');if(cell)cell.dataset.sort=result.presence;});
  if(action!=='set_presence')window.fredPopup(action==='all_present'?'Tous les participants sont désormais présents.':'Tous les participants sont désormais absents.');
 }catch(error){window.fredPopup(error.message||'La connexion a échoué. Réessayez.');}finally{if(button)button.disabled=false;}
});
