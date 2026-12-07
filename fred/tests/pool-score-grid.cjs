'use strict';
const assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs');
const handlers={},status={textContent:''},errors={replaceChildren(...nodes){this.nodes=nodes;}},doc={activeElement:null};
function dispatch(type,target,extra={}){const event={target,preventDefault(){this.prevented=true;},...extra};for(const fn of handlers[type]||[])fn(event);return event;}
function input(row,col,side,value){const attrs={},classes=new Map(),td={classList:{toggle(k,v){classes.set(k,v);}}};return {value,dataset:{row:String(row),col:String(col),side,match:'1-2'},matches(){return true;},closest(){return td;},setCustomValidity(v){this.error=v;},setAttribute(k,v){attrs[k]=v;},getAttribute(k){return attrs[k];},select(){},focus(){if(doc.activeElement)blur(doc.activeElement);doc.activeElement=this;dispatch('focusin',this);},reportValidity(){},classes};}
const a=input(1,2,'score_a','V3'),b=input(2,1,'score_b','D2');
const statCells=[];for(let i=1;i<=2;i++)for(const stat of ['ratio','td','tr','index','place'])statCells.push({dataset:{member:String(i),stat},textContent:''});
const form={dataset:{limit:'5',size:'2'},querySelectorAll(selector){return selector==='.pool-score-input'?[a,b]:statCells;},querySelector(selector){return selector==='.pool-score-errors'?errors:status;},addEventListener(type,fn){(handlers[type]??=[]).push(fn);}};
doc.querySelectorAll=()=>[form];doc.createElement=()=>({textContent:''});
let scheduled;
vm.runInNewContext(fs.readFileSync(require.resolve('../assets/pool-scores.js'),'utf8'),{document:doc,setTimeout(fn){scheduled=fn;return 1;},clearTimeout(){scheduled=null;}});
function blur(field){doc.activeElement=null;dispatch('focusout',field);}
function enter(field,value){field.focus();field.value=value;dispatch('input',field);}
assert.equal(a.value,'V3');assert.equal(b.value,'D2');
a.focus();assert.equal(a.value,'3');blur(a);assert.equal(a.value,'V3');
enter(a,'W3');blur(a);assert.equal(a.value,'V3');assert.equal(b.value,'D2');
enter(a,'1');blur(a);assert.equal(a.value,'D1');assert.equal(b.value,'V2');
assert.equal(statCells.find(c=>c.dataset.member==='1'&&c.dataset.stat==='ratio').textContent,'0,000');
enter(b,'V');blur(b);assert.equal(b.value,'V5');
enter(a,'V');blur(a);assert.equal(a.getAttribute('aria-invalid'),'true');assert.equal(b.getAttribute('aria-invalid'),'true');
assert.equal(dispatch('submit',form).prevented,true);
enter(a,'2');blur(a);assert.equal(a.value,'D2');assert.equal(b.value,'V5');
a.focus();dispatch('keydown',a,{key:'Enter'});assert.equal(doc.activeElement,b);assert.equal(b.value,'5');blur(b);
assert.equal(dispatch('submit',form).prevented,undefined);assert.equal(a.value,'2');assert.equal(b.value,'V5');
console.log('OK Grille : V/D, W vers V, score seul au focus, modification du vainqueur, conflits, statistiques, Entrée et soumission');
