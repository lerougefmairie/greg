<?php
$rows=array_values(array_filter($records,static fn($r)=>$r['kind']==='inscrits'));
usort($rows,static function($a,$b){$x=json_decode($a['payload'],true)?:[];$y=json_decode($b['payload'],true)?:[];$xr=trim((string)($x['ranking']??''));$yr=trim((string)($y['ranking']??''));if($xr==='' || $yr==='')return $xr===$yr?0:($xr===''?1:-1);return (int)$xr<=>(int)$yr;});
$editingId=filter_var($_GET['edit']??0,FILTER_VALIDATE_INT)?:0;$editing=null;
foreach($rows as $r)if((int)$r['id']===$editingId)$editing=$r;
$values=fredFencerDefaults($editing?json_decode($editing['payload'],true)?:[]:[]);
if($error && in_array($_POST['action']??'',['add','save_fencer'],true))foreach(FRED_FENCER_FIELDS as $key=>$label)if(is_string($_POST[$key]??null))$values[$key]=$_POST[$key];
$visible=array_filter(FRED_FENCER_FIELDS,static function($label,$key)use($rows){foreach($rows as $row){$p=fredFencerDefaults(json_decode($row['payload'],true)?:[]);if(trim((string)($p[$key]??''))!=='')return true;}return false;},ARRAY_FILTER_USE_BOTH);
$female=$competition['gender']==='Dames';$person=$female?'une tireuse':'un tireur';
?>
<div class="fencer-toolbar"><button type="button" class="btn btn-primary btn-lg" data-open="fencer-dialog">＋ Ajouter <?=$person?></button><button type="button" class="btn btn-default" data-open="import-one">Importer <?=$person?> du tournoi</button><button type="button" class="btn btn-default" data-open="import-all">Importer tous les inscrits d’une compétition</button><button type="button" class="btn btn-default" data-open="import-general">Importer depuis la base générale</button><form method="post" action="fred.php?competition=<?=$id?>&amp;tab=inscrits"><?=$csrf?><button class="btn btn-success" name="action" value="all_present">Tous présents</button> <button class="btn btn-warning" name="action" value="all_absent">Tous absents</button></form></div>

<?php require __DIR__.'/people-pdf-buttons.php';?>
<?php if(!$rows):?><p>Aucun tireur inscrit pour le moment.</p><?php else:?>
<div class="table-responsive"><table class="table table-striped fencer-table" data-datatable data-label="<?=$female?'inscrite(s)':'inscrit(s)'?>"><thead><tr><?php foreach($visible as $key=>$label):?><th data-key="<?=h($key)?>"><?=h($label)?></th><?php endforeach;?><th data-no-sort>Actions</th></tr></thead><tbody>
<?php foreach($rows as $row):$p=fredFencerDefaults(json_decode($row['payload'],true)?:[]);?><tr>
<?php foreach($visible as $key=>$label):?><td data-sort="<?=h($p[$key])?>"><?php if($key==='presence'):?><form method="post" action="fred.php?competition=<?=$id?>&amp;tab=inscrits" class="presence-form"><?=$csrf?><input type="hidden" name="action" value="set_presence"><input type="hidden" name="record_id" value="<?=(int)$row['id']?>"><input type="hidden" name="presence" value="<?=$p[$key]==='yes'?'no':'yes'?>"><button class="btn btn-xs <?=$p[$key]==='yes'?'btn-success':'btn-default'?>" aria-label="Changer la présence de <?=h($p['first_name'].' '.$p['last_name'])?>"><?=$p[$key]==='yes'?'Oui':'Non'?></button></form><?php elseif($key==='birth_date'):?><?=h(fredDate((string)$p[$key]))?><?php elseif($key==='sex'):?><?=h(['M'=>'Masculin','F'=>'Féminin'][$p[$key]]??$p[$key])?><?php else:?><?=h($p[$key])?><?php endif;?></td><?php endforeach;?>
<td class="fencer-actions"><a class="btn btn-default btn-xs" href="fred.php?competition=<?=$id?>&amp;tab=inscrits&amp;edit=<?=(int)$row['id']?>#fiche-tireur">Modifier<span class="sr-only"> <?=h($p['first_name'].' '.$p['last_name'])?></span></a><form method="post" action="fred.php?competition=<?=$id?>&amp;tab=inscrits"><?=$csrf?><input type="hidden" name="record_id" value="<?=(int)$row['id']?>"><button class="btn btn-danger btn-xs" name="action" value="delete" aria-label="Supprimer <?=h($p['first_name'].' '.$p['last_name'])?>">Supprimer</button></form></td></tr><?php endforeach;?></tbody></table></div>
<?php endif;?>
<dialog id="fencer-dialog" class="fred-dialog" <?=($editing || ($error && in_array($_POST['action']??'',['add','save_fencer'],true)))?'data-auto-open':''?> aria-label="Fiche tireur"><button type="button" class="dialog-close" data-close aria-label="Fermer">×</button><section id="fiche-tireur"><?php if($error && in_array($_POST['action']??'',['add','save_fencer'],true)):?><div class="alert alert-danger" role="alert"><?=h($error)?></div><?php endif;?><h3><?=$editing?'Modifier le tireur':'Ajouter '.$person?></h3><p class="text-muted">Les champs marqués d’un * sont obligatoires.</p>
<?php if(!empty($values['licence']) && empty($values['licence_ffe']) && empty($values['licence_fie'])):?><p class="text-muted">Ancienne licence conservée : <?=h($values['licence'])?>. Vous pouvez la reporter dans sa rubrique FFE ou FIE.</p><?php endif;?>
<form method="post" action="fred.php?competition=<?=$id?>&amp;tab=inscrits<?=$editing?'&amp;edit='.(int)$editing['id']:''?>">
<?=$csrf?><input type="hidden" name="action" value="<?=$editing?'save_fencer':'add'?>"><?php if($editing):?><input type="hidden" name="record_id" value="<?=(int)$editing['id']?>"><?php endif;?>
<div class="form-grid">
<?php foreach(FRED_FENCER_FIELDS as $key=>$label):$required=in_array($key,['last_name','first_name','sex'],true);$label.=$required?' *':'';?>
<?php if($key==='presence'):?>
<div class="form-group"><label for="presence">Présence</label><select class="form-control" id="presence" name="presence"><option value="yes" <?=$values[$key]==='yes'?'selected':''?>>Oui</option><option value="no" <?=$values[$key]==='no'?'selected':''?>>Non</option></select></div>
<?php elseif($key==='sex'):fredSelect('sex',$label,['M'=>'Masculin','F'=>'Féminin'],(string)$values[$key]);?>
<?php elseif($key==='series'):fredSelect('series',$label,array_combine(FRED_SERIES,array_map('fredSeriesLabel',FRED_SERIES)),(string)$values[$key],false);?>
<?php else:input($key,$label,(string)$values[$key],$key==='birth_date'?'date':'text',$required);endif;?>
<?php endforeach;?></div>
<button class="btn btn-primary"><?=$editing?'Enregistrer le tireur':'Ajouter le tireur'?></button><?php if($editing):?> <a class="btn btn-default" href="fred.php?competition=<?=$id?>&amp;tab=inscrits">Annuler</a><?php endif;?></form></section></dialog><?php require __DIR__.'/fencer-import-view.php'; ?>
