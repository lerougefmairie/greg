<?php
$refPayloads=[];foreach($records as $record)if($record['kind']==='arbitres')$refPayloads[]=json_decode($record['payload'],true)?:[];
?>
<section class="panel panel-default referee-summary"><div class="panel-heading"><h3>Répartition des tireurs — cette compétition</h3></div><div class="panel-body">
<?php if($competition['competition_type']==='individual'):$payloads=[];foreach($records as $record)if($record['kind']==='inscrits')$payloads[]=json_decode($record['payload'],true)?:[];fredSummaryTables(fredFencerSummary($payloads),fredRefereeSummary($refPayloads));?>
<p class="text-muted">Présents et absents inclus. Arbitres comptés par Club 1 et Nation 1 uniquement. Les valeurs vides figurent sous « Non renseigné ».</p>
<?php else:?><p>Le décompte des tireurs est disponible pour les compétitions individuelles. Les compositions d’équipes en texte libre ne permettent pas ce calcul.</p><?php endif;?></div></section>
<?php
try{$day=fredDayFencers($pdo,$competition,(int)$user['id']);$dayReferees=fredDayReferees($pdo,$competition,(int)$user['id']);}
catch(PDOException $e){$day=['competitions'=>[],'payloads'=>[]];$dayReferees=[];echo '<template data-popup="danger">Le récapitulatif de la journée est momentanément indisponible.</template>';}
if(count($day['competitions'])>1 || ($competition['competition_type']!=='individual' && count($day['competitions'])>0)):
$summary=fredFencerSummary($day['payloads'],true);
?>
<section class="panel panel-default referee-summary"><div class="panel-heading"><h3>Répartition des tireurs individuels — tournoi du <?=h(fredDate($competition['competition_date']))?></h3></div><div class="panel-body">
<?php fredSummaryTables($summary,fredRefereeSummary($dayReferees));?><p class="text-muted"><?=$summary['entries']?> inscription(s) dans <?=count($day['competitions'])?> compétition(s) individuelles. Tireurs et arbitres comptés une seule fois, présents ou absents. Les arbitres sont regroupés sur toutes les épreuves du tournoi à cette date, par Club 1 et Nation 1. La première affiliation renseignée est retenue en cas de différence.</p>
<p>Épreuves individuelles incluses : <?=h(implode(' · ',array_column($day['competitions'],'name')))?></p></div></section>
<?php endif;?>
