<?php
$drawFields=$csrf.'<input type="hidden" name="draw_token" value="'.h($drawMeta['token']).'"><input type="hidden" name="draw_revision" value="'.(int)($drawMeta['revision']??0).'">';
$total=0;$empty=0;foreach($generatedPools as $p){$total+=count($p['referees']??[]);if(empty($p['referees']))$empty++;}
?>
<section class="referee-review"><h3>Attribution des arbitres</h3>
<p role="status"><?=$total?> affectation(s) &middot; <?=$empty?> poule(s) sans arbitre.</p>
<p>Glissez un arbitre vers une poule pour le déplacer, sur un autre arbitre pour les échanger, ou vers la réserve pour le désattribuer. Les listes permettent aussi de déplacer un arbitre au clavier.</p>
<div class="pool-tools"><button type="button" class="btn btn-info" data-open="assign-round-referees">Attribuer les arbitres</button><button type="button" class="btn btn-danger" data-open="clear-referees">Désattribuer tous les arbitres</button></div>
<div class="pool-grid">
<?php foreach($generatedPools as $pool):$pid=(int)$pool['_record_id'];$a=$pool['assignment']??null;?>
<article class="pool-card referee-dropzone" data-referee-pool="<?=$pid?>"><h4>Poule <?=(int)$pool['number']?></h4><p><?=h($a?'Piste '.$a['track'].' - '.fredDateTime($a['start']):'Horaire non défini')?></p>
<?php foreach($pool['referees']??[] as $ref):?><button type="button" class="btn btn-default referee-chip" draggable="true" data-referee-key="<?=h($ref['key'])?>" data-source-pool="<?=$pid?>"><?=h($ref['name'])?></button><?php endforeach;?>
<?php foreach($pool['referees']??[] as $assignedRef):$currentRef=$poolRefCatalog[$assignedRef['key']]??$assignedRef;
$conflicts=[...(!$currentRef['present']?['Arbitre absent']:[]),...fredRefereeSeparation($currentRef,$pool,$drawMeta['criteria']),...array_map(static fn($label)=>'Déjà affecté : '.$label,fredRefereeBusy($currentRef,$pool,$poolRefBookings,[$pid]))];
if($conflicts):?><div class="text-danger" role="status"><strong><?=h($assignedRef['name'])?></strong><ul><?php foreach($conflicts as $reason):?><li><?=h($reason)?></li><?php endforeach;?></ul></div><?php endif;endforeach;?>
<?php if(empty($pool['referees'])):?><p class="text-danger">Aucun arbitre affecté</p><?php endif;?>
<?php if(isset($pool['referee_target'])&&count($pool['referees']??[])<(int)$pool['referee_target']):?><p class="text-warning">Objectif : <?=(int)$pool['referee_target']?> arbitre(s).</p><?php endif;?>
<?php if(!empty($pool['referees'])):?><form method="post" action="fred.php?competition=<?=$id?>&amp;tab=arbitres&amp;section=attribution"><?=$drawFields?><input type="hidden" name="action" value="move_round_referee"><input type="hidden" name="source_pool" value="<?=$pid?>"><label>Arbitre<select class="form-control" name="referee_key"><?php foreach($pool['referees'] as $ref):?><option value="<?=h($ref['key'])?>"><?=h($ref['name'])?></option><?php endforeach;?></select></label><label>Destination<select class="form-control" name="destination_pool"><option value="0">Réserve (désattribuer)</option><?php foreach($generatedPools as $other):if($other['_record_id']===$pid)continue;?><option value="<?=(int)$other['_record_id']?>">Poule <?=(int)$other['number']?></option><?php endforeach;?></select></label><button class="btn btn-primary btn-sm">Déplacer</button></form><?php endif;?></article>
<?php endforeach;?></div>
<?php $reserve=fredRefereeReserve($poolRefCatalog,$generatedPools,$poolRefBookings,$drawMeta['criteria']); ?>
<article class="referee-dropzone referee-reserve" data-referee-pool="0"><h4>Réserve</h4>
<?php if(!$reserve):?><p>Aucun arbitre disponible.</p><?php else:?>
<div class="referee-reserve-list" aria-label="Arbitres disponibles à déplacer">
<?php foreach($reserve as $key=>$ref):?><button type="button" class="btn btn-default referee-chip" draggable="true" data-referee-key="<?=h($key)?>" data-source-pool="0"><?=h($ref['name'])?></button><?php endforeach;?>
</div>

<form method="post" action="fred.php?competition=<?=$id?>&amp;tab=arbitres&amp;section=attribution" id="referee-reserve-form"><?=$drawFields?><input type="hidden" name="action" value="move_round_referee"><input type="hidden" name="source_pool" value="0">
<label>Arbitre<select class="form-control" name="referee_key" required><?php foreach($reserve as $key=>$ref):?><option value="<?=h($key)?>" data-destinations="<?=h(json_encode($ref['destinations']))?>"><?=h($ref['name'])?></option><?php endforeach;?></select></label>
<label>Destination<select class="form-control" name="destination_pool" required><?php foreach($generatedPools as $p):?><option value="<?=(int)$p['_record_id']?>">Poule <?=(int)$p['number']?></option><?php endforeach;?></select></label><button class="btn btn-primary">Ajouter</button></form>
<?php endif;?></article>
<form method="post" action="fred.php?competition=<?=$id?>&amp;tab=arbitres&amp;section=attribution" id="referee-drag-form"><?=$drawFields?><input type="hidden" name="action" value="move_round_referee"><input type="hidden" name="source_pool"><input type="hidden" name="destination_pool"><input type="hidden" name="referee_key"><input type="hidden" name="exchange_ref"></form>
<dialog id="clear-referees" class="fred-dialog"><h3>Désattribuer tous les arbitres ?</h3><p>Toutes les affectations d’arbitres de ce tour seront retirées, y compris celles des poules commencées ou terminées. Les scores, pistes et horaires sont conservés.</p><form method="post" action="fred.php?competition=<?=$id?>&amp;tab=arbitres&amp;section=attribution"><?=$drawFields?><button class="btn btn-danger" name="action" value="clear_round_referees">Désattribuer tous les arbitres</button> <button type="button" class="btn btn-default" data-close>Annuler</button></form></dialog>
<?php require __DIR__.'/pool-referees-view.php';?>
</section><script src="fred/assets/pool-ui.js?v=9" defer></script>
