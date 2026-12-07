<?php
declare(strict_types=1);
require dirname(__DIR__).'/fencers.php';require dirname(__DIR__).'/formula.php';require dirname(__DIR__).'/pools.php';require dirname(__DIR__).'/planning.php';require dirname(__DIR__).'/dns.php';
function checkBalance(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo 'OK '.$label.PHP_EOL;}
function member(int $id,string $nation,string $league='',string $club=''):array{return ['record_id'=>$id,'seed'=>$id,'nation'=>$nation,'league'=>$league,'club'=>$club];}
$target=['members'=>[member(1,'A','L1','X'),member(2,'B','L2','Y')],'number'=>1];
$source=['members'=>[member(3,'C','L3','Z'),member(4,'A','L4','W'),member(5,'D','L5','X'),member(6,'E','L1','V')],'number'=>2];
$choices=fredDnsCandidates([10=>$target,20=>$source],10,['nation','league','club']);checkBalance(array_column(array_column($choices,'member'),'record_id')===[3] && $choices[0]['compatible'],'Candidat sans conflit quand la répartition équitable le permet');
foreach(['nation','league','club'] as $criterion){$targetOne=['members'=>[['record_id'=>1,$criterion=>'A'],['record_id'=>2,$criterion=>'B']],'number'=>1];$sourceOne=['members'=>[['record_id'=>3,$criterion=>'A'],['record_id'=>4,$criterion=>'A'],['record_id'=>5,$criterion=>'A'],['record_id'=>6,$criterion=>'C']],'number'=>2];$choices=fredDnsCandidates([10=>$targetOne,20=>$sourceOne],10,[$criterion]);$ids=array_column(array_column($choices,'member'),'record_id');sort($ids);checkBalance($ids===[3,4,5],'Équité '.$criterion.' : privilégier 2/2 à 3/1 même avec regroupement à l’arrivée');}
$targetPriority=['members'=>[member(1,'B','','Y'),member(2,'E','','W')],'number'=>1];$sourcePriority=['members'=>[member(3,'A','','Z1'),member(4,'A','','Z2'),member(5,'C','','X'),member(6,'D','','X')],'number'=>2];
$choices=fredDnsCandidates([10=>$targetPriority,20=>$sourcePriority],10,['nation','club']);$ids=array_column(array_column($choices,'member'),'record_id');sort($ids);checkBalance($ids===[3,4],'Nation puis Club : répartir d’abord la Nation commune');
$choices=fredDnsCandidates([10=>$targetPriority,20=>$sourcePriority],10,['club','nation']);$ids=array_column(array_column($choices,'member'),'record_id');sort($ids);checkBalance($ids===[5,6],'Club puis Nation : répartir d’abord le Club commun');
$targetEquity=['number'=>1,'members'=>[member(1,'A'),member(2,'A'),member(3,'B'),member(4,'B'),member(5,'B')]];
$sourceEquity=['number'=>2,'members'=>[member(6,'A'),member(7,'A'),member(8,'A'),member(9,'A'),member(10,'B'),member(11,'B'),member(12,'B')]];
$otherSource=['number'=>3,'members'=>[member(13,'A'),member(14,'A'),member(15,'A'),member(16,'B'),member(17,'B'),member(18,'B'),member(19,'B')]];
$choices=fredDnsCandidates([10=>$targetEquity,20=>$sourceEquity,30=>$otherSource],10,['nation']);checkBalance(count($choices)===4 && !array_filter($choices,static fn($c)=>$c['source_id']!==20 || $c['member']['nation']!=='A'),'4/2 devient 3/3 : choix calculé sur la variation globale, même avec plusieurs poules de départ');
checkBalance(str_contains($choices[0]['distribution'][0],'poule 1 : 3, poule 2 : 3'),'Répartition 3/3 affichée pour les deux poules concernées');
$choices=fredDnsCandidates([10=>$target,20=>$source],10,[]);checkBalance(count($choices)===4 && $choices[0]['compatible'],'Sans décalage : tous les candidats disponibles');
$source['results']=['1-2'=>['score_a'=>5,'score_b'=>2]];checkBalance(fredDnsCandidates([10=>$target,20=>$source],10,['nation'])===[],'Poule ayant des résultats exclue');
$pool=['members'=>[member(1,'A'),member(2,'A'),member(3,'B'),member(4,'C')],'matches'=>[[1,3],[1,2],[1,4],[2,3],[2,4],[3,4]]];checkBalance(!fredDnsOrderCompatible($pool,['nation']),'Ancien ordre refusé si la rencontre entre affiliés est trop tardive');
$pool['matches']=[[1,2],[1,3],[1,4],[2,3],[2,4],[3,4]];checkBalance(fredDnsOrderCompatible($pool,['nation']),'Ancien ordre conservable avec décalage respecté');
echo 'Tous les contrôles de répartition équitable au rééquilibrage passent.'.PHP_EOL;
