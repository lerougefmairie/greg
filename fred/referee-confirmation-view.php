<?php $refereeReturn=($tab==='arbitres'?'arbitres&amp;section=attribution':'poules'); ?>
<dialog id="referee-conflict-confirmation" class="fred-dialog" aria-labelledby="referee-conflict-title">
<h3 id="referee-conflict-title">Confirmer le conflit d’arbitre</h3>
<p class="text-danger referee-confirmation-reasons"><?=h($refereeConfirmation['message'])?></p>
<p>Voulez-vous enregistrer cette modification malgré ces conflits ?</p>
<form method="post" action="fred.php?competition=<?=$id?>&amp;tab=<?=$refereeReturn?>">
<?=$csrf?><input type="hidden" name="referee_override" value="1">
<?php foreach(['action','draw_token','draw_revision','pool_id','track','start','duration','edit_referees','source_ref','target_ref','pool_referees','source_pool','destination_pool','referee_key','exchange_ref'] as $field):
if(!isset($refereeConfirmation['fields'][$field]))continue;$value=$refereeConfirmation['fields'][$field];
foreach(is_array($value)?$value:[$value] as $item):if(!is_scalar($item))continue;?>
<input type="hidden" name="<?=h($field.(is_array($value)?'[]':''))?>" value="<?=h($item)?>">
<?php endforeach;endforeach;?>
<button class="btn btn-danger">Oui, enregistrer malgré les conflits</button>
<a class="btn btn-default" href="fred.php?competition=<?=$id?>&amp;tab=<?=$refereeReturn?>">Non, annuler</a>
</form></dialog>
