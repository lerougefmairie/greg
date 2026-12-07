<input type="hidden" name="edit_referees" value="1">
<fieldset class="form-group pool-referee-choices"><legend>Arbitres (plusieurs choix possibles)</legend>
<?php $assignedKeys=array_column($pool['referees']??[],'key');foreach($poolRefCatalog as $key=>$ref):
$issues=[...(!$ref['present']?['Absent']:[]),...fredRefereeSeparation($ref,$pool,$drawMeta['criteria'])];
$bookings=array_values(array_filter($poolRefBookings[$key]??[],static fn($booking)=>$booking['id']!==$rid));
$busy=fredRefereeBusy($ref,$pool,$poolRefBookings,[$rid]);$reasons=[...$issues,...array_map(static fn($label)=>'Déjà affecté : '.$label,$busy)];
$slots=array_map(static fn($booking)=>['start'=>$booking['pool']['assignment']['start']??null,'duration'=>$booking['pool']['assignment']['duration']??0,'label'=>$booking['label']],$bookings);
?>
<label class="pool-referee-choice" data-referee-choice data-issues="<?=h(json_encode($issues,JSON_UNESCAPED_UNICODE))?>" data-bookings="<?=h(json_encode($slots,JSON_UNESCAPED_UNICODE))?>">
<input type="checkbox" name="pool_referees[]" value="<?=h($key)?>" <?=in_array($key,$assignedKeys,true)?'checked':''?>>
<span><?=h($ref['name'])?> <span data-referee-reasons class="<?=$reasons?'text-danger':''?>"><?=h($reasons?' — '.implode(' ; ',$reasons):' — Disponible')?></span></span>
</label>
<?php endforeach;?></fieldset>
