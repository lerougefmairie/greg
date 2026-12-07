<?php
declare(strict_types=1);
function fredRefereeAssignmentsHtml(PDO $db,array $c,int $owner): string {
 $catalog=fredPoolRefereeCatalog($db,$c,$owner);$bookings=fredRefereeBookings($db,$c,$owner);
 $e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
 $html=fredReportCss().fredReportHeader($c,'Attribution des arbitres').'<div class="summary">Affectations du '.(new DateTimeImmutable($c['competition_date']))->format('d/m/Y').' - '.count($catalog).' arbitre(s). Libre = aucune affectation enregistrée pour cette journée.</div>';
 $html.='<table><thead><tr><th>Arbitre</th><th>Présence</th><th>Piste</th><th>Heure</th><th>Compétition / poule</th><th>Statut</th></tr></thead><tbody>';
 foreach(array_values($catalog) as $i=>$ref){$items=$bookings[$ref['key']]??[];usort($items,static fn($a,$b)=>($a['pool']['assignment']['start_ts']??0)<=>($b['pool']['assignment']['start_ts']??0));
  if(!$items)$items=[null];foreach($items as $item){$a=$item['pool']['assignment']??[];
   $html.='<tr'.($i%2?' class="even"':'').'><td>'.$e($ref['name']).'</td><td>'.($ref['present']?'Oui':'Non').'</td><td>'.$e($a['track']??'').'</td><td>'.$e(!empty($a['start'])?(new DateTimeImmutable($a['start']))->format('H:i'):'').'</td><td>'.$e($item['label']??'').'</td><td>'.($item===null?($ref['present']?'Libre':'Absent - sans affectation'):(!empty($a)?'Attribué':'Attribué - horaire à définir')).'</td></tr>';
  }
 }
 if(!$catalog)$html.='<tr><td colspan="6">Aucun arbitre inscrit.</td></tr>';
 return $html.'</tbody></table>';
}
function fredStatisticsPdf(PDO $pdo,array $competition,array $records,int $owner): \Mpdf\Mpdf {
 $user=['id'=>$owner];ob_start();try{require __DIR__.'/statistics-view.php';$body=ob_get_contents();}finally{ob_end_clean();}
 return fredReportPdf($competition,'Statistiques',fredReportCss().fredReportHeader($competition,'Statistiques des inscrits').$body);
}
