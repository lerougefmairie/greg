<?php


declare(strict_types=1);





$armeMap = ['E' => 'epee', 'F' => 'fleuret', 'S' => 'sabre'];


$categorieMap = [


    'Po' => 'poussin',


    'Pu' => 'pupille',


    'B'  => 'benjamin',


    'M'  => 'minime',


    'C'  => 'cadet',


    'J'  => 'junior',


    'S'  => 'senior',


];





$organisateur  = $data['organisateur'] ?? '';


$date          = str_replace('.', '/', $data['date'] ?? '');


$arme          = $armeMap[$data['arme'] ?? ''] ?? 'sabre';


$sexe          = $data['sexe'] ?? '';


$categorie     = $categorieMap[$data['categorie'] ?? ''] ?? 'veteran';


$titreLong     = $data['titreLong'] ?? '';


$titreCourt    = $data['titreCourt'] ?? '';





$lines   = [];


$lines[] = 'FFF;WIN;competition;' . $organisateur . ';' . ($data['formatCompetition'] ?? 'individuel');


$lines[] = $date . ';' . $arme . ';' . $sexe . ';' . $categorie . ';' . $titreLong . ';' . $titreCourt . ';';





foreach ($data['tireurs'] ?? [] as $t) {


    $dateN   = str_replace('.', '/', $t['dateNaissance'] ?? '');


    $lines[] = $t['nom'] . ',' . $t['prenom'] . ',' . $dateN . ','


             . ($t['sexe'] ?? '') . ',' . ($t['nation'] ?? '') . ',' . ($t['dossard'] ?? '') . ',' . ($t['equipe'] ?? '')


             . ';,,;'


             . ($t['licence'] ?? '') . ',' . ($t['ligue'] ?? '') . ',' . ($t['club'] ?? '')


             . ',,;'


             . $t['classement'] . ',t';


}





header('Content-Type: text/plain; charset=UTF-8');


header('Content-Disposition: attachment; filename="resultat.fff"');


echo implode("\r\n", $lines) . "\r\n";


exit;