<?php
declare(strict_types=1);
function fredCopyFencers(PDO $db,array $target,int $owner,string $mode): string {
 $incoming=[];
 if($mode==='general'){
  $q=$db->prepare('SELECT r.payload FROM fred_records r JOIN fred_competitions c ON c.id=r.competition_id WHERE r.id=? AND r.kind=? AND c.user_id=? AND c.competition_type=?');$q->execute([number('general_id',1,PHP_INT_MAX),'inscrits',$owner,'individual']);$r=$q->fetch();if(!$r)throw new InvalidArgumentException('Tireur introuvable dans Fred.');
  $incoming[]=json_decode($r['payload'],true)?:[];
 }else{
  if(!$target['tournament_id'])throw new InvalidArgumentException('La compétition doit appartenir à un tournoi.');
  $source=number('source_id',1,PHP_INT_MAX);$q=$db->prepare('SELECT id FROM fred_competitions WHERE id=? AND user_id=? AND tournament_id=? AND competition_type=? AND id<>?');$q->execute([$source,$owner,$target['tournament_id'],'individual',$target['id']]);if(!$q->fetch())throw new InvalidArgumentException('Compétition source inaccessible ou hors tournoi.');
  $sql='SELECT payload FROM fred_records WHERE competition_id=? AND kind=?';$args=[$source,'inscrits'];if($mode==='one'){$sql.=' AND id=?';$args[]=number('source_record',1,PHP_INT_MAX);}
  $q=$db->prepare($sql);$q->execute($args);foreach($q->fetchAll() as $r)$incoming[]=json_decode($r['payload'],true)?:[];
  if(!$incoming)throw new InvalidArgumentException('Aucun tireur à importer.');
 }
 $q=$db->prepare('SELECT payload FROM fred_records WHERE competition_id=? AND kind=?');$q->execute([$target['id'],'inscrits']);$existing=array_map(static fn($r)=>fredFencerDefaults(json_decode($r['payload'],true)?:[]),$q->fetchAll());
 $added=0;$skipped=0;$db->beginTransaction();
 try{foreach($incoming as $p){$p['presence']='yes';$p=fredFencerDefaults($p);
  if(($target['gender']==='Dames' && $p['sex']!=='F') || ($target['gender']==='Hommes' && $p['sex']!=='M')){$skipped++;continue;}
  try{$p=fredValidateFencer($p);}catch(InvalidArgumentException $e){$skipped++;continue;}
  $duplicate=false;foreach($existing as $e){foreach(['licence_ffe','licence_fie','greg_id'] as $key)if(!empty($p[$key]) && ($e[$key]??'')===$p[$key])$duplicate=true;
   if(mb_strtolower(trim($p['last_name']))===mb_strtolower(trim($e['last_name'])) && mb_strtolower(trim($p['first_name']))===mb_strtolower(trim($e['first_name'])) && $p['sex']===$e['sex'] && $p['birth_date']===$e['birth_date'])$duplicate=true;}
  if($duplicate){$skipped++;continue;}
  $db->prepare('INSERT INTO fred_records(competition_id,kind,payload) VALUES(?,?,?)')->execute([$target['id'],'inscrits',json_encode($p,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$existing[]=$p;$added++;
 }$db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 return $added.' inscription(s) importée(s). '.$skipped.' ignorée(s) (doublon, sexe incompatible ou fiche incomplète).';
}
