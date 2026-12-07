<?php
require_once __DIR__ . '/../_bracket_helpers.php';
$esc = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$name = static fn($p) => trim(($p['prenom'] ?? '') . ' ' . ($p['nom'] ?? ''));
$ratio = static fn($v, $m) => number_format($m > 0 ? $v / $m : 0, 3, ',', '');
$table = static function (array $headers, array $rows, array $rowClasses = []) use ($esc): string {
    $html = '<table' . (count($rows) <= 10 ? ' class="small-table"' : '') . '><thead><tr>';
    foreach ($headers as $head) $html .= '<th>' . $esc($head) . '</th>';
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $i => $row) {
        $html .= '<tr class="' . (($i % 2 ? 'even' : 'odd') . ' ' . ($rowClasses[$i] ?? '')) . '">';
        foreach ($row as $column => $value) {
            $cellClass = ($headers[$column] ?? '') === 'V/M' ? 'ratio' : (preg_match('/^V[0-9]*$/', (string)$value) ? 'victory' : '');
            $html .= '<td class="' . $cellClass . '">' . $esc($value) . '</td>';
        }
        $html .= '</tr>';
    }
    return $html . '</tbody></table>';
};
$titles = ['Classement' => 'Classement final', 'Inscrits' => 'Inscrits', 'Poules' => 'Poules', 'Tableau' => 'Tableaux et rencontres'];
$sexes = ['M' => 'Hommes', 'H' => 'Hommes', 'F' => 'Dames', 'X' => 'Mixte', 'MF' => 'Mixte'];
$weapons = ['E' => 'Épée', 'F' => 'Fleuret', 'S' => 'Sabre'];
$meta = array_filter([$data['date'] ?? '', $data['organisateur'] ?? '', $weapons[$data['arme'] ?? ''] ?? ($data['arme'] ?? ''), $sexes[$data['sexe'] ?? ''] ?? ($data['sexe'] ?? ''), $data['categorie'] ?? '', $data['lieu'] ?? '']);
?>
<div class="brand">GREG / <?= $isTeam ? 'PAR ÉQUIPE' : 'INDIVIDUEL' ?></div>
<h1><?= $esc($data['titreLong'] ?? 'Résultats de compétition') ?></h1>
<p class="metadata"><?= $esc(implode(' - ', $meta)) ?></p>
<h2><?= $esc($titles[$mode]) ?></h2>
<?php if ($mode === 'Classement' || $mode === 'Inscrits'):
    $people = $isTeam ? ($data['equipes'] ?? []) : ($data['tireurs'] ?? []);
    $rows = [];
    $rowClasses = [];
    foreach ($people as $p) {
        $rank = $mode === 'Classement' ? ($p['classement'] ?? '') : ($p['ranking'] ?? '');
        if ($mode === 'Classement' && (int)$rank <= 0) $rank = $p['statut'] ?? '';
        $row = [$rank, $name($p)];
        if ($isTeam) {
            $members = array_map(static fn($m) => is_array($m) ? trim(($m['prenom'] ?? '') . ' ' . ($m['nom'] ?? '')) : $m, $p['membres'] ?? []);
            $row[] = implode(', ', $members);
        } else {
            $row[] = $p['club'] ?? '';
            $row[] = $p['categorie'] ?? '';
        }
        $row[] = $p['nation'] ?? '';
        if ($mode === 'Inscrits') $row[] = $p['statut_libelle'] ?? $p['statut'] ?? '';
        $rowClasses[] = $mode === 'Classement' ? match ((int)$rank) { 1 => 'gold', 2 => 'silver', 3 => 'bronze', default => '' } : '';
        $rows[] = $row;
    }
    $headers = [$mode === 'Classement' ? 'Place' : 'Série', $isTeam ? 'Équipe' : 'Tireur'];
    $headers = array_merge($headers, $isTeam ? ['Composition'] : ['Club', 'Catégorie'], ['Nation']);
    if ($mode === 'Inscrits') $headers[] = 'Statut';
    if ($rows): ?>
    <p class="count"><?= count($rows) ?> <?= $isTeam ? 'équipes' : 'tireurs' ?></p>
    <?= $table($headers, $rows, $rowClasses) ?>
    <?php else: ?><p class="empty">Aucun résultat disponible pour cette section.</p><?php endif;
    if ($mode === 'Inscrits' && !empty($data['arbitres'])):
        $rows = [];
        foreach ($data['arbitres'] as $a) $rows[] = [$name($a), $a['club'] ?? '', $a['nation'] ?? '', $a['diplome'] ?? '']; ?>
        <h3>Arbitres</h3><?= $table(['Arbitre', 'Club', 'Nation', 'Diplôme'], $rows) ?>
    <?php endif;
elseif ($mode === 'Poules'):
    $participantKey = $isTeam ? 'equipes' : 'tireurs';
    $detailKey = $isTeam ? 'equipe' : 'tireur';
    foreach ($data['tours'] ?? [] as $tour): ?>
        <h3>Tour <?= $esc($tour['id']) ?></h3>
        <?php $stats = [];
        foreach ($tour['poules'] as $pool):
            $participants = $pool[$participantKey];
            $headers = ['N°', $isTeam ? 'Équipe' : 'Tireur', 'Nation'];
            foreach ($participants as $p) $headers[] = $p['noDansPoule'];
            $headers = array_merge($headers, ['V/M', 'TD', 'TR', 'Ind.', 'Pl.']);
            $rows = [];
            foreach ($participants as $p) {
                $row = [$p['noDansPoule'], $name($p[$detailKey] ?? []), $p[$detailKey]['nation'] ?? ''];
                foreach ($participants as $opponent) {
                    $row[] = $p['ref'] === $opponent['ref'] ? '-' : (!empty($p['inactive']) || !empty($opponent['inactive']) ? '' : ($pool['scores'][$p['ref']][$opponent['ref']] ?? ''));
                }
                $row = array_merge($row, !empty($p['inactive']) ? ['', '', '', '', ''] : [$ratio($p['nbVictoires'], $p['nbMatches']), $p['td'], $p['tr'], $p['td'] - $p['tr'], $p['rangPoule']]);
                $rows[] = $row;
                $stats[$p['ref']] = $p;
            } ?>
            <div class="pool-block"><h4>Poule <?= $esc($pool['id']) ?><br><span class="pool-meta"><?= $esc(implode(' - ', array_filter([$pool['arbitre'] ?: '', $pool['heure'], $pool['piste'] !== '' ? 'Piste : ' . $pool['piste'] : '']))) ?></span></h4>
            <?= $table($headers, $rows) ?></div>
        <?php endforeach;
        $ranking = array_values($tour['classement'] ?? []);
        usort($ranking, static fn($a, $b) => ($a['rangFinal'] ?: PHP_INT_MAX) <=> ($b['rangFinal'] ?: PHP_INT_MAX));
        $rows = [];
        $index = $tour[$isTeam ? 'equipesIndex' : 'tireursIndex'];
        foreach ($ranking as $p) {
            $stat = $stats[$p['ref']] ?? null;
            $row = [$p['rangFinal'] ?: ($p['statut'] ?? ''), $name($index[$p['ref']] ?? []), $p['statut'] ?? ''];
            $row = array_merge($row, $stat === null || !empty($stat['inactive']) ? ['', '', '', ''] : [$ratio($stat['nbVictoires'], $stat['nbMatches']), $stat['td'], $stat['tr'], $stat['td'] - $stat['tr']]);
            $rows[] = $row;
        }
        if ($rows): ?><h3>Classement du tour <?= $esc($tour['id']) ?></h3><?= $table(['Place', $isTeam ? 'Équipe' : 'Tireur', 'Statut', 'V/M', 'TD', 'TR', 'Ind.'], $rows) ?><?php endif;
    endforeach;
    if (empty($data['tours'])): ?><p class="empty">Aucune poule disponible.</p><?php endif;
else:
    $index = $data[$isTeam ? 'equipesIndex' : 'tireursIndex'] ?? [];
    foreach ($data['suites'] ?? [] as $suite):
        $rounds = $suite['tableaux']; krsort($rounds, SORT_NUMERIC);
        $suiteTitleShown = false;
        foreach ($rounds as $size => $matches):
            ksort($matches, SORT_NUMERIC);
            $rows = [];
            foreach ($matches as $id => $match) {
                $parts = $match[$isTeam ? 'equipes' : 'tireurs'] ?? [];
                if (!$parts) continue;
                $left = $parts[0]; $right = $parts[1] ?? null;
                $leftName = $name($left['equipe'] ?? $index[$left['ref']] ?? []);
                $rightName = $right ? $name($right['equipe'] ?? $index[$right['ref']] ?? []) : '';
                $rows[] = [$id, $leftName, $right || bracketSpecialStatus($left['statut']) ? bracketScoreLabel($left['statut'], $left['score']) : '', $right ? bracketScoreLabel($right['statut'], $right['score']) : '', $rightName, $match['arbitre'] ?? '', trim(($match['heure'] ?? '') . ' ' . (($match['piste'] ?? '') !== '' ? 'Piste : ' . $match['piste'] : ''))];
            }
            if (!$rows) continue;
            if (!$suiteTitleShown): ?><h3><?= $esc($suite['titre'] ?: 'Tableau') ?></h3><?php $suiteTitleShown = true; endif; ?>
            <h4><?= $esc(match ((int)$size) { 2 => 'Finale', 4 => 'Demi-finales', 8 => 'Quarts de finale', default => 'Tableau de ' . $size }) ?></h4>
            <?= $table(['Match', $isTeam ? 'Équipe' : 'Tireur', 'Score', 'Score', 'Adversaire', 'Arbitre', 'Horaire / piste'], $rows) ?>
        <?php endforeach;
    endforeach;
    if (empty($data['suites'])): ?><p class="empty">Aucun tableau disponible.</p><?php endif;
endif; ?>
