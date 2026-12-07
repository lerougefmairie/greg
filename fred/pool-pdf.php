<?php
declare(strict_types=1);
function fredPoolUpcomingPrint(array $pool): bool {
 $a=$pool['assignment']??[];
 return empty($pool['results'])&&!fredPoolFinished($pool)&&trim((string)($a['track']??''))!==''&&!empty($a['start'])&&!empty($a['start_ts']);
}
function fredPrintablePools(array $records,string $mode,int $poolId=0,array $waitingIds=[]): array {
 if(!in_array($mode,['single','upcoming','all'],true))throw new InvalidArgumentException('Export des poules invalide.');
 $pools=[];foreach($records as $record){if($record['kind']!=='pool')continue;$pool=json_decode($record['payload'],true)?:[];
  if($mode==='single'&&(int)$record['id']!==$poolId)continue;
  if($mode==='upcoming'){
   if(!fredPoolUpcomingPrint($pool)||in_array((int)$record['id'],$waitingIds,true))continue;
   $waiting=false;foreach($records as $previous){if($previous['kind']!=='pool'||(int)$previous['id']===(int)$record['id'])continue;$other=json_decode($previous['payload'],true)?:[];
    if(fredPoolWaitingForEarlier($pool['assignment'],$other)){$waiting=true;break;}
   }if($waiting)continue;
  }
  $pools[]=$pool;
 }
 if(!$pools)throw new InvalidArgumentException($mode==='single'?'Poule introuvable dans cette compétition.':($mode==='upcoming'?'Aucune poule prête à imprimer : piste et horaire requis, sans résultats ni attente d’une autre poule.':'Aucune poule à imprimer.'));
 usort($pools,static fn($a,$b)=>(int)$a['number']<=>(int)$b['number']);return $pools;
}
function fredPoolSheetHtml(array $c,array $pool,int $touches): string {
 $e=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
 $matches=fredPoolActiveMatches($pool);$size=count($pool['members']);$columns=count($matches)>21?2:1;$rowCount=(int)ceil(count($matches)/$columns);$dense=$size>8;
 $a=$pool['assignment']??[];$start=!empty($a['start'])?(new DateTimeImmutable($a['start']))->format('H:i'):'À définir';
 $date=$c['competition_date']??(!empty($a['start'])?substr($a['start'],0,10):'');$date=$date!==''?(new DateTimeImmutable($date))->format('d/m/Y'):'';
 $order=[];foreach($matches as $i=>[$left,$right]){$order[$left][$right]=$i+1;$order[$right][$left]=$i+1;}
 $html='<style>body{font-family:dejavusans;font-size:9pt;color:#243449}h1{font-size:15pt;margin:0 0 2mm;color:#24566f}h3{font-size:10pt;margin:4mm 0 2mm}.meta{font-size:7pt;color:#566779}table{width:100%;border-collapse:collapse}td,th{border:0.2mm solid #9baab7;padding:1mm;vertical-align:middle}th{background:#e6edf3;font-weight:bold;text-align:left}.center{text-align:center}.header td{text-align:center;height:16mm}.header .label{font-size:7pt;color:#566779}.header .pool-number{font-size:24pt;font-weight:bold;color:#24566f}.matrix{font-size:8pt;margin-top:4mm;table-layout:fixed}.matrix td{height:'.($dense?'7':'10').'mm}.matrix td{padding:'.($dense?'0.5':'1').'mm}.matrix .identity{font-size:'.($dense?'6.5':'8').'pt}.matrix .cell{vertical-align:top;font-size:5pt;color:#566779;padding:0.6mm}.matrix .diagonal{background:#768898}.matrix .inactive{background:#e6edf3}.matches{font-size:'.($columns===2?'6':'8').'pt}.matches td{height:'.($columns===2?'3.5':'4').'mm;padding:0.6mm}.gap{border:0;width:3%;background:white}.signature{margin-top:9mm;font-size:9pt}.signature td{height:12mm;border:0;border-bottom:0.2mm solid #9baab7;vertical-align:top}</style>';
 $html.='<h1>'.$e($c['name']).'</h1><div class="meta">'.$e(implode(' - ',array_filter([$c['weapon']??'',$c['category']??'',$c['gender']??'',$c['location']??'']))).' - Tour de poules '.(int)($pool['round']??1).' - '.$e($date).' - '.$touches.' touches</div>';
 $html.='<table class="header"><tr><td width="17%"><span class="label">Poule N°</span><br><span style="font-size:24pt;font-weight:bold;color:#24566f">'.(int)$pool['number'].'</span></td><td width="17%"><span class="label">Piste N°</span><br><b>'.$e($a['track']??'À définir').'</b></td><td width="20%"><span class="label">Heure</span><br><b>'.$e($start).'</b></td><td width="46%"><span class="label">Arbitre(s)</span><br>'.$e(implode(', ',array_column($pool['referees']??[],'name'))?:'À compléter').'</td></tr></table>';
 $html.='<table class="matrix"><thead><tr><th width="30%">Tireurs</th><th width="4%"></th>';
 for($n=1;$n<=$size;$n++)$html.='<th class="center" width="'.(50/$size).'%">'.$n.'</th>';
 $html.='<th width="16%" class="center">Signatures</th></tr></thead><tbody>';
 foreach($pool['members'] as $i=>$member){$n=$i+1;$status=$pool['member_statuses'][$member['record_id']]??'';
  $html.='<tr><td class="identity"><b>'.$e($member['last_name'].' '.$member['first_name']).'</b>'.($status!==''?' ('.$e($status).')':'').'<br><span style="font-size:'.($dense?'5.5':'7').'pt;color:#566779">'.$e(implode(' / ',array_filter([$member['club']??'',$member['nation']??'']))).'</span></td><th class="center">'.$n.'</th>';
  for($opponent=1;$opponent<=$size;$opponent++)$html.='<td class="cell '.($opponent===$n?'diagonal':(!isset($order[$n][$opponent])?'inactive':'')).'">'.($opponent!==$n?($order[$n][$opponent]??''):'').'</td>';
  $html.='<td></td></tr>';
 }
 $html.='</tbody></table><h3>Ordre des matchs ('.count($matches).' matchs)</h3><table class="matches"><thead><tr>';
 for($col=0;$col<$columns;$col++){$factor=$columns===2?0.485:1;$html.='<th width="'.(4*$factor).'%">#</th><th width="'.(10*$factor).'%">Match</th><th width="'.(60*$factor).'%">Tireurs</th><th width="'.(12*$factor).'%">Score</th><th width="'.(14*$factor).'%">Cartons</th>';if($col===0&&$columns===2)$html.='<th class="gap"></th>';}
 $html.='</tr></thead><tbody>';
 for($row=0;$row<$rowCount;$row++){$html.='<tr>';for($col=0;$col<$columns;$col++){$index=$col*$rowCount+$row;
  if(isset($matches[$index])){[$left,$right]=$matches[$index];$ma=$pool['members'][$left-1];$mb=$pool['members'][$right-1];$name=static fn($m)=>$m['last_name'].' '.($dense?mb_substr($m['first_name'],0,1).' .':$m['first_name']);$html.='<td class="center">'.($index+1).'</td><td class="center">'.$left.' - '.$right.'</td><td>'.$e($name($ma)).' / '.$e($name($mb)).'</td><td></td><td></td>';}
  else $html.='<td colspan="5"></td>';
  if($col===0&&$columns===2)$html.='<td class="gap"></td>';
 }$html.='</tr>';}
 $html.='</tbody></table><table class="signature"><tr><td width="55%"><b>Signature de l’arbitre</b></td><td style="border:0"></td></tr></table>';
 return $html;
}
function fredPoolsPdf(array $competition,array $records,string $mode,int $poolId=0,?PDO $db=null,int $owner=0): \Mpdf\Mpdf {
 $waitingIds=[];
 if($mode==='upcoming'&&$db!==null)foreach($records as $record){if($record['kind']!=='pool')continue;$pool=json_decode($record['payload'],true)?:[];
  if(fredPoolUpcomingPrint($pool)&&fredTrackWaiting($db,$competition,$owner,(int)$record['id'],$pool['assignment']))$waitingIds[]=(int)$record['id'];
 }
 $pools=fredPrintablePools($records,$mode,$poolId,$waitingIds);$touches=5;
 foreach($records as $record)if($record['kind']==='pool_round'){$meta=json_decode($record['payload'],true)?:[];$touches=(int)($meta['touches']??5);}
 require_once dirname(__DIR__).'/vendor/autoload.php';$tempDir=dirname(__DIR__).'/temp/fred-pdf';
 if(!is_dir($tempDir)&&!mkdir($tempDir,0775,true)&&!is_dir($tempDir))throw new InvalidArgumentException('Le dossier temporaire des PDF est inaccessible.');
 $pdf=new \Mpdf\Mpdf(['mode'=>'utf-8','format'=>'A4','default_font'=>'dejavusans','default_font_size'=>9,'margin_left'=>10,'margin_right'=>10,'margin_top'=>10,'margin_bottom'=>12,'tempDir'=>$tempDir]);
 $pdf->SetTitle($competition['name'].' - Feuilles de poules');$pdf->SetAuthor('Fred');
 $pdf->SetHTMLFooter('<div style="font-size:8pt;text-align:right;color:#566779">Fred · {PAGENO} / {nbpg}</div>');
 foreach($pools as $i=>$pool){if($i>0)$pdf->AddPage();
  // Ajustement automatique au cadre A4 : exactement une page par poule.
  $html=fredPoolSheetHtml($competition,$pool,$touches);
  preg_match('/<style>(.*?)<\/style>/s',$html,$styles);
  $pdf->WriteHTML($styles[1],\Mpdf\HTMLParserMode::HEADER_CSS);
  $pdf->WriteFixedPosHTML(preg_replace('/<style>.*?<\/style>/s','',$html),10,10,190,272,'auto');
 }return $pdf;
}
