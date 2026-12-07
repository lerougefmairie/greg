<?php
declare(strict_types=1);
class FredRefereeConfirmation extends InvalidArgumentException {}
function fredRefereeSameSlot(array $pool,array $other): bool {
 $a=$pool['assignment']??null;$b=$other['assignment']??null;
 // Sans horaire, ne pas supposer que deux poules auront lieu a des moments distincts.
 if(!$a||!$b)return true;
 return (int)$a['start_ts']<(int)$b['start_ts']+(int)$b['duration']*60
  && (int)$b['start_ts']<(int)$a['start_ts']+(int)$a['duration']*60;
}
function fredRefereeKey(array $p): string {
 return hash('sha256',fredPoolAffiliation($p,'last_name').'|'.fredPoolAffiliation($p,'first_name'));
}
function fredRefereePoolAssignable(array $pool): bool {
 return !fredPoolFinished($pool) && empty($pool['results']) && empty($pool['results_started']) && !( !empty($pool['referees']) && isset($pool['assignment']['start_ts']) && (int)$pool['assignment']['start_ts']<=time());
}
function fredPoolRefereeCatalog(PDO $db,array $c,int $owner): array {
 [$where,$args]=fredPlanScope($c,$owner);
 $q=$db->prepare('SELECT r.id,r.payload FROM fred_records r JOIN fred_competitions c ON c.id=r.competition_id WHERE '.$where.' AND r.kind=? ORDER BY r.id');$q->execute([...$args,'arbitres']);$refs=[];
 foreach($q->fetchAll() as $r){$p=fredRefereeDefaults(json_decode($r['payload'],true)?:[]);$key=fredRefereeKey($p);
  if(!isset($refs[$key]))$refs[$key]=['key'=>$key,'record_id'=>(int)$r['id'],'name'=>trim($p['last_name'].' '.$p['first_name']),'present'=>false,'affiliations'=>['nation'=>[],'league'=>[],'club'=>[]]];
  $refs[$key]['present']=$refs[$key]['present']||$p['presence']==='yes';
  foreach(['nation'=>['nation','nation2','nation3'],'league'=>['league','league2'],'club'=>['club','club2']] as $criterion=>$fields)foreach($fields as $field){$value=fredPoolAffiliation($p,$field);if($value!=='')$refs[$key]['affiliations'][$criterion][$value]=$value;}
 }
 uasort($refs,static fn($a,$b)=>strnatcasecmp($a['name'],$b['name']));return $refs;
}
function fredRefereeSeparation(array $ref,array $pool,array $criteria): array {
 $members=array_values(array_filter($pool['members'],static fn($m)=>empty($pool['member_statuses'][$m['record_id']])));$conflicts=[];
 foreach($criteria as $criterion){$aff=$ref['affiliations'][$criterion]??[];if(!$aff)continue;
  $nations=array_unique(array_map(static fn($m)=>fredPoolAffiliation($m,'nation'),$members));
  if($criterion==='nation' && count($nations)===1 && isset($aff[reset($nations)]))continue;
  foreach($members as $m){$key=fredPoolAffiliation($m,$criterion);if($key!==''&&isset($aff[$key])){$label=['nation'=>'nation','league'=>'ligue','club'=>'club'][$criterion]??$criterion;$conflicts[]='Conflit de '.$label.' entre l’arbitre '.$ref['name'].' et le tireur '.trim(($m['last_name']??'').' '.($m['first_name']??'')).' ('.$key.')'.(isset($pool['number'])?' — poule '.$pool['number']:'');}}
 }return $conflicts;
}
function fredRefereeBookings(PDO $db,array $c,int $owner): array {
 [$where,$args]=fredPlanDayScope($c,$owner);$q=$db->prepare('SELECT r.id,r.competition_id,r.payload,c.weapon,c.category,c.gender FROM fred_records r JOIN fred_competitions c ON c.id=r.competition_id WHERE '.$where.' AND r.kind=?');$q->execute([...$args,'pool']);$bookings=[];
 foreach($q->fetchAll() as $r){$p=json_decode($r['payload'],true)?:[];foreach($p['referees']??[] as $ref)$bookings[$ref['key']][]=['id'=>(int)$r['id'],'competition_id'=>(int)$r['competition_id'],'pool'=>$p,'label'=>implode(' · ',[$r['weapon'],$r['category'],$r['gender']]).' · poule '.$p['number']];}return $bookings;
}
function fredRefereeBusy(array $ref,array $pool,array $bookings,array $exclude=[]): array {
 $reasons=[];foreach($bookings[$ref['key']]??[] as $booking){if(in_array($booking['id'],$exclude,true))continue;
  if(fredRefereeSameSlot($pool,$booking['pool']))$reasons[]=$booking['label'];
 }return array_values(array_unique($reasons));
}
/** Appariement par vague : un arbitre peut revenir sur un autre creneau. */
function fredRefereeDraw(array $pools,array $refs,int $count,array $eligible): array {
 $waves=[];foreach($pools as $id=>$pool)$waves[$pool['assignment']['start_ts']??0][$id]=$pool;ksort($waves);
 $result=array_fill_keys(array_keys($pools),[]);$booked=[];
 foreach($waves as $wave){$allowed=$eligible;
  foreach($wave as $id=>$pool)foreach($refs as $key=>$ref)foreach($booked[$key]??[] as $other)if(fredRefereeSameSlot($pool,$other)){$allowed[$id][$key]=false;break;}
  $assigned=fredRefereeDrawWave($wave,$refs,$count,$allowed);
  foreach($assigned as $id=>$items){$result[$id]=$items;foreach($items as $ref)$booked[$ref['key']][]=$pools[$id];}
 }return $result;
}
function fredRefereeDrawWave(array $pools,array $refs,int $count,array $eligible): array {
 $slots=[];for($i=0;$i<$count;$i++)foreach(fredPoolShuffle(array_keys($pools)) as $id)$slots[]=$id;
 $keys=fredPoolShuffle(array_keys($refs));$assigned=[];$owners=[];
 $visit=function(int $slot,array &$seen)use(&$visit,&$owners,&$assigned,$slots,$keys,$eligible):bool{
  foreach($keys as $key){if(isset($seen[$key])||empty($eligible[$slots[$slot]][$key]))continue;$seen[$key]=true;
   if(!isset($owners[$key])||$visit($owners[$key],$seen)){$owners[$key]=$slot;$assigned[$slot]=$key;return true;}
  }return false;
 };
 foreach($slots as $slot=>$pid){$seen=[];$visit($slot,$seen);}
 $result=array_fill_keys(array_keys($pools),[]);foreach($assigned as $slot=>$key)$result[$slots[$slot]][]=$refs[$key];return $result;
}
function fredAssignRefereesRound(PDO $db,int $id,int $owner,string $token,int $revision,int $count,array $selected,array $forced): void {
 if($count<1||$count>5)throw new InvalidArgumentException('Choisissez de 1 à 5 arbitres par poule.');
 foreach([...$selected,...$forced] as $key)if(!is_string($key))throw new InvalidArgumentException('Sélection d’arbitres invalide.');
 try{$c=fredPlanBegin($db,$id,$owner);$draw=fredPlanDraw(fredPlanRecords($db,$id),$token,$revision);$catalog=fredPoolRefereeCatalog($db,$c,$owner);$bookings=fredRefereeBookings($db,$c,$owner);$refs=[];
  foreach(array_unique([...$selected,...$forced]) as $key){if(!is_string($key)||!isset($catalog[$key]))throw new InvalidArgumentException('Arbitre inaccessible.');$refs[$key]=$catalog[$key];}
  if(!$refs)throw new InvalidArgumentException('Sélectionnez au moins un arbitre.');
  $pools=array_filter($draw['pools'],'fredRefereePoolAssignable');if(!$pools)throw new InvalidArgumentException('Aucune poule non commencée à attribuer.');$eligible=[];
  // Les affectations remplacées sont exclues des réservations, les poules terminées restent conservées.
  foreach($pools as $pid=>$pool)foreach($refs as $key=>$ref){$force=in_array($key,$forced,true);$eligible[$pid][$key]=!fredRefereeSeparation($ref,$pool,$draw['meta']['criteria'])&&!fredRefereeBusy($ref,$pool,$bookings,array_keys($pools))&&($force||$ref['present']);}
  $assigned=fredRefereeDraw($pools,$refs,$count,$eligible);
  foreach($pools as $pid=>$pool){$pool['referees']=$assigned[$pid];$pool['referee_target']=$count;$pool['referee_override']=(bool)array_intersect(array_column($assigned[$pid],'key'),$forced);fredPlanWrite($db,$id,$pid,$pool);}
  fredPlanMeta($db,$id,$draw);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fredValidatePoolReferees(PDO $db,array $c,int $owner,array $draw,int $pid,array $keys,bool $force,array $exclude=[]): array {
 $catalog=fredPoolRefereeCatalog($db,$c,$owner);$bookings=fredRefereeBookings($db,$c,$owner);$result=[];
 if(count($keys)>5)throw new InvalidArgumentException('Au maximum 5 arbitres par poule.');
 foreach($keys as $key)if(!is_string($key))throw new InvalidArgumentException('Sélection d’arbitres invalide.');
 $conflicts=[];
 foreach(array_unique($keys) as $key){if(!is_string($key)||!isset($catalog[$key]))throw new InvalidArgumentException('Arbitre inaccessible.');$ref=$catalog[$key];
  $reasons=[...(!$ref['present']?['Absent']:[]),...fredRefereeSeparation($ref,$draw['pools'][$pid],$draw['meta']['criteria']),...fredRefereeBusy($ref,$draw['pools'][$pid],$bookings,[$pid,...$exclude])];
  if($reasons)$conflicts[]=$ref['name'].' : '.implode(' ; ',$reasons);
  $result[]=$ref;
 }if(!$force&&$conflicts)throw new FredRefereeConfirmation(implode("\n",$conflicts));return $result;
}
function fredExchangePoolReferee(PDO $db,int $id,int $owner,string $token,int $revision,int $pid,string $source,string $target,bool $force): void {
 try{$c=fredPlanBegin($db,$id,$owner);$draw=fredPlanDraw(fredPlanRecords($db,$id),$token,$revision);
  if(!isset($draw['pools'][$pid]))throw new InvalidArgumentException('Poule introuvable.');
  $keys=array_column($draw['pools'][$pid]['referees']??[],'key');
  if(!in_array($source,$keys,true)||$source===$target||in_array($target,$keys,true))throw new InvalidArgumentException('Choisissez deux arbitres differents.');
  $other=null;$otherCompetition=$id;$otherDraw=$draw;$otherC=$c;
  $bookings=fredRefereeBookings($db,$c,$owner);
  foreach($bookings[$target]??[] as $booking){if($booking['id']===$pid||!fredRefereeSameSlot($draw['pools'][$pid],$booking['pool']))continue;
   if($other!==null)throw new InvalidArgumentException('Cet arbitre est affecte a plusieurs poules sur ce creneau. Corrigez ses affectations avant de les echanger.');
   $other=$booking['id'];$otherCompetition=$booking['competition_id'];}
  if($other!==null&&$otherCompetition!==$id){
   $q=$db->prepare('SELECT * FROM fred_competitions WHERE id=? AND user_id=?');$q->execute([$otherCompetition,$owner]);$otherC=$q->fetch();
   if(!$otherC)throw new InvalidArgumentException('Competition inaccessible.');
   $otherRecords=fredPlanRecords($db,$otherCompetition);$meta=null;foreach($otherRecords as $record)if($record['kind']==='pool_round')$meta=json_decode($record['payload'],true);
   if(!$meta)throw new InvalidArgumentException('Le tour de la poule a echanger est introuvable.');
   $otherDraw=fredPlanDraw($otherRecords,(string)$meta['token'],(int)($meta['revision']??0));
  }
  $proposals=[$pid=>array_map(static fn($key)=>$key===$source?$target:$key,$keys)];
  if($other!==null)$proposals[$other]=array_map(static fn($key)=>$key===$target?$source:$key,array_column($otherDraw['pools'][$other]['referees'],'key'));
  $validated=[];$conflicts=[];
  foreach($proposals as $rid=>$refs){try{$validated[$rid]=fredValidatePoolReferees($db,$rid===$pid?$c:$otherC,$owner,$rid===$pid?$draw:$otherDraw,$rid,$refs,$force,array_keys($proposals));}catch(FredRefereeConfirmation $e){$conflicts[]=$e->getMessage();}}
  if($conflicts)throw new FredRefereeConfirmation(implode("\n",$conflicts));
  foreach($validated as $rid=>$refs){$pool=($rid===$pid?$draw:$otherDraw)['pools'][$rid];$pool['referees']=$refs;$pool['referee_override']=$force;fredPlanWrite($db,$rid===$pid?$id:$otherCompetition,$rid,$pool);}
  if($other!==null&&$otherCompetition!==$id)fredPlanMeta($db,$otherCompetition,$otherDraw);
  fredPlanMeta($db,$id,$draw);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fredSwapPoolReferees(PDO $db,int $id,int $owner,string $token,int $revision,int $pid,int $other,bool $force): void {
 try{$c=fredPlanBegin($db,$id,$owner);$draw=fredPlanDraw(fredPlanRecords($db,$id),$token,$revision);
  if($pid===$other||!isset($draw['pools'][$pid],$draw['pools'][$other]))throw new InvalidArgumentException('Choisissez une autre poule.');
  $a=fredValidatePoolReferees($db,$c,$owner,$draw,$pid,array_column($draw['pools'][$other]['referees']??[],'key'),$force,[$other]);
  $b=fredValidatePoolReferees($db,$c,$owner,$draw,$other,array_column($draw['pools'][$pid]['referees']??[],'key'),$force,[$pid]);
  foreach([$pid=>$a,$other=>$b] as $rid=>$refs){$p=$draw['pools'][$rid];$p['referees']=$refs;$p['referee_override']=$force;fredPlanWrite($db,$id,$rid,$p);}fredPlanMeta($db,$id,$draw);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}

function fredClearRoundReferees(PDO $db,int $id,int $owner,string $token,int $revision): void {
 try{fredPlanBegin($db,$id,$owner);$draw=fredPlanDraw(fredPlanRecords($db,$id),$token,$revision);
  foreach($draw['pools'] as $pid=>$pool){$pool['referees']=[];unset($pool['referee_target'],$pool['referee_override']);fredPlanWrite($db,$id,$pid,$pool);}
  fredPlanMeta($db,$id,$draw);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fredMoveRoundReferee(PDO $db,int $id,int $owner,string $token,int $revision,int $source,int $destination,string $key,string $exchange,bool $force): void {
 try{$c=fredPlanBegin($db,$id,$owner);$draw=fredPlanDraw(fredPlanRecords($db,$id),$token,$revision);
  if($source===$destination||(!$source&&!$destination))throw new InvalidArgumentException('Choisissez une autre destination.');
  $proposals=[];
  foreach(array_filter([$source,$destination]) as $pid){if(!isset($draw['pools'][$pid]))throw new InvalidArgumentException('Poule introuvable.');$proposals[$pid]=array_column($draw['pools'][$pid]['referees']??[],'key');}
  if($source){if(!in_array($key,$proposals[$source],true))throw new InvalidArgumentException('Arbitre absent de la poule source.');$proposals[$source]=array_values(array_diff($proposals[$source],[$key]));}
  if($destination){if(in_array($key,$proposals[$destination],true))throw new InvalidArgumentException('Arbitre déjà affecté ? cette poule.');
   if($exchange!==''){if(!$source||!in_array($exchange,$proposals[$destination],true))throw new InvalidArgumentException('échange invalide.');$proposals[$destination]=array_values(array_diff($proposals[$destination],[$exchange]));$proposals[$source][]=$exchange;}
   $proposals[$destination][]=$key;
  }
  $validated=[];foreach($proposals as $pid=>$keys)$validated[$pid]=fredValidatePoolReferees($db,$c,$owner,$draw,$pid,$keys,$force,array_keys($proposals));
  foreach($validated as $pid=>$refs){$pool=$draw['pools'][$pid];$pool['referees']=$refs;$pool['referee_override']=$force;fredPlanWrite($db,$id,$pid,$pool);}
  fredPlanMeta($db,$id,$draw);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}

function fredRefereeReserve(array $catalog,array $pools,array $bookings,array $criteria): array {
 $available=[];
 foreach($catalog as $key=>$ref){if(!$ref['present'])continue;$destinations=[];
  foreach($pools as $pool){if(in_array($key,array_column($pool['referees']??[],'key'),true)||count($pool['referees']??[])>=5)continue;
   if(!fredRefereeBusy($ref,$pool,$bookings)&&!fredRefereeSeparation($ref,$pool,$criteria))$destinations[]=(int)$pool['_record_id'];
  }
  if($destinations)$available[$key]=[...$ref,'destinations'=>$destinations];
 }
 return $available;
}
