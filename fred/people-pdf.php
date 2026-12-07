<?php
declare(strict_types=1);
function fredPeoplePdfRows(array $records,string $kind,bool $presentOnly): array {
 if(!in_array($kind,['inscrits','arbitres'],true))throw new InvalidArgumentException('Liste PDF invalide.');
 $rows=[];foreach($records as $record){if($record['kind']!==$kind)continue;
  $p=$kind==='arbitres'?fredRefereeDefaults(json_decode($record['payload'],true)?:[]):fredFencerDefaults(json_decode($record['payload'],true)?:[]);
  if(!$presentOnly||$p['presence']==='yes')$rows[]=$p;
 }
 usort($rows,static fn($a,$b)=>strnatcasecmp($a['last_name'],$b['last_name'])?:strnatcasecmp($a['first_name'],$b['first_name']));return $rows;
}
function fredPeoplePdfColumns(array $rows,string $kind): array {
 $fields=$kind==='arbitres'?FRED_REFEREE_FIELDS:FRED_FENCER_FIELDS;
 if(array_filter($rows,static fn($p)=>trim((string)($p['licence']??''))!==''))$fields['licence']='Ancienne licence';
 return array_filter($fields,static function($label,$key)use($rows){foreach($rows as $row)if(trim((string)($row[$key]??''))!=='')return true;return false;},ARRAY_FILTER_USE_BOTH);
}
function fredReportCss(): string {
 return '<style>body{font-family:dejavusans;font-size:6.5pt;line-height:1.1;color:#243449}h1{font-size:14pt;color:#24566f;margin:0 0 1mm}h2{font-size:10pt;margin:2mm 0 1mm}h3{font-size:9pt;margin:3mm 0 1mm}.meta{color:#566779;font-size:7pt;margin-bottom:2mm}.summary{margin:1mm 0 3mm;font-size:7pt}table{border-collapse:collapse;width:100%}thead{display:table-header-group}th{background:#d8e3ec;color:#243449;text-align:left;font-weight:bold}td,th{border-bottom:0.15mm solid #aab7c4;padding:0.35mm 0.7mm;vertical-align:top}tr.even td{background:#edf1f5}.absence{color:#9b3333}</style>';
}
function fredReportHeader(array $c,string $title): string {
 $e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
 $date=(new DateTimeImmutable($c['competition_date']))->format('d/m/Y');
 return '<h1>'.$e($title).'</h1><b>'.$e($c['name']).'</b><div class="meta">'.$e(implode(' - ',array_filter([$date,$c['location']??'',$c['weapon']??'',$c['category']??'',$c['gender']??'']))).'</div>';
}
function fredReportPdf(array $c,string $title,string $html,bool $landscape=false): \Mpdf\Mpdf {
 require_once dirname(__DIR__).'/vendor/autoload.php';$tempDir=dirname(__DIR__).'/temp/fred-pdf';
 if(!is_dir($tempDir)&&!mkdir($tempDir,0775,true)&&!is_dir($tempDir))throw new InvalidArgumentException('Le dossier temporaire des PDF est inaccessible.');
 $pdf=new \Mpdf\Mpdf(['mode'=>'utf-8','format'=>$landscape?'A4-L':'A4','default_font'=>'dejavusans','default_font_size'=>7,'margin_left'=>10,'margin_right'=>10,'margin_top'=>10,'margin_bottom'=>12,'tempDir'=>$tempDir]);
 $pdf->SetTitle($c['name'].' - '.$title);$pdf->SetAuthor('Fred');
 $pdf->SetHTMLFooter('<div style="font-size:7pt;color:#566779;text-align:right">Fred - '.$title.' - {PAGENO} / {nbpg}</div>');
 $pdf->WriteHTML($html);return $pdf;
}
function fredPeoplePdfHtml(array $competition,array $records,string $kind,bool $presentOnly): string {
 $rows=fredPeoplePdfRows($records,$kind,$presentOnly);$fields=fredPeoplePdfColumns($rows,$kind);
 $escape=static fn($text)=>htmlspecialchars((string)$text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
 $title=$kind==='arbitres'?'Liste des arbitres':($competition['gender']==='Dames'?'Liste des tireuses':'Liste des tireurs');
 $present=count(array_filter($rows,static fn($p)=>$p['presence']==='yes'));
 $html=fredReportCss().fredReportHeader($competition,$title).'<div class="summary">'.($presentOnly?'Présents uniquement':'Liste complète').' - '.count($rows).' personne(s) - '.$present.' présent(s) - '.(count($rows)-$present).' absent(s)</div>';
 if(!$rows)return $html.'<p>Aucune personne ne correspond à cette liste.</p>';
 $labels=['ranking'=>'Cl. initial','birth_date'=>'Naissance','presence'=>'Prés.'];$weights=[];
 foreach($fields as $key=>$label){$weight=mb_strlen($labels[$key]??$label);foreach($rows as $row){$value=$key==='presence'?'Oui':(string)($row[$key]??'');$weight=max($weight,mb_strlen($value));}$weights[$key]=min(65,$weight)+2;}
 $sum=6+array_sum($weights);$html.='<table><thead><tr><th width="'.(600/$sum).'%">N°</th>';foreach($fields as $key=>$label)$html.='<th width="'.(100*$weights[$key]/$sum).'%">'.$escape($labels[$key]??$label).'</th>'; $html.='</tr></thead><tbody>';
 foreach($rows as $i=>$p){$html.='<tr'.($i%2?' class="even"':'').'><td>'.($i+1).'</td>';
  foreach($fields as $key=>$label){$value=$p[$key]??'';
   if($key==='presence')$value=$value==='yes'?'Oui':'Non';
   elseif($key==='birth_date'&&$value!==''){$value=(new DateTimeImmutable($value))->format('d/m/Y');}
   $nowrap=in_array($key,['last_name','first_name','presence','ranking','points','birth_date','licence_ffe','licence_fie','licence','sex'],true);
   $html.='<td'.($nowrap?' style="white-space:nowrap"':'').($key==='presence'&&$p['presence']!=='yes'?' class="absence"':'').'>'.$escape($value).'</td>';
  }$html.='</tr>';
 }return $html.'</tbody></table>';
}
function fredPeoplePdf(array $competition,array $records,string $kind,bool $presentOnly): \Mpdf\Mpdf {
 $fields=fredPeoplePdfColumns(fredPeoplePdfRows($records,$kind,$presentOnly),$kind);
 return fredReportPdf($competition,$kind==='arbitres'?'Arbitres':'Inscrits',fredPeoplePdfHtml($competition,$records,$kind,$presentOnly),count($fields)>8);
}
