<?php
declare(strict_types=1);
require dirname(__DIR__).'/fencers.php';require dirname(__DIR__).'/formula.php';require dirname(__DIR__).'/pools.php';require dirname(__DIR__).'/planning.php';require dirname(__DIR__).'/pool-pdf.php';
function verifyPoolPdf(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);echo 'OK '.$message.PHP_EOL;}
$c=['name'=>'Championnat régional - Feuilles de poules','weapon'=>'Épée','category'=>'M17','gender'=>'Dames','location'=>'Aix-en-Provence'];
$records=[['id'=>1,'kind'=>'pool_round','payload'=>'{"touches":5}']];$fixtures=[];
foreach([6,7,12] as $i=>$size){$members=[];for($n=1;$n<=$size;$n++)$members[]=['record_id'=>$n,'last_name'=>'ÉTIENNE-DUPONT '.$n,'first_name'=>'Éléonore Anne-Marie','club'=>'Cercle d’escrime de Saint-Maur-des-Fossés','nation'=>'FRA'];
 $pool=['number'=>$i+1,'members'=>$members,'matches'=>fredPoolOrder('custom',$size),'assignment'=>fredAssignment((string)($i+1),'2027-01-15T09:00',90),'referees'=>[['name'=>'DUPRÉ Alexis']]];
 $fixtures[]=$pool;$records[]=['id'=>10+$i,'kind'=>'pool','payload'=>json_encode($pool,JSON_UNESCAPED_UNICODE)];
}
verifyPoolPdf(count(fredPrintablePools($records,'all'))===3,'Toutes les poules exportees');
verifyPoolPdf(count(fredPrintablePools($records,'upcoming'))===3,'Poules vides avec horaire et piste incluses');
verifyPoolPdf(count(fredPrintablePools($records,'single',11))===1,'Selection individuelle par identifiant');
$missing=$fixtures[0];unset($missing['assignment']);verifyPoolPdf(!fredPoolUpcomingPrint($missing),'Poule sans planification exclue');
$missing=$fixtures[0];$missing['assignment']['track']='';verifyPoolPdf(!fredPoolUpcomingPrint($missing),'Poule sans piste exclue');
$missing=$fixtures[0];unset($missing['assignment']['start']);verifyPoolPdf(!fredPoolUpcomingPrint($missing),'Poule sans horaire exclue');
$filled=$fixtures[0];[$a,$b]=$filled['matches'][0];$filled['results'][$a.'-'.$b]=['score_a'=>5,'score_b'=>2];verifyPoolPdf(!fredPoolUpcomingPrint($filled),'Poule partiellement remplie exclue');
try{fredPrintablePools($records,'single',999);throw new RuntimeException('Poule etrangere acceptee');}catch(InvalidArgumentException $e){echo 'OK Poule hors de la liste refusee'.PHP_EOL;}
$html=fredPoolSheetHtml($c,$fixtures[0],5);verifyPoolPdf(str_contains($html,'Signature de l’arbitre')&&str_contains($html,'Signatures')&&str_contains($html,'Cartons')&&str_contains($html,'diagonal'),'Scores vierges et signature presents');
$pdf=fredPoolsPdf($c,$records,'all');verifyPoolPdf($pdf->page===3,'Exactement une page par poule de 6, 7 et 12 tireuses');$all=$pdf->Output('','S');
verifyPoolPdf(str_starts_with($all,'%PDF-'),'Document PDF valide');
$single=fredPoolsPdf($c,$records,'single',12);verifyPoolPdf($single->page===1,'Poule dense de 12 sur une page');
$upcoming=fredPoolsPdf($c,$records,'upcoming');verifyPoolPdf($upcoming->page===3,'Export des poules a venir');
if(isset($argv[1])){file_put_contents($argv[1].'/poules-toutes.pdf',$all);file_put_contents($argv[1].'/poule-12.pdf',$single->Output('','S'));file_put_contents($argv[1].'/poules-a-venir.pdf',$upcoming->Output('','S'));}

$earlier=$fixtures[0];$later=$fixtures[1];$later['assignment']=fredAssignment('Piste 01','2027-01-15T10:30',90);
$waves=[['id'=>70,'kind'=>'pool','payload'=>json_encode($earlier)],['id'=>71,'kind'=>'pool','payload'=>json_encode($later)]];
verifyPoolPdf(count(fredPrintablePools($waves,'upcoming'))===1,'Vague suivante exclue tant que la precedente attend des resultats');
$earlier['results']=[];foreach($earlier['matches'] as [$a,$b])$earlier['results'][$a.'-'.$b]=['score_a'=>5,'score_b'=>2];$waves[0]['payload']=json_encode($earlier);
verifyPoolPdf(count(fredPrintablePools($waves,'upcoming'))===1&&fredPrintablePools($waves,'upcoming')[0]['number']===$later['number'],'Resultats complets liberent la vague suivante');
verifyPoolPdf(count(fredPrintablePools($waves,'all'))===2&&count(fredPrintablePools($waves,'single',71))===1,'Autres modes conservent les poules en attente');
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec("CREATE TABLE fred_competitions(id INTEGER,user_id INTEGER,tournament_id INTEGER,competition_date TEXT,weapon TEXT,category TEXT,gender TEXT); CREATE TABLE fred_records(id INTEGER,competition_id INTEGER,kind TEXT,payload TEXT); INSERT INTO fred_competitions VALUES(1,1,1,'2027-01-15','Epee','M17','Dames'),(2,1,1,'2027-01-15','Fleuret','M17','Hommes')");
$q=$db->prepare('INSERT INTO fred_records VALUES(?,?,?,?)');$q->execute([70,2,'pool',json_encode($fixtures[0])]);
$otherTrack=$fixtures[2];$crossRecords=[['id'=>71,'kind'=>'pool','payload'=>json_encode($later)],['id'=>72,'kind'=>'pool','payload'=>json_encode($otherTrack)]];
$crossCompetition=[...$c,'id'=>1,'tournament_id'=>1,'competition_date'=>'2027-01-15'];
verifyPoolPdf(fredPoolsPdf($crossCompetition,$crossRecords,'upcoming',0,$db,1)->page===1,'Attente sur la piste dans une autre competition du tournoi exclue du PDF');
$db->exec("UPDATE fred_competitions SET competition_date='2027-01-16' WHERE id=2");
verifyPoolPdf(fredPoolsPdf($crossCompetition,$crossRecords,'upcoming',0,$db,1)->page===2,'Autre jour du tournoi sans blocage');
