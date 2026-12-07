<?php
declare(strict_types=1);
require_once __DIR__.'/dates.php';
require_once __DIR__.'/pool-scores.php';
function fredTrackKey(string $name): string {
 $name=preg_replace('/\s+/u',' ',trim($name));if(preg_match('/^(?:piste\s*)?(\d+)$/iu',$name,$m))return '#'.(ltrim($m[1],'0')?:'0');return mb_strtoupper($name,'UTF-8');
}
function fredPlanScope(array $c,int $owner,string $alias='c'): array {return $c['tournament_id']?[$alias.'.user_id=? AND '.$alias.'.tournament_id=?',[$owner,$c['tournament_id']]]:[$alias.'.user_id=? AND '.$alias.'.id=?',[$owner,$c['id']]];}
function fredPlanDayScope(array $c,int $owner): array {
 [$where,$args]=fredPlanScope($c,$owner);return [$where.' AND c.competition_date=?',[...$args,$c['competition_date']]];
}
function fredPlanBegin(PDO $db,int $id,int $owner): array {
 $q=$db->prepare('SELECT * FROM fred_competitions WHERE id=? AND user_id=?');$q->execute([$id,$owner]);$c=$q->fetch();if(!$c)throw new InvalidArgumentException('Compétition inaccessible.');
 $db->beginTransaction();$lock=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':'';
 if($c['tournament_id']){$q=$db->prepare('SELECT id FROM fred_tournaments WHERE id=? AND user_id=?'.$lock);$q->execute([$c['tournament_id'],$owner]);if(!$q->fetch())throw new InvalidArgumentException('Tournoi inaccessible.');}
 $q=$db->prepare('SELECT * FROM fred_competitions WHERE id=? AND user_id=?'.$lock);$q->execute([$id,$owner]);$fresh=$q->fetch();if(!$fresh || $fresh['tournament_id']!=$c['tournament_id'])throw new InvalidArgumentException('Le tournoi a changé. Rechargez la page.');return $fresh;
}
function fredPlanRecords(PDO $db,int $id): array {$q=$db->prepare('SELECT * FROM fred_records WHERE competition_id=? ORDER BY id');$q->execute([$id]);return $q->fetchAll();}
function fredPlanDraw(array $records,string $token,int $revision): array {
 $meta=null;$metaId=0;$pools=[];foreach($records as $r){if($r['kind']==='pool_round'){$meta=json_decode($r['payload'],true);$metaId=(int)$r['id'];}elseif($r['kind']==='pool')$pools[(int)$r['id']]=json_decode($r['payload'],true);}
 if(!$meta || !$pools)throw new InvalidArgumentException('Générez d’abord le tour de poules.');
 if(!hash_equals((string)$meta['token'],$token) || (int)($meta['revision']??0)!==$revision)throw new InvalidArgumentException('Le tour a été modifié. Rechargez la page avant de réessayer.');
 uasort($pools,static fn($a,$b)=>$a['number']<=>$b['number']);return ['meta'=>$meta,'meta_id'=>$metaId,'pools'=>$pools];
}
function fredPlanWrite(PDO $db,int $competition,int $record,array $p): void {$db->prepare('UPDATE fred_records SET payload=? WHERE id=? AND competition_id=?')->execute([json_encode($p,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$record,$competition]);}
function fredPlanMeta(PDO $db,int $id,array $draw): void {$draw['meta']['revision']=(int)($draw['meta']['revision']??0)+1;fredPlanWrite($db,$id,$draw['meta_id'],$draw['meta']);}
function fredPlanTracks(PDO $db,array $c,int $owner): array {
 [$where,$args]=fredPlanScope($c,$owner);$q=$db->prepare('SELECT r.payload FROM fred_records r JOIN fred_competitions c ON c.id=r.competition_id WHERE '.$where.' AND r.kind=? ORDER BY r.id');$q->execute([...$args,'pistes']);$tracks=[];
 foreach($q->fetchAll() as $r){$p=json_decode($r['payload'],true)?:[];$name=trim((string)($p['name']??''));if($name!=='')$tracks[fredTrackKey($name)]??=$name;}uasort($tracks,'strnatcasecmp');return $tracks;
}
function fredAddTracks(PDO $db,int $id,int $owner,array $names): string {
 try{$c=fredPlanBegin($db,$id,$owner);$existing=[];foreach(fredPlanRecords($db,$id) as $r)if($r['kind']==='pistes'){$p=json_decode($r['payload'],true);$existing[fredTrackKey((string)$p['name'])]=true;}$added=0;
 foreach($names as $name){$name=trim($name);if($name===''||mb_strlen($name)>150)throw new InvalidArgumentException('Nom de piste invalide.');$key=fredTrackKey($name);if(isset($existing[$key]))continue;$db->prepare('INSERT INTO fred_records(competition_id,kind,payload) VALUES(?,?,?)')->execute([$id,'pistes',json_encode(['name'=>$name],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$existing[$key]=true;$added++;}
 $db->commit();return $added.' piste(s) ajoutée(s).';}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fredAssignment(string $track,string $start,int $duration): array {
 $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$start,new DateTimeZone('Europe/Paris'));
 if(!$date || $date->format('Y-m-d\TH:i')!==$start)throw new InvalidArgumentException('Date ou heure invalide.');
 if($duration<1||$duration>1440)throw new InvalidArgumentException('Durée invalide (1 à 1 440 minutes).');
 return ['track'=>$track,'start'=>$start,'start_ts'=>$date->getTimestamp(),'duration'=>$duration,'end'=>$date->setTimestamp($date->getTimestamp()+$duration*60)->format('Y-m-d\TH:i')];
}
function fredAssignmentOverlap(array $a,array $b): bool {
 // The interval proposes waves; it never releases a track. Only duplicate
 // planned starts are forbidden here. Actual availability depends on results.
 return fredTrackKey($a['track'])===fredTrackKey($b['track']) && (int)$a['start_ts']===(int)$b['start_ts'];
}
function fredPoolActiveMatches(array $pool): array {
 return array_values(array_filter($pool['matches']??[],static function($match)use($pool){foreach($match as $position){$member=$pool['members'][$position-1]??null;if(!$member || !empty($pool['member_statuses'][$member['record_id']]))return false;}return true;}));
}
function fredPoolFinished(array $pool): bool {
 $matches=fredPoolActiveMatches($pool);
 if(!$matches)return !empty($pool['member_statuses']);
 if(!is_array($pool['results']??null))return false;
 foreach($matches as [$a,$b]){$score=$pool['results'][$a.'-'.$b]??null;if(!is_array($score))return false;foreach(['score_a','score_b'] as $key)if(!isset($score[$key]) || !is_int($score[$key]) || $score[$key]<0)return false;if($score['score_a']===$score['score_b'] && !in_array($score['winner']??'', ['a','b'],true))return false;}return true;
}
function fredSetPoolStatus(PDO $db,int $id,int $owner,string $token,int $revision,int $poolId,int $memberId,string $status): void {
 if(!in_array($status,['','MED','DNF','DNS','E'],true))throw new InvalidArgumentException('Statut invalide.');
 try{$c=fredPlanBegin($db,$id,$owner);$records=fredPlanRecords($db,$id);$draw=fredPlanDraw($records,$token,$revision);
  if(!isset($draw['pools'][$poolId]))throw new InvalidArgumentException('Poule introuvable.');$pool=$draw['pools'][$poolId];$position=null;
  foreach($pool['members'] as $i=>$member)if((int)$member['record_id']===$memberId)$position=$i+1;
  if($position===null)throw new InvalidArgumentException('Participant introuvable dans cette poule.');
  $previous=$pool['member_statuses'][$memberId]??'';if(!empty($pool['results']))$pool['results_started']=true;
  if($status==='')unset($pool['member_statuses'][$memberId]);else{$pool['member_statuses'][$memberId]=$status;
   foreach($pool['matches'] as [$a,$b])if($a===$position || $b===$position)unset($pool['results'][$a.'-'.$b]);
  }
  if($status==='DNS' || $previous==='DNS'){
   $found=false;foreach($records as $r)if($r['kind']==='inscrits' && (int)$r['id']===$memberId){$p=json_decode($r['payload'],true);$before=fredFencerDefaults($p)['presence'];$p['presence']=$status==='DNS'?'no':'yes';
    if($before!==$p['presence']){$delta=$p['presence']==='yes'?1:-1;$draw['meta']['present']=max(0,(int)($draw['meta']['present']??0)+$delta);$draw['meta']['absent']=max(0,(int)($draw['meta']['absent']??0)-$delta);}
    fredPlanWrite($db,$id,$memberId,$p);$found=true;break;}
   if(!$found)throw new InvalidArgumentException('La fiche d’inscription n’existe plus.');
   $draw['meta']['dns_count']=max(0,(int)($draw['meta']['dns_count']??0)+($status==='DNS'?1:0)-($previous==='DNS'?1:0));
   if(hash_equals($draw['meta']['signature'],fredPoolSignature($c,$records)))$draw['meta']['signature']=fredPoolSignature($c,fredPlanRecords($db,$id));
  }
  fredPlanWrite($db,$id,$poolId,$pool);fredPlanMeta($db,$id,$draw);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fredSavePoolResults(PDO $db,int $id,int $owner,string $token,int $revision,int $poolId,array $scores): void {
 try{fredPlanBegin($db,$id,$owner);$draw=fredPlanDraw(fredPlanRecords($db,$id),$token,$revision);
 if(!isset($draw['pools'][$poolId]))throw new InvalidArgumentException('Poule introuvable.');
 $pool=$draw['pools'][$poolId];$allowed=[];$results=[];$limit=(int)($draw['meta']['touches']??5);
 foreach(fredPoolActiveMatches($pool) as [$a,$b]){
  $key=$a.'-'.$b;$allowed[]=$key;$score=$scores[$key]??['score_a'=>'','score_b'=>''];
  if(!is_array($score))throw new InvalidArgumentException('Résultat invalide.');
  $values=[];foreach(['score_a','score_b'] as $side){$v=$score[$side]??'';if(!is_string($v))throw new InvalidArgumentException('Score invalide.');$values[]=trim($v);}
  try{$pair=fredPoolScorePair($values[0],$values[1],$limit);}catch(InvalidArgumentException $e){throw new InvalidArgumentException('Match '.$a.' – '.$b.' : '.$e->getMessage());}
  if($pair!==null)$results[$key]=$pair;
 }
 foreach(array_keys($scores) as $key)if(!in_array($key,$allowed,true))throw new InvalidArgumentException('Match inconnu dans cette poule.');
 $pool['results']=$results;if($results)$pool['results_started']=true;fredPlanWrite($db,$id,$poolId,$pool);fredPlanMeta($db,$id,$draw);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fredPoolWaitingForEarlier(array $assignment,array $other): bool {
 $a=$other['assignment']??null;
 return $a && fredTrackKey($a['track'])===fredTrackKey($assignment['track']) && (int)$a['start_ts']<(int)$assignment['start_ts'] && !fredPoolFinished($other);
}
function fredTrackWaiting(PDO $db,array $c,int $owner,int $poolId,array $assignment): array {
 [$where,$args]=fredPlanDayScope($c,$owner);$q=$db->prepare('SELECT r.id,r.payload,c.weapon,c.category,c.gender FROM fred_records r JOIN fred_competitions c ON c.id=r.competition_id WHERE '.$where.' AND r.kind=?');$q->execute([...$args,'pool']);$waiting=[];
 foreach($q->fetchAll() as $r){$p=json_decode($r['payload'],true)?:[];$a=$p['assignment']??null;if((int)$r['id']!==$poolId && fredPoolWaitingForEarlier($assignment,$p))$waiting[]=implode(' · ',[$r['weapon'],$r['category'],$r['gender']]).' · poule '.$p['number'];}return $waiting;
}
function fredCheckAssignments(PDO $db,array $c,int $owner,array $proposals,array $exclude): void {
 [$where,$args]=fredPlanDayScope($c,$owner);$q=$db->prepare('SELECT r.id,r.payload,c.weapon,c.category,c.gender FROM fred_records r JOIN fred_competitions c ON c.id=r.competition_id WHERE '.$where.' AND r.kind=?');$q->execute([...$args,'pool']);$occupied=[];
 foreach($q->fetchAll() as $r){if(in_array((int)$r['id'],$exclude,true))continue;$p=json_decode($r['payload'],true)?:[];if(!empty($p['assignment']))$occupied[]=['a'=>$p['assignment'],'label'=>implode(' · ',[$r['weapon'],$r['category'],$r['gender']]).' — poule '.$p['number']];}
 foreach($proposals as $pool){$a=$pool['assignment'];foreach($occupied as $item)if(fredAssignmentOverlap($a,$item['a']))throw new InvalidArgumentException('La piste '.$a['track'].' a déjà une poule prévue au même horaire : '.$item['label'].' ('.fredDateTime($item['a']['start']).').');$occupied[]=['a'=>$a,'label'=>'poule '.$pool['number']];}
}
function fredScheduleRound(PDO $db,int $id,int $owner,string $token,int $revision,string $start,int $duration,array $selected): string {
 try{$c=fredPlanBegin($db,$id,$owner);$draw=fredPlanDraw(fredPlanRecords($db,$id),$token,$revision);$available=fredPlanTracks($db,$c,$owner);
 if(!$selected || count($selected)>200)throw new InvalidArgumentException('Choisissez entre 1 et 200 pistes.');$tracks=[];foreach($selected as $name){if(!is_string($name))throw new InvalidArgumentException('Piste invalide.');$key=fredTrackKey($name);if(!isset($available[$key]))throw new InvalidArgumentException('Piste non disponible dans cette compétition ou ce tournoi.');$tracks[$key]=$available[$key];}$tracks=array_values($tracks);
 $base=fredAssignment($tracks[0],$start,$duration);$planned=[];$n=0;
 foreach($draw['pools'] as $record=>$pool){$wave=intdiv($n,count($tracks));$date=(new DateTimeImmutable('@'.($base['start_ts']+$wave*$duration*60)))->setTimezone(new DateTimeZone('Europe/Paris'));$pool['assignment']=fredAssignment($tracks[$n%count($tracks)],$date->format('Y-m-d\TH:i'),$duration);$planned[$record]=$pool;$n++;}
 fredCheckAssignments($db,$c,$owner,$planned,array_keys($draw['pools']));foreach($planned as $record=>$pool)fredPlanWrite($db,$id,$record,$pool);
 $waves=(int)ceil(count($planned)/count($tracks));$draw['meta']['schedule']=['start'=>$start,'duration'=>$duration,'tracks'=>$tracks,'waves'=>$waves];fredPlanMeta($db,$id,$draw);$db->commit();return 'Tour planifié sur '.$waves.' horaire(s), avec '.count($tracks).' piste(s).';
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fredAssignPool(PDO $db,int $id,int $owner,string $token,int $revision,int $poolId,string $track,string $start,int $duration,?array $refs=null,bool $force=false): void {
 try{$c=fredPlanBegin($db,$id,$owner);$draw=fredPlanDraw(fredPlanRecords($db,$id),$token,$revision);if(!isset($draw['pools'][$poolId]))throw new InvalidArgumentException('Poule introuvable.');$pool=$draw['pools'][$poolId];
 if($track==='')unset($pool['assignment']);else{$available=fredPlanTracks($db,$c,$owner);$key=fredTrackKey($track);if(!isset($available[$key]))throw new InvalidArgumentException('Piste inaccessible.');$pool['assignment']=fredAssignment($available[$key],$start,$duration);fredCheckAssignments($db,$c,$owner,[$pool],[$poolId]);}
 if($refs!==null){$draw['pools'][$poolId]=$pool;$pool['referees']=fredValidatePoolReferees($db,$c,$owner,$draw,$poolId,$refs,$force);$pool['referee_override']=$force;}
 fredPlanWrite($db,$id,$poolId,$pool);fredPlanMeta($db,$id,$draw);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fredRebuildPool(array $pool,array $criteria): array {
 if(!empty($pool['member_statuses']))throw new InvalidArgumentException('Remettez les participants à Actif avant de modifier la composition de cette poule.');
 $criteria=fredPoolEffectiveCriteria($pool['members'],$criteria);
 if(!empty($pool['results']))throw new InvalidArgumentException('Des résultats existent déjà : déplacement interdit.');
 if(count($pool['members'])<2){$pool['members']=array_values($pool['members']);$pool['matches']=[];$pool['schedule_type']='custom';$pool['schedule_adjusted']=false;$pool['warnings']=['Moins de deux participants : aucune rencontre possible.'];return $pool;}
 $numbering=fredPoolNumber(array_values($pool['members']),$criteria);$pool['members']=$numbering['members'];$pool['schedule_type']=$numbering['type'];$schedule=fredPoolSchedule($pool['members'],$criteria,$pool['schedule_type']);$pool['matches']=$schedule['matches'];$pool['schedule_adjusted']=$schedule['adjusted'];$pool['warnings']=$schedule['warnings'];
 foreach($criteria as $criterion){$counts=[];foreach($pool['members'] as $p){$key=fredPoolAffiliation($p,$criterion);if($key!=='')$counts[$key]=($counts[$key]??0)+1;}foreach($counts as $key=>$count)if($count>1)$pool['warnings'][]='Décalage '.$criterion.' : '.$count.' tireurs de '.$key.' restent ensemble.';}
 if(!in_array(count($pool['members']),[6,7],true))$pool['warnings'][]='Taille personnalisée : ordre circulaire complet, hors grilles FIE de 6/7.';return $pool;
}
function fredMovePoolMember(PDO $db,int $id,int $owner,string $token,int $revision,int $memberId,int $destination,int $exchange=0): void {
 try{$c=fredPlanBegin($db,$id,$owner);$draw=fredPlanDraw(fredPlanRecords($db,$id),$token,$revision);if(!isset($draw['pools'][$destination]))throw new InvalidArgumentException('Poule de destination introuvable.');$source=null;$position=null;
 foreach($draw['pools'] as $rid=>$pool)foreach($pool['members'] as $i=>$p)if((int)$p['record_id']===$memberId){$source=$rid;$position=$i;}
 if($source===null || $source===$destination)throw new InvalidArgumentException('Choisissez un tireur et une autre poule.');$from=$draw['pools'][$source];$to=$draw['pools'][$destination];
 if(!empty($from['results'])||!empty($to['results']))throw new InvalidArgumentException('Des résultats existent déjà : déplacement interdit.');
 if($exchange){$swap=null;foreach($to['members'] as $i=>$p)if((int)$p['record_id']===$exchange)$swap=$i;if($swap===null)throw new InvalidArgumentException('Le tireur à échanger doit appartenir à la poule de destination.');[$from['members'][$position],$to['members'][$swap]]=[$to['members'][$swap],$from['members'][$position]];}
 else{if(count($from['members'])<=2 || count($to['members'])>=12)throw new InvalidArgumentException('Gardez entre 2 et 12 tireurs par poule, ou utilisez un échange.');$to['members'][]=$from['members'][$position];array_splice($from['members'],$position,1);}
 fredPlanWrite($db,$id,$source,fredRebuildPool($from,$draw['meta']['criteria']));fredPlanWrite($db,$id,$destination,fredRebuildPool($to,$draw['meta']['criteria']));$draw['meta']['manual_changes']=true;fredPlanMeta($db,$id,$draw);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fredDeleteTrack(PDO $db,int $id,int $owner,int $record): void {
 try{$c=fredPlanBegin($db,$id,$owner);$q=$db->prepare('SELECT payload FROM fred_records WHERE id=? AND competition_id=? AND kind=?');$q->execute([$record,$id,'pistes']);$p=$q->fetch();if(!$p)throw new InvalidArgumentException('Piste introuvable.');$name=(string)(json_decode($p['payload'],true)['name']??'');[$where,$args]=fredPlanScope($c,$owner);
 $q=$db->prepare('SELECT r.payload FROM fred_records r JOIN fred_competitions c ON c.id=r.competition_id WHERE '.$where.' AND r.kind=?');$q->execute([...$args,'pool']);foreach($q->fetchAll() as $r){$pool=json_decode($r['payload'],true);if(isset($pool['assignment']) && fredTrackKey($pool['assignment']['track'])===fredTrackKey($name))throw new InvalidArgumentException('Cette piste est affectée à une poule. Retirez son affectation avant de la supprimer.');}
 $db->prepare('DELETE FROM fred_records WHERE id=? AND competition_id=? AND kind=?')->execute([$record,$id,'pistes']);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
