<?php
require __DIR__ . '/teams.php';
foreach (['A', 'MED', 'DNS', 'F', 'E'] as $status) {
    foreach (['Equipe', 'Tireur'] as $node) {
        $source = str_replace('<Equipe REF="2" NoDansLaPoule="2"/>', '<Equipe REF="2" NoDansLaPoule="2" Statut="'.$status.'"/>', $xml);
        if ($node === 'Tireur') $source = str_replace(['CompetitionParEquipes', 'Equipes', 'Equipe'], ['CompetitionIndividuelle', 'Tireurs', 'Tireur'], $source);
        $parser = new EpreuveParser($source);
        $data = $parser->parse('Poules');
        $key = $node === 'Equipe' ? 'equipes' : 'tireurs';
        check($data['tours'][0]['poules'][0][$key][1]['inactive'], "$node $status : statut transmis");
        $html = (new Renderer())->render($parser->doctype, 'Poules', $data, ['epreuve' => 42]);
        $dom = new DOMDocument();
        $previousErrors = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);
        $xp = new DOMXPath($dom);
        $rows = $xp->query('//tr[contains(@class,"pool-inactive")]');
        check($rows->length >= 1, "$node $status : ligne grise");
        $stats = $xp->query('.//td[contains(@class,"centre15")]', $rows->item(0));
        check($stats->length === 1 && trim($stats->item(0)->textContent) === '', "$node $status : ratio masque");
        check($xp->query('//td[contains(@class,"pool-inactive")]')->length >= 2, "$node $status : colonne grise");
    }
}
$absenceXml = <<<'XML'
<CompetitionIndividuelle>
  <Tireurs>
    <Tireur ID="1" Nom="PRESENT"/>
    <Tireur ID="2" Nom="ABSENT-POULE"/>
    <Tireur ID="3" Nom="ABSENT-TOUR"/>
    <Tireur ID="4" Nom="ABSENT-INSCRIPTION" Statut="DNS"/>
    <Tireur ID="5" Nom="ABSENT-APRES-CE-TOUR" Statut="DNS"/>
  </Tireurs>
  <Phases>
    <TourDePoules ID="1">
      <Tireur REF="1" RangFinal="1"/>
      <Tireur REF="2" RangInitial="2" RangFinal="2"/>
      <Tireur REF="3" RangInitial="3" RangFinal="3" Statut="ABS"/>
      <Tireur REF="4" RangInitial="4" RangFinal="4"/>
      <Tireur REF="5" RangFinal="5"/>
      <Poule ID="1">
        <Tireur REF="1" NbMatches="1" NbVictoires="1"/>
        <Tireur REF="2" Statut=" dns "/>
        <Tireur REF="5" NbMatches="1"/>
      </Poule>
    </TourDePoules>
  </Phases>
</CompetitionIndividuelle>
XML;
$absenceParser = new EpreuveParser($absenceXml);
$absenceData = $absenceParser->parse('Poules');
check(array_keys($absenceData['tours'][0]['classement']) === [1, 5], 'Absences retirées du classement du tour, résultats déjà joués préservés');
$absenceHtml = (new Renderer())->render($absenceParser->doctype, 'Poules', $absenceData, ['epreuve' => 42]);
[$grille, $classement] = explode('Classement à l\'issue du tour', $absenceHtml, 2);
check(str_contains($grille, 'ABSENT-POULE'), 'Tireur absent conservé dans la grille de la poule');
check(!str_contains($classement, 'ABSENT-POULE') && !str_contains($classement, 'ABSENT-TOUR') && !str_contains($classement, 'ABSENT-INSCRIPTION'), 'Aucune ligne de classement pour les absents');
echo "OK poules : abandons, medical, forfaits, absences et exclusions, lignes/colonnes et statistiques masquees\n";
