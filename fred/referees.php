<?php
declare(strict_types=1);
const FRED_REFEREE_FIELDS=['last_name'=>'Nom','first_name'=>'Prénom','presence'=>'Présence','sex'=>'Sexe','level'=>'Niveau','birth_date'=>'Date de naissance','licence_fie'=>'Licence FIE','licence_ffe'=>'Licence FFE','club'=>'Club 1','club2'=>'Club 2','league'=>'Ligue 1','league2'=>'Ligue 2','nation'=>'Nation 1','nation2'=>'Nation 2','nation3'=>'Nation 3'];
const FRED_REFEREE_LEVELS=['Inter B','Inter C','National','Formation National','Régional','Formation Régional','Départemental','Formation Départemental'];
function fredXmlRefereeLevel(string $level,string $category): string {
 $level=trim($level);if($level!=='')return $level;
 return ['IA'=>'Inter B','I'=>'Inter B','IB'=>'Inter B','IC'=>'Inter C','C'=>'Inter C','N'=>'National','FN'=>'Formation National','R'=>'Régional','FR'=>'Formation Régional','D'=>'Départemental','FD'=>'Formation Départemental'][mb_strtoupper(trim($category),'UTF-8')]??'';
}
function fredRefereeDefaults(array $p): array {
 if(!isset($p['last_name']))$p['last_name']=$p['name']??'';
 $p=fredFencerDefaults($p);return array_replace(array_fill_keys(array_keys(FRED_REFEREE_FIELDS),''),$p);
}
function fredRefereePost(array $existing=[]): array {
 $p=$existing;foreach(FRED_REFEREE_FIELDS as $key=>$label)$p[$key]=$key==='presence' && !isset($_POST[$key])?'yes':field($key);
 return fredValidateReferee($p);
}
function fredValidateReferee(array $p): array {
 $p=fredRefereeDefaults($p);
 foreach(FRED_REFEREE_FIELDS as $key=>$label){if(!is_string($p[$key]) || mb_strlen(trim($p[$key]))>150)throw new InvalidArgumentException('Champ arbitre invalide.');$p[$key]=trim($p[$key]);}
 if($p['last_name']==='' || $p['first_name']==='')throw new InvalidArgumentException('Le nom et le prénom de l’arbitre sont obligatoires.');
 if(!in_array($p['presence'],['yes','no'],true) || !in_array($p['sex'],['','M','F'],true))throw new InvalidArgumentException('Présence ou sexe invalide.');
 if($p['level']!=='' && !in_array($p['level'],FRED_REFEREE_LEVELS,true))throw new InvalidArgumentException('Choisissez un niveau proposé.');
 $p['birth_date']=fredFencerBirthDate($p['birth_date']);return fredRefereeDefaults($p);
}
