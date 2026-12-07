<?php
$poolPerson=$competition['gender']==='Dames'?'tireuse':'tireur';
$drawMeta=null;$generatedPools=[];
foreach($records as $record){if($record['kind']==='pool_round')$drawMeta=json_decode($record['payload'],true);elseif($record['kind']==='pool')$generatedPools[]=[...json_decode($record['payload'],true),'_record_id'=>(int)$record['id']];}
usort($generatedPools,static fn($a,$b)=>$a['number']<=>$b['number']);
$poolProblem='';try{$poolFormula=fredPoolFormula($competition);}catch(InvalidArgumentException $e){$poolProblem=$e->getMessage();}
?>
<div class="pool-page-heading"><div><h3>Tour de poules <?=(int)($drawMeta['round']??1)?></h3><?php if($drawMeta):?><p class="text-muted"><?= (int)$drawMeta['participants'] ?> <?=h($poolPerson)?>(s) · <?= (int)$drawMeta['pool_count'] ?> poule(s) · <?= (int)$drawMeta['touches'] ?> touches<?php if(!empty($drawMeta['dns_count'])):?> · <?=(int)$drawMeta['dns_count']?> DNS<?php endif;?></p><?php endif;?></div>
<?php if(!$drawMeta && !$poolProblem):?><form method="post" action="fred.php?competition=<?=$id?>&amp;tab=poules"><?=$csrf?><button class="btn btn-primary btn-lg" name="action" value="generate_pools">Générer le premier tour</button></form>
<?php elseif($drawMeta&&(int)($drawMeta['round']??1)===1):?><button type="button" class="btn btn-default" data-open="regenerate-pools">Régénérer le tour</button><?php endif;?></div>
<?php if($poolProblem):?><p class="text-muted"><?=h($poolProblem)?></p><a class="btn btn-default" href="fred.php?competition=<?=$id?>&amp;tab=formule">Configurer la formule</a><?php endif;?>
<?php if(!$drawMeta):?><p>Les tireurs présents admis au premier tour seront répartis selon le classement initial et les critères de décalage enregistrés.</p>
<?php else:
$poolRefCatalog=fredPoolRefereeCatalog($pdo,$competition,(int)$user['id']);$poolRefBookings=fredRefereeBookings($pdo,$competition,(int)$user['id']);
$stale=!hash_equals((string)$drawMeta['signature'],fredPoolSignature($competition,$records));
?>
<?php if($stale):?><div class="pool-stale" role="status"><strong>Le pointage, les inscriptions ou la formule ont changé depuis ce tirage.</strong> Les poules affichées restent celles enregistrées. Régénérez le tour pour appliquer les modifications.</div><?php endif;?>
<p class="text-muted">Tirage enregistré le <?=h((new DateTimeImmutable($drawMeta['generated_at']))->setTimezone(new DateTimeZone('Europe/Paris'))->format('d-m-Y à H:i'))?>. <?= (int)$drawMeta['absent'] ?> absent(s), <?= (int)$drawMeta['excluded_count'] ?> présent(s) hors du premier tour.</p>
<?php if(($drawMeta['composition_method']??'')!=='serpentine_balanced_v3'):?><p class="pool-stale">Ce tirage utilise l’ancien placement. Régénérez le tour pour appliquer le serpentin avec décalage et équilibrage des affiliations.</p><?php endif;?>
<p>Décalage : <?=h(implode(' → ',array_map(static fn($c)=>['club'=>'Club','league'=>'Ligue','nation'=>'Nation'][$c]??$c,$drawMeta['criteria']))?:'Aucun')?></p>
<div class="pool-search-bar"><label for="pool-search">Rechercher un tireur ou une poule</label><div class="pool-search-controls"><input class="form-control" type="search" id="pool-search" placeholder="Nom, prénom ou numéro de poule" autocomplete="off" aria-controls="pool-search-results" aria-describedby="pool-search-status"><button type="button" class="btn btn-default" id="pool-search-reset">Tout afficher</button></div><p id="pool-search-status" role="status" aria-live="polite"></p></div>
<form id="pool-quick-entry" class="pool-quick-entry"><label for="pool-quick-number">Numéro de poule</label><input class="form-control" id="pool-quick-number" type="number" min="1" step="1" required placeholder="N°"><button class="btn btn-primary">Saisir cette poule</button><span id="pool-quick-status" role="status" aria-live="polite"></span>
<span class="pool-unfinished-numbers">Poules non terminées :
<?php $unfinishedPools=array_filter($generatedPools,static fn($pool)=>!fredPoolFinished($pool));foreach($unfinishedPools as $unfinished):?><button type="button" class="btn btn-default btn-sm" data-open="pool-results-<?=(int)$unfinished['_record_id']?>"><?=(int)$unfinished['number']?></button> <?php endforeach;?><?php if(!$unfinishedPools):?>Aucune<?php endif;?></span></form>
<div class="pool-tools"><button type="button" class="btn btn-default" id="pool-warning-toggle" data-competition="<?=$id?>" aria-pressed="false">Masquer les points à vérifier</button><button type="button" class="btn btn-primary" data-open="move-pool-member">Déplacer un<?= $poolPerson==='tireuse'?'e':'' ?> <?=h($poolPerson)?></button><a class="btn btn-info" href="fred.php?competition=<?=$id?>&amp;tab=arbitres&amp;section=attribution">Attribution des arbitres</a></div>
<div class="pool-tools" aria-label="Impression des poules">
<a class="btn btn-default" target="_blank" rel="noopener" href="fred.php?competition=<?=$id?>&amp;tab=poules&amp;export_pools=upcoming">PDF - Poules à venir</a>
<a class="btn btn-default" target="_blank" rel="noopener" href="fred.php?competition=<?=$id?>&amp;tab=poules&amp;export_pools=all">PDF - Toutes les poules</a>
</div>
<div id="pool-search-results" class="pool-grid">
<?php foreach($generatedPools as $pool):
$inactiveCriteria=array_diff($drawMeta['criteria'],fredPoolEffectiveCriteria($pool['members'],$drawMeta['criteria']));
$pool['warnings']=array_values(array_filter($pool['warnings'],static function($warning)use($inactiveCriteria){foreach($inactiveCriteria as $criterion)if(preg_match('/(?:majoritaire |Décalage |pour )'.preg_quote($criterion,'/').'\b/u',$warning))return false;return true;}));
?><article id="pool-<?=(int)$pool['number']?>" class="pool-card<?=fredPoolFinished($pool)?' pool-card-finished':''?>" data-pool-number="<?=(int)$pool['number']?>"><header><h4>Poule <?=(int)$pool['number']?><?php if(fredPoolFinished($pool)):?> <span class="pool-finished-label">Terminée</span><?php endif;?></h4><span><?=count($pool['members'])?> <?=h($poolPerson)?>s</span></header>
<?php $a=$pool['assignment']??null;$waiting=$a?fredTrackWaiting($pdo,$competition,(int)$user['id'],$pool['_record_id'],$a):[]; ?>
<div class="pool-assignment"><strong><?=h($a?'Piste '.$a['track'].' · '.fredDateTime($a['start']):'Piste et horaire à définir')?></strong><button type="button" class="btn btn-default btn-sm" data-open="assign-pool-<?=(int)$pool['_record_id']?>">Modifier</button>
<a class="btn btn-default btn-sm" target="_blank" rel="noopener" href="fred.php?competition=<?=$id?>&amp;tab=poules&amp;export_pools=single&amp;pool_id=<?=(int)$pool['_record_id']?>">Imprimer cette poule</a>
<span class="pool-assigned-referees"><?=h(implode(', ',array_column($pool['referees']??[],'name'))?:'Arbitres à attribuer')?></span>
<?php if(isset($pool['referee_target']) && count($pool['referees']??[])<(int)$pool['referee_target']):?><p class="referee-impossible" role="alert">Attribution impossible : <?=count($pool['referees']??[])?> / <?=(int)$pool['referee_target']?> arbitres. <button type="button" class="btn btn-danger btn-xs" data-open="assign-pool-<?=(int)$pool['_record_id']?>">Choisir à la main</button></p><?php endif;?>
<?php if($waiting && !fredPoolFinished($pool)):?><p class="pool-waiting">En attente des résultats : <?=h(implode(', ',$waiting))?></p><?php endif;?></div>
<div class="table-responsive"><table class="table table-striped"><thead><tr><th>N°</th><th><?=h(ucfirst($poolPerson))?></th><th>Cl. initial</th><th>Club</th><th>Ligue</th><th>Nation</th><th>Statut</th></tr></thead><tbody>
<?php foreach($pool['members'] as $position=>$member):?><tr data-pool-member="<?=h($member['last_name'].' '.$member['first_name'])?>"><td><?=$position+1?></td><td><?=h($member['last_name'].' '.$member['first_name'])?></td><td><?=h($member['ranking'])?></td><td><?=h($member['club'])?></td><td><?=h($member['league'])?></td><td><?=h($member['nation'])?></td><td><?php $memberStatus=$pool['member_statuses'][$member['record_id']]??'';if($memberStatus!==''):?><?=h($memberStatus)?><?php elseif(empty($pool['results']) && empty($pool['results_started'])):?><button type="button" class="btn btn-default btn-xs" data-open="dns-member" data-dns-member="<?=(int)$member['record_id']?>">DNS</button><?php else:?>OK<?php endif;?></td></tr><?php endforeach;?></tbody></table></div>
<?php if(!empty($pool['dns_members'])):?><div class="pool-dns-list"><strong>DNS — Absent</strong><ul><?php foreach($pool['dns_members'] as $dns):?><li><?=h($dns['last_name'].' '.$dns['first_name'])?> <span class="label label-default">DNS</span> <?php if(empty($pool['results'])):?><button type="button" class="btn btn-default btn-xs" data-open="reinstate-dns" data-reinstate-member="<?=(int)$dns['record_id']?>">Réintégrer</button><?php endif;?></li><?php endforeach;?></ul></div><?php endif;?>
<?php if($pool['warnings']):?><details class="pool-conflicts"><summary>Points à vérifier (<?=count($pool['warnings'])?>)</summary><ul><?php foreach($pool['warnings'] as $warning):?><li><?=h($warning)?></li><?php endforeach;?></ul></details><?php endif;?>
<details class="pool-matches"><summary>Ordre des matchs (<?=count($pool['matches'])?>)</summary>
<ol><?php foreach($pool['matches'] as [$a,$b]):$pa=$pool['members'][$a-1];$pb=$pool['members'][$b-1];?><li><span class="pool-match-numbers"><?=$a?> – <?=$b?></span> <?=h($pa['last_name'].' '.$pa['first_name'])?> <span class="text-muted">contre</span> <?=h($pb['last_name'].' '.$pb['first_name'])?></li><?php endforeach;?></ol></details>
<?php require __DIR__.'/pool-results-view.php'; ?>
</article><?php endforeach;?></div>
<dialog id="regenerate-pools" class="fred-dialog fred-notification" aria-labelledby="regenerate-title"><button type="button" class="dialog-close" data-close aria-label="Annuler">×</button><h3 id="regenerate-title">Régénérer le premier tour ?</h3><p>Le tirage, les affectations de pistes et horaires et l’ordre des matchs enregistrés seront remplacés à partir du pointage et de la formule actuels.</p>
<form method="post" action="fred.php?competition=<?=$id?>&amp;tab=poules"><?=$csrf?><input type="hidden" name="action" value="regenerate_pools"><input type="hidden" name="draw_token" value="<?=h($drawMeta['token'])?>"><input type="hidden" name="draw_revision" value="<?=(int)($drawMeta['revision']??0)?>"><button class="btn btn-danger">Confirmer le nouveau tirage</button></form></dialog>
<?php require __DIR__.'/pool-edit-view.php'; require __DIR__.'/dns-view.php'; ?>
<?php endif;?>

<script src="fred/assets/pool-search.js?v=1" defer></script>
<script src="fred/assets/pool-ui.js?v=8" defer></script>
<script src="fred/assets/pool-scores.js?v=3" defer></script>
