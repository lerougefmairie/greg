'use strict';
(function(root){
 const fold=value=>String(value).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase('fr').trim();
 function query(value){const text=fold(value),match=text.match(/^(?:(?:poule\s*)?(?:n[°o]?\s*)?)?(\d+)$/);return {number:match?Number(match[1]):null,terms:text.split(/\s+/).filter(Boolean)};}
 function matchName(name,terms){const text=fold(name);return terms.every(term=>text.includes(term));}
 const api={query,matchName};if(typeof module!=='undefined'&&module.exports)module.exports=api;else root.fredPoolSearch=api;
 if(typeof document==='undefined')return;
 const input=document.getElementById('pool-search');if(!input)return;
 const cards=Array.from(document.querySelectorAll('[data-pool-number]')),status=document.getElementById('pool-search-status');
 function update(){const q=query(input.value),active=q.terms.length>0;let count=0,members=0;
  cards.forEach(card=>{let found=false;card.querySelectorAll('[data-pool-member]').forEach(row=>{const match=active&&q.number===null&&matchName(row.dataset.poolMember,q.terms);row.classList.toggle('pool-search-match',match);if(match){found=true;members++;}});const visible=!active||(q.number!==null?Number(card.dataset.poolNumber)===q.number:found);card.hidden=!visible;card.classList.toggle('pool-search-card',active&&visible);if(visible)count++;});
  status.textContent=!active?cards.length+' poule(s) affichée(s).':count===0?'Aucune poule ne correspond à la recherche.':count+' poule(s) trouvée(s)'+(q.number===null?' · '+members+' tireur(s) correspondant(s).':'.');
 }
 input.addEventListener('input',update);document.getElementById('pool-search-reset').addEventListener('click',()=>{input.value='';update();input.focus();});update();
})(typeof window==='undefined'?globalThis:window);
