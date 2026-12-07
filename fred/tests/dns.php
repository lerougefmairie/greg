<?php
declare(strict_types=1);
require dirname(__DIR__).'/fencers.php';require dirname(__DIR__).'/formula.php';require dirname(__DIR__).'/pools.php';require dirname(__DIR__).'/planning.php';require dirname(__DIR__).'/dns.php';
function ok(bool $v,string $s):void{if(!$v)throw new RuntimeException($s);echo 'OK '.$s.PHP_EOL;}
function fail(callable $f,string $s):void{$bad=false;try{$f();}catch(InvalidArgumentException $e){$bad=true;}ok($bad,$s);}
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('CREATE TABLE fred_competitions(id INTEGER PRIMARY KEY,user_id INTEGER,tournament_id INTEGER,competition_type TEXT,settings TEXT,competition_date TEXT); CREATE TABLE fred_records(id INTEGER PRIMARY KEY AUTOINCREMENT,competition_id INTEGER,kind TEXT,payload TEXT); CREATE TABLE fred_tournaments(id INTEGER PRIMARY KEY,user_id INTEGER)');
$db->prepare('INSERT INTO fred_competitions VALUES(1,1,NULL,?,?,?)')->execute(['individual',json_encode(fredFormulaPreset('custom')),'2027-01-15']);$c=$db->query('SELECT * FROM fred_competitions')->fetch();
$insert=$db->prepare('INSERT INTO fred_records(competition_id,kind,payload) VALUES(1,?,?)');for($i=1;$i<=13;$i++)$insert->execute(['inscrits',json_encode(['last_name'=>'NOM '.$i,'first_name'=>'Prénom','sex'=>'F','presence'=>'yes','ranking'=>(string)$i,'nation'=>'N'.($i%7),'club'=>'C'.$i])]);
$draw=fredGenerateFirstPools($c,fredPlanRecords($db,1),static fn($a,$b)=>$a);$meta=$draw['metadata'];$insert->execute(['pool_round',json_encode($meta)]);foreach($draw['pools'] as $p)$insert->execute(['pool',json_encode($p)]);
function currentDraw(PDO $db,string $token,int $revision):array{return fredPlanDraw(fredPlanRecords($db,1),$token,$revision);}
$d=currentDraw($db,$meta['token'],0);$small=0;$large=0;foreach($d['pools'] as $id=>$p){if(count($p['members'])===6)$small=$id;else $large=$id;}$original=$d['pools'][$small];$dns=(int)$original['members'][2]['record_id'];
fail(fn()=>fredSetPoolDns($db,1,2,$meta['token'],0,$dns),'DNS autre compte refusé');
fredSetPoolDns($db,1,1,$meta['token'],0,$dns);$d=currentDraw($db,$meta['token'],1);$p=$d['pools'][$small];
ok(count($p['members'])===5 && count($p['matches'])===10,'DNS recalcule cinq participants et dix matchs');
ok($p['dns_members'][0]['record_id']===$dns && !in_array($dns,array_column($p['members'],'record_id'),true),'DNS conservé séparément, aucun match avec l’absent');
ok(count($d['pools'][$large]['members'])===7,'Aucun transfert sans validation');
ok($d['meta']['participants']===12 && $d['meta']['absent']===1 && $d['meta']['dns_count']===1,'Effectifs du tour après DNS');
ok(hash_equals($d['meta']['signature'],fredPoolSignature($c,fredPlanRecords($db,1))),'DNS ne rend pas son propre tirage périmé');
$choices=fredDnsCandidates($d['pools'],$small,$d['meta']['criteria']);ok(count($choices)>0 && count($choices)<=7 && !array_filter($choices,static fn($choice)=>$choice['source_id']!==$large),'Propositions uniquement depuis la plus grande poule');
fail(fn()=>fredSetPoolDns($db,1,1,$meta['token'],1,$dns),'Double DNS refusé');fail(fn()=>fredBalanceDns($db,1,1,$meta['token'],0,$small,$choices[0]['member']['record_id']),'Confirmation périmée refusée');
$allowed=array_column(array_column($choices,'member'),'record_id');foreach($d['pools'][$large]['members'] as $candidate)if(!in_array($candidate['record_id'],$allowed,true)){fail(fn()=>fredBalanceDns($db,1,1,$meta['token'],1,$small,(int)$candidate['record_id']),'Transfert moins compatible refusé côté serveur');break;}
$incoming=$choices[0]['member'];fredBalanceDns($db,1,1,$meta['token'],1,$small,(int)$incoming['record_id']);$d=currentDraw($db,$meta['token'],2);$p=$d['pools'][$small];
ok(count($p['members'])===6 && count($d['pools'][$large]['members'])===6,'Transfert confirmé : six et six');
ok($p['matches']===$original['matches'] && $p['members'][2]['record_id']===$incoming['record_id'],'Place et ordre exacts précédents restaurés');
foreach($original['members'] as $i=>$m)if($i!==2)ok($p['members'][$i]['record_id']===$m['record_id'],'Position conservée pour les autres participants');
$ids=[];foreach($d['pools'] as $p)foreach($p['members'] as $m)$ids[]=$m['record_id'];ok(count($ids)===12 && count(array_unique($ids))===12,'Aucun doublon ni perte après transfert');
ok(fredDnsCandidates($d['pools'],$small,$d['meta']['criteria'])===[],'Pas de proposition sous le seuil de deux');
$unsafe=$original;$unsafe['dns_layout']=['members'=>$original['members'],'matches'=>$original['matches'],'schedule_type'=>$original['schedule_type'],'schedule_adjusted'=>false];array_shift($unsafe['members']);$unsafe['members'][0]['record_id']=999;ok(fredDnsRestore($unsafe,$incoming)===null,'Ancienne feuille non restaurée si les autres participants ont changé');
$p=$d['pools'][$small];$p['results']=['1-2'=>['score_a'=>5,'score_b'=>1]];fredPlanWrite($db,1,$small,$p);fail(fn()=>fredSetPoolDns($db,1,1,$meta['token'],2,(int)$p['members'][0]['record_id']),'DNS refusé quand des résultats existent');
$revision=2;$ids=array_column($d['pools'][$large]['members'],'record_id');foreach($ids as $memberId){fredSetPoolDns($db,1,1,$meta['token'],$revision++,(int)$memberId);}$d=currentDraw($db,$meta['token'],$revision);ok($d['pools'][$large]['members']===[] && $d['pools'][$large]['matches']===[],'Tous DNS : aucun faux match avec zéro ou un participant');
$returnId=(int)end($ids);fredReinstatePoolDns($db,1,1,$meta['token'],$revision++,$returnId);$d=currentDraw($db,$meta['token'],$revision);ok(count($d['pools'][$large]['members'])===1 && $d['pools'][$large]['matches']===[],'Réintégration depuis une poule entièrement DNS');
$nextId=(int)$ids[count($ids)-2];fredReinstatePoolDns($db,1,1,$meta['token'],$revision++,$nextId);$d=currentDraw($db,$meta['token'],$revision);$before=$d['pools'][$large];ok(count($before['members'])===2 && count($before['matches'])===1,'Réintégration recalcule les matchs');
$pointage=$db->query('SELECT payload FROM fred_records WHERE id='.$nextId)->fetchColumn();ok(json_decode($pointage,true)['presence']==='yes','Réintégration remet la présence à Oui');
fail(fn()=>fredReinstatePoolDns($db,1,1,$meta['token'],$revision,$nextId),'Double réintégration refusée');
fredSetPoolDns($db,1,1,$meta['token'],$revision++,$nextId);fredReinstatePoolDns($db,1,1,$meta['token'],$revision++,$nextId);$d=currentDraw($db,$meta['token'],$revision);ok($d['pools'][$large]['members']===$before['members'] && $d['pools'][$large]['matches']===$before['matches'],'Annulation immédiate du DNS restaure les places et les matchs');
fail(fn()=>fredReinstatePoolDns($db,1,2,$meta['token'],$revision,$dns),'Réintégration protégée par propriétaire');
fail(fn()=>fredReinstatePoolDns($db,1,1,$meta['token'],$revision,$dns),'Réintégration refusée après saisie de résultats');
echo "DNS : tous les contrôles passent.\n";
