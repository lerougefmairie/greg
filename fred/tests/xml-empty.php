<?php
declare(strict_types=1);
require dirname(__DIR__).'/domain.php';
function checkXml(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo 'OK '.$label.PHP_EOL;}
$xml='<CompetitionIndividuelle Sexe="M"><Tireurs><Tireur ID="1" Nom="Test" Prenom="Paul"/><Tireur ID="2" Nom="" Prenom=""/><Tireur ID="3" Nom="  " Prenom="  "/></Tireurs></CompetitionIndividuelle>';
$parsed=fredReadXml($xml);
checkXml(count($parsed['records'])===1,'Fiches vides ignorées, tireur valide conservé');
checkXml(count($parsed['warnings'])===1 && str_starts_with($parsed['warnings'][0],'2 fiche(s)'),'Nombre ignoré signalé');
checkXml($parsed['records'][0]['payload']['sex']==='M','Sexe de la compétition conservé');
foreach(['<Tireur Nom="Test"/>','<Tireur Prenom="Paul"/>'] as $node){
 $failed=false;try{fredReadXml('<CompetitionIndividuelle Sexe="M"><Tireurs>'.$node.'</Tireurs></CompetitionIndividuelle>');}catch(InvalidArgumentException $e){$failed=true;}
 checkXml($failed,'Fiche partiellement renseignée toujours contrôlée');
}
if(isset($argv[1])){
 $parsed=fredReadXml(file_get_contents($argv[1]));
 $athletes=array_filter($parsed['records'],static fn($r)=>$r['kind']==='inscrits');
 checkXml(count($athletes)===82,'Fichier fourni : 82 tireurs importables');
 checkXml((bool)array_filter($parsed['warnings'],static fn($w)=>str_starts_with($w,'2 fiche(s)')),'Fichier fourni : 2 fiches ignorées signalées');
}
