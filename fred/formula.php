<?php
declare(strict_types=1);
const FRED_NATIONAL_SERIES = ['FIE 64','FIE','Serie 1','Serie 2','Serie 3','Serie 4','Serie 5','Serie 6','Serie 7','Serie 8'];
function fredSeriesLabel(string $value): string {return ['FIE 64'=>'FIE dans les 64','FIE'=>'FIE hors 64'][$value]??str_replace('Serie','Série',$value);}
const FRED_FORMULA_MODELS=['m20'=>'Coupe du Monde M20','senior'=>'Coupe du Monde Seniors','national'=>'Circuit national Senior','custom'=>'Autre / formule libre'];
function fredFormulaRound(string $model=''): array {
 return ['label'=>'Tour de poules','kind'=>'qualification','participants'=>'all','series'=>[],'elimination'=>25,'pool_policy'=>'7_6','pool_size'=>7,'touches'=>5,'ranking'=>'current','separation'=>in_array($model,['national','custom'],true)?['nation','club']:['nation']];
}
function fredFormulaPreset(string $model): array {
 if(!isset(FRED_FORMULA_MODELS[$model]))$model='custom';
 $r=fredFormulaRound($model);$r['label']='Tour de poules 1';
 $f=['version'=>2,'model'=>$model,'pool_mode'=>'pools','rounds'=>[$r],'final'=>['enabled'=>true,'touches'=>15,'bronze'=>false,'all_places'=>false,'ranking_source'=>'last_pool','direct_seeding'=>'initial'],'national'=>['target'=>54,'entry_rounds'=>[]],'notes'=>''];
 if($model==='senior'){$f['rounds'][0]['participants']='non_exempt';$f['senior']=['direct64'=>16,'pool64'=>16,'preliminary_slots'=>32,'tie_break'=>'initial_ranking'];}
 if($model==='national'){
  $f['rounds']=[];for($i=1;$i<=4;$i++){$round=fredFormulaRound($model);$round['label']='Tour de poules '.$i;$round['participants']='entry_schedule';$f['rounds'][]=$round;}
  $f['national']['entry_rounds']=['FIE'=>1,'Serie 6'=>1,'Serie 5'=>1,'Serie 4'=>1,'Serie 3'=>2,'Serie 2'=>3,'FIE 64'=>4,'Serie 1'=>4,'Serie 7'=>0,'Serie 8'=>0];
 }
 return $f;
}
function fredFormulaLoad(array $stored): array {
 if(($stored['version']??0)===2 && isset($stored['rounds'],$stored['model'],$stored['final'])){$stored['pool_mode']=$stored['pool_mode']??(count($stored['rounds'])?'pools':'none');$stored['final']['direct_seeding']??='initial';$stored['final']['enabled']=($stored['pool_mode']!=='pools_only');foreach($stored['rounds'] as $i=>&$round)$round['label']='Tour de poules '.($i+1);unset($round);return $stored;}
 $f=fredFormulaPreset('custom');if($stored){$f['rounds'][0]['pool_policy']='fixed';$f['rounds'][0]['pool_size']=(int)($stored['pool_size']??6);$f['rounds'][0]['elimination']=100-(int)($stored['qualified_percent']??100);$f['rounds'][0]['touches']=(int)($stored['pool_touches']??5);$f['final']['touches']=(int)($stored['table_touches']??15);$f['notes']=(string)($stored['notes']??'');}return $f;
}
function fredFormulaEnum($value,array $allowed,string $label): string {
 if(!is_string($value) || !in_array($value,$allowed,true))throw new InvalidArgumentException('Choix invalide : '.$label.'.');return $value;
}
function fredFormulaNumber($value,int $min,int $max,string $label): int {
 if(!is_scalar($value) || filter_var($value,FILTER_VALIDATE_INT)===false || (int)$value<$min || (int)$value>$max)throw new InvalidArgumentException($label.' : nombre attendu entre '.$min.' et '.$max.'.');return (int)$value;
}
function fredValidateFormula(array $raw): array {
 $model=fredFormulaEnum($raw['model']??'',array_keys(FRED_FORMULA_MODELS),'modèle');$f=fredFormulaPreset($model);
 $f['pool_mode']=$model==='custom'?fredFormulaEnum($raw['pool_mode']??'pools',['pools','none','pools_only'],'organisation de la formule'):'pools';
 $rounds=$f['pool_mode']==='none'?[]:($raw['rounds']??null);if(!is_array($rounds) || ($f['pool_mode']!=='none' && count($rounds)<1) || count($rounds)>12)throw new InvalidArgumentException('Prévoyez de 1 à 12 tours de poules ou choisissez le tableau direct sans poules.');
 $rounds=array_values($rounds);$count=count($rounds);
 if(in_array($model,['m20','senior'],true) && $count!==1)throw new InvalidArgumentException('Ce modèle comporte un seul tour de poules.');
 if($model==='national' && $count<2)throw new InvalidArgumentException('Le circuit national nécessite au moins un tour préliminaire et le dernier tour.');
 $out=[];
 foreach($rounds as $i=>$rawRound){
  if(!is_array($rawRound))throw new InvalidArgumentException('Tour de poules invalide.');$r=fredFormulaRound($model);
  $r['label']='Tour de poules '.($i+1);
  if($i===0)$rawRound['kind']='qualification';
  $r['kind']=fredFormulaEnum($rawRound['kind']??'qualification',['qualification','classification'],'type de poules');
  $r['participants']=fredFormulaEnum($rawRound['participants']??'all',['all','remaining','series','remaining_and_series','non_exempt','entry_schedule'],'participants');
  $selected=$rawRound['series']??[];if(!is_array($selected))throw new InvalidArgumentException('Sélection des séries invalide.');foreach($selected as $series)$r['series'][]=fredFormulaEnum($series,['unseeded',...FRED_SERIES],'série');$r['series']=array_values(array_unique($r['series']));
  if($model==='national'){$r['participants']='entry_schedule';$r['kind']='qualification';$r['series']=[];}elseif($model==='senior')$r['participants']='non_exempt';elseif($model==='m20')$r['participants']='all';
  if($model!=='national' && in_array($r['participants'],['entry_schedule','non_exempt'],true) && $model!=='senior')throw new InvalidArgumentException('Ce choix de participants est réservé au modèle correspondant.');
  if(in_array($r['participants'],['series','remaining_and_series'],true) && !$r['series'])throw new InvalidArgumentException('Sélectionnez au moins une série pour le tour '.($i+1).'.');
  if($i===0 && in_array($r['participants'],['remaining','remaining_and_series'],true))throw new InvalidArgumentException('Le premier tour ne peut pas dépendre d’un tour précédent.');
  if($r['kind']==='classification' && $i===0)throw new InvalidArgumentException('Les poules de classement nécessitent un tour précédent.');
  $r['elimination']=fredFormulaPercent($rawRound['elimination']??25);
  $r['pool_policy']=fredFormulaEnum($rawRound['pool_policy']??'7_6',['7_6','fixed'],'taille des poules');$r['pool_size']=fredFormulaNumber($rawRound['pool_size']??7,3,12,'Tireurs par poule');$r['touches']=fredFormulaNumber($rawRound['touches']??5,1,45,'Touches en poule');
  if(in_array($model,['m20','senior'],true))$rawRound['ranking']='current';
  $r['ranking']=fredFormulaEnum($rawRound['ranking']??'current',['current','cumulative'],'classement après poules');
  if($r['ranking']==='cumulative' && ($i===0 || $r['participants']!=='remaining' || (float)$out[$i-1]['elimination']!=0 || $r['kind']==='classification'))throw new InvalidArgumentException('Le cumul nécessite les mêmes tireurs que le tour précédent : sans nouveaux entrants, sans élimination précédente et sans poules de classement.');
  $separation=$rawRound['separation']??[];if(!is_array($separation) || count($separation)>3)throw new InvalidArgumentException('Décalage invalide.');$r['separation']=[];foreach($separation as $value){if($value==='')continue;$value=fredFormulaEnum($value,['club','league','nation'],'décalage');if(in_array($value,$r['separation'],true))throw new InvalidArgumentException('Chaque critère de décalage doit être choisi une seule fois.');$r['separation'][]=$value;}
  $out[]=$r;
 }
 $f['rounds']=$out;
 $final=$f['pool_mode']==='pools_only'?[]:($raw['final']??[]);if(!is_array($final))throw new InvalidArgumentException('Tableau final invalide.');
 $f['final']=['enabled'=>$f['pool_mode']!=='pools_only','touches'=>fredFormulaNumber($final['touches']??15,1,45,'Touches en tableau'),'bronze'=>($final['bronze']??'0')==='1','all_places'=>($final['all_places']??'0')==='1','ranking_source'=>($f['pool_mode']==='none'?'initial':fredFormulaEnum($final['ranking_source']??'last_pool',['last_pool','all_pools'],'classement du tableau'))];
 $f['final']['direct_seeding']=fredFormulaEnum($final['direct_seeding']??'initial',['initial','initial_pairs'],'placement du tableau direct');
 if($f['pool_mode']==='none')$f['final']['ranking_source']='initial';
 if($f['final']['all_places'])$f['final']['bronze']=true;
 if($model!=='custom'){$f['final']['bronze']=false;$f['final']['all_places']=false;}
 if($model==='national'){
  $national=$raw['national']??[];if(!is_array($national))throw new InvalidArgumentException('Circuit national invalide.');$f['national']['target']=fredFormulaNumber($national['target']??54,2,4096,'Nombre visé avant le dernier tour');
  $entries=$national['entry_rounds']??[];if(!is_array($entries))throw new InvalidArgumentException('Entrées progressives invalides.');
  $f['national']['entry_rounds']=[];
  foreach(FRED_NATIONAL_SERIES as $series){$entry=fredFormulaNumber($entries[$series]??0,0,$count,'Tour d’entrée de '.fredSeriesLabel($series));if(in_array($series,['FIE 64','Serie 1'],true) && $entry!==0)$entry=$count;$f['national']['entry_rounds'][$series]=$entry;}
 }
 $notes=$raw['notes']??'';if(!is_string($notes) || mb_strlen($notes)>2000)throw new InvalidArgumentException('Notes trop longues.');$f['notes']=trim($notes);return $f;
}

/** Brouillon d’affichage conservé après erreur ; jamais utilisé pour écrire en base. */
function fredFormulaDraft(array $raw): array {
 $model=is_string($raw['model']??null)&&isset(FRED_FORMULA_MODELS[$raw['model']])?$raw['model']:'custom';$f=fredFormulaPreset($model);
 if(is_array($raw['rounds']??null)){
  $f['rounds']=[];foreach(array_slice(array_values($raw['rounds']),0,12) as $r){if(!is_array($r))continue;$round=fredFormulaRound($model);foreach($round as $key=>$default){if(is_array($default)){if(is_array($r[$key]??null))$round[$key]=array_values(array_filter($r[$key],'is_string'));}elseif(is_scalar($r[$key]??null))$round[$key]=(string)$r[$key];}$f['rounds'][]=$round;}
  if(!$f['rounds'])$f['rounds']=[fredFormulaRound()];
 }
 $f['pool_mode']=$model==='custom' && in_array($raw['pool_mode']??'pools',['none','pools_only'],true)?$raw['pool_mode']:'pools';if($f['pool_mode']==='none')$f['rounds']=[];
 $f['final']['enabled']=$f['pool_mode']!=='pools_only';
 $final=is_array($raw['final']??null)?$raw['final']:[];foreach(['touches','ranking_source','direct_seeding'] as $key)if(is_scalar($final[$key]??null))$f['final'][$key]=(string)$final[$key];foreach(['bronze','all_places'] as $key)$f['final'][$key]=($final[$key]??'0')==='1';
 $national=is_array($raw['national']??null)?$raw['national']:[];if(is_scalar($national['target']??null))$f['national']['target']=(string)$national['target'];
 foreach(is_array($national['entry_rounds']??null)?$national['entry_rounds']:[] as $series=>$entry)if(is_scalar($entry))$f['national']['entry_rounds'][$series]=(string)$entry;
 if(is_string($raw['notes']??null))$f['notes']=mb_substr($raw['notes'],0,2000);return $f;
}

function fredFormulaPercent($value): float {
 if(!is_string($value) && !is_int($value) && !is_float($value))throw new InvalidArgumentException('Pourcentage invalide.');
 $value=str_replace(',','.',trim((string)$value));if(!preg_match('/^\d+(?:\.\d+)?$/D',$value) || !is_finite((float)$value) || (float)$value<0 || (float)$value>100)throw new InvalidArgumentException('Le pourcentage éliminé doit être compris entre 0 et 100 %.');return (float)$value;
}
/** Uniquement les effectifs nécessaires au calcul local ; aucune identité envoyée au navigateur. */
function fredFormulaAttendance(array $records): array {
 $result=['total'=>0,'series'=>[]];foreach($records as $r){if($r['kind']!=='inscrits')continue;$p=fredFencerDefaults(json_decode($r['payload'],true)?:[]);if($p['presence']!=='yes')continue;$result['total']++;$key=$p['series']===''?'unseeded':$p['series'];$result['series'][$key]=($result['series'][$key]??0)+1;}return $result;
}
