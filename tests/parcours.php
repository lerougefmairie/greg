<?php
require __DIR__ . '/teams.php';
foreach (['F' => 'elle', 'M' => 'il', '' => 'il/elle'] as $sex => $pronoun) {
    $source = '<CompetitionIndividuelle Sexe="X"><Tireurs><Tireur ID="1" Nom="TEST" Prenom="Alex" Sexe="'.$sex.'" Classement="1"/><Tireur ID="2" Nom="ADVERSAIRE" Prenom="Lou" Statut="MED"/></Tireurs><Arbitres/><Phases>
<TourDePoules ID="1"><Tireur REF="1" Statut="Q"/><Poule ID="1"><Tireur REF="1" NbMatches="1" NbVictoires="1"/><Tireur REF="2"/>
<Match ID="1"><Tireur REF="1" Statut="V" Score="5"/><Tireur REF="2" Statut="D" Score="3"/></Match></Poule></TourDePoules>
<PhaseDeTableaux><SuiteDeTableaux><Tableau Taille="2"><Match ID="1"><Tireur REF="1" Statut="V" Score="15"/><Tireur REF="2" Statut="D" Score="12"/></Match></Tableau></SuiteDeTableaux></PhaseDeTableaux>
</Phases></CompetitionIndividuelle>';
    $parser = new EpreuveParser($source);
    $data = $parser->parse('Parcours', ['tireur_id' => 1]);
    check($data['sexeTireur'] === ($sex ?: 'X'), 'Sexe du tireur en mixte');
    check($data['sexe'] === 'X', 'Competition conservee mixte');
    check(count($data['phases'][0]['matches']) === 1, 'Match de poule contre adversaire medical conserve');
    check(count($data['tableaux'][0]['matches']) === 1, 'Match de tableau contre adversaire medical conserve');
    $html = html_entity_decode((new Renderer())->render($parser->doctype, 'Parcours', $data, ['epreuve' => 42]), ENT_QUOTES, 'UTF-8');
    check(str_contains(mb_strtolower(preg_replace('/\s+/', ' ', strip_tags($html)), 'UTF-8'), $pronoun . ' a'), 'Pronom adapte');
    check(substr_count($html, 'Lou ADVERSAIRE') === 2, 'Deux rencontres dans le parcours');
}
$unplayed = str_replace('</Tableau>', '<Match ID="2"><Tireur REF="1"/><Tireur REF="2"/></Match><Match ID="3"><Tireur REF="1" Score="0" Statut="V"/><Tireur REF="2" Score="0" Statut="MED"/></Match><Match ID="4"><Tireur REF="1" Statut="V"/></Match><Match ID="5"><Tireur REF="1" Score="15" Statut="V"/><Tireur REF="2" Score="0" Statut="F"/></Match><Match ID="6"><Tireur REF="1" Score="8" Statut="V"/><Tireur REF="2" Score="4" Statut="A"/></Match></Tableau>', $source);
$filtered = (new EpreuveParser($unplayed))->parse('Parcours', ['tireur_id' => 1]);
check(count($filtered['tableaux'][0]['matches']) === 2, 'Programmation, exemption et forfait sans jeu masques; abandon apres jeu conserve');
echo "OK parcours mixtes masculin/feminin/inconnu et matchs contre un adversaire ayant abandonne\n";
