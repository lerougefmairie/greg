'use strict';
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm'),api=require('../assets/pool-search.js');
for(const value of ['2','02','Poule 2','poule n° 2','n°2'])assert.equal(api.query(value).number,2);
assert.equal(api.matchName('DUPONT Élodie',api.query('elodie DUP').terms),true);
assert.equal(api.matchName('DUPONT Élodie',api.query('Martin').terms),false);
function classes(){return {state:{},toggle(name,value){this.state[name]=value}};}
function card(number,names){const rows=names.map(name=>({dataset:{poolMember:name},classList:classes()}));return {dataset:{poolNumber:String(number)},classList:classes(),hidden:false,rows,querySelectorAll(){return rows}};}
const cards=[card(1,['DUPONT Élodie','MARTIN Alice']),card(2,['DURAND Paul']),card(12,['LEROY Jean'])],handlers={},input={value:'',focus(){this.focused=true},addEventListener(k,fn){handlers[k]=fn}},reset={addEventListener(k,fn){this.click=fn}},status={};
vm.runInNewContext(fs.readFileSync(require.resolve('../assets/pool-search.js'),'utf8'),{window:{},document:{getElementById(id){return {'pool-search':input,'pool-search-reset':reset,'pool-search-status':status}[id]},querySelectorAll(){return cards}}});
input.value='elodie';handlers.input();assert.deepEqual(cards.map(c=>c.hidden),[false,true,true]);assert.equal(cards[0].rows[0].classList.state['pool-search-match'],true);
input.value='2';handlers.input();assert.deepEqual(cards.map(c=>c.hidden),[true,false,true]);
input.value='alice dupont';handlers.input();assert.equal(cards.every(c=>c.hidden),true);assert.match(status.textContent,/Aucune poule/);
reset.click();assert.equal(cards.some(c=>c.hidden),false);assert.equal(input.focused,true);assert.equal(cards[0].rows[0].classList.state['pool-search-match'],false);
console.log('OK recherche : accents, nom/prénom, numéro exact, aucune correspondance et réinitialisation');
