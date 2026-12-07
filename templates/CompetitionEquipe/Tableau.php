<?php
$competitionIsTeam = true;
// Utiliser exactement le meme arbre et les memes styles que la competition individuelle.
require_once __DIR__ . '/_helpers.php';
foreach ($data['suites'] ?? [] as $i => $suite) {
    $data['suites'][$i]['_params'] = $params;
}
require __DIR__ . '/../CompetitionIndividuelle/Tableau.php';
