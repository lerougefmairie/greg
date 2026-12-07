<?php
$rid=(int)$pool['_record_id'];$limit=(int)$drawMeta['touches'];$cells=[];$activeMatches=fredPoolActiveMatches($pool);
foreach($activeMatches as [$left,$right]){
 $key=$left.'-'.$right;$score=$pool['results'][$key]??[];
 foreach([[$left,$right,'score_a','score_b'],[$right,$left,'score_b','score_a']] as [$row,$col,$side,$other]){
  $value='';if(isset($score[$side],$score[$other]))$value=(($score[$side]>$score[$other]) || ($score[$side]===$score[$other] && ($score['winner']??'')===($side==='score_a'?'a':'b')))?'V'.$score[$side]:'D'.$score[$side];
  if(($_POST['action']??'')==='save_pool_results' && (string)($_POST['pool_id']??'')===(string)$rid && is_string($_POST['scores'][$key][$side]??null))$value=$_POST['scores'][$key][$side];
  $cells[$row][$col]=['key'=>$key,'side'=>$side,'value'=>$value];
 }
}
?>
<div class="pool-results"><button type="button" class="btn btn-primary" data-open="pool-results-<?=$rid?>">Saisir les résultats</button> <span><?=count($pool['results']??[])?> / <?=count($activeMatches)?> matchs<?=fredPoolFinished($pool)?' · Terminée':''?></span></div>
<dialog id="pool-results-<?=$rid?>" class="fred-dialog pool-results-dialog" <?=filter_var($_GET['open_pool']??0,FILTER_VALIDATE_INT)===$rid?'data-auto-open':''?> aria-labelledby="pool-results-title-<?=$rid?>"><button type="button" class="dialog-close" data-close aria-label="Fermer">&times;</button><h3 id="pool-results-title-<?=$rid?>">Tour 1 · Poule <?=(int)$pool['number']?> · Résultats</h3>
<?php if($pool['matches']):?>
<form method="post" action="fred.php?competition=<?=$id?>&amp;tab=poules" data-score-grid data-limit="<?=$limit?>" data-size="<?=count($pool['members'])?>">
<?=$csrf?><input type="hidden" name="action" value="save_pool_results"><input type="hidden" name="pool_id" value="<?=$rid?>"><input type="hidden" name="draw_token" value="<?=h($drawMeta['token'])?>"><input type="hidden" name="draw_revision" value="<?=(int)($drawMeta['revision']??0)?>">
<div class="pool-matrix-scroll"><table class="pool-score-table"><caption class="sr-only">Résultats de la poule <?=(int)$pool['number']?>. Chaque ligne indique le score du tireur contre le numéro en colonne.</caption><thead><tr><th scope="col">N°</th><th scope="col">Nation</th><th scope="col">Nom</th><th scope="col">Prénom</th><th scope="col">Club</th><th scope="col">Statut</th>
<?php foreach($pool['members'] as $col=>$member):?><th scope="col" title="<?=h($member['last_name'].' '.$member['first_name'])?>"><?=$col+1?></th><?php endforeach;?>
<th scope="col" title="Victoires / matchs joués">V/M</th><th scope="col" title="Touches données">TD</th><th scope="col" title="Touches reçues">TR</th><th scope="col" title="Indice : TD moins TR">Ind.</th><th scope="col" title="Place dans la poule">Pl.</th></tr></thead><tbody>
<?php foreach($pool['members'] as $index=>$member):$row=$index+1;$memberStatus=$pool['member_statuses'][$member['record_id']]??'';?><tr><th scope="row"><?=$row?></th><td><?=h($member['nation'])?></td><td><?=h($member['last_name'])?></td><td><?=h($member['first_name'])?></td><td><?=h($member['club'])?></td><td><button type="button" class="btn btn-default btn-xs" data-open="pool-status-<?=$rid?>-<?=(int)$member['record_id']?>"><?=h($memberStatus?:'Statut')?></button></td>
<?php foreach($pool['members'] as $j=>$opponent):$col=$j+1;?>
<?php if($row===$col):?><td class="pool-score-diagonal" aria-label="Sans rencontre contre soi-même"></td>
<?php elseif($memberStatus!=='' || !empty($pool['member_statuses'][$opponent['record_id']])):?><td class="pool-score-unavailable"><?=h($memberStatus?:$pool['member_statuses'][$opponent['record_id']])?></td>
<?php elseif(isset($cells[$row][$col])):$cell=$cells[$row][$col];?><td class="pool-score-cell"><input type="text" maxlength="4" autocomplete="off" spellcheck="false" class="pool-score-input" name="scores[<?=h($cell['key'])?>][<?=$cell['side']?>]" value="<?=h($cell['value'])?>" data-row="<?=$row?>" data-col="<?=$col?>" data-match="<?=h($cell['key'])?>" data-side="<?=$cell['side']?>" aria-label="<?=h($member['last_name'].' '.$member['first_name'].' contre '.$opponent['last_name'].' '.$opponent['first_name'])?>"></td>
<?php else:?><td>—</td><?php endif;?><?php endforeach;?>
<?php foreach(['ratio','td','tr','index','place'] as $stat):?><td class="pool-stat pool-stat-<?=$stat?>" data-excluded="<?=$memberStatus!==''?'1':'0'?>" data-stat="<?=$stat?>" data-member="<?=$row?>">—</td><?php endforeach;?></tr><?php endforeach;?></tbody></table></div>
<p class="pool-score-status" role="status" aria-live="polite"></p><ul class="pool-score-errors" aria-live="polite"></ul>
<div class="pool-score-actions"><button class="btn btn-primary">Enregistrer les résultats</button><button type="button" class="btn btn-default" data-close>Fermer</button></div>
</form><?php else:?><p>Aucun match à saisir.</p><?php endif;?></dialog>
<?php foreach($pool['members'] as $member):$mid=(int)$member['record_id'];$status=$pool['member_statuses'][$mid]??'';?>
<dialog id="pool-status-<?=$rid?>-<?=$mid?>" class="fred-dialog" aria-labelledby="pool-status-title-<?=$rid?>-<?=$mid?>"><button type="button" class="dialog-close" data-close aria-label="Fermer">&times;</button><h3 id="pool-status-title-<?=$rid?>-<?=$mid?>">Statut de <?=h($member['last_name'].' '.$member['first_name'])?></h3>
<form method="post" action="fred.php?competition=<?=$id?>&amp;tab=poules">
<?=$csrf?><input type="hidden" name="action" value="set_pool_status"><input type="hidden" name="pool_id" value="<?=$rid?>"><input type="hidden" name="member_id" value="<?=$mid?>"><input type="hidden" name="draw_token" value="<?=h($drawMeta['token'])?>"><input type="hidden" name="draw_revision" value="<?=(int)($drawMeta['revision']??0)?>">
<div class="form-group"><label for="member-status-<?=$rid?>-<?=$mid?>">Statut dans cette poule</label><select class="form-control" id="member-status-<?=$rid?>-<?=$mid?>" name="member_status"><?php foreach([''=>'Actif','MED'=>'MED — Abandon pour raison médicale','DNF'=>'DNF — Abandon pour raison technique','E'=>'E — Exclusion pour raison disciplinaire'] as $code=>$label):?><option value="<?=h($code)?>" <?=$status===$code?'selected':''?>><?=h($label)?></option><?php endforeach;?></select></div>
<button class="btn btn-primary">Confirmer le statut</button> <button type="button" class="btn btn-default" data-close>Annuler</button></form></dialog>
<?php endforeach;?>
