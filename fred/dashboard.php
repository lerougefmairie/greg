<?php $context=$tournament?'&amp;tournament='.(int)$tournament['id']:''; ?>
<?php if($newType!==''): ?>
<a href="fred.php<?= $tournament?'?tournament='.(int)$tournament['id']:'' ?>">← <?= $tournament?'Retour au tournoi':'Mes tournois et compétitions' ?></a>
<section class="panel panel-default creation-panel"><div class="panel-heading"><h1>Nouvelle compétition</h1></div><div class="panel-body">
<nav class="creation-types" aria-label="Mode de création">
<?php foreach(['individual'=>['Individuelle','Une épreuve entre tireurs'],'team'=>['Par équipe','Une épreuve entre équipes'],'xml'=>['À partir d’un XML','Reprendre une épreuve existante']] as $key=>[$label,$subtitle]):?><a class="creation-choice <?=$key===$newType?'is-selected':''?>" href="fred.php?new=<?=h($key)?><?=$context?>" <?=$key===$newType?'aria-current="page"':''?>><strong><?=h($label)?></strong><span><?=h($subtitle)?></span></a><?php endforeach;?></nav>
<?php if($newType==='xml' && !$draft):?>
<form class="xml-upload-form" method="post" enctype="multipart/form-data" action="fred.php?new=xml<?=$context?>">
<?=$csrf?><input type="hidden" name="action" value="preview_xml"><input type="hidden" name="MAX_FILE_SIZE" value="5242880">
<div class="xml-upload-zone"><svg class="xml-upload-icon" width="48" height="48" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M28 5H12a3 3 0 0 0-3 3v32a3 3 0 0 0 3 3h24a3 3 0 0 0 3-3V16L28 5Z M28 5v11h11 M24 35V22m-6 6 6-6 6 6"/></svg><h2>Importer votre fichier XML</h2><p id="xml-help" class="text-muted">Fichier XML, 5 Mo maximum.</p><label class="xml-file-picker" for="xml_file"><span class="btn btn-default">Choisir un fichier XML</span><input id="xml_file" name="xml_file" type="file" accept=".xml,application/xml,text/xml" required aria-describedby="xml-help xml-file-status"></label><p id="xml-file-status" role="status" aria-live="polite">Aucun fichier sélectionné</p></div>
<div class="xml-upload-actions"><button class="btn btn-primary btn-lg">Lire le fichier</button></div><script src="fred/assets/xml-upload.js?v=2" defer></script></form>
<?php else:
 $defaults=$draft['data']??['competition_type'=>$newType];
 if($tournament){$defaults['tournament_id']=$tournament['id'];if(empty($defaults['location']))$defaults['location']=$tournament['location'];if(empty($defaults['competition_date']))$defaults['competition_date']=$tournament['start_date'];}
 if($draft):$counts=array_count_values(array_column($draft['records'],'kind'));?>
<div class="alert alert-info" role="status"><strong>XML prêt à importer : <?=$draft['data']['competition_type']==='team'?'épreuve par équipes':'épreuve individuelle'?>.</strong> <?= (int)($counts['inscrits']??0) ?> inscrit(s) ou équipe(s), <?= (int)($counts['arbitres']??0) ?> arbitre(s). Vérifiez et complétez les informations ci-dessous.</div>
<?php foreach($draft['warnings']??[] as $warning):?><p class="text-muted"><?=h($warning)?></p><?php endforeach;?>
<?php endif;?>
<form method="post" action="fred.php?new=<?=h($newType)?><?=$context?><?= $draft?'&amp;draft='.h($draft['token']):'' ?>">
<?=$csrf?><input type="hidden" name="action" value="create"><input type="hidden" name="creation_mode" value="<?=h($newType)?>">
<?php if($draft):?><input type="hidden" name="import_token" value="<?=h($draft['token'])?>"><?php endif;?>
<?php if($draft)require __DIR__.'/xml-review-view.php';?>
<div class="form-grid"><?php competitionFields($defaults);?></div><button class="btn btn-primary"><?= $draft?'Créer et importer la compétition':'Créer la compétition' ?></button></form>
<?php endif;?></div></section>
<?php elseif($tournament): ?>
<a href="fred.php">← Mes tournois et compétitions</a><div class="page-title"><div><h1><?=h($tournament['name'])?></h1><p class="text-muted"><?=h(fredDate($tournament['start_date']))?> – <?=h(fredDate($tournament['end_date']))?> · <?=h($tournament['location'])?></p></div><a class="btn btn-primary" href="#nouvelle">Ajouter une compétition</a></div>
<section class="panel panel-default"><div class="panel-heading"><h2>Compétitions du tournoi</h2></div><div class="panel-body"><?php competitionList(array_values(array_filter($competitions,static fn($c)=>(int)$c['tournament_id']===(int)$tournament['id'])),$tournaments);?><p class="text-muted">Pour rattacher une compétition existante, ouvrez sa configuration et choisissez ce tournoi.</p></div></section>
<section id="nouvelle" class="panel panel-default"><div class="panel-heading"><h2>Créer une compétition dans ce tournoi</h2></div><div class="panel-body"><nav class="creation-types" aria-label="Choisir le type de compétition"><?php foreach(['individual'=>['Individuelle','Une épreuve entre tireurs'],'team'=>['Par équipe','Une épreuve entre équipes'],'xml'=>['À partir d’un XML','Importer une épreuve existante']] as $key=>[$label,$subtitle]):?><a class="creation-choice" href="fred.php?new=<?=h($key)?>&amp;tournament=<?=(int)$tournament['id']?>"><strong><?=h($label)?></strong><span><?=h($subtitle)?></span><span class="choice-next" aria-hidden="true">→</span></a><?php endforeach;?></nav></div></section>
<section class="panel panel-default"><div class="panel-heading"><h2>Modifier le tournoi</h2></div><div class="panel-body"><form method="post"><?=$csrf?><input type="hidden" name="action" value="save_tournament"><input type="hidden" name="tournament_id" value="<?=(int)$tournament['id']?>"><div class="form-grid"><?php tournamentFields($tournament);?></div><button class="btn btn-primary">Enregistrer le tournoi</button></form></div></section>
<?php else: ?>
<?php require __DIR__.'/dashboard-home.php'; ?>
<?php endif; ?>
