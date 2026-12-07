'use strict';
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const script=fs.readFileSync(require.resolve('../assets/pool-ui.js'),'utf8');
function control(extra={}){return {...extra,handlers:{},addEventListener(k,fn){this.handlers[k]=fn},setAttribute(k,v){this[k]=v}};}
const reinstateSelect={value:''},reinstateButton=control({dataset:{reinstateMember:'88'}}),dnsSelect={value:''},dnsButton=control({dataset:{dnsMember:'55'}}),warnings=[{},{}],toggle=control({dataset:{competition:'1'}}),saved={};
const options=[{value:'11',dataset:{pool:'101'}},{value:'12',dataset:{pool:'102'}}];
// Preserve accessors when creating the mocked select controls.
function selection(list){const el=control({options:list,_value:list[0].value});Object.defineProperties(el,{value:{get(){return this._value},set(v){this._value=v}},selectedOptions:{get(){return this.options.filter(o=>o.value===this._value)}}});return el;}
const member=selection(options),destination=selection([{value:'101'},{value:'102'}]),exchange=selection([{value:'0'},{value:'11',dataset:{pool:'101'}},{value:'12',dataset:{pool:'102'}}]);
const allTracks=control(),trackInputs=[{checked:false},{checked:false},{checked:false}],interval={value:'90'},preview={},form=control({dataset:{pools:'5'},checked:2,querySelectorAll(selector){return selector.endsWith(':checked')?Array.from({length:this.checked},()=>({})):trackInputs},querySelector(){return interval}});
const elements={'pool-warning-toggle':toggle,'move-member':member,'move-destination':destination,'move-exchange':exchange,'round-planning':form,'planning-preview':preview,'select-all-tracks':allTracks,'dns-member-id':dnsSelect,'reinstate-member-id':reinstateSelect};
const context={document:{getElementById(id){return elements[id]},querySelectorAll(selector){return selector==='.pool-conflicts'?warnings:(selector==='[data-dns-member]'?[dnsButton]:(selector==='[data-reinstate-member]'?[reinstateButton]:[]))}},localStorage:{getItem(k){return saved[k]},setItem(k,v){saved[k]=v}}};
vm.runInNewContext(script,context);assert.equal(warnings[0].hidden,false);toggle.handlers.click();assert.equal(warnings[0].hidden,true);assert.equal(saved['fred-pool-warnings-1'],'hidden');assert.equal(toggle['aria-pressed'],'true');
vm.runInNewContext(script,context);assert.equal(warnings[1].hidden,true);assert.equal(destination.value,'102');assert.equal(exchange.options[1].disabled,true);assert.equal(exchange.options[2].disabled,false);
member.value='12';member.handlers.change();assert.equal(destination.value,'101');assert.equal(exchange.options[2].disabled,true);
assert.match(preview.textContent,/3 vague/);assert.match(preview.textContent,/90 minutes/);form.checked=0;form.handlers.change();assert.match(preview.textContent,/Sélectionnez/);
reinstateButton.handlers.click();assert.equal(reinstateSelect.value,'88');
dnsButton.handlers.click();assert.equal(dnsSelect.value,'55');
allTracks.handlers.click();assert.equal(trackInputs.every(t=>t.checked),true);
console.log('OK interface : masquage mémorisé, choix de déplacement et estimation des vagues');

const refereeStart=control({value:'2027-01-15T09:00'}),refereeTrack=control({value:'1'}),refereeDuration={value:'90'};
const reasonLabel={classList:{toggle(name,value){this[name]=value;}}};
const refereeChoice={dataset:{issues:'[]',bookings:JSON.stringify([{start:'2027-01-15T09:00',duration:90,label:'Poule 2'}])},querySelector(){return reasonLabel;}};
const refereeForm={querySelector(name){return name==='[name="start"]'?refereeStart:name==='[name="track"]'?refereeTrack:refereeDuration;}};
const refereeChoices={closest(){return refereeForm;},querySelectorAll(){return [refereeChoice];}};
const confirmDialog={showModal(){this.shown=true;}};
vm.runInNewContext(script,{document:{getElementById(id){return id==='referee-conflict-confirmation'?confirmDialog:null;},querySelectorAll(selector){return selector==='.pool-referee-choices'?[refereeChoices]:[];}}});
assert.equal(confirmDialog.shown,true);
assert.match(reasonLabel.textContent,/Déjà affecté.*Poule 2/);assert.equal(reasonLabel.classList['text-danger'],true);
refereeStart.value='2027-01-15T10:30';refereeStart.handlers.input();assert.match(reasonLabel.textContent,/Disponible/);assert.equal(reasonLabel.classList['text-danger'],false);
refereeStart.value='2027-01-16T09:00';refereeStart.handlers.input();assert.match(reasonLabel.textContent,/Disponible/);
refereeTrack.value='';refereeTrack.handlers.change();assert.match(reasonLabel.textContent,/Déjà affecté/);
console.log('OK arbitres : confirmation ouverte, conflits rouges actualises selon le jour et le creneau');

const reserveRef=selection([{value:'a',dataset:{destinations:'[101,103]'}},{value:'b',dataset:{destinations:'[102]'}}]),reserveDestination=selection([{value:'101'},{value:'102'},{value:'103'}]);
elements['referee-reserve-form']={elements:{referee_key:reserveRef,destination_pool:reserveDestination}};
vm.runInNewContext(script,context);assert.equal(reserveDestination.options[1].disabled,true);assert.equal(reserveDestination.options[2].disabled,false);
reserveRef.value='b';reserveRef.handlers.change();assert.equal(reserveDestination.value,'102');assert.equal(reserveDestination.options[0].disabled,true);assert.equal(reserveDestination.options[2].disabled,true);
console.log('OK reserve : seules les destinations compatibles sont proposees');
