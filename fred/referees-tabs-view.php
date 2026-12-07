<?php $refAttribution=($_GET['section']??'')==='attribution'; ?>
<nav aria-label="Rubriques des arbitres"><ul class="nav nav-tabs referee-subtabs">
<li class="<?=!$refAttribution?'active':''?>"><a href="fred.php?competition=<?=$id?>&amp;tab=arbitres" <?=!$refAttribution?'aria-current="page"':''?>>Inscrits</a></li>
<li class="<?=$refAttribution?'active':''?>"><a href="fred.php?competition=<?=$id?>&amp;tab=arbitres&amp;section=attribution" <?=$refAttribution?'aria-current="page"':''?>>Attribution</a></li>
</ul></nav>
<?php
if(!$refAttribution){require __DIR__.'/referees-view.php';return;}
?>
<p><a class="btn btn-default" target="_blank" rel="noopener" href="fred.php?competition=<?=$id?>&amp;tab=arbitres&amp;section=attribution&amp;export_referees=1">Imprimer les affectations</a></p>
<?php
$drawMeta=null;$generatedPools=[];
foreach($records as $record){if($record['kind']==='pool_round')$drawMeta=json_decode($record['payload'],true);elseif($record['kind']==='pool')$generatedPools[]=[...json_decode($record['payload'],true),'_record_id'=>(int)$record['id']];}
usort($generatedPools,static fn($a,$b)=>$a['number']<=>$b['number']);
if(!$drawMeta){?><p>Générez le tour de poules pour attribuer les arbitres.</p><a class="btn btn-default" href="fred.php?competition=<?=$id?>&amp;tab=poules">Aller aux poules</a><?php return;}
$poolRefCatalog=fredPoolRefereeCatalog($pdo,$competition,(int)$user['id']);$poolRefBookings=fredRefereeBookings($pdo,$competition,(int)$user['id']);
require __DIR__.'/referee-review-view.php';
