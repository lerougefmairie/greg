<?php
$unfinishedPools=array_filter($generatedPools,'fredRefereePoolAssignable');$replaceIds=array_column($unfinishedPools,'_record_id');
$refAvailable=[];$refUnavailable=[];
foreach($poolRefCatalog as $key=>$ref){$available=false;$reasons=[];
 foreach($unfinishedPools as $p){$busy=fredRefereeBusy($ref,$p,$poolRefBookings,$replaceIds);if($ref['present']&&!$busy)$available=true;$reasons=[...$reasons,...$busy];}
 if($available)$refAvailable[$key]=$ref;else $refUnavailable[$key]=['ref'=>$ref,'reason'=>!$ref['present']?'Absent':'Occupé : '.implode(', ',array_unique($reasons))];
}
?>
<dialog id="assign-round-referees" class="fred-dialog" aria-labelledby="assign-round-referees-title"><button type="button" class="dialog-close" data-close aria-label="Fermer">&times;</button><h3 id="assign-round-referees-title">Attribuer les arbitres aux poules</h3>
<form method="post" action="fred.php?competition=<?=$id?>&amp;tab=arbitres&amp;section=attribution" id="referee-draw-form" data-pools="<?=count($unfinishedPools)?>">
<?=$drawFields?><input type="hidden" name="action" value="assign_referees_round">
<div class="form-group"><label for="referee-count">Nombre d’arbitres par poule</label><input class="form-control" id="referee-count" type="number" min="1" max="5" name="referee_count" value="1" required></div>
<h4>Arbitres présents disponibles</h4><p><button type="button" class="btn btn-default" data-select-refs="1">Tout sélectionner</button> <button type="button" class="btn btn-default" data-select-refs="0">Tout désélectionner</button></p><div class="referee-choice-list"><?php foreach($refAvailable as $key=>$ref):?><label><input type="checkbox" name="selected_refs[]" value="<?=h($key)?>" checked> <?=h($ref['name'])?> <span class="text-muted"><?=h(implode(' · ',array_merge(...array_values($ref['affiliations']))))?></span></label><?php endforeach;?><?php if(!$refAvailable):?><p>Aucun arbitre présent disponible.</p><?php endif;?></div>
<details class="referee-unavailable"><summary>&#43; Ajouter manuellement un arbitre indisponible (<?=count($refUnavailable)?>)</summary><div class="referee-choice-list"><?php foreach($refUnavailable as $key=>$item):$ref=$item['ref'];?><label><input type="checkbox" name="forced_refs[]" value="<?=h($key)?>"> <?=h($ref['name'])?> <span class="text-danger"><?=h($item['reason'])?></span></label><?php endforeach;?></div></details>
<p id="referee-selection-summary" role="status"></p><button class="btn btn-info">Attribuer aléatoirement</button> <button type="button" class="btn btn-default" data-close>Annuler</button></form></dialog>
