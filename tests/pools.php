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
echo "OK poules : abandons, medical, forfaits, absences et exclusions, lignes/colonnes et statistiques masquees\n";
