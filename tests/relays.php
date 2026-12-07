<?php
require __DIR__ . '/teams.php';
$relayXml = str_replace('<Equipe ID="2" Nom="Paris" Nation="FRA" Classement="2"/>',
    '<Equipe ID="2" Nom="Paris" Nation="FRA" Classement="2"><Tireur ID="21" Nom="MARTIN" Prenom="Bob"/></Equipe>', $xml);
$relayXml = str_replace('<Equipe REF="2" Score="32" Statut="D"/></Match>', '<Equipe REF="2" Score="32" Statut="D"/>
<Assaut ID="1"><Tireur REF="11" Score="5"/><Tireur REF="21" Score="3"/></Assaut>
<Assaut ID="4"><Tireur REF="11" Score="10"/><Tireur REF="21" Score="3"/></Assaut>
<Assaut ID="9"><Tireur REF="11"/><Tireur REF="21" Score="8"/></Assaut>
<Assaut ID="10"><Tireur REF="11" Score="20"/><Tireur REF="21" Score="12"/></Assaut>
</Match>', $relayXml);
$parser = new EpreuveParser($relayXml);
$data = $parser->parse('Tableau');
$match = $data['suites'][0]['tableaux'][2][1];
check(count($match['assauts']) === 4, 'Tous les relais');
check($match['assauts'][0]['cotes'][0]['nom'] === 'Alice DUPONT', 'Nom tireur gauche');
check($match['assauts'][0]['cotes'][1]['nom'] === 'Bob MARTIN', 'Nom tireur droit');
check($match['assauts'][0]['cotes'][0]['touches'] === 5, 'Premier relais depuis zero');
check($match['assauts'][1]['cotes'][0]['touches'] === 5, 'Difference depuis le relais precedent, ID non consecutif');
check($match['assauts'][1]['cotes'][1]['touches'] === 0, 'Relais sans touche');
check($match['assauts'][2]['cotes'][0]['score'] === null, 'Score manquant conserve');
check($match['assauts'][3]['cotes'][0]['touches'] === null, 'Aucune difference inventee apres un score manquant');
$html = (new Renderer())->render($parser->doctype, 'Tableau', $data, ['epreuve' => 42]);
check(str_contains($html, 'class="table table-striped table-bordered team-relays"'), 'Table relais dans popup');
check(str_contains($html, 'Bob MARTIN'), 'Nom dans popup');
check(str_contains($html, 'Jean ARBITRE, Paul SECOND'), 'Infos existantes conservees');
check(!str_contains($html, 'Exempt'), 'Aucun libelle Exempt dans le tableau');
check($match['equipes'][0]['equipe']['membres'][0]['scoreCumule'] === null, 'Cumul individuel inconnu si relais incomplet');
check($match['equipes'][1]['equipe']['membres'][0]['scoreCumule'] === 12, 'Cumul individuel somme des touches');
check(str_contains($html, 'Bob MARTIN &mdash;') && str_contains($html, '<strong>12</strong> pour'), 'Cumul a cote du nom');
check(!str_contains($html, '<caption>'), 'Legende retiree');
check(!str_contains($html, '<p>FRA</p>'), 'Nation retiree des compositions');
check(str_contains($html, '<th scope="col">Tireur</th><th scope="col">Touches</th><th scope="col">Score</th><th scope="col">Score</th><th scope="col">Touches</th><th scope="col">Tireur</th>'), 'Ordre symetrique des colonnes');
// Donnees completes : sommes pour/contre et differences positives, negatives et nulles.
$completeXml = str_replace('<Tireur REF="11"/>', '<Tireur REF="11" Score="15"/>', $relayXml);
$complete = (new EpreuveParser($completeXml))->parse('Tableau')['suites'][0]['tableaux'][2][1];
$alice = $complete['equipes'][0]['equipe']['membres'][0];
$bob = $complete['equipes'][1]['equipe']['membres'][0];
check($alice['scoreCumule'] === 20 && $alice['touchesContre'] === 12 && $alice['difference'] === 8, 'Bilan positif');
check($bob['scoreCumule'] === 12 && $bob['touchesContre'] === 20 && $bob['difference'] === -8, 'Bilan negatif');
$completeHtml = renderTeamMatch($complete, ['epreuve' => 42], null, 2);
check(str_contains($completeHtml, 'team-positive">+8') && str_contains($completeHtml, 'team-negative">-8'), 'Couleurs et signes');
check($match['equipes'][1]['equipe']['membres'][0]['touchesContre'] === null, 'Total contre inconnu si relais incomplet');
$journeyParser = new EpreuveParser($completeXml);
$journey = $journeyParser->parse('Parcours', ['tireur_id' => 1]);
check(!isset($journey['phases'][0]['matches'][0]['detailEquipe']), 'Aucun cumul en poule sans relais malgré un ID partagé');
check($journey['tableaux'][0]['matches'][0]['detailEquipe']['equipes'][0]['equipe']['membres'][0]['scoreCumule'] === 20, 'Relais rattachés au bon match du tableau');
$journeyHtml = (new Renderer())->render($journeyParser->doctype, 'Parcours', $journey, ['epreuve' => 42]);
check(str_contains($journeyHtml, 'Alice DUPONT &mdash;') && str_contains($journeyHtml, '<strong>20</strong> pour'), 'Cumul visible à côté du nom en parcours');
check(str_contains($journeyHtml, 'Bob MARTIN &mdash;') && str_contains($journeyHtml, 'team-negative">-8'), 'Bilan signé du tireur adverse dans le parcours');
$poolXml = str_replace('<Equipe REF="2" Score="45" Statut="V"/></Match>',
    '<Equipe REF="2" Score="45" Statut="V"/><Assaut ID="1"><Tireur REF="11" Score="0"/><Tireur REF="21" Score="5"/></Assaut></Match>', $completeXml);
$withPool = (new EpreuveParser($poolXml))->parse('Parcours', ['tireur_id' => 1]);
check($withPool['phases'][0]['matches'][0]['detailEquipe']['equipes'][0]['equipe']['membres'][0]['difference'] === -5, 'Cumul de poule calculé séparément de la finale');
check($withPool['bilanEquipe']['nbMatchsDetailles'] === 2, 'Deux matchs détaillés dans le cumul de compétition');
check($withPool['bilanEquipe']['membres'][11] === ['scoreCumule' => 20, 'touchesContre' => 17, 'difference' => 3], 'Somme poule et tableau');
$adversaires = (new EpreuveParser($poolXml))->parse('Parcours', ['tireur_id' => 2]);
check($adversaires['bilanEquipe']['membres'] === [21 => ['scoreCumule' => 17, 'touchesContre' => 20, 'difference' => -3]], 'Seuls les tireurs de l’équipe affichée sont cumulés');
check($journey['bilanEquipe']['nbMatchsDetailles'] === 1 && str_contains($journeyHtml, 'Cumul sur 1 des 2 matchs'), 'Couverture du cumul signalée');
$poolParser = new EpreuveParser($poolXml);
$poolHtml = (new Renderer())->render($poolParser->doctype, 'Parcours', $withPool, ['epreuve' => 42]);
$ficheEquipe = explode('<div class="journey-ranking">', $poolHtml, 2)[0];
check(preg_match('/Alice DUPONT &mdash;\s*<strong>20<\/strong> pour,\s*<strong>17<\/strong> contre,\s*<strong class="team-difference team-positive">\+3<\/strong>/', $ficheEquipe) === 1, 'Total de compétition rendu dans la fiche équipe');
check(!str_contains($ficheEquipe, 'Cumul sur'), 'Aucun avertissement lorsque tous les matchs sont détaillés');
$incomplet = (new EpreuveParser($relayXml))->parse('Parcours', ['tireur_id' => 1]);
check($incomplet['bilanEquipe']['membres'][11] === ['scoreCumule' => null, 'touchesContre' => 12, 'difference' => null], 'Score incomplet conservé dans le cumul');
$sansDetail = (new EpreuveParser($xml))->parse('Parcours', ['tireur_id' => 1]);
check($sansDetail['bilanEquipe']['membres'] === [], 'Aucun bilan affiché sans relais');
$withdrawnPool = str_replace('<TourDePoules ID="1"><Equipe REF="1" RangFinal="1"/>',
    '<TourDePoules ID="1"><Equipe REF="1" RangFinal="1" Statut="A"/>', $poolXml);
$withdrawnParser = new EpreuveParser($withdrawnPool);
$withdrawnHtml = (new Renderer())->render($withdrawnParser->doctype, 'Parcours',
    $withdrawnParser->parse('Parcours', ['tireur_id' => 1]), ['epreuve' => 42]);
check(str_contains($withdrawnHtml, '<strong>0</strong> pour') && str_contains($withdrawnHtml, 'team-negative">-5'), 'Les relais joués restent visibles après abandon');
$match['arbitre'] = '';
$html = renderTeamMatch($match, ['epreuve' => 42], null, 2);
check(!str_contains($html, 'Arbitre'), 'Arbitre vide masque partout dans la fiche');
$withoutRelays = $complete;
$withoutRelays['assauts'] = [];
$withoutHtml = renderTeamMatch($withoutRelays, ['epreuve' => 42], null, 2);
check(!str_contains($withoutHtml, 'team-difference') && !str_contains($withoutHtml, '</strong> pour'), 'Pas de statistiques individuelles sans relais');
check(str_contains($withoutHtml, 'Alice DUPONT'), 'Composition conservee sans relais');
echo "OK relais : tireurs, touches, cumuls, scores absents, popup et arbitres\n";
