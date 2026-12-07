<?php
$bracket=null;foreach($records as $record)if($record['kind']==='bracket')$bracket=fredReadBracket(json_decode($record['payload'],true));
if(!$bracket):?>
<p>Créez le tour suivant depuis le classement des poules, une fois tous les résultats et départages enregistrés.</p><a class="btn btn-primary" href="fred.php?competition=<?=$id?>&amp;tab=classement_poules">Classement Poules</a>
<?php else:$rootBracket=$bracket;foreach(['main'=>$rootBracket]+($rootBracket['placements']??[]) as $bracketGroup=>$bracket):?>
<h3><?= $bracketGroup==='main'?'Tableau principal':'Classement - places '.(int)$bracket['first_place'] ?> - Tableau de <?=$bracket['size']?> - <?=(int)$bracket['touches']?> touches</h3>
<div class="fred-bracket" aria-label="Tableau des rencontres">
<?php foreach($bracket['rounds'] as $ri=>$matches):$size=$bracket['size']/(2**$ri);?><section class="bracket-round"><h4><?=$size===2?'Finale':($size===4?'Demi-finales':'Tableau de '.$size)?></h4><div class="bracket-matches">
<?php foreach($matches as $mi=>$match):?><article class="bracket-match"><strong>Rencontre <?=$mi+1?></strong>
<?php foreach(['a','b'] as $side):$p=$match[$side];?><p class="<?=isset($p['record_id'])&&($match['winner']['record_id']??0)===$p['record_id']?'bracket-winner':''?>"><?=h($p?$p['last_name'].' '.$p['first_name']:($ri===0?'Exempt':'Vainqueur rencontre '.($mi*2+($side==='a'?1:2)).' du tour précédent'))?><?php if(isset($match['score_'.$side])):?> <b><?=(int)$match['score_'.$side]?></b><?php endif;?></p><?php endforeach;?>
<?php if($match['bye']):?><span class="text-muted">Exemption</span><?php elseif($match['a']&&$match['b']):?>
<form method="post" action="fred.php?competition=<?=$id?>&amp;tab=tableaux"><?=$csrf?><input type="hidden" name="action" value="save_bracket_score"><input type="hidden" name="bracket_revision" value="<?=(int)$rootBracket['revision']?>"><input type="hidden" name="bracket_group" value="<?=h($bracketGroup)?>"><input type="hidden" name="bracket_round" value="<?=$ri?>"><input type="hidden" name="bracket_match" value="<?=$mi?>">
<label>Score 1 <input type="number" name="score_a" min="0" max="<?=(int)$bracket['touches']?>" value="<?=isset($match['score_a'])?(int)$match['score_a']:''?>" required></label><label>Score 2 <input type="number" name="score_b" min="0" max="<?=(int)$bracket['touches']?>" value="<?=isset($match['score_b'])?(int)$match['score_b']:''?>" required></label><button class="btn btn-primary btn-sm">Enregistrer</button></form>
<?php endif;?></article><?php endforeach;?></div></section><?php endforeach;?>
</div>
<?php $last=$bracket['rounds'][count($bracket['rounds'])-1][0]['winner'];if($last):?><p class="alert alert-success">Vainqueur : <?=h($last['last_name'].' '.$last['first_name'])?></p><?php endif;?>
<?php endforeach;endif;?>
