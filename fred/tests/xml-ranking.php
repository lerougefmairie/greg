<?php
declare(strict_types=1);
require dirname(__DIR__).'/domain.php';
function rankCheck(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo 'OK '.$label.PHP_EOL;}
foreach([
 ['Ranking="14" Classement="2"','2'],
 ['RangInitial="7" Ranking="14"','14'],
 ['Classement="" Ranking="14"','14'],
 ['RangInitial="" Ranking="14"','14'],
 ['Classement="2"','2'],
 ['Ranking="0"',''],
 ['Ranking="-3"',''],
 ['Ranking="abc"','']
] as [$attrs,$expected]){
 $parsed=fredReadXml('<CompetitionIndividuelle Sexe="M"><Tireurs><Tireur Nom="Test" Prenom="Paul" '.$attrs.'/></Tireurs></CompetitionIndividuelle>');
 rankCheck($parsed['records'][0]['payload']['ranking']===$expected,'Classement XML : '.$attrs);
}
$parsed=fredReadXml('<BaseCompetitionIndividuelle Sexe="M"><Tireurs><Tireur Nom="Test" Prenom="Paul" Classement="9"/></Tireurs></BaseCompetitionIndividuelle>');
rankCheck($parsed['records'][0]['payload']['ranking']==='9','Compatibilité des bases de participants');
if(isset($argv[1])){
 $source=file_get_contents($argv[1]);$parsed=fredReadXml($source);$xml=simplexml_load_string($source);$expected=[];
 foreach($xml->Tireurs->Tireur as $node){if(trim((string)$node['Nom'])==='' && trim((string)$node['Prenom'])==='')continue;$rank=(string)$node['Ranking'];$expected[(string)$node['ID']]=ctype_digit($rank)&&(int)$rank>0?$rank:'';}
 $count=0;foreach($parsed['records'] as $r)if($r['kind']==='inscrits'){$p=$r['payload'];rankCheck($p['ranking']===$expected[$p['source_id']],'Fichier fourni : tireur '.$p['source_id']);$count++;}
 rankCheck($count===82,'82 classements contrôlés dans le fichier fourni');
}
