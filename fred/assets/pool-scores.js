'use strict';
(()=>{
 const token=(raw,limit)=>{
  const value=raw.trim().toUpperCase();if(!value)return null;
  if(value==='V')return {score:limit,winner:true,loser:false};
  const m=/^([VWD]?)(\d{1,3})$/.exec(value);
  if(!m||Number(m[2])>limit)throw Error(`Score invalide : 0 à ${limit}, V ou W suivi du score.`);
  return {score:Number(m[2]),winner:['V','W'].includes(m[1]),loser:m[1]==='D'};
 };
 const pair=(left,right,limit)=>{
  let a,b;try{a=token(left,limit);b=token(right,limit);}catch(e){return {state:'error',message:e.message};}
  if(!a&&!b)return {state:'empty'};
  if(!a||!b)return {state:'partial',message:'Renseignez les deux cases du match.'};
  if(a.winner&&b.winner)return {state:'error',message:'Deux vainqueurs pour le même match.'};
  if(a.score===b.score&&!a.winner&&!b.winner)return {state:'error',message:'Un match ne peut pas se terminer à égalité.'};
  const aWins=a.score===b.score?a.winner:a.score>b.score;
  if((a.winner&&!aWins)||(b.winner&&aWins)||(a.loser&&aWins)||(b.loser&&!aWins))return {state:'error',message:'Le vainqueur doit avoir plus de touches que son adversaire.'};
  return {state:'complete',a:a.score,b:b.score,aWins};
 };
 const standings=(size,matches)=>{
  const stats=Array.from({length:size},(_,i)=>({member:i+1,wins:0,played:0,td:0,tr:0,index:0,ratio:null,place:null}));
  for(const match of matches){if(match.result.state!=='complete')continue;const a=stats[match.a-1],b=stats[match.b-1],r=match.result;a.played++;b.played++;a.td+=r.a;a.tr+=r.b;b.td+=r.b;b.tr+=r.a;(r.aWins?a:b).wins++;}
  for(const s of stats){s.index=s.td-s.tr;s.ratio=s.played?s.wins/s.played:null;}
  const compare=(a,b)=>b.wins*a.played-a.wins*b.played||b.index-a.index||b.td-a.td;
  const ranked=stats.filter(s=>s.played).sort(compare);for(let i=0;i<ranked.length;i++)ranked[i].place=i&&compare(ranked[i-1],ranked[i])===0?ranked[i-1].place:i+1;
  return stats;
 };
 // Une saisie à plusieurs chiffres doit pouvoir être terminée avant le déplacement.
 const advanceDelay=(raw,limit)=>{
  const value=raw.trim().toUpperCase();let parsed;try{parsed=token(value,limit);}catch(e){return null;}
  if(!parsed)return null;if(value==='V')return 0;
  const digits=value.replace(/^[VWD]/,'');return digits.length<String(limit).length&&Number(digits+'0')<=limit?800:0;
 };
 if(typeof module!=='undefined')module.exports={token,pair,standings,advanceDelay};
 if(typeof document==='undefined')return;
 document.querySelectorAll('[data-score-grid]').forEach(form=>{
  const limit=Number(form.dataset.limit),size=Number(form.dataset.size),inputs=[...form.querySelectorAll('.pool-score-input')],groups=new Map(),coordinates=new Map();let timer,dirty=false;
  for(const input of inputs){input.dataset.scoreRaw=input.value.replace(/^[VD]/i,'');coordinates.set(input.dataset.row+'-'+input.dataset.col,input);if(!groups.has(input.dataset.match))groups.set(input.dataset.match,{});groups.get(input.dataset.match)[input.dataset.side]=input;}
  for(const group of groups.values()){if(group.score_a.dataset.scoreRaw===group.score_b.dataset.scoreRaw){for(const input of [group.score_a,group.score_b])input.dataset.scoreRaw=input.value;}}
  const errors=form.querySelector('.pool-score-errors'),status=form.querySelector('.pool-score-status');
  const update=(submitting=false)=>{
   const matches=[],messages=[];let complete=0,partial=0,firstInvalid=null;
   for(const [key,group] of groups){const a=group.score_a,b=group.score_b,r=pair(a.dataset.scoreRaw,b.dataset.scoreRaw,limit);matches.push({a:Number(a.dataset.row),b:Number(b.dataset.row),result:r});
    const invalid=r.state==='error'||(submitting&&r.state==='partial');if(r.state==='complete')complete++;if(r.state==='partial')partial++;
    if(invalid){messages.push(`Match ${key.replace('-',' – ')} : ${r.message}`);firstInvalid??=a;}
    for(const [input,wins,score] of [[a,r.aWins,r.a],[b,!r.aWins,r.b]]){input.setCustomValidity(invalid?r.message:'');input.setAttribute('aria-invalid',String(invalid));input.closest('td').classList.toggle('score-invalid',invalid);input.closest('td').classList.toggle('score-winner',r.state==='complete'&&wins);input.closest('td').classList.toggle('score-pending',r.state==='partial');
     if(r.state==='complete'&&document.activeElement!==input)input.value=(wins?'V':'D')+score;
    }
   }
   errors.replaceChildren(...messages.map(message=>{const li=document.createElement('li');li.textContent=message;return li;}));
   status.textContent=`${complete} / ${groups.size} matchs complets${partial?` · ${partial} à compléter`:''}${dirty?' · Modifications non enregistrées':''}`;
   const stats=standings(size,matches);for(const cell of form.querySelectorAll('[data-stat]')){const s=stats[Number(cell.dataset.member)-1],key=cell.dataset.stat;cell.textContent=!s.played?'—':key==='ratio'?s.ratio.toLocaleString('fr-FR',{minimumFractionDigits:3,maximumFractionDigits:3}):String(s[key]);}
   return firstInvalid;
  };
  const focus=input=>{if(input){input.focus();input.select();}};
  const next=(input,offset=1)=>focus(inputs[inputs.indexOf(input)+offset]);
  form.addEventListener('input',event=>{
   const input=event.target;if(!input.matches('.pool-score-input'))return;clearTimeout(timer);dirty=true;input.value=input.value.toUpperCase();if(input.value==='V')input.value='V'+limit;input.dataset.scoreRaw=input.value;update();
   const delay=advanceDelay(input.value,limit);if(delay!==null&&input.getAttribute('aria-invalid')!=='true'){timer=setTimeout(()=>{if(document.activeElement===input)next(input);},delay);}
  });
  form.addEventListener('keydown',event=>{
   const input=event.target;if(!input.matches('.pool-score-input'))return;clearTimeout(timer);
   if(event.key==='Enter'){event.preventDefault();next(input,event.shiftKey?-1:1);return;}
   const directions={ArrowRight:[0,1],ArrowLeft:[0,-1],ArrowDown:[1,0],ArrowUp:[-1,0]};const d=directions[event.key];if(!d)return;event.preventDefault();let row=Number(input.dataset.row)+d[0],col=Number(input.dataset.col)+d[1];if(row===col){row+=d[0];col+=d[1];}focus(coordinates.get(row+'-'+col));
  });
  form.addEventListener('focusin',event=>{const input=event.target;if(input.matches('.pool-score-input')){input.value=input.dataset.scoreRaw.replace(/^[VWD]/i,'');input.select();}});
  form.addEventListener('focusout',event=>{clearTimeout(timer);const input=event.target;if(input.matches('.pool-score-input')){const group=groups.get(input.dataset.match),r=pair(group.score_a.dataset.scoreRaw,group.score_b.dataset.scoreRaw,limit);if(r.state==='complete'){const wins=input.dataset.side==='score_a'?r.aWins:!r.aWins;input.value=(wins?'V':'D')+(input.dataset.side==='score_a'?r.a:r.b);}else input.value=input.dataset.scoreRaw.replace(/^W/i,'V');update();}});
  // La validation native est déclenchée après le contrôle des deux côtés.
  form.noValidate=true;form.addEventListener('submit',event=>{clearTimeout(timer);const invalid=update(true);if(invalid){event.preventDefault();focus(invalid);invalid.reportValidity();}else inputs.forEach(input=>{input.value=input.dataset.scoreRaw;});});
  update();
 });
})();
