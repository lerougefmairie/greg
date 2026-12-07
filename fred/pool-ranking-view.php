<?php $ranking=fredPoolRanking($records); ?>
<section id="pool-ranking-live"><h3>Classement Poules - tour <?=(int)($ranking['meta']['round']??1)?></h3>
<?php if(!$ranking['meta']):?><p>Générez les poules pour afficher le classement.</p><?php else:?>
<p><strong><?=$ranking['complete']?'Classement complet':'Classement provisoire'?></strong> - <?=$ranking['played']?> / <?=$ranking['total']?> matchs saisis - <?=$ranking['quota']?> place(s) qualificative(s).</p>
<p>Tri : rapport victoires / matchs, indice TD - TR, puis touches données. Les ex aequo conservent la même place. Le nombre de qualifiés est arrondi à l’entier supérieur.</p>
<?php if(!$ranking['complete']):?><p class="text-muted">Pourcentages estimés sur 200 simulations des matchs restants, selon les victoires déjà saisies. Ils ne garantissent pas le résultat. Actualisation automatique toutes les 20 secondes.</p><?php elseif($ranking['ties']):?><p class="alert alert-warning">Ex aequo à la limite de qualification : un départage est nécessaire avant le tour suivant.</p><?php endif;?>
<?php $rankMeta=$ranking['meta'];if($ranking['complete']&&$ranking['ties']):?>
<form method="post" action="fred.php?competition=<?=$id?>&amp;tab=classement_poules"><?=$csrf?><input type="hidden" name="action" value="resolve_pool_tie"><input type="hidden" name="draw_token" value="<?=h($rankMeta['token'])?>"><input type="hidden" name="draw_revision" value="<?=(int)($rankMeta['revision']??0)?>">
<fieldset><legend>Départage : choisir <?=$ranking['tie_needed']?> qualifié(s)</legend><p>Cochez les gagnants du barrage ou du départage effectué sur place.</p>
<?php foreach($ranking['tie_rows'] as $r):?><label class="checkbox"><input type="checkbox" name="tie_qualified[]" value="<?=(int)$r['record_id']?>"><?=h($r['last_name'].' '.$r['first_name'])?></label><?php endforeach;?></fieldset><button class="btn btn-primary">Enregistrer les gagnants du départage</button></form>
<?php endif;?>
<a class="btn btn-default" target="_blank" rel="noopener" href="fred.php?competition=<?=$id?>&amp;tab=classement_poules&amp;export_ranking=1">Imprimer le classement PDF</a>
<?php if($ranking['complete']&&!$ranking['ties']):?><?php if(!empty($rankMeta['advanced'])):?><a class="btn btn-primary" href="fred.php?competition=<?=$id?>&amp;tab=tableaux">Ouvrir le tableau</a><?php elseif(isset($rankMeta['formula']['rounds'][(int)($rankMeta['round']??1)])||!empty($rankMeta['formula']['final']['enabled'])):?>
<form method="post" action="fred.php?competition=<?=$id?>&amp;tab=classement_poules" style="display:inline"><?=$csrf?><input type="hidden" name="action" value="create_next_round"><input type="hidden" name="draw_token" value="<?=h($rankMeta['token'])?>"><input type="hidden" name="draw_revision" value="<?=(int)($rankMeta['revision']??0)?>"><button class="btn btn-primary">Créer le tour suivant</button></form><?php endif;?><?php endif;?>
<div class="table-responsive"><?=fredPoolRankingTable($ranking)?></div><?php endif;?></section>
<script src="fred/assets/pool-ranking.js?v=2" defer></script>
