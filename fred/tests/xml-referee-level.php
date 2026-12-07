<?php
declare(strict_types=1);
require dirname(__DIR__).'/domain.php';
foreach(['IA'=>'Inter B','I'=>'Inter B','IB'=>'Inter B','IC'=>'Inter C','C'=>'Inter C','N'=>'National','FN'=>'Formation National','R'=>'Régional','FR'=>'Formation Régional','D'=>'Départemental','FD'=>'Formation Départemental'] as $code=>$expected){
 $parsed=fredReadXml('<CompetitionIndividuelle><Arbitres><Arbitre Nom="Test" Prenom="Alex" Categorie="'.$code.'"/></Arbitres></CompetitionIndividuelle>');
 if($parsed['records'][0]['payload']['level']!==$expected)throw new RuntimeException($code);
 echo 'OK '.$code.' = '.$expected.PHP_EOL;
}
if(fredXmlRefereeLevel('Inter C','N')!=='Inter C')throw new RuntimeException('Niveau explicite conservé');
if(fredXmlRefereeLevel('','inconnu')!=='')throw new RuntimeException('Code inconnu sans niveau inventé');
echo 'OK Niveau explicite et code inconnu'.PHP_EOL;
