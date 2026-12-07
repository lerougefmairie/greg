<?php
require __DIR__ . '/../EpreuveParser.php';
require __DIR__ . '/../Renderer.php';
set_error_handler(static function ($severity, $message, $file, $line) { throw new ErrorException($message, 0, $severity, $file, $line); });
function check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
$xml = <<<'XML'
<CompetitionParEquipes TitreLong="Test équipes" Sexe="F" Categorie="M17" Arme="E" Date="16.11.2026">
<Equipes>
<Equipe ID="1" Nom="Aix &amp; Provence" Nation="FRA" Classement="1"><Tireur ID="11" Nom="DUPONT" Prenom="Alice"/></Equipe>
<Equipe ID="2" Nom="Paris" Nation="FRA" Classement="2"/>
<Equipe ID="3" Nom="Lyon" Nation="FRA" Classement="3"/>
</Equipes>
<Arbitres><Arbitre ID="1" Nom="ARBITRE" Prenom="Jean"/><Arbitre ID="2" Nom="SECOND" Prenom="Paul"/></Arbitres>
<Phases>
<TourDePoules ID="1"><Equipe REF="1" RangFinal="1"/><Equipe REF="2" RangFinal="2"/>
<Poule ID="1" Heure="09:00" Piste="2"><Arbitre REF="1"/><Equipe REF="1" NoDansLaPoule="1"/><Equipe REF="2" NoDansLaPoule="2"/>
<Match ID="1"><Equipe REF="1" Score="0" Statut="D"/><Equipe REF="2" Score="45" Statut="V"/></Match></Poule></TourDePoules>
<PhaseDeTableaux ID="1"><Equipe REF="1" RangInitial="1"/><Equipe REF="2" RangInitial="2"/>
<SuiteDeTableaux ID="1" Titre="Places 1 à 3">
<Tableau Taille="4"><Match ID="1"><Equipe REF="1"/></Match></Tableau>
<Tableau Taille="2"><Match ID="1" Heure="14:00" Piste="3"><Arbitre REF="1"/><Arbitre REF="2"/><Equipe REF="1" Score="45" Statut="V"/><Equipe REF="2" Score="32" Statut="D"/></Match></Tableau>
</SuiteDeTableaux></PhaseDeTableaux>
</Phases></CompetitionParEquipes>
XML;
$p = new EpreuveParser($xml);
$r = new Renderer();
$params = ['fichier' => 'xml/test & équipes.xml', 'tireur_id' => 1];
$d = $p->parse('Parcours', $params);
check($d['sexe'] === 'F' && $d['categorie'] === 'M17', 'Sexe et categorie transmis');
check(count($d['matchs']) === 2, 'Poules, exemption et finale dans le parcours');
check($d['matchs'][0]['piste'] === '2', 'Piste de la poule héritée');
check($d['matchs'][0]['equipes'][0]['score'] === '0', 'Score nul conservé');
check($d['matchs'][1]['arbitre'] === 'Jean ARBITRE, Paul SECOND', 'Tous les arbitres');
foreach (['Classement', 'Inscrits', 'Poules', 'Tableau', 'Parcours'] as $mode) {
    $html = $r->render($p->doctype, $mode, $p->parse($mode, $params), $params);
    check(str_contains($html, 'Dames - M17'), 'Sexe et categorie dans le titre');
    if ($mode !== 'Parcours') check(str_contains($html, 'mode=Parcours&amp;id=1'), "Lien parcours $mode");
    check(str_contains($html, 'fichier=xml%2Ftest'), "Source archive conservée $mode");
    if (in_array($mode, ['Poules', 'Tableau'])) {
        check(str_contains($html, 'team-match-trigger'), "Détail accessible $mode");
        check(str_contains($html, 'Alice DUPONT'), "Composition $mode");
    }
    if ($mode === 'Parcours') {
        check(str_contains($html, 'panel panel-warning'), 'Meme presentation Parcours');
        check(str_contains(html_entity_decode($html, ENT_QUOTES, 'UTF-8'), "l'" . mb_chr(233) . 'quipe'), 'Sujet equipe dans le parcours');
        check(!preg_match('/\b(?:il|elle) (?:a|est|termine|[a-z]*tait)\b/iu', strip_tags($html)), 'Aucun pronom individuel dans le parcours equipe');
        check(str_contains($html, 'Paris'), 'Adversaire dans le recit');
        check(str_contains($html, 'Alice DUPONT'), 'Composition dans la fiche');
        check(!str_contains($html, 'team-journey'), 'Ancien parcours retire');
    }
    if ($mode === 'Classement') check(str_contains($html, 'data-parcours=') && !preg_match('/<a[^>]*>Aix &amp; Provence<\/a>/', $html), 'Lignes de resultat sans lien bleu');
}
$html = $r->render($p->doctype, 'Tableau', $p->parse('Tableau'), ['epreuve' => 42]);
check(str_contains($html, 'epreuve=42&amp;mode=Parcours'), 'Source base conservée');
check(str_contains($html, 'class="branch"'), 'Arbre commun individuel/equipe');
check(!str_contains($html, '<details'), 'Aucun detail deplie');
check(str_contains($html, '<template class="team-match-content">'), 'Contenu reserve a la popup');
$large = $p->parse('Tableau');
$large['suites'][0]['taillePrincipale'] = 128;
for ($id = 1; $id <= 64; $id++) $large['suites'][0]['tableaux'][128][$id] = $large['suites'][0]['tableaux'][2][1];
$large['suites'][0]['titre'] = 'Tableau direct';
$largeHtml = $r->render($p->doctype, 'Tableau', $large, ['epreuve' => 42]);
check(substr_count($largeHtml, 'vue bracket-continuous') === 2, 'Premiers tours et reprise du tableau 16');
check(!str_contains($largeHtml, '/4</h3>'), 'Aucun decoupage par quart');
check(str_contains($largeHtml, '<h3>Tableau 16</h3>'), 'Tableau 16 reporte en bas');
check(substr_count($largeHtml, 'href="#tableau-16"') === 1 && substr_count($largeHtml, 'id="tableau-16"') === 1, 'Raccourci unique vers le tableau de 16');
check(strpos($largeHtml, 'href="#tableau-16"') < strpos($largeHtml, 'id="tableau-16"'), 'Raccourci avant le tableau');
check(preg_match('~<div class="competition-view-title">\s*<h1>Tableau</h1>\s*<a[^>]*href="#tableau-16"[^>]*><span aria-hidden="true">&#8595;</span> T16</a>~s', $largeHtml) === 1, 'Bouton T16 a droite du titre Tableau');
check(!str_contains(explode('</nav>', $largeHtml, 2)[0], 'href="#tableau-16"'), 'Aucun raccourci T16 dans la navigation');
$direct16 = $large;
$direct16['suites'][0]['taillePrincipale'] = 16;
$direct16Html = $r->render($p->doctype, 'Tableau', $direct16, ['epreuve' => 42]);
check(str_contains($direct16Html, 'href="#tableau-16"') && str_contains($direct16Html, 'id="tableau-16"'), 'Raccourci pour un tableau qui commence à 16');
foreach ([2, 4, 8, 16] as $size) {
    $roundSuite = $large['suites'][0];
    $roundSuite['tableaux'][$size][1] = $roundSuite['tableaux'][2][1];
    $roundHtml = renderContinuousBracket($roundSuite, $size, 1, $size, [], ['blue','green','yellow','red','gray'], true, $size);
    check(str_contains($roundHtml, '--match-accent:' . ($size <= 4 ? 'gray' : 'blue')), 'Gris uniquement en demi et finale');
}

check(!str_contains($largeHtml, '<h3>Tableau direct</h3>'), 'Titre Tableau direct masque');
foreach (['#9bbfdf', '#a4ceb4', '#e3cf8d', '#dfabab', '#555d68'] as $color) {
    check(str_contains($largeHtml, '--match-accent:' . $color), 'Couleur conservee ' . $color);
}
$large['suites'][0]['titre'] = 'Tableau pour la 9e place';
$namedHtml = $r->render($p->doctype, 'Tableau', $large, ['epreuve' => 42]);
check(str_contains($namedHtml, '<h3>Tableau pour la 9e place</h3>'), 'Titre des matchs de classement conserve');
check(!str_contains($namedHtml, 'competition-format'), 'Badge retire');
$empty = $large;
$empty['suites'][0]['tableaux'] = [128 => [1 => ['equipes' => []]]];
$emptyHtml = $r->render($p->doctype, 'Tableau', $empty, ['epreuve' => 42]);
check(!str_contains($emptyHtml, 'vue bracket-continuous'), 'Tableau entierement vide masque');
check(renderContinuousBracket($empty['suites'][0], 2, 1, 128, [], ['b','g','y','r','gray'], true) === '', 'Arbre sans participant masque');
$sparse = $large;
$sparse['suites'][0]['tableaux'] = [32 => [1 => $large['suites'][0]['tableaux'][2][1]]];
$sparseHtml = $r->render($p->doctype, 'Tableau', $sparse, ['epreuve' => 42]);
check(substr_count($sparseHtml, 'class="label') === 1, 'Une seule carte pour un seul match renseigne');
check(!str_contains($sparseHtml, '<h3>Tableau 16</h3>'), 'Phase finale vide masquee');
check(!str_contains($sparseHtml, 'href="#tableau-16"'), 'Aucun raccourci vers une phase finale vide');
try { $p->parse('Parcours', ['tireur_id' => 999]); throw new RuntimeException('ID inconnu accepté'); }
catch (InvalidArgumentException $e) {}
check($p->parse('Parcours', ['tireur_id' => 3])['matchs'] === [], 'Équipe sans rencontre');
echo "OK parcours équipes, poules, détails, scores, arbitres, liens et tableaux\n";
