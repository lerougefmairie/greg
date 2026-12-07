<?php
$epreuve = (int)($params['epreuve'] ?? 0);
$tireurId = (int)($params['tireur_id'] ?? 0);
$tireur = $data['tireur'] ?? [];
$isTeam = !empty($data['isTeam']);
$sexe = $isTeam ? 'F' : (string)($data['sexeTireur'] ?? $data['sexe'] ?? 'X');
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
if (!function_exists('pronounMaj')) {
function pronounMaj(string $sexe): string
{
  return match ($sexe) { 'F' => 'Elle', 'M' => 'Il', default => 'Il/elle' };
}
function pronounMin(string $sexe): string
{
  return match ($sexe) { 'F' => 'elle', 'M' => 'il', default => 'il/elle' };
}
function tireurWord(string $sexe): string
{
  return match ($sexe) { 'F' => 'tireuse', 'M' => 'tireur', default => 'tireur/tireuse' };
}
function placeLabel(int $place, string $sexe): string
{
  if ($place <= 0) {
    return match ($sexe) { 'F' => 'non classée', 'M' => 'non classé', default => 'non classé(e)' };
  }
  if ($place > 1) {
    return $place . 'ème';
  }
  return match ($sexe) { 'F' => '1ère', 'M' => '1er', default => '1er/1ère' };
}
}
?>
<!DOCTYPE html>
<html lang="fr">
<?php require __DIR__ . '/../_head.php'; ?>
<body class="journey-page">
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.3/jquery.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <script type="text/javascript" src="js/jquery.tablesorter.min.js"></script>
  <script src="js/sorttable.js"></script>
  <?php $activeMode = 'Parcours'; require __DIR__ . '/../_navbar.php'; ?>
  <main class="journey-layout">
  <header class="journey-heading">
    <center>
      <?php require __DIR__ . '/../_competition_heading.php'; ?>
    </center>
  </header>
  <div class="journey-content">
    <div class="journey-container">
      <div class="journey-summary">
        <div class="journey-profile">
          <div class="panel panel-primary">
            <div class="panel-heading">
              <h3 class="panel-title"> Fiche <?= $isTeam ? '&#233;quipe' : tireurWord($sexe) ?></h3>
            </div>
            <div class="panel-body panel-body2">
              <?= h(trim((string)($tireur['prenom'] ?? '') . ' ' . (string)($tireur['nom'] ?? ''))) ?>
<?php if (!$isTeam && trim((string)($tireur['club'] ?? '')) !== ''): ?><small>Club : <?= h(trim((string)$tireur['club'])) ?></small><?php endif; ?>
              <?php if ($isTeam): ?>
                <?php
                  $bilanEquipe = $data['bilanEquipe'] ?? [];
                  $nbMatchsDetailles = $bilanEquipe['nbMatchsDetailles'] ?? 0;
                  $nbMatchs = count($data['matchs'] ?? []);
                ?>
                <br><small>
                <?php foreach ($tireur['membres'] ?? [] as $member): ?>
                  <?= h(trim($member['prenom'] . ' ' . $member['nom'])) ?><?php
                    $bilanTireur = $bilanEquipe['membres'][$member['id']] ?? null;
                    if ($bilanTireur !== null) require __DIR__ . '/../CompetitionEquipe/_bilan_tireur.php';
                  ?><br>
                <?php endforeach; ?>
                <?php if ($nbMatchsDetailles > 0 && $nbMatchsDetailles < $nbMatchs): ?>
                  Cumul sur <?= $nbMatchsDetailles ?> des <?= $nbMatchs ?> matchs (relais disponibles).
                <?php endif; ?>
                </small>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="journey-ranking">
          <div class="panel panel-danger">
            <div class="panel-heading">
              <h3 class="panel-title">R&eacute;sultat Final</h3>
            </div>
            <div class="panel-body panel-body2">
              <?= h(placeLabel((int)($tireur['classement'] ?? 0), $sexe)) ?>
            </div>
          </div>
        </div>
      </div>
      <div>
        <div class="journey-history">
          <div class="panel panel-warning">
            <div class="panel-heading">
              <h6>Parcours dans la comp&eacute;tition</h6>
            </div>
            <div class="panel-body">
            <?php
              $statutsAbsence = ['MED', 'DNS', 'A', 'E', 'F'];
              $absent = match ($sexe) { 'F' => "était absente", 'M' => "était absent", default => "était absent(e)" };
              $exclu = match ($sexe) { 'F' => "a été exclue", 'M' => "a été exclu", default => "a été exclu(e)" };
              $messagesStatut = [
                  'MED' => "a abandonné pour raison médicale",
                  'DNS' => $absent, 'A' => "a abandonné", 'E' => $exclu, 'F' => "était forfait",
              ];

            ?>
              <?php foreach (($data['phases'] ?? []) as $phase): ?>
              <section class="journey-stage">
              <h3 class="journey-stage-title">Poules . <?= h((string)($phase['tour'] ?? '1')) ?> Tour</h3>
              <?php
                $statutPhase = (string)($phase['statut'] ?? '');
                $phaseAbsence = in_array($statutPhase, $statutsAbsence, true);
                $matchesPhase = $phase['matches'] ?? [];
                if ($phaseAbsence) {
                    $matchesPhase = array_filter($matchesPhase, static fn($match) => !empty($match['detailEquipe']));
                }
              ?>
              <?php if ($phaseAbsence): ?>
                Au <?= h((string)($phase['tour'] ?? '1')) ?> tour,
                <?= h($isTeam ? "l'\u{00E9}quipe" : pronounMin($sexe)) ?>
                <?= h($messagesStatut[$statutPhase] ?? $statutPhase) ?>.
                <br>
                <?php else: ?>
                Au <?= h((string)($phase['tour'] ?? '1')) ?> tour, <?= h($isTeam ? "l'\u{00E9}quipe" : pronounMin($sexe)) ?> termine <?= h(placeLabel((int)($phase['rangPoule'] ?? 0), $sexe)) ?> de sa poule. <?= h($isTeam ? "L'\u{00E9}quipe" : pronounMaj($sexe)) ?> a remporté <?= h((string)($phase['nbVictoires'] ?? 0)) ?> matches sur <?= h((string)($phase['nbMatches'] ?? 0)) ?>.
                <br>
                <?= h($isTeam ? "L'\u{00E9}quipe" : pronounMaj($sexe)) ?> a mis <?= h((string)($phase['td'] ?? 0)) ?> touches. <?= h($isTeam ? "L'\u{00E9}quipe" : pronounMaj($sexe)) ?> a reçu <?= h((string)($phase['tr'] ?? 0)) ?> touches.
                <br><br>
                <?php endif; ?>
                <?php if (!$phaseAbsence || $matchesPhase): ?>
                Le détail de ses matches de poule est le suivant&nbsp;:
                <ul>
                  <?php foreach ($matchesPhase as $match): ?>
                    <li>
                      <?= h($isTeam ? "l'\u{00E9}quipe" : pronounMin($sexe)) ?> a
                      <span style="color:<?= ($match['resultat_class'] === 'danger') ? 'red' : 'green' ?>">
                        <?= h(' ' . $match['resultat'] . ' ') ?>
                      </span>
                      contre<span style="word-wrap:break-word">
                        <?= h((string)($match['opponent'] ?? '')) ?>
                        <?php if (!empty($match['nation'])): ?>
                          <?= drapeau($match['nation']) ?>
                        <?php endif; ?>
                      </span>
                      : <?= h($match['score_self']) ?> touches contre <?= h($match['score_opp']) ?>
                      <?php if (!empty($match['detailEquipe'])): ?>
                        <div class="team-match-detail">
                          <?php $compositionMatch = $match['detailEquipe']; require __DIR__ . '/../CompetitionEquipe/_compositions.php'; ?>
                        </div>
                      <?php endif; ?>
                    </li>
                  <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                <?php if (!$phaseAbsence): ?>
                A l'issue de ce tour, <?= h($isTeam ? "l'\u{00E9}quipe" : pronounMin($sexe)) ?> est&nbsp;<strong><?= h(placeLabel((int)($phase['rangFinal'] ?? 0), $sexe)) ?></strong>&nbsp;au classement intermédiaire.
                <br>
                <?php endif; ?>
              </section>
              <?php endforeach; ?>
              <?php foreach (($data['tableaux'] ?? []) as $tableau): ?>
                <section class="journey-stage">
                <h3 class="journey-stage-title"><?= h((string)($tableau['titre'] ?? 'Tableau')) ?></h3>
                En <?= h((string)($tableau['titre'] ?? '')) ?>,
                <?php foreach (($tableau['matches'] ?? []) as $match): ?>
                  <?php if ($match['opponent'] === null): ?>
                    <?= h($isTeam ? "l'\u{00E9}quipe" : pronounMin($sexe)) ?> était <?= match ($sexe) { 'F' => 'exemptée', 'M' => 'exempté', default => 'exempté(e)' } ?>.
                  <?php else: ?>
                    <?= h($isTeam ? "l'\u{00E9}quipe" : pronounMin($sexe)) ?> a
                    <span style="color:<?= ($match['resultat_class'] === 'danger') ? 'red' : 'green' ?>">
                      <?= h(' ' . $match['resultat'] . ' ') ?>
                    </span>
                    contre<span style="word-wrap:break-word">
                      <?= h($match['opponent']) ?>
                      <?php if (!empty($match['nation'])): ?>
                        <?= drapeau($match['nation']) ?>
                      <?php endif; ?>
                    </span>
                    : <?= h($match['score_self']) ?> touches contre <?= h($match['score_opp']) ?>
                    <?php if (!empty($match['detailEquipe'])): ?>
                      <div class="team-match-detail">
                        <?php $compositionMatch = $match['detailEquipe']; require __DIR__ . '/../CompetitionEquipe/_compositions.php'; ?>
                      </div>
                    <?php endif; ?>
                  <?php endif; ?>
                <?php endforeach; ?>
                </section>
              <?php endforeach; ?>
              <?php if (empty($data['phases']) && empty($data['tableaux'])): ?><p class="journey-empty">Aucune rencontre disponible pour le moment.</p><?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  </main>
</body>
</html>
