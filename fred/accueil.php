<?php
$csrf = '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
function input(string $name,string $label,string $value='',string $type='text',bool $required=true,int $max=150): void { ?>
 <div class="form-group"><label for="<?=h($name)?>"><?=h($label)?></label><input class="form-control" id="<?=h($name)?>" name="<?=h($name)?>" type="<?=h($type)?>" value="<?=h($value)?>" <?= $required?'required':'' ?> <?=in_array($type,['text','email','password'],true)?'maxlength="'.$max.'"':''?>></div>
<?php }
require __DIR__ . '/fields.php';
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Fred — Gestion des compétitions</title><link rel="icon" href="images/favicon.svg"><link rel="stylesheet" href="css/bootstrap.min.css"><link rel="stylesheet" href="fred/assets/fred.css?v=26"></head>
<body class="<?= !$user ? 'fred-auth' : 'fred-app' ?>"><a class="sr-only sr-only-focusable" href="#main">Aller au contenu</a>
<?php if ($user): ?>
<header class="fred-header"><a href="fred.php"><img src="fred/assets/fred-logo-griffonne.png?v=3" width="130" height="65" alt="Fred escrime-info.com"></a><div class="account"><a href="competitions.php">Retour à Greg</a><span><?=h($user['name'])?></span><form method="post"><?=$csrf?><button class="btn btn-default btn-sm" name="action" value="logout">Se déconnecter</button></form></div></header>
<?php endif; ?>
<main id="main" class="container-fluid fred-main">
<?php if (!$user): ?>
<?php require __DIR__ . '/connexion.php'; ?>
<?php else: ?>
<?php if(isset($refereeConfirmation)):require __DIR__.'/referee-confirmation-view.php';endif;?>
<?php if($error):?><div class="alert alert-danger" role="alert"><?=h($error)?></div><?php endif;?>
<?php if($notice):?><div class="alert alert-success" role="status"><?=h($notice)?></div><?php endif;?>
<?php if($dbError):?><div class="alert alert-danger" role="alert">Les données sont momentanément indisponibles.</div>
<?php elseif(!$competition):?>
<?php require __DIR__ . '/dashboard.php'; ?>
<?php else: ?>
<a href="fred.php">← Mes tournois et compétitions</a><h1><?=h($competition['name'])?></h1><p class="text-muted"><?=h($competition['weapon'])?> · <?=h($competition['category'])?> · <?=h($competition['gender'])?> · <?=h(fredDate($competition['competition_date']))?> · <?=h($competition['location'])?></p>
<nav class="tabs-scroll" aria-label="Gestion de la compétition"><ul class="nav nav-tabs"><?php foreach($tabs as $key=>$title):?><li class="<?=$tab===$key?'active':''?>"><a href="fred.php?competition=<?=$id?>&amp;tab=<?=h($key)?>" <?=$tab===$key?'aria-current="page"':''?>><?=h($title)?><?php if(isset($schemas[$key])):?> <span class="badge"><?=count(array_filter($records,static fn($r)=>$r['kind']===$key))?></span><?php endif;?></a></li><?php endforeach;?></ul></nav>
<section class="panel panel-default tab-panel"><div class="panel-heading"><h2><?=h($tabs[$tab])?></h2></div><div class="panel-body">
<?php if($tab==='inscrits'):$statsActive=($_GET['section']??'')==='stats';?>
<nav aria-label="Rubriques des inscrits"><ul class="nav nav-tabs referee-subtabs"><li class="<?=!$statsActive?'active':''?>"><a href="fred.php?competition=<?=$id?>&amp;tab=inscrits" <?=!$statsActive?'aria-current="page"':''?>>Inscrits</a></li><li class="<?=$statsActive?'active':''?>"><a href="fred.php?competition=<?=$id?>&amp;tab=inscrits&amp;section=stats" <?=$statsActive?'aria-current="page"':''?>>Stats</a></li></ul></nav>
<?php endif;?>
<?php if($tab==='inscrits'&&$statsActive):?>
<p><a class="btn btn-default" target="_blank" rel="noopener" href="fred.php?competition=<?=$id?>&amp;tab=inscrits&amp;section=stats&amp;export_stats=1">Imprimer les stats</a></p>
<?php require __DIR__.'/statistics-view.php';?>
<?php elseif($tab==='configuration'):?><form method="post"><?=$csrf?><input type="hidden" name="action" value="configure"><div class="form-grid"><?php competitionFields($competition);?></div><button class="btn btn-primary">Enregistrer la configuration</button></form>
<?php elseif($tab==='formule'):require __DIR__.'/formula-view.php'; ?>
<?php elseif($tab==='inscrits' && $competition['competition_type']==='individual'):require __DIR__.'/fencers-view.php'; ?>
<?php elseif($tab==='arbitres'):require __DIR__.'/referees-tabs-view.php'; ?>
<?php elseif($tab==='pistes'):require __DIR__.'/pistes-view.php'; ?>
<?php elseif($tab==='horaires'):require __DIR__.'/horaires-view.php'; ?>
<?php elseif(isset($schemas[$tab])): $schema=$schemas[$tab];$rows=array_filter($records,static fn($r)=>$r['kind']===$tab); ?>
<?php if(!$rows):?><p>Aucun élément enregistré dans cet onglet.</p><?php else:?><div class="table-responsive"><table class="table table-striped"><thead><tr><?php foreach($schema['fields'] as $label):?><th><?=h($label)?></th><?php endforeach;?><th>Action</th></tr></thead><tbody><?php foreach($rows as $row):$payload=json_decode($row['payload'],true)?:[];?><tr><?php foreach($schema['fields'] as $key=>$label):?><td><?=h($payload[$key]??'')?></td><?php endforeach;?><td><form method="post"><?=$csrf?><input type="hidden" name="record_id" value="<?=(int)$row['id']?>"><button class="btn btn-danger btn-xs" name="action" value="delete" aria-label="Supprimer <?=h(reset($payload))?>">Supprimer</button></form></td></tr><?php endforeach;?></tbody></table></div><?php endif;?>
<hr><h3>Ajouter un élément</h3><form method="post"><?=$csrf?><input type="hidden" name="action" value="add"><div class="form-grid"><?php foreach($schema['fields'] as $key=>$label) input($key,$label,'',$key==='time'?'time':'text',$key===array_key_first($schema['fields']) || $key==='time',$key==='members'?2000:150); ?></div><button class="btn btn-primary">Ajouter</button></form>
<?php elseif($tab==='poules'):require __DIR__.'/pools-view.php'; ?>
<?php elseif($tab==='classement_poules'):require __DIR__.'/pool-ranking-view.php'; ?>
<?php elseif($tab==='tableaux'):require __DIR__.'/next-round-view.php'; ?>
<?php endif;?></div></section>
<?php endif;?>
<?php endif; ?><?php if($user && !$dbError)require __DIR__.'/delete-view.php'; ?></main><script src="fred/assets/fencers.js?v=7" defer></script><script src="fred/assets/ui.js?v=3" defer></script></body></html>
