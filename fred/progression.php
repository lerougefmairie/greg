<?php
declare(strict_types=1);
function fredBracketStored(array $bracket): array {
 $json=json_encode($bracket,JSON_THROW_ON_ERROR);if(strlen($json)<60000)return $bracket;
 $stored=['compressed'=>base64_encode(gzdeflate($json,9))];if(strlen(json_encode($stored))>65000)throw new InvalidArgumentException('Le tableau depasse la capacite de stockage.');return $stored;
}
function fredReadBracket(array $stored): array {
 if(!isset($stored['compressed']))return $stored;
 $json=gzinflate(base64_decode($stored['compressed'],true));if($json===false)throw new InvalidArgumentException('Tableau illisible.');return json_decode($json,true,512,JSON_THROW_ON_ERROR);
}
function fredResolvePoolTie(PDO $db,int $id,int $owner,string $token,int $revision,array $chosen): void {
 try{fredPlanBegin($db,$id,$owner);$records=fredPlanRecords($db,$id);$draw=fredPlanDraw($records,$token,$revision);$ranking=fredPoolRanking($records);
  if(!$ranking['complete']||!$ranking['ties'])throw new InvalidArgumentException('Aucun departage a enregistrer.');
  $ids=[];foreach($chosen as $value){if(!is_scalar($value)||filter_var($value,FILTER_VALIDATE_INT)===false)throw new InvalidArgumentException('Choix invalide.');$ids[]=(int)$value;}
  if(count($ids)!==$ranking['tie_needed']||count(array_unique($ids))!==count($ids)||array_diff($ids,array_column($ranking['tie_rows'],'record_id')))throw new InvalidArgumentException('Selectionnez exactement '.$ranking['tie_needed'].' tireur(s) parmi les ex aequo.');
  $draw['meta']['tie_resolution']=['fingerprint'=>$ranking['fingerprint'],'qualified'=>$ids];fredPlanMeta($db,$id,$draw);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fredNextParticipants(array $records,array $ranking,?array $next): array {
 $meta=$ranking['meta'];$formula=$meta['formula'];$round=(int)($meta['round']??1);$qualified=array_values(array_filter($ranking['rows'],static fn($r)=>$r['decision']==='qualified'));$known=[];
 foreach($records as $r)if(in_array($r['kind'],['pool','pool_archive'],true)){foreach((json_decode($r['payload'],true)['members']??[]) as $m)$known[(int)$m['record_id']]=true;}
 $present=[];foreach($records as $r)if($r['kind']==='inscrits'){$p=fredFencerDefaults(json_decode($r['payload'],true)?:[]);if($p['presence']==='yes')$present[(int)$r['id']]=[...$p,'record_id'=>(int)$r['id']];}
 $out=[];
 if($next===null||!in_array($next['participants'],['all','series'],true))foreach($qualified as $p)if(isset($present[$p['record_id']]))$out[$p['record_id']]=[...$present[$p['record_id']],'source'=>'Qualifie','previous_place'=>$p['place']];
 foreach($present as $id=>$p){$enter=false;
  if($next!==null){$mode=$next['participants'];if($mode==='all')$enter=true;
   elseif(in_array($mode,['series','remaining_and_series'],true))$enter=in_array($p['series']===''?'unseeded':$p['series'],$next['series'],true)&&($mode==='series'||!isset($known[$id]));
   elseif($mode==='entry_schedule')$enter=(int)($formula['national']['entry_rounds'][$p['series']]??0)===$round+1&&!isset($known[$id]);
  }elseif(($formula['model']??'')==='senior')$enter=!isset($known[$id]);
  if($enter&&!isset($out[$id]))$out[$id]=[...$p,'source'=>'Nouvel entrant','previous_place'=>0];
 }
 // New entrants use their initial ranking; qualifiers retain their pool order.
 if($next===null&&($formula['final']['ranking_source']??'last_pool')==='all_pools'){
  $sum=[];foreach($out as $id=>$p)$sum[$id]=[...$p,'v'=>0,'m'=>0,'td'=>0,'tr'=>0];
  foreach($records as $record)if(in_array($record['kind'],['pool','pool_archive'],true)){$pool=json_decode($record['payload'],true);foreach(fredPoolActiveMatches($pool) as [$a,$b]){$score=$pool['results'][$a.'-'.$b]??null;if(!$score)continue;$x=(int)$pool['members'][$a-1]['record_id'];$y=(int)$pool['members'][$b-1]['record_id'];$temp=[$x=>['v'=>0,'m'=>0,'td'=>0,'tr'=>0],$y=>['v'=>0,'m'=>0,'td'=>0,'tr'=>0]];fredRankingScore($temp,$x,$y,$score);foreach([$x,$y] as $id)if(isset($sum[$id]))foreach(['v','m','td','tr'] as $key)$sum[$id][$key]+=$temp[$id][$key];}}
  uasort($out,static fn($a,$b)=>fredRankingCompare($sum[$a['record_id']],$sum[$b['record_id']])?:($a['record_id']<=>$b['record_id']));
 }
 $new=array_values(array_filter($out,static fn($p)=>$p['source']==='Nouvel entrant'));usort($new,static fn($a,$b)=>(($a['ranking']===''?PHP_INT_MAX:(int)$a['ranking'])<=>($b['ranking']===''?PHP_INT_MAX:(int)$b['ranking']))?:($a['record_id']<=>$b['record_id']));
 $old=array_values(array_filter($out,static fn($p)=>$p['source']!=='Nouvel entrant'));return [...$new,...$old];
}
function fredBracketSeeds(int $size): array {
 $seeds=[1,2];for($n=4;$n<=$size;$n*=2){$out=[];foreach($seeds as $s){$out[]=$s;$out[]=$n+1-$s;}$seeds=$out;}return $seeds;
}
function fredBuildBracket(array $participants,int $touches): array {
 $size=2;while($size<count($participants))$size*=2;$slots=[];foreach(fredBracketSeeds($size) as $seed)$slots[]=$participants[$seed-1]??null;
 $rounds=[];$matches=[];for($i=0;$i<$size;$i+=2){$a=$slots[$i];$b=$slots[$i+1];$matches[]=['a'=>$a,'b'=>$b,'winner'=>($a===null||$b===null)?($a??$b):null,'bye'=>$a===null||$b===null];}$rounds[]=$matches;
 for($n=$size/2;$n>1;$n/=2)$rounds[]=array_fill(0,(int)($n/2),['a'=>null,'b'=>null,'winner'=>null,'bye'=>false]);
 $bracket=['size'=>$size,'touches'=>$touches,'rounds'=>$rounds,'revision'=>0];return fredAdvanceBracket($bracket);
}
function fredAdvanceBracket(array $bracket): array {
 for($r=1;$r<count($bracket['rounds']);$r++)foreach($bracket['rounds'][$r] as $i=>&$match){$left=$bracket['rounds'][$r-1][$i*2];$right=$bracket['rounds'][$r-1][$i*2+1];$match['a']=$left['winner'];$match['b']=$right['winner'];
  if(($left['bye']&&$left['winner']===null)||($right['bye']&&$right['winner']===null)){$match['bye']=true;$match['winner']=$match['a']??$match['b'];}
 }unset($match);return $bracket;
}
function fredRefreshPlacements(array $root): array {
 $root['placements']??=[];$changed=true;
 while($changed){$changed=false;$sources=['main'=>$root]+$root['placements'];foreach($sources as $key=>$source)foreach($source['rounds'] as $ri=>$matches){
  if(empty($root['all_places'])&&!( !empty($root['bronze'])&&$key==='main'&&$ri===count($source['rounds'])-2))continue;
  $group=$key.'-'.$ri;if(isset($root['placements'][$group]))continue;$losers=[];$complete=true;
  foreach($matches as $m){if(!$m['winner']&&!$m['bye']){$complete=false;break;}foreach(['a','b'] as $side)if($m[$side]&&($m[$side]['record_id']!==($m['winner']['record_id']??0)))$losers[]=$m[$side];}
  if(!$complete||!$losers)continue;$child=fredBuildBracket($losers,(int)$root['touches']);$child['first_place']=(int)($source['first_place']??1)+(int)($source['size']/(2**($ri+1)));$root['placements'][$group]=$child;$changed=true;
 }}return $root;
}
function fredCreateNextRound(PDO $db,int $id,int $owner,string $token,int $revision): string {
 try{$c=fredPlanBegin($db,$id,$owner);$records=fredPlanRecords($db,$id);$draw=fredPlanDraw($records,$token,$revision);$ranking=fredPoolRanking($records);
  if(!$ranking['complete']||$ranking['ties'])throw new InvalidArgumentException('Terminez les poules et departagez les ex aequo avant de continuer.');
  foreach($records as $r)if($r['kind']==='bracket')throw new InvalidArgumentException('Le tableau existe deja.');
  $f=$draw['meta']['formula'];$index=(int)($draw['meta']['round']??1);$next=$f['rounds'][$index]??null;
  if($next===null&&empty($f['final']['enabled']))throw new InvalidArgumentException('La formule ne prevoit aucun tour suivant.');
  $people=fredNextParticipants($records,$ranking,$next);if(!$people)throw new InvalidArgumentException('Aucun participant pour le tour suivant.');
  $insert=$db->prepare('INSERT INTO fred_records(competition_id,kind,payload) VALUES(?,?,?)');
  if($next!==null){
   $temp=$f;$temp['model']='custom';$temp['rounds']=[$next];$temp['rounds'][0]['participants']='all';$temp['rounds'][0]['ranking']='current';$temp['rounds'][0]['kind']='qualification';$temp['pool_mode']='pools';$tempC=$c;$tempC['settings']=json_encode($temp);$synthetic=[];
   foreach($people as $i=>$p){$p['ranking']=(string)($i+1);$synthetic[]=['id'=>$p['record_id'],'kind'=>'inscrits','payload'=>json_encode($p)];}
   $generated=fredGenerateFirstPools($tempC,$synthetic);$generated['metadata']['formula']=$f;$generated['metadata']['round']=$index+1;$generated['metadata']['signature']=fredPoolSignature($c,$records);
   if(($next['ranking']??'')==='cumulative')foreach($ranking['rows'] as $r)$generated['metadata']['carry'][$r['record_id']]=array_intersect_key($r,array_flip(['v','m','td','tr']));
   if(($next['kind']??'')==='classification'){
    $members=[];foreach($synthetic as $i=>$r)$members[]=[...json_decode($r['payload'],true),'record_id'=>(int)$r['id'],'seed'=>$i+1];$offset=0;
    foreach($generated['pools'] as &$pool){$count=count($pool['members']);$chunk=array_slice($members,$offset,$count);$offset+=$count;$numbering=fredPoolNumber($chunk,$next['separation']);$schedule=fredPoolSchedule($numbering['members'],$next['separation'],$numbering['type']);$pool['members']=$numbering['members'];$pool['matches']=$schedule['matches'];$pool['warnings']=$schedule['warnings'];}unset($pool);
   }
   foreach($records as $record)if($record['kind']==='pool'){$p=json_decode($record['payload'],true);$p['round']=$index;fredPlanWrite($db,$id,(int)$record['id'],$p);}
   foreach($generated['pools'] as &$pool)$pool['round']=$index+1;unset($pool);
   $db->prepare("UPDATE fred_records SET kind=CASE WHEN kind='pool' THEN 'pool_archive' ELSE 'round_archive' END WHERE competition_id=? AND kind IN ('pool','pool_round')")->execute([$id]);
   $insert->execute([$id,'pool_round',json_encode($generated['metadata'],JSON_THROW_ON_ERROR)]);foreach($generated['pools'] as $pool)$insert->execute([$id,'pool',json_encode($pool,JSON_THROW_ON_ERROR)]);$destination='poules';
  }else{$bracket=fredBuildBracket($people,(int)$f['final']['touches']);$bracket['source_token']=$token;$bracket['bronze']=!empty($f['final']['bronze']);$bracket['all_places']=!empty($f['final']['all_places']);$bracket=fredRefreshPlacements($bracket);$insert->execute([$id,'bracket',json_encode(fredBracketStored($bracket),JSON_THROW_ON_ERROR)]);$draw['meta']['advanced']=true;fredPlanMeta($db,$id,$draw);$destination='tableaux';}
  $db->commit();return $destination;
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function fredSaveBracketScore(PDO $db,int $id,int $owner,int $revision,int $round,int $match,int $a,int $b,string $group='main'): void {
 try{fredPlanBegin($db,$id,$owner);$q=$db->prepare("SELECT id,payload FROM fred_records WHERE competition_id=? AND kind='bracket'");$q->execute([$id]);$record=$q->fetch();if(!$record)throw new InvalidArgumentException('Tableau introuvable.');$bracket=fredReadBracket(json_decode($record['payload'],true));
  if($bracket['revision']!==$revision)throw new InvalidArgumentException('Tableau modifie : rechargez la page.');$root=$bracket;$revisionRoot=$root['revision'];if($group!=='main'){$bracket=$root['placements'][$group]??null;if(!$bracket)throw new InvalidArgumentException('Tableau de classement introuvable.');}$m=$bracket['rounds'][$round][$match]??null;
  if(!$m||!$m['a']||!$m['b']||$a===$b||min($a,$b)<0||max($a,$b)>$bracket['touches'])throw new InvalidArgumentException('Rencontre ou scores invalides.');
  if(isset($m['score_a']))foreach($root['placements']??[] as $child)foreach($child['rounds'] as $items)foreach($items as $item)if(isset($item['score_a']))throw new InvalidArgumentException('Un tableau de classement a commence : ce resultat ne peut plus etre corrige.');
  for($r=$round+1;$r<count($bracket['rounds']);$r++)foreach($bracket['rounds'][$r] as $later)if(isset($later['score_a']))throw new InvalidArgumentException('Un tour suivant a commence.');
  $m['score_a']=$a;$m['score_b']=$b;$m['winner']=$a>$b?$m['a']:$m['b'];$bracket['rounds'][$round][$match]=$m;
  for($r=$round+1;$r<count($bracket['rounds']);$r++)foreach($bracket['rounds'][$r] as &$later){$later=['a'=>null,'b'=>null,'winner'=>null,'bye'=>false];}unset($later);
  $bracket=fredAdvanceBracket($bracket);$root['revision']=$revisionRoot+1;if($group==='main'){$bracket['revision']=$root['revision'];$bracket['placements']=isset($m['score_a'])&&isset($root['rounds'][$round][$match]['score_a'])?[]:($root['placements']??[]);$root=$bracket;}else $root['placements'][$group]=$bracket;$root=fredRefreshPlacements($root);fredPlanWrite($db,$id,(int)$record['id'],fredBracketStored($root));$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
