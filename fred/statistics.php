<?php
declare(strict_types=1);
function fredFencerSummary(array $payloads,bool $distinct=false): array {
 $groups=[];$known=[];$nextGroup=0;$entries=count($payloads);
 foreach($payloads as $p){$p=fredFencerDefaults($p);$keys=[];
  foreach(['licence_ffe','licence_fie'] as $key)if(trim($p[$key])!=='')$keys[]=$key.':'.trim($p[$key]);
  $keys[]='name:'.mb_strtolower($p['last_name'].'|'.$p['first_name'].'|'.$p['birth_date'].'|'.$p['sex']);
  $matches=[];if($distinct)foreach($keys as $key)if(isset($known[$key]))$matches[$known[$key]]=true;
  $ids=array_keys($matches);$group=$ids?min($ids):$nextGroup++;
  if(!isset($groups[$group]))$groups[$group]=['club'=>trim($p['club']),'nation'=>trim($p['nation'])];
  foreach(['club','nation'] as $field)if($groups[$group][$field]==='' && trim($p[$field])!=='')$groups[$group][$field]=trim($p[$field]);
  foreach($ids as $other)if($other!==$group){foreach(['club','nation'] as $field)if($groups[$group][$field]==='')$groups[$group][$field]=$groups[$other][$field];unset($groups[$other]);foreach($known as $key=>$value)if($value===$other)$known[$key]=$group;}
  if($distinct)foreach($keys as $key)$known[$key]=$group;
 }
 $result=['total'=>count($groups),'entries'=>$entries,'clubs'=>[],'nations'=>[]];
 foreach($groups as $p)foreach(['clubs'=>'club','nations'=>'nation'] as $group=>$field){$label=preg_replace('/\s+/u',' ',trim($p[$field]));$label=$label===''?'Non renseigné':mb_strtoupper($label,'UTF-8');$result[$group][$label]=($result[$group][$label]??0)+1;}
 foreach(['clubs','nations'] as $key)uksort($result[$key],static fn($a,$b)=>strnatcasecmp($a,$b));return $result;
}
function fredDayFencers(PDO $db,array $competition,int $owner): array {
 if(!$competition['tournament_id'])return ['competitions'=>[],'payloads'=>[]];
 $q=$db->prepare('SELECT id,name FROM fred_competitions WHERE user_id=? AND tournament_id=? AND competition_date=? AND competition_type=? ORDER BY id');$q->execute([$owner,$competition['tournament_id'],$competition['competition_date'],'individual']);$competitions=$q->fetchAll();
 $q=$db->prepare('SELECT r.payload FROM fred_records r JOIN fred_competitions c ON c.id=r.competition_id WHERE c.user_id=? AND c.tournament_id=? AND c.competition_date=? AND c.competition_type=? AND r.kind=? ORDER BY c.id,r.id');$q->execute([$owner,$competition['tournament_id'],$competition['competition_date'],'individual','inscrits']);
 return ['competitions'=>$competitions,'payloads'=>array_map(static fn($r)=>json_decode($r['payload'],true)?:[],$q->fetchAll())];
}

/** Arbitres distincts : affiliation principale uniquement. */
function fredRefereeSummary(array $payloads): array {
 return fredFencerSummary(array_map('fredRefereeDefaults',$payloads),true);
}
function fredDayReferees(PDO $db,array $competition,int $owner): array {
 if(!$competition['tournament_id'])return [];
 $q=$db->prepare('SELECT r.payload FROM fred_records r JOIN fred_competitions c ON c.id=r.competition_id WHERE c.user_id=? AND c.tournament_id=? AND c.competition_date=? AND r.kind=? ORDER BY c.id,r.id');$q->execute([$owner,$competition['tournament_id'],$competition['competition_date'],'arbitres']);
 return array_map(static fn($r)=>json_decode($r['payload'],true)?:[],$q->fetchAll());
}

function fredSummaryTables(array $summary,array $referees=[]): void { ?>
<p><strong><?=$summary['total']?> tireur(s) · <?=$referees['total']??0?> arbitre(s)</strong></p><div class="row">
<?php foreach(['clubs'=>'Club','nations'=>'Nation'] as $key=>$label):?><div class="col-md-6"><div class="table-responsive"><table class="table table-striped"><thead><tr><th><?=h($label)?></th><th>Tireurs</th><th>Arbitres</th></tr></thead><tbody><?php $labels=array_unique(array_merge(array_keys($summary[$key]),array_keys($referees[$key]??[])));natcasesort($labels);foreach($labels as $name):?><tr><td><?=h($name)?></td><td><?=$summary[$key][$name]??0?></td><td><?=$referees[$key][$name]??0?></td></tr><?php endforeach;?></tbody><tfoot><tr><th>Total</th><th><?=$summary['total']?></th><th><?=$referees['total']??0?></th></tr></tfoot></table></div></div><?php endforeach;?></div>
<?php }
