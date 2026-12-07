<?php
declare(strict_types=1);
const FRED_SERIES = ['Serie 1','Serie 2','Serie 3','Serie 4','Serie 5','Serie 6','Serie 7','Serie 8','Club 1','Club 2','Club 3','Club 4','FIE 64','FIE'];
const FRED_FENCER_FIELDS = ['last_name'=>'Nom','first_name'=>'Prénom','presence'=>'Présence','ranking'=>'Classement initial','points'=>'Points','series'=>'Série','club'=>'Club','league'=>'Ligue','nation'=>'Nation','birth_date'=>'Date de naissance','licence_ffe'=>'Licence FFE','licence_fie'=>'Licence FIE','sex'=>'Sexe'];
/** Répare uniquement les séquences d’accents UTF-8 relues comme du Latin-1/CP1252. */
function fredRepairAccents(string $value): string {
 static $map=null;
 if($map===null){$map=[];
  foreach(mb_str_split('ÀÁÂÃÄÅÆÇÈÉÊËÌÍÎÏÐÑÒÓÔÕÖØÙÚÛÜÝÞßàáâãäåæçèéêëìíîïðñòóôõöøùúûüýþÿŒœŸ') as $letter){
   foreach(['Windows-1252','ISO-8859-1'] as $encoding){
    $broken=mb_convert_encoding($letter,'UTF-8',$encoding);$map[$broken]=$letter;
    $map[mb_convert_encoding($broken,'UTF-8',$encoding)]=$letter;
    // Une ancienne mise en casse a pu transformer le marqueur Ã en ã.
    if(mb_substr($broken,0,1)==='Ã')$map['ã'.mb_substr($broken,1)]=$letter;
   }
  }
 }
 for($i=0;$i<3;$i++){$fixed=strtr($value,$map);if($fixed===$value)break;$value=$fixed;}
 return $value;
}
function fredFencerBirthDate(string $value): string {
 if($value==='')return '';
 foreach(['!Y-m-d','!d.m.Y','!d/m/Y'] as $format){
  $date=DateTimeImmutable::createFromFormat($format,$value);
  if($date && $date->format(substr($format,1))===$value){
   if($date->format('Y-m-d')>(new DateTimeImmutable('today',new DateTimeZone('Europe/Paris')))->format('Y-m-d'))throw new InvalidArgumentException('La date de naissance ne peut pas être dans le futur.');
   return $date->format('Y-m-d');
  }
 }
 throw new InvalidArgumentException('Date de naissance invalide.');
}
/** Compatibilité en lecture avec les fiches déjà enregistrées, sans écriture automatique. */
function fredFencerDefaults(array $payload): array {
 $p=array_replace(array_fill_keys(array_keys(FRED_FENCER_FIELDS),''),['presence'=>'yes'],$payload);
 foreach($p as $key=>$value)if(is_string($value))$p[$key]=fredRepairAccents($value);
 $p['last_name']=mb_strtoupper(trim((string)$p['last_name']),'UTF-8');
 $p['first_name']=mb_convert_case(trim((string)$p['first_name']),MB_CASE_TITLE,'UTF-8');
 $p['presence']=in_array($p['presence'],['no','non','0',false],true)?'no':'yes';
 $p['sex']=['Hommes'=>'M','Masculin'=>'M','Dames'=>'F','Féminin'=>'F'][$p['sex']]??$p['sex'];
 try{$p['birth_date']=fredFencerBirthDate((string)$p['birth_date']);}catch(InvalidArgumentException $e){}
 return $p;
}
/** Même validation pour la saisie manuelle et les nouvelles importations XML. */
function fredValidateFencer(array $payload): array {
 $p=fredFencerDefaults($payload);
 foreach(FRED_FENCER_FIELDS as $key=>$label){
  if(!is_string($p[$key]) || mb_strlen(trim($p[$key]))>150)throw new InvalidArgumentException('Champ tireur invalide : '.$label.'.');
  $p[$key]=trim($p[$key]);
 }
 foreach(['last_name','first_name','sex'] as $key)if($p[$key]==='')throw new InvalidArgumentException('Le nom, le prénom et le sexe du tireur sont obligatoires.');
 if(!in_array($p['sex'],['M','F'],true))throw new InvalidArgumentException('Sélectionnez le sexe du tireur.');
 $presence=$payload['presence']??'yes';if(!in_array($presence,['yes','no'],true))throw new InvalidArgumentException('Présence invalide : choisissez Oui ou Non.');$p['presence']=$presence;
 if($p['ranking']!=='' && (!ctype_digit($p['ranking']) || (int)$p['ranking']<1))throw new InvalidArgumentException('Le classement initial doit être un entier positif.');
 if($p['series']!=='' && !in_array($p['series'],FRED_SERIES,true))throw new InvalidArgumentException('Série invalide.');
 $p['points']=str_replace(',', '.', $p['points']);if($p['points']!=='' && !preg_match('/^\d+(?:\.\d+)?$/D',$p['points']))throw new InvalidArgumentException('Les points doivent être un nombre positif ou nul.');
 $p['birth_date']=fredFencerBirthDate($p['birth_date']);
 return $p;
}
function fredFencerPost(array $existing=[]): array {
 $p=$existing;
 foreach(FRED_FENCER_FIELDS as $key=>$label)$p[$key]=$key==='presence' && !isset($_POST[$key])?'yes':field($key);
 return fredValidateFencer($p);
}
