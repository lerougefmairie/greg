<?php
declare(strict_types=1);
require __DIR__.'/planning.php';require dirname(__DIR__).'/referees.php';require dirname(__DIR__).'/pool-referees.php';
$ref=static fn($name)=>['key'=>$name,'name'=>$name,'present'=>true,'affiliations'=>['nation'=>['FRA'=>'FRA'],'league'=>['REF'=>'REF'],'club'=>['REF'=>'REF']]];
$members=array_map($member,[1,2,3]);foreach($members as &$m)$m['nation']='FRA';unset($m);$p=['members'=>$members];
ok(fredRefereeSeparation($ref('A'),$p,['nation','league','club'])===[],'Nation unique commune : exception sans conflit');
$p['members'][0]['nation']='ITA';ok((bool)fredRefereeSeparation($ref('A'),$p,['nation']),'Poule mixte : même nation interdite');
$dual=$ref('A');$dual['affiliations']['nation']['ITA']='ITA';ok((bool)fredRefereeSeparation($dual,$p,['nation']),'Double nationalité ne contourne pas la règle en poule mixte');
$p['members']=$members;$p['members'][0]['league']='REF';ok((bool)fredRefereeSeparation($ref('A'),$p,['nation','league']),'Ligue contrôlée malgré nation unique');
$draw=fredRefereeDraw([10=>[],20=>[]],['A'=>$ref('A'),'B'=>$ref('B')],1,[10=>['A'=>true,'B'=>true],20=>['A'=>true]]);
ok(count($draw[10])===1 && $draw[20][0]['key']==='A' && $draw[10][0]['key']==='B','Appariement complet même quand un choix initial bloque une autre poule');
$short=fredRefereeDraw([10=>[],20=>[]],['A'=>$ref('A')],1,[10=>['A'=>true],20=>['A'=>true]]);ok(count($short[10])+count($short[20])===1,'Pénurie sans double affectation');
$db->exec("INSERT INTO fred_competitions(id,user_id,tournament_id,name) VALUES(6,1,1,'Ref A'),(7,1,1,'Ref B'),(8,2,3,'Ref privé')");
$token=str_repeat('r',40);$meta=record($db,6,'pool_round',['token'=>$token,'revision'=>0,'criteria'=>['nation','league','club']]);
$ids=[];foreach([1,2] as $n){$pp=$pool($n,[1,2,3]);foreach($pp['members'] as &$m)$m['nation']='FRA';unset($m);$pp['assignment']=fredAssignment('R'.$n,'2027-01-15T09:00',90);$ids[]=record($db,6,'pool',$pp);}
foreach(['A','B'] as $name)record($db,6,'arbitres',['last_name'=>'ARBITRE '.$name,'first_name'=>'Alex','presence'=>'yes','nation'=>'FRA','league'=>'REF','club'=>'REF']);
record($db,7,'arbitres',['last_name'=>'ARBITRE A','first_name'=>'Alex','presence'=>'yes','nation'=>'FRA']);
record($db,8,'arbitres',['last_name'=>'SECRET','first_name'=>'Privé','presence'=>'yes']);
$c=$db->query('SELECT * FROM fred_competitions WHERE id=6')->fetch();$catalog=fredPoolRefereeCatalog($db,$c,1);$keys=array_keys($catalog);
ok(count($catalog)===2,'Arbitres du tournoi dédoublonnés et autre compte exclu');
$busy=$pool(1,[7,8,9]);$busy['assignment']=fredAssignment('Autre','2027-01-15T09:00',90);$busy['referees']=[$catalog[$keys[0]]];$other=record($db,7,'pool',$busy);
fredAssignRefereesRound($db,6,1,$token,0,1,$keys,[]);
$assigned=[payload($db,$ids[0]),payload($db,$ids[1])];ok(count($assigned[0]['referees'])+count($assigned[1]['referees'])===1,'Arbitre réservé dans une autre compétition exclu du tirage');
fredAssignRefereesRound($db,6,1,$token,1,1,$keys,[$keys[0]]);
$a=payload($db,$ids[0]);$b=payload($db,$ids[1]);ok(count($a['referees'])+count($b['referees'])===1 && !in_array($keys[0],array_column([...$a['referees'],...$b['referees']],'key'),true),'Le tirage ne force jamais une double affectation simultanee');
fails(fn()=>fredAssignRefereesRound($db,6,1,$token,0,1,$keys,[]),'Révision périmée refusée');
fails(fn()=>fredAssignRefereesRound($db,6,2,$token,2,1,$keys,[]),'Autre propriétaire refusé');
fails(fn()=>fredAssignRefereesRound($db,6,1,$token,2,1,['inconnu'],[]),'Arbitre étranger refusé');
fredSwapPoolReferees($db,6,1,$token,2,$ids[0],$ids[1],true);
ok(payload($db,$ids[0])['referees']===$b['referees'] && payload($db,$ids[1])['referees']===$a['referees'],'Échange atomique entre poules');
fredAssignPool($db,6,1,$token,3,$ids[0],'','',90,[$keys[0]],true);
ok(payload($db,$ids[0])['referees'][0]['key']===$keys[0],'Modification manuelle avec dérogation');
fails(fn()=>fredAssignPool($db,6,1,$token,4,$ids[0],'','',90,[$keys[0]],false),'Modification sans dérogation refuse un arbitre occupé');
ok(payload($db,$meta)['revision']===4,'Échec manuel ne modifie pas la révision');
$bookings=fredRefereeBookings($db,$c,1);ok((bool)fredRefereeBusy($catalog[$keys[0]],$a,$bookings,$ids),'Occupation du tournoi détectée');
$busy['results']=[];foreach($busy['matches'] as [$x,$y])$busy['results'][$x.'-'.$y]=['score_a'=>5,'score_b'=>2];fredPlanWrite($db,7,$other,$busy);
$next=$a;$next['assignment']=fredAssignment('Next','2027-01-15T11:00',90);$bookings=fredRefereeBookings($db,$c,1);
ok(!fredRefereeBusy($catalog[$keys[0]],$next,$bookings,$ids),'Poule terminée libère l’arbitre pour un autre horaire');
ok((bool)fredRefereeBusy($catalog[$keys[0]],$a,$bookings,$ids),'Même horaire interdit même si les résultats sont complets');
$db->exec("UPDATE fred_competitions SET competition_date='2027-01-16' WHERE id=7");
ok(!fredRefereeBusy($catalog[$keys[0]],$a,fredRefereeBookings($db,$c,1),$ids),'Autre journée du tournoi sans conflit');
$started=$a;$started['results_started']=true;ok(!fredRefereePoolAssignable($started),'Le tirage conserve les arbitres des poules commencées');

$waveA=$pool(1,[1,2,3]);$waveA['assignment']=fredAssignment('1','2020-01-15T09:00',90);$waveA['referees']=[$ref('A')];$waveA['results_started']=true;
$waveB=$pool(2,[4,5,6]);$waveB['assignment']=fredAssignment('2','2020-01-15T10:30',90);
$bookings=['A'=>[['id'=>10,'pool'=>$waveA,'label'=>'Poule 1']]];
ok(!fredRefereeBusy($ref('A'),$waveB,$bookings),'Vague suivante autorisee meme si la poule precedente commencee reste inachevee');
$waveB['assignment']=fredAssignment('2','2020-01-15T10:00',90);
ok((bool)fredRefereeBusy($ref('A'),$waveB,$bookings),'Chevauchement partiel refuse');
$waveB['assignment']=fredAssignment('2','2020-01-15T10:30',90);
$waveC=$waveB;$waveC['assignment']=fredAssignment('3','2020-01-15T10:30',90);
$draw=fredRefereeDraw([10=>$waveA,20=>$waveB,30=>$waveC],['A'=>$ref('A')],1,[10=>['A'=>true],20=>['A'=>true],30=>['A'=>true]]);
ok(count($draw[10])===1&&count($draw[20])+count($draw[30])===1,'Un arbitre reutilise entre vagues sans doublon dans une vague');

$db->exec("INSERT INTO fred_competitions(id,user_id,tournament_id,name,competition_date) VALUES(9,1,2,'Echanges','2027-01-15')");
$swapToken=str_repeat('s',40);$swapMeta=record($db,9,'pool_round',['token'=>$swapToken,'revision'=>0,'criteria'=>[]]);
foreach(['X','Y','Z'] as $name)record($db,9,'arbitres',['last_name'=>$name,'first_name'=>'Ref','presence'=>'yes']);
$swapC=$db->query('SELECT * FROM fred_competitions WHERE id=9')->fetch();$swapCatalog=array_values(fredPoolRefereeCatalog($db,$swapC,1));
$swapPools=[];foreach([0,1,2] as $i){$pp=$pool($i+1,[1,2,3]);$pp['assignment']=fredAssignment((string)($i+1),$i===2?'2027-01-15T10:30':'2027-01-15T09:00',90);$pp['referees']=[$swapCatalog[$i===2?1:$i]];$swapPools[]=record($db,9,'pool',$pp);}
fredExchangePoolReferee($db,9,1,$swapToken,0,$swapPools[0],$swapCatalog[0]['key'],$swapCatalog[1]['key'],false);
ok(payload($db,$swapPools[0])['referees'][0]['key']===$swapCatalog[1]['key']&&payload($db,$swapPools[1])['referees'][0]['key']===$swapCatalog[0]['key'],'Echange individuel atomique sur le meme creneau');
ok(payload($db,$swapPools[2])['referees'][0]['key']===$swapCatalog[1]['key'],'Autre vague conservee pendant un echange');
fredExchangePoolReferee($db,9,1,$swapToken,1,$swapPools[0],$swapCatalog[1]['key'],$swapCatalog[2]['key'],false);
ok(payload($db,$swapPools[0])['referees'][0]['key']===$swapCatalog[2]['key'],'Remplacement par un arbitre sans affectation sur ce creneau');
try{fredAssignPool($db,9,1,$swapToken,2,$swapPools[0],'','',90,[$swapCatalog[0]['key']],false);throw new RuntimeException('Confirmation attendue');}catch(FredRefereeConfirmation $e){ok(str_contains($e->getMessage(),'X Ref'),'Conflit identifie pour confirmation Oui/Non');}
ok(payload($db,$swapMeta)['revision']===2&&payload($db,$swapPools[0])['referees'][0]['key']===$swapCatalog[2]['key'],'Confirmation demandee sans ecriture ni revision modifiee');
fredAssignPool($db,9,1,$swapToken,2,$swapPools[0],'','',90,[$swapCatalog[0]['key']],true);
ok(payload($db,$swapMeta)['revision']===3&&payload($db,$swapPools[0])['referees'][0]['key']===$swapCatalog[0]['key'],'Confirmation explicite autorise le choix manuel');
$absentKey=$swapCatalog[2]['key'];$query=$db->query("SELECT id,payload FROM fred_records WHERE competition_id=9 AND kind='arbitres'");
foreach($query->fetchAll() as $record){$p=json_decode($record['payload'],true);if(fredRefereeKey($p)===$absentKey){$p['presence']='no';fredPlanWrite($db,9,(int)$record['id'],$p);}}
try{fredExchangePoolReferee($db,9,1,$swapToken,3,$swapPools[0],$swapCatalog[0]['key'],$absentKey,false);throw new RuntimeException('Confirmation echange attendue');}catch(FredRefereeConfirmation $e){ok(str_contains($e->getMessage(),'Absent'),'Echange avec arbitre absent demande confirmation');}
ok(payload($db,$swapMeta)['revision']===3&&payload($db,$swapPools[0])['referees'][0]['key']===$swapCatalog[0]['key'],'Echange en conflit annule atomiquement avant confirmation');
fredExchangePoolReferee($db,9,1,$swapToken,3,$swapPools[0],$swapCatalog[0]['key'],$absentKey,true);
ok(payload($db,$swapPools[0])['referees'][0]['key']===$absentKey,'Echange confirme accepte');
fails(fn()=>fredExchangePoolReferee($db,9,1,$swapToken,3,$swapPools[0],$absentKey,$swapCatalog[1]['key'],true),'Confirmation sur revision perimee refusee');
$db->exec("INSERT INTO fred_competitions(id,user_id,tournament_id,name,competition_date) VALUES(10,1,2,'Autre epreuve','2027-01-15')");
$externalToken=str_repeat('e',40);$externalMeta=record($db,10,'pool_round',['token'=>$externalToken,'revision'=>0,'criteria'=>[]]);
record($db,10,'arbitres',['last_name'=>'EXTERNE','first_name'=>'Ref','presence'=>'yes']);
$catalog=fredPoolRefereeCatalog($db,$swapC,1);$external=array_values(array_filter($catalog,static fn($ref)=>$ref['name']==='EXTERNE Ref'))[0];
$externalPool=$pool(1,[1,2,3]);$externalPool['assignment']=fredAssignment('4','2027-01-15T09:00',90);$externalPool['referees']=[$external];$externalId=record($db,10,'pool',$externalPool);
fredExchangePoolReferee($db,9,1,$swapToken,4,$swapPools[0],$absentKey,$external['key'],true);
ok(payload($db,$swapPools[0])['referees'][0]['key']===$external['key']&&payload($db,$externalId)['referees'][0]['key']===$absentKey,'Echange reel avec une autre epreuve du meme tournoi et du meme jour');
ok(payload($db,$swapMeta)['revision']===5&&payload($db,$externalMeta)['revision']===1,'Les revisions des deux epreuves sont actualisees');

for($attempt=0;$attempt<30;$attempt++){
 $balanced=fredRefereeDrawWave([10=>[],20=>[],30=>[]],['A'=>$ref('A'),'B'=>$ref('B'),'C'=>$ref('C')],3,[10=>['A'=>true,'B'=>true,'C'=>true],20=>['A'=>true,'B'=>true,'C'=>true],30=>['A'=>true,'B'=>true,'C'=>true]]);
 if(array_map('count',$balanced)!==[10=>1,20=>1,30=>1])throw new RuntimeException('Priority coverage failed');
}
ok(true,'Un arbitre par poule avant les renforts');
$revision=payload($db,$swapMeta)['revision'];
$sourceKey=payload($db,$swapPools[0])['referees'][0]['key'];
fredMoveRoundReferee($db,9,1,$swapToken,$revision,$swapPools[0],0,$sourceKey,'',false);
ok(empty(payload($db,$swapPools[0])['referees']),'Retrait individuel vers la reserve');
fredMoveRoundReferee($db,9,1,$swapToken,$revision+1,0,$swapPools[0],$sourceKey,'',true);
ok(payload($db,$swapPools[0])['referees'][0]['key']===$sourceKey,'Ajout manuel depuis la reserve');
$targetKey=payload($db,$swapPools[1])['referees'][0]['key'];
fredMoveRoundReferee($db,9,1,$swapToken,$revision+2,$swapPools[0],$swapPools[1],$sourceKey,$targetKey,true);
ok(payload($db,$swapPools[0])['referees'][0]['key']===$targetKey&&payload($db,$swapPools[1])['referees'][0]['key']===$sourceKey,'Echange individuel depuis le recapitulatif');
fails(fn()=>fredClearRoundReferees($db,9,1,$swapToken,$revision),'Desattribution perimee refusee');
fails(fn()=>fredClearRoundReferees($db,9,2,$swapToken,$revision+3),'Desattribution autre compte refusee');
$beforeClear=payload($db,$swapPools[1]);
fredClearRoundReferees($db,9,1,$swapToken,$revision+3);
foreach($swapPools as $pid)ok(empty(payload($db,$pid)['referees']),'Desattribution globale');
$afterClear=payload($db,$swapPools[1]);ok($afterClear['assignment']===$beforeClear['assignment'],'Desattribution conserve piste et horaire');

$reasonPool=['number'=>4,'members'=>[['record_id'=>301,'last_name'=>'DUPONT','first_name'=>'Alex','nation'=>'FRA'],['record_id'=>302,'last_name'=>'ROSSI','first_name'=>'Leo','nation'=>'ITA']]];
$reasons=fredRefereeSeparation($ref('A'),$reasonPool,['nation']);
ok(count($reasons)===1&&str_contains($reasons[0],'nation')&&str_contains($reasons[0],'DUPONT Alex')&&str_contains($reasons[0],'FRA')&&str_contains($reasons[0],'poule 4'),'Conflit precise le critere, le tireur, la valeur et la poule');
$reservePool=$reasonPool;$reservePool['_record_id']=301;$reservePool['referees']=[];
$noConflictRef=$ref('B');$noConflictRef['affiliations']['nation']=['GER'=>'GER'];$absentRef=$noConflictRef;$absentRef['key']='absent';$absentRef['present']=false;
$reserve=fredRefereeReserve(['A'=>$ref('A'),'B'=>$noConflictRef,'absent'=>$absentRef],[$reservePool],[],['nation']);
ok(array_keys($reserve)===['B']&&$reserve['B']['destinations']===[301],'Reserve exclut absents et conflits et precise les destinations');
$reserve=fredRefereeReserve(['B'=>$noConflictRef],[$reservePool],['B'=>[['id'=>302,'pool'=>$reservePool,'label'=>'Autre poule']]],[]);
ok($reserve===[],'Reserve exclut arbitres occupes sur le creneau');
$reservePool['referees']=[$noConflictRef];
ok(fredRefereeReserve(['B'=>$noConflictRef],[$reservePool],[],[])===[],'Reserve exclut la poule deja attribuee');

function h($value): string {return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
$pdo=$db;$id=9;$user=['id'=>1];$csrf='<input type="hidden" name="csrf" value="test">';$competition=$swapC;$records=$db->query("SELECT * FROM fred_records WHERE competition_id=9")->fetchAll();$_GET=['section'=>'attribution'];
ob_start();require dirname(__DIR__).'/referees-tabs-view.php';$html=ob_get_clean();
ok(str_contains($html,'aria-current="page">Attribution')&&str_contains($html,'>Inscrits</a>'),'Attribution active sous Arbitres et onglet Inscrits accessible');
ok(str_contains($html,'id="referee-reserve-form"')&&str_contains($html,'data-destinations=')&&str_contains($html,'draggable="true"')&&str_contains($html,'data-source-pool="0"'),'Reserve rendue avec formulaire et arbitres disponibles a glisser');
ok(!str_contains($html,'tab=poules&amp;referee_review=1')&&str_contains($html,'tab=arbitres&amp;section=attribution'),'Formulaires conserves dans le sous-onglet Attribution');
