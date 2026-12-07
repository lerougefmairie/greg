<?php
declare(strict_types=1);
function fredPoolShuffle(array $values,?callable $random=null): array {
 $random??=static fn($a,$b)=>random_int($a,$b);for($i=count($values)-1;$i>0;$i--){$j=$random(0,$i);[$values[$i],$values[$j]]=[$values[$j],$values[$i]];}return $values;
}
function fredPoolAffiliation(array $p,string $criterion): string {return mb_strtoupper(preg_replace('/\s+/u',' ',trim((string)($p[$criterion]??''))),'UTF-8');}
function fredPoolSignature(array $competition,array $records): string {
 $inputs=[];foreach($records as $r)if($r['kind']==='inscrits')$inputs[]=[(int)$r['id'],$r['payload']];return hash('sha256',json_encode([$competition['settings'],$inputs],JSON_THROW_ON_ERROR));
}
function fredPoolFormula(array $competition): array {
 if($competition['competition_type']!=='individual')throw new InvalidArgumentException('La génération des poules par équipes n’est pas encore disponible.');
 $stored=json_decode($competition['settings']??'',true);if(!is_array($stored)||!$stored)throw new InvalidArgumentException('Enregistrez une formule avant de générer les poules.');
 $f=fredFormulaLoad($stored);foreach(['bronze','all_places'] as $k)$f['final'][$k]=!empty($f['final'][$k])?'1':'0';$f=fredValidateFormula($f);
 if($f['pool_mode']==='none' || !$f['rounds'])throw new InvalidArgumentException('Cette formule prévoit un tableau direct sans poules.');return $f;
}
function fredPoolEligible(array $records,array $formula,?callable $random=null): array {
 $all=[];$absent=0;foreach($records as $r){if($r['kind']!=='inscrits')continue;$p=fredFencerDefaults(json_decode($r['payload'],true)?:[]);if($p['presence']!=='yes'){$absent++;continue;}
  try{$p=fredValidateFencer($p);}catch(InvalidArgumentException $e){throw new InvalidArgumentException('Complétez la fiche de '.$p['last_name'].' '.$p['first_name'].' : '.$e->getMessage());}
  $all[]=['record_id'=>(int)$r['id'],'last_name'=>$p['last_name'],'first_name'=>$p['first_name'],'ranking'=>$p['ranking'],'club'=>$p['club'],'league'=>$p['league'],'nation'=>$p['nation'],'series'=>$p['series']];
 }
 $all=fredPoolShuffle($all,$random);usort($all,static function($a,$b){$x=$a['ranking']===''?PHP_INT_MAX:(int)$a['ranking'];$y=$b['ranking']===''?PHP_INT_MAX:(int)$b['ranking'];return $x<=>$y;});
 foreach($all as $i=>&$p)$p['seed']=$i+1;unset($p);$present=count($all);$excluded=[];
 if($formula['model']==='senior'){$excluded=array_slice($all,0,16);$all=array_slice($all,16);}
 elseif($formula['model']==='national'){$eligible=[];foreach($all as $p){$entry=(int)($formula['national']['entry_rounds'][$p['series']]??0);if($entry===1)$eligible[]=$p;else $excluded[]=$p;}$all=$eligible;}
 elseif($formula['model']==='custom' && $formula['rounds'][0]['participants']==='series'){$selected=$formula['rounds'][0]['series'];$eligible=[];foreach($all as $p){if(in_array($p['series']===''?'unseeded':$p['series'],$selected,true))$eligible[]=$p;else $excluded[]=$p;}$all=$eligible;}
 return ['participants'=>$all,'excluded'=>$excluded,'present'=>$present,'absent'=>$absent];
}
function fredPoolSizes(int $n,array $round): array {
 if($n<2)throw new InvalidArgumentException('Au moins deux tireurs présents doivent participer au premier tour.');
 if($n>2000)throw new InvalidArgumentException('Cette première version est limitée à 2 000 tireurs par tour.');
 $max=$round['pool_policy']==='fixed'?(int)$round['pool_size']:7;$count=(int)ceil($n/$max);$small=intdiv($n,$count);$large=$n%$count;return array_merge(array_fill(0,$large,$small+1),array_fill(0,$count-$large,$small));
}
/** Serpentin, décalage descendant et correction ciblée des écarts d’affiliation. */
function fredPoolCompose(array $players,array $sizes,array $criteria): array {
 // Les places disponibles suivent le serpentin, y compris pour des tailles inégales.
 $slots=[];$used=array_fill(0,count($sizes),0);$reverse=false;
 while(count($slots)<count($players)){$order=range(0,count($sizes)-1);if($reverse)$order=array_reverse($order);$progress=false;
  foreach($order as $pool)if($used[$pool]<$sizes[$pool]){$slots[]=$pool;$used[$pool]++;$progress=true;if(count($slots)===count($players))break;}
  if(!$progress)throw new InvalidArgumentException('Effectifs de poules incompatibles avec le nombre de participants.');$reverse=!$reverse;
 }
 $placed=[];$counts=[];$cursor=0;
 foreach($players as $player){
  while(isset($placed[$cursor]))$cursor++;$original=$cursor;$candidates=[];
  // Les places réservées à un tireur mieux classé ne peuvent plus être échangées.
  for($slot=$original;$slot<count($slots);$slot++)if(!isset($placed[$slot]))$candidates[]=$slot;
  foreach($criteria as $criterion){$key=fredPoolAffiliation($player,$criterion);if($key==='')continue;
   $minimum=min(array_map(static fn($slot)=>$counts[$slots[$slot]][$criterion][$key]??0,$candidates));$compatible=[];foreach($candidates as $slot)if(($counts[$slots[$slot]][$criterion][$key]??0)===$minimum)$compatible[]=$slot;
   // À priorité égale, préférer la poule contenant le moins de cette affiliation.
   $candidates=$compatible;
  }
  $destination=$candidates[0];$placed[$destination]=$player;$pool=$slots[$destination];
  foreach($criteria as $criterion){$key=fredPoolAffiliation($player,$criterion);if($key!=='')$counts[$pool][$criterion][$key]=($counts[$pool][$criterion][$key]??0)+1;}
 }
 $pools=array_fill(0,count($sizes),[]);ksort($placed);foreach($placed as $slot=>$player)$pools[$slots[$slot]][]=$player;return fredPoolBalanceAffiliations($pools,$criteria);
}
/** Corrige les écarts d’affiliation par échanges, en préservant les priorités. */
function fredPoolBalanceAffiliations(array $pools,array $criteria): array {
 if(!$criteria || count($pools)<2)return $pools;$counts=[];$groups=[];
 foreach($pools as $i=>$pool)foreach($pool as $member)foreach($criteria as $c){$key=fredPoolAffiliation($member,$c);if($key!==''){$counts[$i][$c][$key]=($counts[$i][$c][$key]??0)+1;$groups[$c][$key]=true;}}
 $indices=[];foreach($pools as $i=>$pool){$indices[$i]=array_keys($pool);usort($indices[$i],static fn($a,$b)=>($pool[$b]['seed']??0)<=>($pool[$a]['seed']??0));}
 do{$changed=false;foreach($criteria as $criterion)foreach(array_keys($groups[$criterion]??[]) as $groupKey)foreach($pools as $i=>$_){$key=(string)$groupKey;
  if(($counts[$i][$criterion][$key]??0)<2)continue;
  foreach($pools as $j=>$_){if($i===$j || ($counts[$i][$criterion][$key]??0)-($counts[$j][$criterion][$key]??0)<2)continue;$swapped=false;
   foreach($indices[$i] as $a){if(fredPoolAffiliation($pools[$i][$a],$criterion)!==$key)continue;
    foreach($indices[$j] as $b){$pa=$pools[$i][$a];$pb=$pools[$j][$b];if(fredPoolAffiliation($pb,$criterion)===$key)continue;$delta=[];
     foreach($criteria as $c){$ka=fredPoolAffiliation($pa,$c);$kb=fredPoolAffiliation($pb,$c);$d=0;if($ka!==$kb){if($ka!=='')$d+=-(($counts[$i][$c][$ka]??0)-1)+($counts[$j][$c][$ka]??0);if($kb!=='')$d+=-(($counts[$j][$c][$kb]??0)-1)+($counts[$i][$c][$kb]??0);}$delta[]=$d;}
     $first=0;foreach($delta as $d)if($d!=0){$first=$d;break;}if($first>=0)continue;
     foreach($criteria as $c){$ka=fredPoolAffiliation($pa,$c);$kb=fredPoolAffiliation($pb,$c);if($ka!==''){$counts[$i][$c][$ka]--; $counts[$j][$c][$ka]=($counts[$j][$c][$ka]??0)+1;}if($kb!==''){$counts[$j][$c][$kb]--; $counts[$i][$c][$kb]=($counts[$i][$c][$kb]??0)+1;}}
     [$pools[$i][$a],$pools[$j][$b]]=[$pb,$pa];$changed=true;$swapped=true;foreach([$i,$j] as $poolIndex)usort($indices[$poolIndex],static fn($x,$y)=>($pools[$poolIndex][$y]['seed']??0)<=>($pools[$poolIndex][$x]['seed']??0));break 2;
    }
   }
   if($swapped && ($counts[$i][$criterion][$key]??0)<2)break;
  }
 }}while($changed);
 return $pools;
}
function fredPoolOrder(string $type,int $n): array {
 $orders=[
 'standard6'=>[[1,2],[4,3],[6,5],[3,1],[2,6],[5,4],[1,6],[3,5],[4,2],[5,1],[6,4],[2,3],[1,4],[5,2],[3,6]],
 'standard7'=>[[1,4],[2,5],[3,6],[7,1],[5,4],[2,3],[6,7],[5,1],[4,3],[6,2],[5,7],[3,1],[4,6],[7,2],[3,5],[1,6],[2,4],[7,3],[6,5],[1,2],[4,7]],
 'triple6'=>[[1,2],[4,5],[2,3],[5,6],[3,1],[6,4],[2,5],[1,4],[5,3],[1,6],[4,2],[3,6],[5,1],[3,4],[6,2]],
 'four6'=>[[3,1],[4,2],[1,4],[2,3],[5,6],[1,2],[3,4],[1,6],[2,5],[3,6],[4,5],[6,2],[5,1],[6,4],[5,3]],
 'triple7'=>[[1,2],[4,5],[6,7],[3,1],[4,7],[2,3],[5,1],[6,2],[3,4],[7,5],[1,6],[4,2],[7,3],[5,6],[1,4],[2,7],[5,3],[6,4],[7,1],[2,5],[3,6]]
 ];
 if(isset($orders[$type]))return $orders[$type];
 // Tailles personnalisées : toutes les rencontres, équilibrées par rotations.
 $slots=range(1,$n);if($n%2)$slots[]=0;$matches=[];$count=count($slots);
 for($r=0;$r<$count-1;$r++){for($i=0;$i<$count/2;$i++){[$a,$b]=[$slots[$i],$slots[$count-1-$i]];if($a&&$b)$matches[]=[$a,$b];}$last=array_pop($slots);array_splice($slots,1,0,[$last]);}return $matches;
}
/** Une affiliation commune à toute la poule ne crée aucun décalage à résoudre. */
function fredPoolEffectiveCriteria(array $members,array $criteria): array {
 return array_values(array_filter($criteria,static function($criterion)use($members){
  if(count($members)<2)return false;$keys=array_map(static fn($m)=>fredPoolAffiliation($m,$criterion),$members);
  return count(array_unique($keys))!==1;
 }));
}
/** Tirage des numéros, avec placements spécifiques o.70 pour le critère prioritaire. */
function fredPoolNumber(array $players,array $criteria,?callable $random=null): array {
 $criteria=fredPoolEffectiveCriteria($players,$criteria);
 $n=count($players);$players=fredPoolShuffle($players,$random);$type=in_array($n,[6,7],true)?'standard'.$n:'custom';
 if(!$criteria || !in_array($n,[6,7],true))return ['members'=>$players,'type'=>$type];
 $groups=[];foreach($players as $i=>$p){$key=fredPoolAffiliation($p,$criteria[0]);if($key!=='')$groups[$key][]=$p;}
 $groups=array_values(array_filter($groups,static fn($g)=>count($g)>1));$groups=fredPoolShuffle($groups,$random);usort($groups,static fn($a,$b)=>count($b)<=>count($a));$patterns=[];
 if($groups){$largest=count($groups[0]);
  if($n===6 && $largest===4){$type='four6';$patterns=[[1,2,3,4],[5,6]];}
  elseif($n===6 && $largest===3){$type='triple6';$patterns=[[1,2,3],[4,5,6]];}
  elseif($n===7 && $largest===3 && (!isset($groups[1]) || count($groups[1])<=2)){$type='triple7';$patterns=[[1,2,3],[4,5],[6,7]];}
  elseif($largest===2)$patterns=$n===6?[[1,2],[3,4],[5,6]]:[[1,4],[2,5],[3,6]];
 }
 if(!$patterns)return ['members'=>$players,'type'=>$type];
 $numbered=array_fill(0,$n,null);$used=[];
 foreach($groups as $i=>$group){if(!isset($patterns[$i]) || count($group)>count($patterns[$i]))continue;foreach($group as $j=>$p){$numbered[$patterns[$i][$j]-1]=$p;$used[$p['record_id']]=true;}}
 $remaining=array_values(array_filter($players,static fn($p)=>!isset($used[$p['record_id']])));foreach($numbered as &$p)if($p===null)$p=array_shift($remaining);unset($p);return ['members'=>$numbered,'type'=>$type];
}
/** Imposer les rencontres d’affiliation avant leurs rencontres externes lorsque le groupe n’est pas majoritaire. */
function fredPoolSchedule(array $members,array $criteria,string $type): array {
 $criteria=fredPoolEffectiveCriteria($members,$criteria);
 $n=count($members);$baseline=fredPoolOrder($type,$n);$edges=array_fill(0,count($baseline),[]);$warnings=[];
 $reachable=static function(int $start,int $goal,array $graph): bool {$stack=[$start];$seen=[];while($stack){$v=array_pop($stack);if($v===$goal)return true;if(isset($seen[$v]))continue;$seen[$v]=true;foreach($graph[$v] as $to=>$_)$stack[]=$to;}return false;};
 foreach($criteria as $criterion){$groups=[];foreach($members as $i=>$p){$key=fredPoolAffiliation($p,$criterion);if($key!=='')$groups[$key][]=$i+1;}
  foreach($groups as $key=>$positions){$size=count($positions);if($size<2)continue;if($size>$n/2){$warnings[]='Groupe majoritaire '.$criterion.' : '.$key.' ; ordre particulier à vérifier.';continue;}
   $internal=[];$external=[];foreach($baseline as $i=>[$a,$b]){$aIn=in_array($a,$positions,true);$bIn=in_array($b,$positions,true);if($aIn&&$bIn)$internal[]=$i;elseif($aIn||$bIn)$external[]=$i;}
   foreach($internal as $from)foreach($external as $to){if(isset($edges[$from][$to]))continue;if($reachable($to,$from,$edges)){$warnings[]='Priorités d’ordre incompatibles pour '.$criterion.' : '.$key.'.';continue;}$edges[$from][$to]=true;}
  }
 }
 $degree=array_fill(0,count($baseline),0);foreach($edges as $targets)foreach($targets as $to=>$_)$degree[$to]++;$order=[];$done=[];
 while(count($order)<count($baseline)){for($i=0;$i<count($baseline);$i++)if(!isset($done[$i]) && $degree[$i]===0){$order[]=$baseline[$i];$done[$i]=true;foreach($edges[$i] as $to=>$_)$degree[$to]--;break;}}
 for($i=1;$i<count($order);$i++)if(array_intersect($order[$i-1],$order[$i])){$warnings[]='Certains tireurs ont deux matchs consécutifs : prévoir leur temps de repos.';break;}
 return ['matches'=>$order,'warnings'=>array_values(array_unique($warnings)),'adjusted'=>$order!==$baseline];
}
function fredGenerateFirstPools(array $competition,array $records,?callable $random=null): array {
 $f=fredPoolFormula($competition);$selection=fredPoolEligible($records,$f,$random);$round=$f['rounds'][0];if(!$selection['participants'])throw new InvalidArgumentException('Aucun tireur présent n’est admis au tour 1. Vérifiez le pointage et les entrées de séries dans la formule.');$sizes=fredPoolSizes(count($selection['participants']),$round);$criteria=$round['separation'];$composition=fredPoolCompose($selection['participants'],$sizes,$criteria);$pools=[];$warnings=[];
 foreach($composition as $i=>$players){$numbering=fredPoolNumber($players,$criteria,$random);$members=$numbering['members'];$schedule=fredPoolSchedule($members,$criteria,$numbering['type']);$issues=$schedule['warnings'];
  foreach(fredPoolEffectiveCriteria($members,$criteria) as $c){$counts=[];foreach($members as $p){$key=fredPoolAffiliation($p,$c);if($key!=='')$counts[$key]=($counts[$key]??0)+1;}foreach($counts as $key=>$count)if($count>1)$issues[]='Décalage '.$c.' : '.$count.' tireurs de '.$key.' restent ensemble.';}
  if(!in_array(count($members),[6,7],true))$issues[]='Taille personnalisée : ordre circulaire complet, hors grilles FIE de 6/7.';
  $pools[]=['number'=>$i+1,'members'=>$members,'matches'=>$schedule['matches'],'schedule_type'=>$numbering['type'],'schedule_adjusted'=>$schedule['adjusted'],'warnings'=>array_values(array_unique($issues))];
 }
 return ['metadata'=>['version'=>1,'composition_method'=>'serpentine_balanced_v3','round'=>1,'token'=>bin2hex(random_bytes(20)),'generated_at'=>gmdate('c'),'signature'=>fredPoolSignature($competition,$records),'formula'=>$f,'present'=>$selection['present'],'absent'=>$selection['absent'],'participants'=>count($selection['participants']),'excluded_count'=>count($selection['excluded']),'pool_count'=>count($pools),'touches'=>$round['touches'],'criteria'=>$criteria],'pools'=>$pools];
}
/** Verrouiller le propriétaire et le tirage dans la même transaction pour éviter les doubles générations. */
function fredSaveFirstPools(PDO $db,int $id,int $owner,bool $replace=false,string $expectedToken='',int $expectedRevision=0): void {
 $db->beginTransaction();try{
  $lock=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':'';$q=$db->prepare('SELECT * FROM fred_competitions WHERE id=? AND user_id=?'.$lock);$q->execute([$id,$owner]);$competition=$q->fetch();if(!$competition)throw new InvalidArgumentException('Compétition introuvable ou inaccessible.');
  $q=$db->prepare('SELECT * FROM fred_records WHERE competition_id=? ORDER BY id');$q->execute([$id]);$records=$q->fetchAll();$old=null;foreach($records as $r)if($r['kind']==='pool_round')$old=json_decode($r['payload'],true);
  if($old&&(int)($old['round']??1)>1)throw new InvalidArgumentException('Ce tour ne peut pas etre remplace par le premier tour.');
  if($old && (!$replace || !hash_equals((string)$old['token'],$expectedToken) || (int)($old['revision']??0)!==$expectedRevision))throw new InvalidArgumentException('Un tirage existe déjà ou a changé. Rechargez la page pour le consulter ou confirmer sa régénération.');
  if(!$old && $replace)throw new InvalidArgumentException('Le tirage à remplacer n’existe plus. Rechargez la page.');
  $draw=fredGenerateFirstPools($competition,$records);
  $q=$db->prepare('DELETE FROM fred_records WHERE competition_id=? AND kind IN (?,?)');$q->execute([$id,'pool_round','pool']);$q=$db->prepare('INSERT INTO fred_records(competition_id,kind,payload) VALUES(?,?,?)');
  $q->execute([$id,'pool_round',json_encode($draw['metadata'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);foreach($draw['pools'] as $pool)$q->execute([$id,'pool',json_encode($pool,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
  $db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
