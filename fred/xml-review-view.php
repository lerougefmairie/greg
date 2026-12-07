<?php $rankLabels=['Classement'=>'Classement','RangInitial'=>'Rang initial'];$rankFields=$draft['ranking_fields']??[]; ?>
<?php if(count($rankFields)>1):?>
<section class="planning-box"><h3>Classement à importer</h3><p>Classement utilise Classement ou, à défaut, Ranking pour chaque participant. Rang initial utilise uniquement la première phase du XML. Une valeur manquante ou égale à zéro restera sans classement.</p>
<select class="form-control" name="xml_ranking" aria-label="Classement à importer" required><option value="">Choisir le classement</option><?php foreach($rankFields as $field):?><option value="<?=h($field)?>" <?=($_POST['xml_ranking']??'')===$field?'selected':''?>><?=h($rankLabels[$field]??$field)?></option><?php endforeach;?></select></section>
<?php endif;?>
<?php if(!empty($draft['ignored_rows'])):?>
<section class="planning-box"><h3>Fiches ignorées (<?=count($draft['ignored_rows'])?>)</h3><p>Ces lignes n’ont ni nom ni prénom. Pour en importer une, cochez « Compléter et importer » et renseignez son identité. Les autres resteront ignorées.</p>
<?php foreach($draft['ignored_rows'] as $index=>$row):$p=$row['payload'];$entered=$_POST['xml_ignored'][$index]??[];if(!is_array($entered))$entered=[];?>
<fieldset class="planning-box"><legend>Ligne <?=$index+1?> · ID <?=h($p['source_id']?:'absent')?></legend>
<p><?=h(implode(' · ',array_filter([$p['club'],$p['league'],$p['nation']])))?></p><p><?php foreach($row['rankings'] as $field=>$rank):?><?=h($rankLabels[$field])?> : <?=h($rank?:'—')?> · <?php endforeach;?></p>
<label><input type="checkbox" name="xml_ignored[<?=$index?>][include]" value="1" <?=($entered['include']??'')==='1'?'checked':''?>> Compléter et importer</label>
<div class="form-grid"><div class="form-group"><label for="xml-last-<?=$index?>">Nom</label><input class="form-control" id="xml-last-<?=$index?>" name="xml_ignored[<?=$index?>][last_name]" maxlength="150" value="<?=h($entered['last_name']??'')?>"></div>
<div class="form-group"><label for="xml-first-<?=$index?>">Prénom</label><input class="form-control" id="xml-first-<?=$index?>" name="xml_ignored[<?=$index?>][first_name]" maxlength="150" value="<?=h($entered['first_name']??'')?>"></div>
<div class="form-group"><label for="xml-sex-<?=$index?>">Sexe</label><select class="form-control" id="xml-sex-<?=$index?>" name="xml_ignored[<?=$index?>][sex]"><?php foreach([''=>'Choisir','M'=>'Masculin','F'=>'Féminin'] as $value=>$label):?><option value="<?=h($value)?>" <?=($entered['sex']??$p['sex'])===$value?'selected':''?>><?=h($label)?></option><?php endforeach;?></select></div></div>
</fieldset><?php endforeach;?></section><?php endif;?>
