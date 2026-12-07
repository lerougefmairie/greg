<?php
require __DIR__ . '/teams.php';
foreach (['MED' => 'MED', 'F' => 'MED', 'A' => 'ABD', 'E' => 'EXC', 'DNS' => 'DNS'] as $status => $label) {
    check(bracketScoreLabel($status, '0') === $label, 'Libelle ' . $status);
    $participant = ['ref' => 1, 'score' => '0', 'statut' => $status];
    $index = [1 => ['nom' => 'TEST', 'prenom' => 'Alice', 'club' => '', 'nation' => '']];
    check(str_contains(afficheTireur($participant, false, true, $index, false), '>' . $label . '</div>'), 'Statut visible meme sans adversaire');
}
$individual = '<CompetitionIndividuelle><Tireurs><Tireur ID="1" Nom="ABANDON" Prenom="Alice" Statut="F" Classement="0" Rang="0"/></Tireurs><Arbitres/><Phases><TourDePoules><Poule ID="1"><Tireur REF="1" NbMatches="3" NbVictoires="2" TD="13" TR="9"/></Poule></TourDePoules></Phases></CompetitionIndividuelle>';
$parser = new EpreuveParser($individual);
check(count($parser->parse('Classement')['tireurs']) === 1, 'Abandon apres poules conserve dans classement final');
$poolData = $parser->parse('Poules');
check(!$poolData['tours'][0]['poules'][0]['tireurs'][0]['inactive'], 'Abandon ulterieur ne grise pas les poules deja jouees');
check(count($poolData['tours'][0]['classement']) === 1, 'Participant absent de la liste du tour conserve');
$html = (new Renderer())->render($parser->doctype, 'Poules', $poolData, ['epreuve' => 42]);
check(str_contains($html, 'ABANDON') && str_contains($html, '0,667'), 'Nom et resultat des poules conserves');
echo "OK statuts dans les tableaux et participants ayant abandonne apres les poules\n";
