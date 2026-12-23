<?php
$epreuve = (int)($params['epreuve'] ?? 0);
if (!function_exists('h')) {
  function h(string $v): string
  {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
  }
}
if (!function_exists('drapeau')) {
  function drapeau(string $nation): string
  {
    if ($nation === '') return '';
    $code = h($nation);
    return '<img src="images/drapeaux/' . $code . '.png" alt="' . $code . '" title="' . $code . '" style="height:11px;vertical-align:baseline">';
  }
}
$statutsMasques = ['X', '', null];
$statutsAbsence = ['DNS', 'MED', 'F', 'A', 'E'];
$libellesStatut = ['DNS' => 'DNS', 'MED' => 'MED', 'F' => 'F', 'A' => 'A', 'E' => 'E'];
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
  <div>
    <center>
      <?php require __DIR__ . '/../_competition_view_heading.php'; ?>
    </center>
    <?php foreach (($data['tours'] ?? []) as $tour): ?>
      <?php $numeroTour = preg_replace('/^(?:Tour\s*)?n[°º]\s*/iu', '', trim((string)($tour['id'] ?? ''))); ?>
      <h5>Tour n°<?= h($numeroTour) ?></h5>
      <?php foreach ($tour['poules'] as $poule): ?>
        <div class="table-responsive">
          <table class="table table-striped table-hover">
            <caption>
              Tour n°<?= h($numeroTour) ?> - Poule n°<?= h($poule['id']) ?>
              <?php if ($poule['arbitre'] !== ''): ?>
                - Arbitre : <?= h($poule['arbitre']) ?>
              <?php endif; ?>
              <?php if ($poule['heure'] !== ''): ?> - <b><?= h($poule['heure']) ?></b><?php endif; ?>
              <?php if ($poule['piste'] !== ''): ?> - <b>Piste <?= h($poule['piste']) ?></b><?php endif; ?>
            </caption>
            <tr class="overheader">
              <th class="centre3 sorttable_nosort">N°</th>
              <th class="centre3 sorttable_nosort">Nation</th>
              <th class="centre3 sorttable_nosort">Nom</th>
              <th class="centre3 sorttable_nosort">Prénom</th>
              <th class="centre3 sorttable_nosort">Club</th>
              <?php foreach ($poule['tireurs'] as $i => $_): ?>
                <th class="centre3 sorttable_nosort <?= !empty($_['inactive']) ? 'pool-inactive' : '' ?>"><?= $i + 1 ?></th>
              <?php endforeach; ?>
              <th class="vide sorttable_nosort"></th>
              <th class="centre"><b>V/M</b></th>
              <th class="centre3 sorttable_nosort">TD</th>
              <th class="centre3 sorttable_nosort">TR</th>
                <th class="centre3 sorttable_nosort">Ind.</th>
              <th class="centre3 sorttable_nosort">Pl</th>
            </tr>
            <?php foreach ($poule['tireurs'] as $tp): ?>
              <?php $t = $tp['tireur']; $inactive = !empty($tp['inactive']); ?>
              <tr class="<?= $inactive ? 'pool-inactive' : '' ?>" onclick="window.location='index.php?<?= htmlspecialchars(http_build_query(isset($params['fichier']) ? ['fichier' => $params['fichier']] : ['epreuve' => $epreuve]), ENT_QUOTES, 'UTF-8') ?>&amp;mode=Parcours&amp;id=<?= $tp['ref'] ?>';" style="cursor:pointer">
                <th class="centre3 sorttable_nosort"><?= $tp['noDansPoule'] ?></th>
                <td class="centre"><?= $t ? drapeau($t['nation']) : '' ?></td>
                <td style="text-align:center"><?= h((string)($t['nom'] ?? '')) ?></td>
                <td style="text-align:center"><?= h((string)($t['prenom'] ?? '')) ?></td>
                <td style="text-align:center"><?= h((string)($t['club'] ?? '')) ?></td>
                <?php foreach ($poule['tireurs'] as $adv): ?>
                  <?php if ($inactive || !empty($adv['inactive'])): ?><td class="pool-inactive"></td>
                  <?php elseif ($adv['ref'] === $tp['ref']): ?>
                    <td align="center" class="bloc"></td>
                  <?php else: ?>
                    <td class="centre14 <?= str_starts_with((string)($poule['scores'][$tp['ref']][$adv['ref']] ?? ''), 'V') ? 'pool-victory' : '' ?>">
                      <?= h((string)($poule['scores'][$tp['ref']][$adv['ref']] ?? '')) ?>
                    </td>
                  <?php endif; ?>
                <?php endforeach; ?>
                <td class="vide"></td>
                <td class="centre15"><b><?= $inactive ? '' : number_format($tp['nbMatches'] > 0 ? $tp['nbVictoires'] / $tp['nbMatches'] : 0, 3, ',', '') ?></b></td>
                <td class="centre"><?= $inactive ? '' : $tp['td'] ?></td>
                <td class="centre"><?= $inactive ? '' : $tp['tr'] ?></td>
                <td class="centre"><?= $inactive ? '' : $tp['td'] - $tp['tr'] ?></td>
                <td class="centre"><?= $inactive ? '' : $tp['rangPoule'] ?></td>
              </tr>
            <?php endforeach; ?>
          </table>
        </div>
      <?php endforeach; ?>
      <hr/>
      <div class="table-responsive">
        <h5>Classement à l'issue du tour n°<?= h($numeroTour) ?></h5>
        <table class="table table-striped table-hover sortable">
          <tr class="overheader">
            <th class="centre">Pl.</th>
            <th class="centre3 sorttable_nosort">Nation</th>
            <th class="centre">Nom</th>
            <th class="centre3 sorttable_nosort">Prénom</th>
            <th class="centre">Club</th>
            <th class="centre">V/M</th>
            <th class="centre">TD</th>
            <th class="centre">TR</th>
            <th class="centre">Ind.</th>
          </tr>
          <?php
          // Tireurs normaux d'abord, triés par RangFinal
          $tousLesTireurs = array_values($tour['classement'] ?? []);
          $normaux = array_filter($tousLesTireurs, fn($r) => !in_array($r['statut'] ?? '', $statutsAbsence, true));
          $absents = array_filter($tousLesTireurs, fn($r) =>  in_array($r['statut'] ?? '', $statutsAbsence, true));
          usort($normaux, fn($a, $b) => $a['rangFinal'] <=> $b['rangFinal']);
          usort($absents, fn($a, $b) => $a['rangFinal'] <=> $b['rangFinal']);
          foreach (array_merge($normaux, $absents) as $ligne):
              $ref = $ligne['ref'];
              $t   = $tour['tireursIndex'][$ref] ?? null;
              $statut = $ligne['statut'] ?? '';
              $inactive = in_array($statut, ['A','AB','ABD','DNF','MED','F','DNS','ABS','E','EXC','EXCL','DSQ'], true);
              // Stats depuis les poules
              $vm = $td = $tr = '';
              foreach ($tour['poules'] as $poule) {
                  foreach ($poule['tireurs'] as $tp) {
                      if ($tp['ref'] !== $ref) continue;
                      $inactive = $inactive || !empty($tp['inactive']);
                      $vm = $tp['nbMatches'] > 0
                          ? number_format($tp['nbVictoires'] / $tp['nbMatches'], 3, ',', '')
                          : '0,000';
                      $td = $tp['td'];
                      $tr = $tp['tr'];
                  }
              }
              if ($inactive) $vm = $td = $tr = '';
          ?>
            <tr onclick="window.location='index.php?<?= htmlspecialchars(http_build_query(isset($params['fichier']) ? ['fichier' => $params['fichier']] : ['epreuve' => $epreuve]), ENT_QUOTES, 'UTF-8') ?>&amp;mode=Parcours&amp;id=<?= $ref ?>';"
                style="cursor:pointer"
                <?= $inactive ? 'class="pool-inactive"' : (!in_array($statut, ['Q', 'X'], true) ? 'class="elimine"' : '') ?>>
              <td class="centre">
                <?= in_array($statut, $statutsAbsence, true) ? h($libellesStatut[$statut] ?? $statut) : $ligne['rangFinal'] ?>
              </td>
              <td class="centre"><?= $t ? drapeau($t['nation']) : '' ?></td>
              <td style="text-align:center"><?= h((string)($t['nom'] ?? '')) ?></td>
              <td style="text-align:center"><?= h((string)($t['prenom'] ?? '')) ?></td>
              <td style="text-align:center"><?= h((string)($t['club'] ?? '')) ?></td>
              <td style="text-align:center"><b><?= h((string)$vm) ?></b></td>
              <td style="text-align:center"><?= h((string)$td) ?></td>
              <td style="text-align:center"><?= h((string)$tr) ?></td>
              <td style="text-align:center"><?= h((string)(is_numeric($td) && is_numeric($tr) ? $td - $tr : '')) ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
        <br/>
      </div>
    <?php endforeach; ?>
  </div>
</main>
</body>
</html>
