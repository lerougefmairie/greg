<?php
declare(strict_types=1);
require __DIR__.'/planning.php';require dirname(__DIR__).'/pool-ranking.php';require dirname(__DIR__).'/progression.php';
$db->exec("ALTER TABLE fred_competitions ADD COLUMN settings TEXT; ALTER TABLE fred_competitions ADD COLUMN competition_type TEXT DEFAULT 'individual'");
$db->exec('DELETE FROM fred_records');
$f=fredFormulaPreset('custom');$first=$f['rounds'][0];$first['participants']='series';$first['series']=['Club 1'];$first['elimination']=0;$first['pool_policy']='fixed';$first['pool_size']=3;$second=$first;$second['participants']='remaining_and_series';$second['series']=['FIE'];$second['label']='Tour de poules 2';$f['rounds']=[$first,$second];
$db->prepare('UPDATE fred_competitions SET settings=? WHERE id=5')->execute([json_encode($f)]);
for($n=1;$n<=6;$n++)record($db,5,'inscrits',['last_name'=>'TIREUR '.$n,'first_name'=>'Alex','sex'=>'M','presence'=>'yes','ranking'=>(string)$n,'series'=>$n<=3?'Club 1':'FIE']);
fredSaveFirstPools($db,5,1,false);
function finishRound(PDO $db):array {foreach(fredPlanRecords($db,5) as $r)if($r['kind']==='pool'){$p=json_decode($r['payload'],true);foreach($p['matches'] as [$a,$b])$p['results'][$a.'-'.$b]=['score_a'=>$a<$b?5:1,'score_b'=>$a<$b?1:5];fredPlanWrite($db,5,(int)$r['id'],$p);}return fredPoolRanking(fredPlanRecords($db,5));}
$r=finishRound($db);ok($r['complete']&&$r['quota']===3,'Premier tour termine');
fails(fn()=>fredCreateNextRound($db,5,2,$r['meta']['token'],0),'Autre proprietaire refuse');
$destination=fredCreateNextRound($db,5,1,$r['meta']['token'],0);ok($destination==='poules','Generation du deuxieme tour de poules');
$records=fredPlanRecords($db,5);$new=fredPoolRanking($records);ok($new['meta']['round']===2&&count($new['rows'])===6,'Qualifies et nouveaux entrants de la serie selectionnee');
ok((int)$db->query("SELECT COUNT(*) FROM fred_records WHERE competition_id=5 AND kind='pool_archive'")->fetchColumn()===1,'Anciennes poules archivees avec resultats');
fails(fn()=>fredCreateNextRound($db,5,1,$r['meta']['token'],0),'Double generation depuis ancienne page refusee');
$r=finishRound($db);$dest=fredCreateNextRound($db,5,1,$r['meta']['token'],0);ok($dest==='tableaux','Tableau genere apres dernier tour');
$q=$db->query("SELECT payload FROM fred_records WHERE competition_id=5 AND kind='bracket'");$b=json_decode($q->fetchColumn(),true);ok($b['size']===8&&count($b['rounds'][0])===4,'Six participants dans tableau de huit avec exemptions');
for($round=0;$round<3;$round++){foreach($b['rounds'][$round] as $mi=>$m){if(!$m['bye']){fredSaveBracketScore($db,5,1,$b['revision'],$round,$mi,15,7);$b=json_decode($db->query("SELECT payload FROM fred_records WHERE competition_id=5 AND kind='bracket'")->fetchColumn(),true);}}}
ok($b['rounds'][2][0]['winner']!==null,'Vainqueurs propages jusqu a la finale');
fails(fn()=>fredSaveBracketScore($db,5,1,0,0,0,15,3),'Revision perimee du tableau refusee');
// A cyclic pool has a qualification tie requiring an explicit selection.
$c=$db->query('SELECT * FROM fred_competitions WHERE id=1')->fetch();$tf=fredFormulaPreset('custom');$tf['rounds'][0]['elimination']=33.34;
$meta=record($db,1,'pool_round',['token'=>str_repeat('t',40),'revision'=>0,'formula'=>$tf,'touches'=>5]);$members=[];for($n=1;$n<=3;$n++)$members[]=['record_id'=>100+$n,'last_name'=>'EXAEQUO '.$n,'first_name'=>'Alex'];
$pid=record($db,1,'pool',['members'=>$members,'matches'=>[[1,2],[1,3],[2,3]],'results'=>['1-2'=>['score_a'=>5,'score_b'=>3],'1-3'=>['score_a'=>3,'score_b'=>5],'2-3'=>['score_a'=>5,'score_b'=>3]]]);
$r=fredPoolRanking(fredPlanRecords($db,1));ok($r['ties'],'Departage requis');
fails(fn()=>fredResolvePoolTie($db,1,1,str_repeat('t',40),0,[101]),'Nombre de gagnants incorrect refuse');
fredResolvePoolTie($db,1,1,str_repeat('t',40),0,[101,103]);$r=fredPoolRanking(fredPlanRecords($db,1));ok(!$r['ties']&&array_column(array_filter($r['rows'],static fn($r)=>$r['decision']==='qualified'),'record_id')===[101,103],'Choix explicite des gagnants du departage');
$p=payload($db,$pid);$p['results']['1-2']['score_b']=2;fredPlanWrite($db,1,$pid,$p);$r=fredPoolRanking(fredPlanRecords($db,1));ok(!$r['ties']&&$r['rows'][0]['record_id']===101,'Classement recalcule apres correction des scores');

$people=[];for($i=1;$i<=8;$i++)$people[]=['record_id'=>$i,'last_name'=>'PLAYER '.$i,'first_name'=>'Alex'];
$full=fredBuildBracket($people,15);$full['all_places']=true;$full['bronze']=true;record($db,2,'bracket',$full);
for($step=0;$step<100;$step++){
 $root=json_decode($db->query("SELECT payload FROM fred_records WHERE competition_id=2 AND kind='bracket'")->fetchColumn(),true);$ready=null;
 foreach(['main'=>$root]+($root['placements']??[]) as $group=>$bracket)foreach($bracket['rounds'] as $ri=>$items)foreach($items as $mi=>$m)if($m['a']&&$m['b']&&!$m['bye']&&!isset($m['score_a'])){$ready=[$group,$ri,$mi];break 3;}
 if(!$ready)break;fredSaveBracketScore($db,2,1,$root['revision'],$ready[1],$ready[2],15,7,$ready[0]);
}
$places=[];foreach(['main'=>$root]+$root['placements'] as $group=>$b){$last=$b['rounds'][count($b['rounds'])-1][0]['winner'];if($last)$places[]=$group==='main'?1:$b['first_place'];}sort($places);ok($places===range(1,8),'Tableaux de classement et toutes les places calcules');
$national=fredFormulaPreset('national');$national['national']['entry_rounds']['Serie 3']=2;
$rank=['meta'=>['formula'=>$national,'round'=>1],'rows'=>[['record_id'=>900,'place'=>1,'decision'=>'qualified']]];
$entryRecords=[['id'=>900,'kind'=>'inscrits','payload'=>json_encode(['last_name'=>'Q','first_name'=>'A','presence'=>'yes','series'=>'Serie 4'])],['id'=>901,'kind'=>'inscrits','payload'=>json_encode(['last_name'=>'NEW','first_name'=>'A','presence'=>'yes','series'=>'Serie 3'])],['id'=>902,'kind'=>'inscrits','payload'=>json_encode(['last_name'=>'LATER','first_name'=>'A','presence'=>'yes','series'=>'Serie 2'])]];
$selected=fredNextParticipants($entryRecords,$rank,$national['rounds'][1]);$ids=array_column($selected,'record_id');sort($ids);ok($ids===[900,901],'Circuit national : entrants au tour prevu seulement');
function h($s):string{return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
$records=[['kind'=>'bracket','payload'=>json_encode($root)]];$id=2;$csrf='<input type="hidden" name="csrf" value="test">';ob_start();require dirname(__DIR__).'/next-round-view.php';$html=ob_get_clean();ok(str_contains($html,'Tableau principal')&&str_contains($html,'Classement - places')&&str_contains($html,'bracket_group'),'Rendu du tableau principal et des tableaux de classement');

$large=fredBuildBracket(array_map(static fn($i)=>['record_id'=>$i,'last_name'=>str_repeat('NOM ',10).$i,'first_name'=>'Prenom'],range(1,512)),15);$stored=fredBracketStored($large);ok(isset($stored['compressed'])&&fredReadBracket($stored)===$large,'Grand tableau compresse sans perte dans le stockage existant');
