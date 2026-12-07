<?php
require __DIR__ . '/../EpreuveParser.php';
require __DIR__ . '/../Renderer.php';
set_error_handler(static function($severity,$message,$file,$line) { throw new ErrorException($message,0,$severity,$file,$line); });
foreach (['Tireur', 'Equipe'] as $node) {
    $root = $node === 'Equipe' ? 'CompetitionParEquipes' : 'CompetitionIndividuelle';
    foreach (['empty', 'pools', 'bracket', 'ranking', 'all', 'placeholders'] as $state) {
        $rank = in_array($state, ['ranking', 'all'], true) ? ' Classement="1"' : '';
        $source = '<'.$root.'><'.$node.'s><'.$node.' ID="1" Nom="TEST"'.$rank.'/></'.$node.'s><Arbitres/><Phases>';
        if (in_array($state, ['pools', 'all'], true)) $source .= '<TourDePoules><Poule><'.$node.' REF="1"/></Poule></TourDePoules>';
        if (in_array($state, ['bracket', 'all', 'placeholders'], true)) $source .= '<PhaseDeTableaux><SuiteDeTableaux><Tableau Taille="2"><Match ID="1"><'.$node.' REF="'.($state === 'placeholders' ? '0' : '1').'"/></Match></Tableau></SuiteDeTableaux></PhaseDeTableaux>';
        $source .= '</Phases></'.$root.'>';
        $parser = new EpreuveParser($source);
        $data = $parser->parse('Inscrits');
        $html = (new Renderer())->render($root, 'Inscrits', $data, ['epreuve' => 42]);
        $expected = ['Inscrits' => true, 'Poules' => in_array($state, ['pools', 'all'], true), 'Tableau' => in_array($state, ['bracket', 'all'], true), 'Classement' => in_array($state, ['ranking', 'all'], true)];
        foreach ($expected as $mode => $shown) {
            if (str_contains($html, '&amp;mode='.$mode.'"') !== $shown) throw new RuntimeException("Menu $node $state $mode incorrect");
        }
        if (!str_contains($html, 'Fichier FFF') || !str_contains($html, 'Fichier PDF')) throw new RuntimeException('Exports disparus');
    }
}
echo "OK menus individuels/equipes : donnees absentes, partielles, completes et matchs vides\n";

ob_start(); require __DIR__ . '/../templates/_site_navbar.php'; $menu = ob_get_clean();
if (!preg_match('/<ul class="dropdown-menu">(.*?)<\/ul>/s', $menu, $items)) throw new RuntimeException('Menu Autres absent');
if (substr_count($items[1], '<a ') !== 1 || !str_contains($items[1], 'href="envoyer.php"')) throw new RuntimeException('Autres doit seulement contenir Envoyer');
foreach (['competitions.php', 'ChercheEpreuve.php', 'ChercheTireur.php', 'ChercheArbitre.php'] as $target) {
    if (!str_contains($menu, 'href="'.$target.'"')) throw new RuntimeException('Lien principal absent : '.$target);
}
echo "OK menu public : quatre liens principaux et Envoyer seul dans Autres\n";
