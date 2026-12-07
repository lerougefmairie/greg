<?php
if($competition && $tab!=='configuration')return;
$deleteCompetition=(bool)$competition;
if($deleteCompetition || ($tournament && $newType==='')):
$title=$deleteCompetition?'Supprimer la compétition':'Supprimer le tournoi';
?>
<div class="delete-zone"><button class="btn btn-danger" type="button" data-open="delete-dialog"><?=h($title)?></button></div>
<dialog id="delete-dialog" class="fred-dialog fred-notification" aria-labelledby="delete-title"><button type="button" class="dialog-close" data-close aria-label="Annuler">×</button><h3 id="delete-title"><?=h($title)?></h3>
<p><?=h($deleteCompetition?$competition['name']:$tournament['name'])?></p>
<p><?=$deleteCompetition?'Cette suppression retirera définitivement les inscriptions, arbitres, pistes, horaires et paramètres de cette compétition.':'Les compétitions du tournoi seront conservées et reclassées hors tournoi.'?></p>
<form method="post" action="fred.php<?=$deleteCompetition?'?competition='.(int)$competition['id']:'?tournament='.(int)$tournament['id']?>"><?=$csrf?><input type="hidden" name="action" value="<?=$deleteCompetition?'delete_competition':'delete_tournament'?>"><?php if(!$deleteCompetition):?><input type="hidden" name="tournament_id" value="<?=(int)$tournament['id']?>"><?php endif;?><button class="btn btn-danger">Confirmer la suppression</button></form></dialog>
<?php endif;?>
