<?php
declare(strict_types=1);
function fredRankingCompare(array $a,array $b): int {
 return ($b['v']*max(1,$a['m'])<=>$a['v']*max(1,$b['m']))?:($b['td']-$b['tr']<=>$a['td']-$a['tr'])?:($b['td']<=>$a['td']);
}
function fredRankingScore(array &$rows,int $a,int $b,array $s): void {
 $x=$s['score_a'];$y=$s['score_b'];$winner=$x===$y?($s['winner']??'a') : ($x>$y?'a':'b');
 foreach([[$a,$x,$y,$winner==='a'],[$b,$y,$x,$winner==='b']] as [$id,$td,$tr,$win]){$rows[$id]['m']++;$rows[$id]['td']+=$td;$rows[$id]['tr']+=$tr;$rows[$id]['v']+=(int)$win;}
}
function fredPoolRanking(array $records): array {
 $rows=[];$pending=[];$meta=null;$poolCount=0;$absents=[];
 foreach($records as $r){
  if($r['kind']==='pool_round')$meta=json_decode($r['payload'],true);
  if($r['kind']==='inscrits'&&(json_decode($r['payload'],true)['presence']??'')==='no')$absents[(int)$r['id']]=true;
 }
 if(!$meta)return ['rows'=>[],'complete'=>false,'quota'=>0,'ties'=>false,'meta'=>null,'played'=>0,'total'=>0];
 $formula=$meta['formula'];$roundIndex=max(0,(int)($meta['round']??1)-1);$round=$formula['rounds'][$roundIndex];
 foreach($records as $r){if($r['kind']!=='pool')continue;$p=json_decode($r['payload'],true);$poolCount++;
  foreach($p['members'] as $m){
   $id=(int)$m['record_id'];
   if(isset($absents[$id])&&empty($p['member_statuses'][$id]))$p['member_statuses'][$id]='DNS';
   $rows[$id]=[...$m,'v'=>0,'m'=>0,'td'=>0,'tr'=>0,'status'=>$p['member_statuses'][$id]??''];
  }
  foreach(fredPoolActiveMatches($p) as [$a,$b]){$left=(int)$p['members'][$a-1]['record_id'];$right=(int)$p['members'][$b-1]['record_id'];$score=$p['results'][$a.'-'.$b]??null;
   if($score!==null)fredRankingScore($rows,$left,$right,$score);else $pending[]=[$left,$right];
  }
  foreach($p['dns_members']??[] as $m){$id=(int)$m['record_id'];if(!isset($rows[$id]))$rows[$id]=[...$m,'v'=>0,'m'=>0,'td'=>0,'tr'=>0,'status'=>'DNS'];}
 }
 foreach($rows as &$row)$row['played_current']=$row['m'];unset($row);
 if(($round['ranking']??'')==='cumulative')foreach($rows as $id=>&$row){foreach(['v','m','td','tr'] as $key)$row[$key]+=(int)($meta['carry'][$id][$key]??0);}unset($row);
 $active=array_filter($rows,static fn($r)=>$r['status']==='');$n=count($active);$quota=(int)ceil($n*(100-(float)$round['elimination'])/100);
 if(($formula['model']??'')==='senior')$quota=min($n,(int)$formula['senior']['pool64']+(int)$formula['senior']['preliminary_slots']);
 if(($round['kind']??'')==='classification'||($formula['pool_mode']??'')==='pools_only')$quota=$n;
 $played=(int)(array_sum(array_column($active,'played_current'))/2);$complete=$poolCount>0&&!$pending;$prob=array_fill_keys(array_keys($active),0.0);$trials=$complete?1:200;$state=(int)hexdec(substr(hash('sha256',json_encode($records)),0,7));
 $rand=static function()use(&$state):float{$state=(int)(($state*1664525+1013904223)%4294967296);return $state/4294967296;};
 for($trial=0;$trial<$trials;$trial++){$sim=$active;
  foreach($pending as [$a,$b]){$pa=($active[$a]['v']+1)/($active[$a]['m']+2);$pb=($active[$b]['v']+1)/($active[$b]['m']+2);$chance=$pa*(1-$pb)/max(0.00001,$pa*(1-$pb)+$pb*(1-$pa));$win=$rand()<$chance;$limit=(int)$meta['touches'];$lose=(int)floor($rand()*$limit);fredRankingScore($sim,$a,$b,['score_a'=>$win?$limit:$lose,'score_b'=>$win?$lose:$limit]);}
  uasort($sim,'fredRankingCompare');$list=array_values($sim);$keys=array_keys($sim);
  for($i=0;$i<$n;){$j=$i+1;while($j<$n&&fredRankingCompare($list[$i],$list[$j])===0)$j++;$share=max(0,min($j,$quota)-$i)/($j-$i);for($k=$i;$k<$j;$k++)$prob[$keys[$k]]+=$share;$i=$j;}
 }
 uasort($active,static fn($a,$b)=>fredRankingCompare($a,$b)?:strnatcasecmp($a['last_name'].' '.$a['first_name'],$b['last_name'].' '.$b['first_name']));$list=array_values($active);$ties=$quota>0&&$quota<$n&&fredRankingCompare($list[$quota-1],$list[$quota])===0;$out=[];$previous=null;$place=0;
 foreach($active as $id=>$row){$position=count($out)+1;if($previous===null||fredRankingCompare($previous,$row)!==0)$place=$position;$row['place']=$place;$row['probability']=(int)round(100*$prob[$id]/$trials);$row['decision']=$complete&&$ties&&fredRankingCompare($row,$list[$quota-1])===0?'tie':($position<=$quota?'qualified':'eliminated');$out[]=$row;$previous=$row;}
 foreach($rows as $row)if($row['status']!=='')$out[]=[...$row,'place'=>null,'probability'=>0,'decision'=>'eliminated'];
 $fingerprint=hash('sha256',json_encode(array_map(static fn($r)=>[$r['record_id'],$r['v'],$r['m'],$r['td'],$r['tr'],$r['status']],$out)));
 $tieRows=array_values(array_filter($out,static fn($r)=>$r['decision']==='tie'));$needed=$quota-count(array_filter($out,static fn($r)=>$r['decision']==='qualified'));
 $resolution=$meta['tie_resolution']??[];
 if($complete&&$ties&&($resolution['fingerprint']??'')===$fingerprint){$chosen=$resolution['qualified'];foreach($out as &$row)if($row['decision']==='tie')$row['decision']=in_array((int)$row['record_id'],$chosen,true)?'qualified':'eliminated';unset($row);$ties=false;}
 return ['fingerprint'=>$fingerprint,'tie_rows'=>$tieRows,'tie_needed'=>$needed,'rows'=>$out,'complete'=>$complete,'quota'=>$quota,'ties'=>$ties,'meta'=>$meta,'played'=>$played,'total'=>$played+count($pending)];
}
function fredPoolRankingTable(array $ranking): string {
 $e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$html='<table class="table table-striped"><thead><tr>';
 foreach(['Place','Nom','Prénom','Pays','Club','V/M','TD','TR','Indice','Qualification'] as $label)$html.='<th>'.$label.'</th>';$html.='</tr></thead><tbody>';
 $shown=0;$displayPlace=0;$displayPrevious=null;foreach($ranking['rows'] as $r){if($r['status']==='DNS'||($r['played_current']??$r['m'])<1)continue;if($r['status']===''){$shown++;if($displayPrevious===null||fredRankingCompare($displayPrevious,$r)!==0)$displayPlace=$shown;$r['place']=$displayPlace;$displayPrevious=$r;}$red=$r['decision']==='eliminated';$status=$r['status']!==''?$r['status']:($r['decision']==='tie'?'Départage requis':($red?'Éliminé':'Qualifié'));
  if(!$ranking['complete']&&$r['status']==='')$status=($red?'Éliminé estimé':'Qualifié estimé').' - '.($red?100-$r['probability']:$r['probability']).'% '.($red?'élimination':'qualification');
  $html.='<tr'.($red?' style="color:#a4262c;background-color:#fff0f0"':'').'><td>'.($r['place']??'-').'</td><td>'.$e($r['last_name']).'</td><td>'.$e($r['first_name']).'</td><td>'.$e($r['nation']??'').'</td><td>'.$e($r['club']??'').'</td><td title="'.$r['v'].' victoire(s) / '.$r['m'].' match(s)">'.($r['m']?number_format($r['v']/$r['m'],3,',',''):'-').'</td><td>'.$r['td'].'</td><td>'.$r['tr'].'</td><td>'.($r['td']-$r['tr']).'</td><td>'.$e($status).'</td></tr>';
 }return $html.'</tbody></table>';
}
