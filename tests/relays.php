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
$match['arbitre'] = '';
$html = renderTeamMatch($match, ['epreuve' => 42], null, 2);
check(!str_contains($html, 'Arbitre'), 'Arbitre vide masque partout dans la fiche');
$withoutRelays = $complete;
$withoutRelays['assauts'] = [];
$withoutHtml = renderTeamMatch($withoutRelays, ['epreuve' => 42], null, 2);
check(!str_contains($withoutHtml, 'team-difference') && !str_contains($withoutHtml, '</strong> pour'), 'Pas de statistiques individuelles sans relais');
check(str_contains($withoutHtml, 'Alice DUPONT'), 'Composition conservee sans relais');
echo "OK relais : tireurs, touches, cumuls, scores absents, popup et arbitres\n";
