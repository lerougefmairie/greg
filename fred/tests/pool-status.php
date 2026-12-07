<?php
declare(strict_types=1);
require __DIR__.'/planning.php';
$db->exec("ALTER TABLE fred_competitions ADD COLUMN settings TEXT DEFAULT '{}'");
// Isoler un nouveau tirage dans une compétition sans autre poule.
$db->exec("DELETE FROM fred_records WHERE competition_id=5 AND kind IN ('pool','pool_round')");
$token=str_repeat('c',40);record($db,5,'pool_round',['token'=>$token,'revision'=>0,'signature'=>'test','touches'=>5]);
$ids=[];for($i=0;$i<3;$i++)$ids[]=record($db,5,'inscrits',['last_name'=>'TEST','first_name'=>'Alex','sex'=>'M','presence'=>'yes']);
$p=$pool(1,$ids);foreach($p['matches'] as [$a,$b])$p['results'][$a.'-'.$b]=['score_a'=>5,'score_b'=>2];$pid=record($db,5,'pool',$p);
$revision=0;
foreach(['MED','DNF','DNS','E'] as $code){
 $p=$pool(1,$ids);foreach($p['matches'] as [$a,$b])$p['results'][$a.'-'.$b]=['score_a'=>5,'score_b'=>2];fredPlanWrite($db,5,$pid,$p);
 fredSetPoolStatus($db,5,1,$token,$revision++,$pid,$ids[0],$code);$saved=payload($db,$pid);
 ok($saved['member_statuses'][$ids[0]]===$code && count($saved['results'])===1 && count(fredPoolActiveMatches($saved))===1,$code.' annule uniquement les rencontres du participant');
 ok(fredPoolFinished($saved),$code.' ne bloque pas la fin de la poule');
 fails(fn()=>fredSetPoolStatus($db,5,1,$token,$revision-1,$pid,$ids[1],'E'),'Ancien formulaire refusé');
 fredSetPoolStatus($db,5,1,$token,$revision++,$pid,$ids[0],'');$saved=payload($db,$pid);
 ok(count(fredPoolActiveMatches($saved))===3 && count($saved['results'])===1 && !fredPoolFinished($saved),'Retour Actif sans restauration des anciens scores');
}
fails(fn()=>fredSetPoolStatus($db,5,2,$token,$revision,$pid,$ids[0],'MED'),'Autre propriétaire refusé');
fails(fn()=>fredSetPoolStatus($db,5,1,$token,$revision,$pid,99999,'MED'),'Participant étranger refusé');
fails(fn()=>fredSetPoolStatus($db,5,1,$token,$revision,$pid,$ids[0],'BAD'),'Statut inconnu refusé');
$members=array_map($member,range(1,6));foreach($members as &$m)$m['nation']='FRA';unset($m);
ok(fredPoolEffectiveCriteria($members,['nation','league','club'])===['league','club'],'Nation unique : priorité à la Ligue');
$schedule=fredPoolSchedule($members,['nation','league','club'],'standard6');
ok(!array_filter($schedule['warnings'],static fn($w)=>str_contains($w,'nation')),'Aucun avertissement pour la nation unique');
$a=fredPoolNumber($members,['nation','league','club'],static fn($max)=>0);$b=fredPoolNumber($members,['league','club'],static fn($max)=>0);
ok($a===$b,'Numérotation identique quand le critère nation constant est retiré');
