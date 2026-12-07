<?php
declare(strict_types=1);
require dirname(__DIR__).'/domain.php';
function accentCheck(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo 'OK '.$label.PHP_EOL;}
foreach(['Médéric','MÃ©dÃ©ric','Mã©dã©ric','MÃƒÂ©dÃƒÂ©ric'] as $name){
 $p=fredRefereeDefaults(['first_name'=>$name]);accentCheck($p['first_name']==='Médéric','Prénom corrigé sans double conversion');
}
foreach(['François','BOUCHES-DU-RHÔNE','João','Ã','Â','Élodie','Œuvre'] as $text)accentCheck(fredRepairAccents($text)===$text,'Texte valide conservé');
if(isset($argv[1])){
 $parsed=fredReadXml(file_get_contents($argv[1]));$found=false;
 foreach($parsed['records'] as $r)if($r['kind']==='arbitres' && $r['payload']['last_name']==='DEGARDIN'){$found=true;accentCheck($r['payload']['first_name']==='Médéric','XML fourni : Médéric');accentCheck($r['payload']['league']==='BOUCHES-DU-RHÔNE','XML fourni : accents de la ligue');}
 accentCheck($found,'Arbitre retrouvé dans le XML');
}
