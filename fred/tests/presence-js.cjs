// Régression : un input name=action masque form.action.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
async function test(action,html=false){
 let handler,called,prevented=false,cell={dataset:{}},presence={value:'yes'},rowButton={textContent:'Non',classList:{toggle(){}}};
 const form={action:{toString(){return '[object HTMLInputElement]'}},getAttribute(k){assert.equal(k,'action');return 'fred.php?competition=12&tab=inscrits'},querySelector(q){return q==='input[name="action"]'?{value:action}:q==='[name="presence"]'?presence:rowButton},closest(){return cell}};
 const context={URL,FormData:class{set(){}},window:{location:{href:'https://test.invalid/greg/fred.php'}},document:{baseURI:'https://test.invalid/greg/fred.php',querySelectorAll(q){return q==='.presence-form'?[form]:[]},addEventListener(k,f){handler=f}},fetch:async(url)=>{called=url;return {ok:true,headers:{get(){return html?'text/html':'application/json'}},json:async()=>({ok:true,presence:'yes'})}}};
 vm.runInNewContext(fs.readFileSync('fred/assets/ui.js','utf8'),context);const popups=[];context.window.fredPopup=m=>popups.push(m);
 const button={name:action==='set_presence'?'':'action',value:action,disabled:false};await handler({target:form,submitter:button,preventDefault(){prevented=true}});
 assert.equal(called,'https://test.invalid/greg/fred.php?competition=12&tab=inscrits');assert.equal(prevented,true);assert.equal(button.disabled,false);
 if(html){assert.match(popups[0],/réponse inattendue/);assert.equal(rowButton.textContent,'Non');}else{assert.equal(rowButton.textContent,'Oui');assert.equal(presence.value,'no');assert.equal(cell.dataset.sort,'yes');}
}
(async()=>{await test('set_presence');await test('all_present');await test('set_presence',true);console.log('OK URL de présence malgré name=action, mise à jour locale et erreur HTML lisible');})().catch(e=>{console.error(e);process.exitCode=1});
