<?php
declare(strict_types=1);
/** The original sheet can be restored only if its other members are unchanged. */
function fredDnsRestore(array $pool,array $incoming): ?array {
 $layout=$pool['dns_layout']??null;if(!$layout)return null;
 $current=array_column($pool['members'],'record_id');$original=array_column($layout['members'],'record_id');
 $missing=array_values(array_diff($original,$current));
 if(count($missing)!==1 || array_diff($current,$original) || count($current)+1!==count($original))return null;
 foreach($layout['members'] as &$m)if((int)$m['record_id']===(int)$missing[0])$m=$incoming;unset($m);
 foreach(['members','matches','schedule_type','schedule_adjusted'] as $key)$pool[$key]=$layout[$key];unset($pool['dns_layout']);return $pool;
}
function fredReinstatePoolDns(PDO $db,int $id,int $owner,string $token,int $revision,int $memberId): void {
 try{$c=fredPlanBegin($db,$id,$owner);$records=fredPlanRecords($db,$id);$draw=fredPlanDraw($records,$token,$revision);$source=null;$position=null;
  foreach($draw['pools'] as $rid=>$pool){foreach($pool['members'] as $m)if((int)$m['record_id']===$memberId)throw new InvalidArgumentException('Ce participant est déjà dans une poule.');foreach($pool['dns_members']??[] as $i=>$m)if((int)$m['record_id']===$memberId){$source=$rid;$position=$i;}}
  if($source===null)throw new InvalidArgumentException('Ce participant n’est plus déclaré DNS.');$pool=$draw['pools'][$source];
  if(!empty($pool['results']))throw new InvalidArgumentException('Des résultats existent déjà : réintégration impossible dans cette poule.');
  if(count($pool['members'])>=12)throw new InvalidArgumentException('La poule compte déjà 12 participants. Déplacez un participant avant de réintégrer cette personne.');
  $member=$pool['dns_members'][$position];unset($member['dns_at'],$member['previous_position']);array_splice($pool['dns_members'],$position,1);
  $restored=fredDnsRestore($pool,$member);if($restored){$pool=$restored;$check=fredRebuildPool($pool,$draw['meta']['criteria']);$pool['warnings']=$check['warnings'];}else{$pool['members'][]=$member;unset($pool['dns_layout']);$pool=fredRebuildPool($pool,$draw['meta']['criteria']);}
  $found=false;$wasAbsent=false;foreach($records as $r)if($r['kind']==='inscrits' && (int)$r['id']===$memberId){$payload=json_decode($r['payload'],true);$wasAbsent=fredFencerDefaults($payload)['presence']==='no';$payload['presence']='yes';fredPlanWrite($db,$id,$memberId,$payload);$found=true;break;}
  if(!$found)throw new InvalidArgumentException('La fiche d’inscription n’existe plus. Rechargez la page.');
  fredPlanWrite($db,$id,$source,$pool);$draw['meta']['participants']=array_sum(array_map(static fn($p)=>count($p['members']),$draw['pools']))+1;$draw['meta']['dns_count']=max(0,(int)($draw['meta']['dns_count']??0)-1);
  if($wasAbsent){$draw['meta']['present']=(int)$draw['meta']['present']+1;$draw['meta']['absent']=max(0,(int)$draw['meta']['absent']-1);}
  if(hash_equals($draw['meta']['signature'],fredPoolSignature($c,$records)))$draw['meta']['signature']=fredPoolSignature($c,fredPlanRecords($db,$id));
  fredPlanMeta($db,$id,$draw);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fredDnsCost(array $members,array $criteria): array {
 $cost=[];foreach($criteria as $criterion){$counts=[];foreach($members as $m){$key=fredPoolAffiliation($m,$criterion);if($key!=='')$counts[$key]=($counts[$key]??0)+1;}$cost[]=array_sum(array_map(static fn($n)=>$n*($n-1)/2,$counts));}return $cost;
}
function fredDnsCandidates(array $pools,int $targetId,array $criteria): array {
 if(!isset($pools[$targetId]) || !empty($pools[$targetId]['results']))return [];
 $target=$pools[$targetId];$max=max(array_map(static fn($p)=>count($p['members']),$pools));
 if($max-count($target['members'])<2)return [];$choices=[];
 foreach($pools as $sourceId=>$source){if($sourceId===$targetId || count($source['members'])!==$max || $max<3 || !empty($source['results']))continue;
  foreach($source['members'] as $member){$remaining=array_values(array_filter($source['members'],static fn($m)=>(int)$m['record_id']!==(int)$member['record_id']));
   $a=fredDnsCost([...$target['members'],$member],$criteria);$b=fredDnsCost($remaining,$criteria);$cost=[];$delta=[];$beforeA=fredDnsCost($target['members'],$criteria);$beforeB=fredDnsCost($source['members'],$criteria);foreach($a as $i=>$v){$cost[]=$v+$b[$i];$delta[]=$v+$b[$i]-$beforeA[$i]-$beforeB[$i];}
   $incoming=[];$conflicts=[];foreach($criteria as $criterion){$key=fredPoolAffiliation($member,$criterion);$count=0;if($key!=='')foreach($target['members'] as $other)if(fredPoolAffiliation($other,$criterion)===$key)$count++;$incoming[]=$count;if($count)$conflicts[]=(['nation'=>'Nation','league'=>'Ligue','club'=>'Club'][$criterion]??$criterion).' : '.$key.' ('.$count.' déjà dans la poule)';}
   $distribution=[];foreach($criteria as $criterion){$key=fredPoolAffiliation($member,$criterion);if($key==='')continue;$numbers=[];foreach([$targetId=>$target,$sourceId=>$source] as $pid=>$otherPool){$n=0;foreach($otherPool['members'] as $otherMember)if(fredPoolAffiliation($otherMember,$criterion)===$key)$n++;if($pid===$sourceId)$n--;if($pid===$targetId)$n++;$numbers[]='poule '.$otherPool['number'].' : '.$n;}$distribution[]=(['nation'=>'Nation','league'=>'Ligue','club'=>'Club'][$criterion]??$criterion).' '.$key.' → '.implode(', ',$numbers);}
   $choices[]=['source_id'=>(int)$sourceId,'source_number'=>$source['number'],'member'=>$member,'cost'=>$cost,'balance_delta'=>$delta,'distribution'=>$distribution,'incoming_cost'=>$incoming,'conflicts'=>$conflicts,'compatible'=>!array_sum($incoming)];
  }
 }
 if($choices){$best=[$choices[0]['balance_delta'],$choices[0]['incoming_cost']];foreach($choices as $candidate){$score=[$candidate['balance_delta'],$candidate['incoming_cost']];if($score<$best)$best=$score;}$choices=array_values(array_filter($choices,static fn($candidate)=>[$candidate['balance_delta'],$candidate['incoming_cost']]===$best));}
 usort($choices,static fn($a,$b)=>($a['balance_delta']<=>$b['balance_delta'])?:((int)($b['member']['seed']??0)<=>(int)($a['member']['seed']??0))?:($a['member']['record_id']<=>$b['member']['record_id']));return $choices;
}
function fredSetPoolDns(PDO $db,int $id,int $owner,string $token,int $revision,int $memberId): int {
 try{$c=fredPlanBegin($db,$id,$owner);$records=fredPlanRecords($db,$id);$draw=fredPlanDraw($records,$token,$revision);$source=null;$position=null;
  foreach($draw['pools'] as $rid=>$pool)foreach($pool['members'] as $i=>$m)if((int)$m['record_id']===$memberId){$source=$rid;$position=$i;}
  if($source===null)throw new InvalidArgumentException('Ce participant est introuvable ou déjà DNS.');$pool=$draw['pools'][$source];
  if(!empty($pool['results']))throw new InvalidArgumentException('Des résultats existent déjà : le statut DNS doit être enregistré avant les matchs.');
  $layout=[];foreach(['members','matches','schedule_type','schedule_adjusted'] as $key)$layout[$key]=$pool[$key];$pool['dns_layout']=$layout;
  $member=$pool['members'][$position];$member['dns_at']=gmdate('c');$member['previous_position']=$position+1;$pool['dns_members'][]=$member;array_splice($pool['members'],$position,1);
  $found=false;$wasPresent=false;foreach($records as $r)if($r['kind']==='inscrits' && (int)$r['id']===$memberId){$payload=json_decode($r['payload'],true);$wasPresent=fredFencerDefaults($payload)['presence']==='yes';$payload['presence']='no';fredPlanWrite($db,$id,$memberId,$payload);$found=true;break;}
  if(!$found)throw new InvalidArgumentException('La fiche d’inscription n’existe plus. Rechargez la page.');
  fredPlanWrite($db,$id,$source,fredRebuildPool($pool,$draw['meta']['criteria']));
  $draw['meta']['participants']=array_sum(array_map(static fn($p)=>count($p['members']),$draw['pools']))-1;
  $draw['meta']['dns_count']=(int)($draw['meta']['dns_count']??0)+1;
  if($wasPresent){$draw['meta']['present']=max(0,(int)$draw['meta']['present']-1);$draw['meta']['absent']=(int)$draw['meta']['absent']+1;}
  if(hash_equals($draw['meta']['signature'],fredPoolSignature($c,$records)))$draw['meta']['signature']=fredPoolSignature($c,fredPlanRecords($db,$id));
  fredPlanMeta($db,$id,$draw);$db->commit();return $source;
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fredDnsOrderCompatible(array $pool,array $criteria): bool {
 $n=count($pool['members']);foreach($criteria as $criterion){$groups=[];foreach($pool['members'] as $i=>$m){$key=fredPoolAffiliation($m,$criterion);if($key!=='')$groups[$key][]=$i+1;}
  foreach($groups as $positions){if(count($positions)<2 || count($positions)>$n/2)continue;$lastInternal=-1;$firstExternal=PHP_INT_MAX;
   foreach($pool['matches'] as $i=>[$a,$b]){$aIn=in_array($a,$positions,true);$bIn=in_array($b,$positions,true);if($aIn && $bIn)$lastInternal=$i;elseif($aIn || $bIn)$firstExternal=min($firstExternal,$i);}
   if($lastInternal>$firstExternal)return false;
  }
 }return true;
}
function fredBalanceDns(PDO $db,int $id,int $owner,string $token,int $revision,int $targetId,int $memberId): void {
 try{$c=fredPlanBegin($db,$id,$owner);$draw=fredPlanDraw(fredPlanRecords($db,$id),$token,$revision);$choice=null;
  foreach(fredDnsCandidates($draw['pools'],$targetId,$draw['meta']['criteria']) as $candidate)if((int)$candidate['member']['record_id']===$memberId){$choice=$candidate;break;}
  if(!$choice)throw new InvalidArgumentException('Ce transfert n’est plus possible. Rechargez les propositions.');
  $source=$draw['pools'][$choice['source_id']];$target=$draw['pools'][$targetId];
  $source['members']=array_values(array_filter($source['members'],static fn($m)=>(int)$m['record_id']!==$memberId));
  $restored=fredDnsRestore($target,$choice['member']);
  if($restored){$target=$restored;$check=fredRebuildPool($target,$draw['meta']['criteria']);$target['warnings']=$check['warnings'];$schedule=fredPoolSchedule($target['members'],$draw['meta']['criteria'],$target['schedule_type']);if(!fredDnsOrderCompatible($target,$draw['meta']['criteria'])){$target['matches']=$schedule['matches'];$target['schedule_adjusted']=$schedule['adjusted'];$target['warnings'][]='Ordre des matchs adapté aux nouveaux décalages après remplacement.';}}
  else{$target['members'][]=$choice['member'];$target=fredRebuildPool($target,$draw['meta']['criteria']);}
  fredPlanWrite($db,$id,$choice['source_id'],fredRebuildPool($source,$draw['meta']['criteria']));fredPlanWrite($db,$id,$targetId,$target);$draw['meta']['manual_changes']=true;fredPlanMeta($db,$id,$draw);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
