<?php
$competitionIsTeam = true;
/**
 * Vue Poules — CompetitionParEquipes
 * $data = $parser->parsePoulesPE()
 */
require_once __DIR__ . '/_helpers.php';
$epreuve      = htmlspecialchars($params['epreuve'] ?? '', ENT_QUOTES);
$tours        = $data['tours']       ?? [];
$titreLong    = $data['titreLong']   ?? '';
$date         = $data['date']        ?? '';
$lieu         = $data['lieu']        ?? '';
$organisateur = $data['organisateur'] ?? '';
/**
 * Retourne le score d'une équipe ($iden) contre un adversaire ($adversaire)
 * depuis le tableau de scores [ref1][ref2] => 'V45' / 'D32'
 */
if (!function_exists('scorePoule')) {
function scorePoule(array $scores, int $iden, int $adversaire): string
{
    return $scores[$iden][$adversaire] ?? '';
}
}
?>
<!DOCTYPE html>
<html lang="fr">
<?php require __DIR__ . '/../_head.php'; ?>
<body class="competition-page competition-poules">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.3/jquery.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script type="text/javascript" src="js/jquery.tablesorter.min.js"></script>
<script src="js/sorttable.js"></script>
<?php $activeMode = 'Poules'; require __DIR__ . '/../_navbar.php'; ?>
<main class="competition-layout">
<!-- ===== EN-TÊTE ===== -->
<div>
    <center>
        <?php require __DIR__ . '/../_competition_view_heading.php'; ?>
    </center>
<?php foreach ($tours as $tour):
    $equipesIndex = $tour['equipesIndex'];
    $tourId       = $tour['id'];
    $classement   = $tour['classement'];   // [ref => ['rangFinal', 'statut']]
?>
    <!-- ===== TOUR <?= htmlspecialchars($tourId) ?> ===== -->
    <h5>Tour n°<?= htmlspecialchars($tourId) ?></h5>
    <?php foreach ($tour['poules'] as $poule):
        $nbEquipes = count($poule['equipes']);
    ?>
    <!-- === POULE <?= htmlspecialchars($poule['id']) ?> === -->
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <caption>
                Tour n°<?= htmlspecialchars($tourId) ?> — Poule n°<?= htmlspecialchars($poule['id']) ?>
                <?php if ($poule['arbitre'] !== ''): ?>
                    — Arbitre : <?= htmlspecialchars($poule['arbitre']) ?>
                <?php endif ?>
                <?php if ($poule['heure'] !== ''): ?>
                    <b> — <?= htmlspecialchars($poule['heure']) ?></b>
                <?php endif ?>
                <?php if ($poule['piste'] !== ''): ?>
                    <b> — Piste <?= htmlspecialchars($poule['piste']) ?></b>
                <?php endif ?>
            </caption>
            <tr class="overheader">
                <th class="centre3 sorttable_nosort">N°</th>
                <th class="centre3 sorttable_nosort">Nation</th>
                <th class="centre3 sorttable_nosort">Équipe</th>
                <?php foreach ($poule['equipes'] as $columnTeam): ?>
                    <th class="centre3 sorttable_nosort <?= !empty($columnTeam['inactive']) ? 'pool-inactive' : '' ?>"><?= $columnTeam['noDansPoule'] ?></th>
                <?php endforeach ?>
                <th class="vide sorttable_nosort"></th>
                <th class="centre"><b>V/M</b></th>
                <th class="centre3 sorttable_nosort">TD</th>
                <th class="centre3 sorttable_nosort">TR</th>
                <th class="centre3 sorttable_nosort">Ind.</th>
                <th class="centre3 sorttable_nosort">Pl</th>
            </tr>
            <?php foreach ($poule['equipes'] as $eq):
                $ref    = $eq['ref'];
                $inactive = !empty($eq['inactive']);
                $equipe = $eq['equipe'];
                $nation = htmlspecialchars($equipe['nation'] ?? '');
                $nom    = htmlspecialchars($equipe['nom']    ?? '');
            ?>
            <tr class="<?= $inactive ? 'pool-inactive' : '' ?>">
                <th class="centre3"><?= $eq['noDansPoule'] ?></th>
                <!-- Drapeau -->
                <td class="centre">
                    <img src="./images/drapeaux/<?= $nation ?>.png"
                         alt="<?= $nation ?>" title="<?= $nation ?>">
                </td>
                <!-- Nom équipe -->
                <td style="text-align:center" data-membres="<?= membresRechercheEquipe($equipe) ?>"><span class="team-row-name" data-parcours="<?= teamUrl($params, (int)$ref) ?>"><?= $nom ?></span></td>
                <!-- Scores contre chaque adversaire -->
                <?php foreach ($poule['equipes'] as $adv):
                    $advRef = $adv['ref'];
                ?>
                    <?php if ($inactive || !empty($adv['inactive'])): ?><td class="pool-inactive"></td>
                    <?php elseif ($advRef === $ref): ?>
                        <td class="bloc"></td>
                    <?php else: ?>
                        <td class="centre14 <?= str_starts_with(scorePoule($poule['scores'], $ref, $advRef), 'V') ? 'pool-victory' : '' ?>">
                            <?php
                            $scoreLabel = scorePoule($poule['scores'], $ref, $advRef);
                            $poolMatch = null;
                            foreach ($poule['matchs'] as $candidate) {
                                $refs = array_column($candidate['equipes'], 'ref');
                                if (in_array($ref, $refs, true) && in_array($advRef, $refs, true)) { $poolMatch = $candidate; break; }
                            }
                            echo $poolMatch ? renderTeamMatch($poolMatch, $params, $scoreLabel !== '' ? $scoreLabel : '-') : htmlspecialchars($scoreLabel);
                            ?>
                        </td>
                    <?php endif ?>
                <?php endforeach ?>
                <td class="vide"></td>
                <td class="centre15"><b><?= $inactive ? '' : number_format($eq['nbMatches'] > 0 ? $eq['nbVictoires'] / $eq['nbMatches'] : 0, 3, ',', '') ?></b></td>
                <td class="centre"><?= $inactive ? '' : $eq['td'] ?></td>
                <td class="centre"><?= $inactive ? '' : $eq['tr'] ?></td>
                <td class="centre"><?= $inactive ? '' : $eq['td'] - $eq['tr'] ?></td>
                <td class="centre"><?= $inactive ? '' : $eq['rangPoule'] ?></td>
            </tr>
            <?php endforeach ?>
        </table>
    </div>
    <?php endforeach /* poules */ ?>
    <br><hr>
    <!-- ===== CLASSEMENT DU TOUR ===== -->
    <div class="table-responsive">
        <h5>Classement à l'issue du tour n°<?= htmlspecialchars($tourId) ?></h5>
        <table class="table table-striped table-hover sortable">
            <tr class="overheader">
                <th class="centre">Pl.</th>
                <th class="centre3 sorttable_nosort">Nation</th>
                <th class="centre">Équipe</th>
                <th class="centre">V/M</th>
                <th class="centre">TD</th>
                <th class="centre">TR</th>
                <th class="centre">Ind.</th>
            </tr>
            <?php
            // Préparer les lignes du classement avec stats depuis les poules
            $statsParEquipe = [];
            foreach ($tour['poules'] as $poule) {
                foreach ($poule['equipes'] as $eq) {
                    $ref = $eq['ref'];
                    if (!isset($statsParEquipe[$ref])) {
                        $statsParEquipe[$ref] = ['v' => 0, 'm' => 0, 'td' => 0, 'tr' => 0, 'inactive' => false];
                    }
                    $statsParEquipe[$ref]['inactive'] = $statsParEquipe[$ref]['inactive'] || !empty($eq['inactive']);
                    $statsParEquipe[$ref]['v']  += $eq['nbVictoires'];
                    $statsParEquipe[$ref]['m'] += $eq['nbMatches'];
                    $statsParEquipe[$ref]['td'] += $eq['td'];
                    $statsParEquipe[$ref]['tr'] += $eq['tr'];
                }
            }
            // Statuts à afficher séparément (après les qualifiés)
            $statutsSpeciaux = ['DNS', 'MED', 'F', 'X'];
            // Qualifiés : statut Q ou vide, triés par RangFinal
            $qualifies = [];
            $speciaux  = [];
            foreach ($classement as $ref => $cl) {
                if (in_array($cl['statut'], $statutsSpeciaux, true)) {
                    $speciaux[] = $cl;
                } else {
                    $qualifies[] = $cl;
                }
            }
            usort($qualifies, fn($a, $b) => $a['rangFinal'] <=> $b['rangFinal']);
            usort($speciaux,  fn($a, $b) => $a['rangFinal'] <=> $b['rangFinal']);
            $lignes = array_merge($qualifies, $speciaux);
            ?>
            <?php foreach ($lignes as $cl):
                $ref    = $cl['ref'];
                $statut = $cl['statut'];
                $equipe = $equipesIndex[$ref] ?? null;
                if ($equipe === null) continue;
                $nation  = htmlspecialchars($equipe['nation']);
                $nom     = htmlspecialchars($equipe['nom']);
                $stats   = $statsParEquipe[$ref] ?? ['v' => 0, 'm' => 0, 'td' => 0, 'tr' => 0, 'inactive' => false];
                $inactive = $stats['inactive'] || in_array($statut, ['A','AB','ABD','DNF','MED','F','DNS','ABS','E','EXC','EXCL','DSQ','X'], true);
                $indice  = $stats['td'] - $stats['tr'];
                // Ratio victoires
                $ratioV = number_format($stats['m'] > 0 ? $stats['v'] / $stats['m'] : 0, 3, ',', '');
                // Classe CSS : éliminé si statut != Q et != ''
                $rowClass = $inactive ? ' class="pool-inactive"' : (!in_array($statut, ['', 'Q'], true) ? ' class="elimine"' : '');
                // Affichage place
                $place = in_array($statut, $statutsSpeciaux, true) ? $statut : $cl['rangFinal'];
            ?>
            <tr<?= $rowClass ?>>
                <td class="centre"><?= htmlspecialchars((string)$place) ?></td>
                <td class="centre">
                    <img src="./images/drapeaux/<?= $nation ?>.png"
                         alt="<?= $nation ?>" title="<?= $nation ?>">
                </td>
                <td style="text-align:center" data-membres="<?= membresRechercheEquipe($equipe) ?>"><span class="team-row-name" data-parcours="<?= teamUrl($params, (int)$ref) ?>"><?= $nom ?></span></td>
                <td style="text-align:center"><b><?= $inactive ? '' : $ratioV ?></b></td>
                <td style="text-align:center"><?= $inactive ? '' : $stats['td'] ?></td>
                <td style="text-align:center"><?= $inactive ? '' : $stats['tr'] ?></td>
                <td style="text-align:center"><?= $inactive ? '' : $indice ?></td>
            </tr>
            <?php endforeach ?>
        </table>
        <br>
    </div>
<?php endforeach /* tours */ ?>
</div><!-- .cbb -->
</main>
</body>
</html>
