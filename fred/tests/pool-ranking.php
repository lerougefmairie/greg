<?php
declare(strict_types=1);
require dirname(__DIR__).'/fencers.php';require dirname(__DIR__).'/formula.php';require dirname(__DIR__).'/pools.php';require dirname(__DIR__).'/planning.php';require dirname(__DIR__).'/pool-ranking.php';require dirname(__DIR__).'/people-pdf.php';
function checkRank(bool $v,string $label): void {if(!$v)throw new RuntimeException($label);echo 'OK '.$label.PHP_EOL;}
$f=fredFormulaPreset('custom');$f['rounds'][0]['elimination']=33.34;
$members=[];foreach([1,2,3] as $id)$members[]=['record_id'=>$id,'last_name'=>'TIREUR '.$id,'first_name'=>'Alex','club'=>'AIX','nation'=>'FRA'];
$p=['number'=>1,'members'=>$members,'matches'=>[[1,2],[1,3],[2,3]],'results'=>[]];
$records=static fn($p)=>[['kind'=>'pool_round','payload'=>json_encode(['formula'=>$f,'touches'=>5])],['kind'=>'pool','payload'=>json_encode($p)]];
$r=fredPoolRanking($records($p));checkRank(!$r['complete']&&count($r['rows'])===3&&$r['quota']===2,'Avant scores : tous les tireurs et quota de la formule');
$p['results']['1-2']=['score_a'=>5,'score_b'=>2];$r=fredPoolRanking($records($p));checkRank($r['played']===1&&$r['rows'][0]['v']===1&&$r['rows'][0]['td']===5,'Saisie partielle : victoires, matchs et touches');
checkRank($r===fredPoolRanking($records($p)),'Probabilites stables pour les memes resultats');
$p['results']['1-3']=['score_a'=>5,'score_b'=>1];$p['results']['2-3']=['score_a'=>5,'score_b'=>3];$r=fredPoolRanking($records($p));
checkRank($r['complete']&&!$r['ties']&&array_column($r['rows'],'record_id')===[1,2,3],'Classement complet et ordre');
checkRank($r['rows'][2]['decision']==='eliminated'&&$r['rows'][0]['td']-$r['rows'][0]['tr']===7,'Elimination et indice');
checkRank(!str_contains(fredPoolRankingTable($r),'%'),'Pourcentages retires au classement complet');
$p['results']=['1-2'=>['score_a'=>5,'score_b'=>3],'1-3'=>['score_a'=>3,'score_b'=>5],'2-3'=>['score_a'=>5,'score_b'=>3]];$tie=fredPoolRanking($records($p));checkRank($tie['ties']&&$tie['rows'][0]['decision']==='tie','Ex aequo au seuil sans departage arbitraire');
$p['member_statuses']=[3=>'DNS'];$r=fredPoolRanking($records($p));checkRank($r['rows'][2]['status']==='DNS'&&$r['rows'][2]['m']===0,'DNS exclu des matchs et de la qualification');
unset($p['member_statuses']);
$presence = ['id'=>3,'kind'=>'inscrits','payload'=>json_encode(['presence'=>'no','ranking'=>1])];
$apresAbsence = fredPoolRanking([...$records($p), $presence]);
checkRank($apresAbsence['played']===1&&$apresAbsence['quota']===2&&$apresAbsence['rows'][2]['status']==='DNS','Absence déclarée après le tirage prise en compte');
checkRank(!str_contains(fredPoolRankingTable($apresAbsence),'TIREUR 3'),'Aucune place affichée pour un absent malgré son classement initial');
$presence['payload']=json_encode(['presence'=>'yes','ranking'=>1]);
$deRetour = fredPoolRanking([...$records($p), $presence]);
checkRank($deRetour['played']===3&&str_contains(fredPoolRankingTable($deRetour),'TIREUR 3'),'La présence restaurée rend au tireur son classement');
$c=['name'=>'Championnat - Classement des poules','competition_date'=>'2027-01-15','weapon'=>'Fleuret','category'=>'M17','gender'=>'Mixte'];
$html=fredReportCss().fredReportHeader($c,'Classement Poules').'<p>Classement provisoire</p>'.fredPoolRankingTable(fredPoolRanking($records(['number'=>1,'members'=>$members,'matches'=>[[1,2],[1,3],[2,3]],'results'=>['1-2'=>['score_a'=>5,'score_b'=>2]]])));
$pdf=fredReportPdf($c,'Classement Poules',$html,true);checkRank($pdf->page===1,'PDF classement sur une page');if(isset($argv[1]))file_put_contents($argv[1],$pdf->Output('','S'));

checkRank(fredRankingCompare(['v'=>2,'m'=>3,'td'=>12,'tr'=>5],['v'=>4,'m'=>6,'td'=>24,'tr'=>17])>0,'Ratio identique : indice puis TD departagent');
$drawResult=['score_a'=>3,'score_b'=>3,'winner'=>'b'];$scoreRows=[1=>['v'=>0,'m'=>0,'td'=>0,'tr'=>0],2=>['v'=>0,'m'=>0,'td'=>0,'tr'=>0]];fredRankingScore($scoreRows,1,2,$drawResult);checkRank($scoreRows[2]['v']===1&&$scoreRows[1]['v']===0,'Victoire explicite prise en compte a scores egaux');

$empty=['number'=>1,'members'=>$members,'matches'=>[[1,2],[1,3],[2,3]],'results'=>[]];checkRank(!str_contains(fredPoolRankingTable(fredPoolRanking($records($empty))),'TIREUR'),'Aucun tireur sans match affiche');
$empty['results']['1-2']=['score_a'=>5,'score_b'=>2];$table=fredPoolRankingTable(fredPoolRanking($records($empty)));checkRank(str_contains($table,'TIREUR 1')&&str_contains($table,'TIREUR 2')&&!str_contains($table,'TIREUR 3'),'Seuls les tireurs ayant un match saisi sont affiches');
