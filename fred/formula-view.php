<?php
function fredFormulaInput(string $name,string $label,$value,string $type='number',string $attrs=''): void {static $seq=0;$id='formula-field-'.(++$seq);?>
<div class="form-group"><label for="<?=$id?>"><?=h($label)?></label><input class="form-control" id="<?=$id?>" name="<?=h($name)?>" type="<?=h($type)?>" value="<?=h($value)?>" <?=$attrs?>></div>
<?php }
function fredFormulaSelect(string $name,string $label,array $options,string $value,string $attrs=''): void {static $seq=0;$id='formula-select-'.(++$seq);?>
<div class="form-group"><label for="<?=$id?>"><?=h($label)?></label><select class="form-control" name="<?=h($name)?>" id="<?=$id?>" <?=$attrs?>><?php foreach($options as $key=>$text):?><option value="<?=h($key)?>" <?=$value===(string)$key?'selected':''?>><?=h($text)?></option><?php endforeach;?></select></div>
<?php }
function fredFormulaRoundView(array $r,$index,string $model): void {$prefix='rounds['.$index.']';?>
<article class="formula-round" data-round><div class="formula-round-heading"><h4 data-round-title>Tour de poules <?=is_int($index)?$index+1:''?></h4><?php if(in_array($model,['custom','national'],true)):?><button class="btn btn-default btn-sm" type="button" data-remove-round>Retirer ce tour</button><?php endif;?></div>
<div class="form-grid">
<?php if($model==='custom'){
 ?><div data-round-kind <?=is_int($index)&&$index===0?'hidden':''?>><?php fredFormulaSelect($prefix.'[kind]','Classement des poules',['qualification'=>'Poule classique','classification'=>'Poule de niveau'],is_int($index)&&$index===0?'qualification':$r['kind']);?></div><?php
 fredFormulaSelect($prefix.'[participants]','Participants',['all'=>'Tous les inscrits présents','remaining'=>'Qualifiés du tour précédent','series'=>'Séries sélectionnées uniquement','remaining_and_series'=>'Qualifiés précédents + nouvelles séries'],$r['participants']);
}else{?><input type="hidden" name="<?=h($prefix)?>[kind]" value="qualification"><input type="hidden" name="<?=h($prefix)?>[participants]" value="<?=h($r['participants'])?>"><?php }
fredFormulaInput($prefix.'[elimination]','Éliminés après ce tour (%)',$r['elimination'],'number','required min="0" max="100" step="any" data-elimination');
fredFormulaSelect($prefix.'[pool_policy]','Nombre de tireurs par poule',['7_6'=>'Poules de 7 ou 6','fixed'=>'Personnalisé'],$r['pool_policy'],'data-pool-policy');
fredFormulaInput($prefix.'[pool_size]','Nombre personnalisé de tireurs par poule',$r['pool_size'],'number','required min="3" max="12" data-pool-size');
fredFormulaInput($prefix.'[touches]','Nombre de touches en poule',$r['touches'],'number','required min="1" max="45"');
if(!in_array($model,['m20','senior'],true))fredFormulaSelect($prefix.'[ranking]','Classement après ce tour',['current'=>'Ce tour uniquement','cumulative'=>'Cumul avec le tour précédent (mêmes tireurs)'],$r['ranking']);
?><p class="formula-estimate" data-round-estimate aria-live="polite"></p><p class="formula-distribution" data-pool-distribution aria-live="polite"></p></div>
<?php if($model==='custom'):?><fieldset class="formula-series"><legend>Séries à faire entrer (pour les choix par séries)</legend><?php foreach(['unseeded'=>'Sans série',...array_combine(FRED_SERIES,array_map('fredSeriesLabel',FRED_SERIES))] as $key=>$label):?><label><input type="checkbox" name="<?=h($prefix)?>[series][]" value="<?=h($key)?>" <?=in_array($key,$r['series'],true)?'checked':''?>> <?=h($label)?></label><?php endforeach;?></fieldset><?php endif;?>
<details><summary data-separation-summary>Décalage des poules : <?=h(implode(' → ',array_map(static fn($v)=>['club'=>'Club','league'=>'Ligue','nation'=>'Nation'][$v]??$v,$r['separation']))?:'Aucun')?></summary><p class="text-muted">Choisissez jusqu’à trois critères distincts. « Aucun » désactive ce rang de priorité.</p><div class="form-grid"><?php for($j=0;$j<3;$j++)fredFormulaSelect($prefix.'[separation][]','Priorité '.($j+1),[''=>'Aucun','club'=>'Club','league'=>'Ligue','nation'=>'Nation'],$r['separation'][$j]??'');?></div></details>
</article>
<?php }
$stored=json_decode($competition['settings']??'{}',true)?:[];$formula=fredFormulaLoad($stored);
if(is_string($_GET['preset']??null) && isset(FRED_FORMULA_MODELS[$_GET['preset']]))$formula=fredFormulaPreset($_GET['preset']);
if($error && ($_POST['action']??'')==='formula' && isset($_POST['formula_version'])){
 // Garder la saisie valide après une erreur globale ; conserver aussi le modèle pour guider la correction.
 try{$formula=fredValidateFormula($_POST);}catch(InvalidArgumentException $ignored){$formula=fredFormulaDraft($_POST);}
}
$model=$formula['model'];
?>

<nav class="formula-models" aria-label="Modèles de formule"><?php foreach(FRED_FORMULA_MODELS as $key=>$title):?><a class="<?=$model===$key?'selected':''?>" href="fred.php?competition=<?=$id?>&amp;tab=formule&amp;preset=<?=h($key)?>" <?=$model===$key?'aria-current="true"':''?>><?=h($title)?></a><?php endforeach;?></nav>
<form method="post" id="formula-form" data-model="<?=h($model)?>">
<?=$csrf?><input type="hidden" name="action" value="formula"><input type="hidden" name="formula_version" value="2"><input type="hidden" name="model" value="<?=h($model)?>">
<?php if($model==='custom'):?><section class="formula-section"><?php fredFormulaSelect('pool_mode','Organisation de la formule',['pools'=>'Tours de poules puis tableau','pools_only'=>'Poules uniquement — sans tableau','none'=>'Sans poules — tableau direct'],$formula['pool_mode']??'pools','data-pool-mode');?><p class="text-muted" data-direct-hint>Sans poules, tous les tireurs présents entrent directement dans le tableau.</p></section><?php endif;?>
<?php if($model==='national'):?><section class="formula-section"><h3>Qualification avant le dernier tour</h3><div class="form-grid"><?php fredFormulaInput('national[target]','Nombre de qualifiés visé (hors exemptions)',$formula['national']['target'],'number','required min="2" max="4096" data-national-target');?><div class="form-group"><label>Objectifs habituels</label><div><button class="btn btn-default" type="button" data-target="54">54 tireurs</button> <button class="btn btn-default" type="button" data-target="84">84 tireurs</button> <button class="btn btn-default" type="button" data-target="96">96 tireurs</button></div></div></div>
<p>Un tableau supplémentaire sera prévu uniquement s’il reste trop de tireurs. Si l’effectif est déjà inférieur ou égal à l’objectif, il n’y a pas de tableau de réduction.</p>
<h4>Entrée des séries dans les tours de poules</h4><div class="form-grid">
<?php foreach(FRED_NATIONAL_SERIES as $series):$exempt=in_array($series,['FIE 64','Serie 1'],true);$options=[0=>'En dehors des tours'];if($exempt)$options[count($formula['rounds'])]='Tour '.count($formula['rounds']).' (dernier tour)';else for($i=1;$i<=count($formula['rounds']);$i++)$options[$i]='Tour '.$i;
$entry=(int)($formula['national']['entry_rounds'][$series]??0);if($exempt && $entry>0)$entry=count($formula['rounds']);
fredFormulaSelect('national[entry_rounds]['.$series.']',fredSeriesLabel($series),$options,(string)$entry,$exempt?'data-entry-round data-exempt-entry':'data-entry-round');endforeach;?></div></section><?php endif;?>
<div class="formula-section" data-pools-section><div class="formula-round-heading"><h3>Tours de poules</h3><span id="round-count"></span></div>
<div id="formula-rounds"><?php foreach($formula['rounds'] as $i=>$round)fredFormulaRoundView($round,$i,$model);?></div>
<?php if(in_array($model,['custom','national'],true)):?><button class="btn btn-default" type="button" id="add-round">＋ Ajouter un tour de poules</button><template id="round-template"><?php $r=fredFormulaRound($model);$r['label']='Nouveau tour';$r['participants']=$model==='national'?'entry_schedule':'remaining';fredFormulaRoundView($r,'__INDEX__',$model);?></template><?php endif;?></div>
<section class="formula-section" data-final-section><h3>Tableau final</h3><div class="form-grid"><?php fredFormulaInput('final[touches]','Nombre de touches en tableau',$formula['final']['touches'],'number','required min="1" max="45"');?><div data-pool-ranking><?php fredFormulaSelect('final[ranking_source]','Classement utilisé pour le tableau',['last_pool'=>'Dernier tour de poules','all_pools'=>'Ensemble des tours de poules'],$formula['final']['ranking_source']);?></div><?php if($model==='custom'):?><div data-direct-seeding><?php fredFormulaSelect('final[direct_seeding]','Placement dans le tableau direct',['initial'=>'Selon le classement initial','initial_pairs'=>'Tirage au sort dans chaque paire de rangs (1/2, 3/4…)'],$formula['final']['direct_seeding']??'initial');?><p class="text-muted">Le tirage permute les places à l’intérieur de chaque paire du classement initial. Si l’effectif est impair, le dernier tireur garde sa place.</p></div><?php endif;?></div>
<?php if($model==='custom'):?><label class="formula-check"><input type="checkbox" name="final[bronze]" value="1" <?=$formula['final']['bronze']?'checked':''?>> Tirer le match pour la 3e place</label><label class="formula-check"><input type="checkbox" name="final[all_places]" value="1" <?=$formula['final']['all_places']?'checked':''?>> Tirer toutes les places (inclut la 3e place)</label><?php else:?><p>Sans match pour la 3e place.</p><?php endif;?>
</section>
<input type="hidden" name="notes" value="<?=h($formula['notes'])?>">
<button class="btn btn-primary btn-lg">Enregistrer la formule</button></form>
<script type="application/json" id="formula-attendance-data"><?=json_encode(fredFormulaAttendance($records),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_HEX_APOS)?></script><script src="fred/assets/formula-counts.js?v=2" defer></script><script src="fred/assets/formula.js?v=5" defer></script>
