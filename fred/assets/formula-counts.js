'use strict';
(function(root){
function calculate(attendance,model,rounds,entries={},target=54){
 const total=Number(attendance.total)||0,bySeries=attendance.series||{},used=new Set(),out=[];
 let qualified=0,unknown=false;
 for(let i=0;i<rounds.length;i++){
  const r={...rounds[i],...(model==='m20'?{participants:'all'}:{})};let entrants=0,present=0,reduction=0;
  if(model==='national'){
   for(const [series,entry] of Object.entries(entries))if(Number(entry)===i+1 && !used.has(series)){entrants+=Number(bySeries[series])||0;used.add(series);}
   if(i===rounds.length-1){const limit=Number(target);if(Number.isFinite(limit)&&limit>=0){reduction=Math.max(0,qualified-limit);qualified=Math.min(qualified,limit);}}
   present=qualified+entrants;
  }else if(model==='senior'){present=Math.max(0,total-16);entrants=present;}
  else{
   const chosen=r.series||[];
   if(r.participants==='all'){present=total;Object.keys(bySeries).forEach(s=>used.add(s));entrants=present;}
   else if(r.participants==='series'){present=chosen.reduce((n,s)=>n+(Number(bySeries[s])||0),0);chosen.forEach(s=>used.add(s));entrants=present;}
   else if(r.participants==='remaining_and_series'){for(const series of chosen)if(!used.has(series)){entrants+=Number(bySeries[series])||0;used.add(series);}present=qualified+entrants;}
   else present=qualified;
  }
  const raw=String(r.elimination??'').trim().replace(',','.'),percent=raw===''?NaN:Number(raw);
  if(unknown||!Number.isFinite(percent)||percent<0||percent>100){out.push({present:unknown?null:present,entrants,eliminated:null,qualified:null,reduction});unknown=true;continue;}
  // Ajouter une petite tolérance pour les produits décimaux exactement entiers.
  const eliminated=Math.min(present,Math.floor(present*percent/100+1e-9));qualified=present-eliminated;
  out.push({present,entrants,eliminated,qualified,reduction});
 }
 return out;
}
function distribute(present,policy,size){
 if(present===null || !Number.isInteger(present) || present<0)return null;
 if(present===0)return [];
 const max=policy==='fixed'?size:7;if(!Number.isInteger(max)||max<3||max>12)return null;
 const count=Math.ceil(present/max),small=Math.floor(present/count),largeCount=present%count,smallCount=count-largeCount,result=[];
 if(largeCount)result.push({count:largeCount,size:small+1});if(smallCount)result.push({count:smallCount,size:small});return result;
}
const api={calculate,distribute};if(typeof module!=='undefined'&&module.exports)module.exports=api;else root.fredFormulaCounts=api;
})(typeof window==='undefined'?globalThis:window);
