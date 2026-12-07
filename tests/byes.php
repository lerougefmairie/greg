<?php
require __DIR__ . '/../EpreuveParser.php';
require __DIR__ . '/../Renderer.php';
set_error_handler(static function($severity,$message,$file,$line) { throw new ErrorException($message,0,$severity,$file,$line); });
foreach (['Tireur', 'Equipe'] as $node) {
    $root = $node === 'Equipe' ? 'CompetitionParEquipes' : 'CompetitionIndividuelle';
    $xml = '<'.$root.'><'.$node.'s>';
    foreach ([1,4,5] as $id) $xml .= '<'.$node.' ID="'.$id.'" Nom="Participant'.$id.'" Prenom=""/>';
    $xml .= '</'.$node.'s><Arbitres/><Phases><PhaseDeTableaux>';
    foreach ([1,4,5] as $id) $xml .= '<'.$node.' REF="'.$id.'" RangInitial="'.$id.'"/>';
    $xml .= '<SuiteDeTableaux><Tableau Taille="8">';
    foreach ([4,5] as $id) $xml .= '<Match ID="'.$id.'"><'.$node.' REF="'.$id.'" Score="45" Statut="V"/></Match>';
    $xml .= '<Match ID="1"><'.$node.' REF="0"/><'.$node.' REF="1" Score="45" Statut="V"/></Match>';
    $xml .= '</Tableau></SuiteDeTableaux></PhaseDeTableaux></Phases></'.$root.'>';
    $parser = new EpreuveParser($xml);
    $data = $parser->parse('Tableau');
    (new Renderer())->render($root, 'Tableau', $data, ['epreuve' => 1]);
    $suite = $data['suites'][0];
    $suite['_params'] = ['fichier' => 'xml/test & exemple.xml'];
    foreach ([1 => 1, 4 => 0, 5 => 1] as $id => $expectedSlot) {
        $html = afficheMatch($suite, 8, $id, true, $data['tireursIndex'] ?? []);
        $html = preg_replace('/<template\b.*?<\/template>/s', '', $html);
        if ($node === 'Tireur' && !str_contains($html, 'fichier=xml%2Ftest+%26+exemple.xml&amp;mode=Parcours&amp;id=' . $id)) throw new RuntimeException('Lien parcours du tireur manquant');
        if (str_contains($html, 'Exempt') || str_contains($html, 'class="score"')) throw new RuntimeException("$node $id : exemption ou score incorrect");
        $blank = '<div class="tireur"><div class="intitule"></div></div>';
        $bottom = strpos($html, $blank) < strpos($html, 'Participant'.$id);
        if (str_contains($html, 'Arbitre :')) throw new RuntimeException('Arbitre vide affiche');
        if ($bottom !== ($expectedSlot === 1)) throw new RuntimeException("$node $id : mauvaise position");
    }
    if ($node === 'Tireur') {
        $journey = $parser->parse('Parcours', ['tireur_id' => 1]);
        (new Renderer())->render($root, 'Parcours', $journey, ['epreuve' => 1]);
    }
}
echo "OK exemptions individuelles et equipes : haut/bas, priorite XML, aucun score\n";
