<?php
declare(strict_types=1);
require dirname(__DIR__).'/fencers.php';require dirname(__DIR__).'/formula.php';require dirname(__DIR__).'/pools.php';require dirname(__DIR__).'/planning.php';
function ok(bool $v,string $label):void{if(!$v)throw new RuntimeException($label);echo 'OK '.$label.PHP_EOL;}
function fails(callable $fn,string $label):void{$failed=false;try{$fn();}catch(InvalidArgumentException $e){$failed=true;}ok($failed,$label);}
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('CREATE TABLE fred_tournaments(id INTEGER PRIMARY KEY,user_id INTEGER); CREATE TABLE fred_competitions(id INTEGER PRIMARY KEY,user_id INTEGER,tournament_id INTEGER,name TEXT); CREATE TABLE fred_records(id INTEGER PRIMARY KEY AUTOINCREMENT,competition_id INTEGER,kind TEXT,payload TEXT); INSERT INTO fred_tournaments VALUES(1,1),(2,1),(3,2); INSERT INTO fred_competitions VALUES(1,1,1,"A"),(2,1,1,"B"),(3,1,2,"C"),(4,2,3,"D"),(5,1,NULL,"E")');
function record(PDO $db,int $c,string $kind,array $data):int{$db->prepare('INSERT INTO fred_records(competition_id,kind,payload) VALUES(?,?,?)')->execute([$c,$kind,json_encode($data)]);return (int)$db->lastInsertId();}
function payload(PDO $db,int $id):array{$q=$db->prepare('SELECT payload FROM fred_records WHERE id=?');$q->execute([$id]);return json_decode($q->fetchColumn(),true);}
$db->exec("ALTER TABLE fred_competitions ADD COLUMN weapon TEXT DEFAULT 'Fleuret'; ALTER TABLE fred_competitions ADD COLUMN category TEXT DEFAULT 'M17'; ALTER TABLE fred_competitions ADD COLUMN gender TEXT DEFAULT 'Hommes'");
$db->exec("ALTER TABLE fred_competitions ADD COLUMN competition_date TEXT DEFAULT '2027-01-15'");
$member=static fn($n)=>['record_id'=>$n,'last_name'=>'NOM '.$n,'first_name'=>'Prénom','ranking'=>(string)$n,'nation'=>'N'.$n,'club'=>'C'.$n,'league'=>'L'.$n];
$pool=static fn($n,$ids)=>['number'=>$n,'members'=>array_map($member,$ids),'matches'=>fredPoolOrder('custom',count($ids)),'warnings'=>[],'schedule_type'=>'custom','schedule_adjusted'=>false];
$token=str_repeat('a',40);foreach([1,2,3,4,5] as $c)record($db,$c,'pool_round',['token'=>$token,'criteria'=>['nation','club'],'revision'=>0]);
$p1=record($db,1,'pool',$pool(1,[1,2,3]));$p2=record($db,1,'pool',$pool(2,[4,5,6]));$other=record($db,2,'pool',$pool(1,[7,8,9]));$outside=record($db,3,'pool',$pool(1,[10,11,12]));$private=record($db,4,'pool',$pool(1,[13,14,15]));$alone=record($db,5,'pool',$pool(1,[16,17,18]));
fredAddTracks($db,1,1,['1','Bleue']);fredAddTracks($db,3,1,['1']);fredAddTracks($db,4,2,['1']);fredAddTracks($db,5,1,['1']);
fredScheduleRound($db,1,1,$token,0,'2027-01-15T09:00',90,['1']);
ok(payload($db,$p2)['assignment']['start']==='2027-01-15T10:30','Vagues à 90 minutes');
fails(fn()=>fredAssignPool($db,2,1,$token,0,$other,'Piste 01','2027-01-15T09:00',90),'Collision entre compétitions du tournoi');
ok(!isset(payload($db,$other)['assignment']),'Collision : transaction annulée');
fredAssignPool($db,2,1,$token,0,$other,'1','2027-01-15T09:30',90);
$c=$db->query('SELECT * FROM fred_competitions WHERE id=2')->fetch();
ok(count(fredTrackWaiting($db,$c,1,$other,payload($db,$other)['assignment']))===1,'Horaire avancé accepté avec attente des résultats');
ok(fredTrackWaiting($db,$c,1,$other,payload($db,$other)['assignment'])===['Fleuret · M17 · Hommes · poule 1'],'Attente identifiée par arme, catégorie et sexe');
$long=payload($db,$other);$long['assignment']=fredAssignment('1','2027-01-16T12:00',90);ok(count(fredTrackWaiting($db,$c,1,$other,$long['assignment']))===2,'Aucune libération après expiration des 90 minutes');
fredAssignPool($db,3,1,$token,0,$outside,'1','2027-01-15T09:00',90);fredAssignPool($db,4,2,$token,0,$private,'1','2027-01-15T09:00',90);fredAssignPool($db,5,1,$token,0,$alone,'1','2027-01-15T09:00',90);
ok(isset(payload($db,$outside)['assignment']) && isset(payload($db,$private)['assignment']) && isset(payload($db,$alone)['assignment']),'Isolation tournoi, compte et compétition hors tournoi');
fails(fn()=>fredAssignPool($db,1,2,$token,1,$p1,'1','2027-01-15T12:00',90),'Autre compte refusé');
fails(fn()=>fredAssignPool($db,1,1,$token,0,$p1,'1','2027-01-15T12:00',90),'Révision périmée refusée');
fails(fn()=>fredAssignPool($db,1,1,$token,1,$p1,'Inconnue','2027-01-15T12:00',90),'Piste inconnue refusée');
fails(fn()=>fredAssignment('1','2027-02-30T12:00',90),'Date impossible refusée');
fails(fn()=>fredAssignment('1','2027-01-15T12:00',0),'Intervalle nul refusé');
$track=(int)$db->query("SELECT id FROM fred_records WHERE competition_id=1 AND kind='pistes' ORDER BY id LIMIT 1")->fetchColumn();fails(fn()=>fredDeleteTrack($db,1,1,$track),'Suppression piste affectée refusée');
$before=payload($db,$p1);fredMovePoolMember($db,1,1,$token,1,1,$p2,4);$after=payload($db,$p1);ok(count($after['members'])===3 && in_array(4,array_column($after['members'],'record_id'),true) && $after['assignment']===$before['assignment'],'Échange conserve effectif et affectation');
fredMovePoolMember($db,1,1,$token,2,2,$p2);ok(count(payload($db,$p1)['members'])===2 && count(payload($db,$p2)['members'])===4 && count(payload($db,$p2)['matches'])===6,'Déplacement recalcule les matchs');
fails(fn()=>fredMovePoolMember($db,1,1,$token,3,3,$p2),'Poule de moins de deux tireurs refusée');
$p=payload($db,$p1);$p['results']=[];ok(!fredPoolFinished($p),'Aucun score : piste occupée');foreach($p['matches'] as [$a,$b])$p['results'][$a.'-'.$b]=['score_a'=>5,'score_b'=>2];ok(fredPoolFinished($p),'Tous les résultats présents : poule terminée');
fredPlanWrite($db,1,$p1,$p);ok(fredTrackWaiting($db,$c,1,$other,payload($db,$other)['assignment'])===[],'Résultats complets libèrent la piste pour la suivante');
fails(fn()=>fredMovePoolMember($db,1,1,$token,3,3,$p2),'Déplacement interdit après résultats');
$p=payload($db,$p2);$p['results']=['1-2'=>['score_a'=>5,'score_b'=>2]];ok(!fredPoolFinished($p),'Résultats partiels : piste toujours occupée');
$db->exec("UPDATE fred_competitions SET competition_date='2027-01-16' WHERE id=2");
fredAssignPool($db,2,1,$token,1,$other,'1','2027-01-15T09:00',90);
$c=$db->query('SELECT * FROM fred_competitions WHERE id=2')->fetch();
ok(fredTrackWaiting($db,$c,1,$other,fredAssignment('1','2027-01-16T12:00',90))===[],'Dates de compétition différentes : aucune attente ni collision, même avec un horaire saisi identique');
echo "Planification : tous les contrôles passent.\n";
