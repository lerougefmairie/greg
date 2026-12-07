<?php
require_once __DIR__.'/dates.php';
function fredSelect(string $name,string $label,array $options,string $value='',bool $required=true): void { ?>
<div class="form-group"><label for="<?=h($name)?>"><?=h($label)?></label><select class="form-control" id="<?=h($name)?>" name="<?=h($name)?>" <?=$required?'required':''?>>
<option value=""><?= $required ? 'Choisir…' : ($name==='tournament_id'?'Hors tournoi':'Non renseigné') ?></option>
<?php foreach($options as $key=>$text):?><option value="<?=h($key)?>" <?=$value===(string)$key?'selected':''?>><?=h($text)?></option><?php endforeach;?></select></div>
<?php }
function competitionFields(array $c=[]): void {
 global $tournaments,$error;
 if($error && in_array($_POST['action']??'',['create','configure'],true)) foreach(['name','location','organizer','competition_date','weapon','category','gender','tournament_id'] as $key) if(is_string($_POST[$key]??null)) $c[$key]=$_POST[$key];
 input('name','Nom de la compétition',$c['name']??'');input('location','Lieu',$c['location']??'','text',false);input('organizer','Organisateur',$c['organizer']??'','text',false);
 $weapons=array_combine(['Épée','Fleuret','Sabre'],['Épée','Fleuret','Sabre']);fredSelect('weapon','Arme',$weapons,$c['weapon']??'');
 $categories=array_combine(FRED_CATEGORIES,FRED_CATEGORIES);if(!empty($c['category']) && !isset($categories[$c['category']])) $categories[$c['category']]=$c['category'];
 fredSelect('category','Catégorie',$categories,$c['category']??'');fredSelect('gender','Sexe',['Hommes'=>'Hommes','Dames'=>'Dames','Mixte'=>'Mixte'],$c['gender']??'');
 input('competition_date','Date',$c['competition_date']??'','date');
 $options=[];foreach($tournaments as $t)$options[$t['id']]=$t['name'].' · '.fredDate($t['start_date']).' – '.fredDate($t['end_date']);
 fredSelect('tournament_id','Tournoi (facultatif)',$options,(string)($c['tournament_id']??''),false);
}

function tournamentFields(array $t=[]): void {
 global $error;
 if($error && in_array($_POST['action']??'',['create_tournament','save_tournament'],true)) foreach(['name','start_date','end_date','location'] as $key) if(is_string($_POST[$key]??null)) $t[$key]=$_POST[$key];
 input('name','Nom du tournoi',$t['name']??'');input('location','Lieu',$t['location']??'');input('start_date','Du',$t['start_date']??'','date');input('end_date','Au',$t['end_date']??'','date');
}
function competitionList(array $items,array $tournaments): void {
 $names=array_column($tournaments,'name','id');
 if(!$items){echo '<p class="text-muted">Aucune compétition pour le moment.</p>';return;}
 ?>
 <div class="table-responsive"><table class="table table-striped" data-datatable data-label="compétition(s)"><thead><tr><th>Compétition</th><th>Type</th><th>Date</th><th>Lieu</th><th>Arme / catégorie / sexe</th><th>Tournoi</th><th data-no-sort>Actions</th></tr></thead><tbody>
 <?php foreach($items as $c):?><tr><td><?=h($c['name'])?></td><td><?=$c['competition_type']==='team'?'Par équipe':'Individuelle'?></td><td data-sort="<?=h($c['competition_date'])?>"><?=h(fredDate($c['competition_date']))?></td><td><?=h($c['location'])?></td><td><?=h($c['weapon'].' · '.$c['category'].' · '.$c['gender'])?></td><td><?php if($c['tournament_id']!==null && isset($names[$c['tournament_id']])):?><a href="fred.php?tournament=<?=(int)$c['tournament_id']?>"><?=h($names[$c['tournament_id']])?></a><?php else:?>Hors tournoi<?php endif;?></td><td><a class="btn btn-default btn-sm" href="fred.php?competition=<?=(int)$c['id']?>">Gérer<span class="sr-only"> <?=h($c['name'])?></span></a></td></tr><?php endforeach;?></tbody></table></div>
 <?php
}
