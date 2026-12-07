<?php
require_once __DIR__ . '/../_bracket_helpers.php';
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
/**
 * Retourne les données d'un match donné dans une SuiteDeTableaux.
 * $suite  = $data['suites'][$suiteTabNb - 1]
 * $taille = taille du tableau (256, 128, 64…)
 * $matchId = identifiant du match (1-based)
 */
if (!function_exists('getMatch')) {
  function getMatch(array $suite, int $taille, int $matchId): ?array
  {
    return $suite['tableaux'][$taille][$matchId] ?? null;
  }
}
/**
 * Affiche un tireur dans un match de tableau.
 */
if (!function_exists('afficheTireur')) {
  function afficheTireur(array $tireur, bool $gagnant, bool $avecRang, array $tireursIndex, bool $avecScore = true, array $params = []): string
  {
    $ref    = $tireur['ref']         ?? '';
    $score  = $tireur['score']       ?? '';
    $statut = $tireur['statut']      ?? '';
    $rang   = ($tireur['rangInitial'] ?? 0);
    $t      = $tireursIndex[$ref]    ?? null;
    $nom    = $t ? h($t['nom'])    : '';
    $prenom = $t ? h($t['prenom']) : '';
    $club   = $t ? h($t['club'])   : '';
    $nation = $t ? ($t['nation'] ?? '') : '';
    $bold = $gagnant ? ' style="font-weight:bold"' : '';
    $rangStr = '';
    if ($rang > 0) {
      $pad = $rang < 10
        ? str_pad((string)$rang, 3, "\u{00A0}", STR_PAD_LEFT)
        : (string)$rang;
      $rangStr = '<span style="font-size:0.7em">' . h((string)$pad) . ' </span>';
    }
    $intitule = $rangStr
      . ($nation !== '' ? drapeau($nation) . ' ' : '')
      . $prenom . ' ' . $nom;
    if ($t !== null && (int)$ref > 0) {
      $source = isset($params['fichier']) ? ['fichier' => $params['fichier']] : ['epreuve' => $params['epreuve'] ?? ''];
      $url = 'index.php?' . http_build_query($source + ['mode' => 'Parcours', 'id' => (int)$ref]);
      $intitule = '<a class="bracket-person" href="' . h($url) . '">' . $intitule . '</a>';
    }
    $scoreHtml = '';
    if ($avecScore || bracketSpecialStatus($statut)) {
      $scoreAffiche = bracketScoreLabel($statut, $score);
      $scoreHtml = '<div class="score"' . $bold . '>' . h($scoreAffiche) . '</div>';
    }
    return '<div class="tireur">'
      . '<div class="intitule"' . $bold . ' title="' . $club . '">' . $intitule
      . ($club !== '' ? ' <span class="bracket-club">' . $club . '</span>' : '') . '</div>'
      . $scoreHtml
      . '</div>';
  }
}
/**
 * Affiche un bloc match complet (2 tireurs + arbitre + heure/piste).
 */
if (!function_exists('afficheMatch')) {
  function afficheMatch(array $suite, int $taille, int $matchId, bool $avecRang, array $tireursIndex): string
  {
    $match = getMatch($suite, $taille, $matchId);
    if (isset($match['equipes'])) {
      require_once __DIR__ . '/../CompetitionEquipe/_helpers.php';
      return renderTeamMatch($match, $suite['_params'] ?? [], null, $taille);
    }
    $html = '<div class="match individual-match">';
    if ($match) {
      $tireurs = $match['tireurs'] ?? [];
      if (count($tireurs) === 1) {
        // Un seul tireur : exempt — pas de score, pas d'arbitre, pas de piste
        $t = $tireurs[0];
        $solo = afficheTireur($t, true, $avecRang, $tireursIndex, false, $suite['_params'] ?? []);
        $exempt = '<div class="tireur"><div class="intitule"></div></div>';
        $html .= bracketSoloSlot($t, $taille) === 1 ? $exempt . $solo : $solo . $exempt;
      } else {
        // Match normal : 2 tireurs + arbitre + piste
        foreach ($tireurs as $t) {
          $gagnant = ($t['statut'] ?? '') === 'V';
          $html .= afficheTireur($t, $gagnant, $avecRang, $tireursIndex, true, $suite['_params'] ?? []);
        }

      }
    } else {
      // Match inexistant
      $html .= '<div class="tireur">...</div><div class="tireur">...</div>';
    }
    $html .= '</div>';
    return $html;
  }
}
/**
 * Génère le HTML d'un niveau de tableau (TabNiv_4, TabNiv_3, TabNiv_2).
 * $niveaux : nombre de niveaux (4, 3, 2)
 */
if (!function_exists('tabNiv')) {
  function tabNiv(array $suite, int $taille, int $groupe, int $niveaux, array $tireursIndex, string $couleur = '#57accf'): string
  {
    if ($niveaux === 2) {
      $largeur = 600;
      $html = '<div class="root" style="width:' . $largeur . 'px !important">';
      $html .= '<div class="label final" style="--match-accent:' . $couleur . '">' . afficheMatch($suite, intdiv($taille, 2), $groupe + 1, false, $tireursIndex) . '</div>';
      $html .= '<div class="branch lv1">';
      $html .= '<div class="entry"><div class="label" style="--match-accent:' . $couleur . '">' . afficheMatch($suite, $taille, $groupe * 2 + 1, false, $tireursIndex) . '</div></div>';
      $html .= '<div class="entry"><div class="label" style="--match-accent:' . $couleur . '">' . afficheMatch($suite, $taille, $groupe * 2 + 2, false, $tireursIndex) . '</div></div>';
      $html .= '</div></div>';
      return $html;
    }
    if ($niveaux === 3) {
      $t2 = intdiv($taille, 2);
      $t4 = intdiv($taille, 4);
      $largeur = 900;
      $html = '<div class="root" style="width:' . $largeur . 'px !important">';
      $html .= '<div class="label final" style="--match-accent:' . $couleur . '">' . afficheMatch($suite, $t4, $groupe + 1, false, $tireursIndex) . '</div>';
      $html .= '<div class="branch lv1">';
      foreach ([0, 1] as $i) {
        $html .= '<div class="entry"><div class="label" style="--match-accent:' . $couleur . '">' . afficheMatch($suite, $t2, $groupe * 2 + $i + 1, false, $tireursIndex) . '</div>';
        $html .= '<div class="branch lv2">';
        foreach ([0, 1] as $j) {
          $html .= '<div class="entry"><div class="label" style="--match-accent:' . $couleur . '">' . afficheMatch($suite, $taille, $groupe * 4 + $i * 2 + $j + 1, false, $tireursIndex) . '</div></div>';
        }
        $html .= '</div></div>';
      }
      $html .= '</div></div>';
      return $html;
    }
    // niveaux === 4
    $t2 = intdiv($taille, 2);
    $t4 = intdiv($taille, 4);
    $t8 = intdiv($taille, 8);
    $largeur = ((int)log($taille, 2) * 300);
    $html  = '<div class="root" style="width:' . $largeur . 'px">';
    $html .= '<div class="label final" style="--match-accent:' . $couleur . '">' . afficheMatch($suite, $t8, $groupe + 1, false, $tireursIndex) . '</div>';
    $html .= '<div class="branch lv1">';
    foreach ([0, 1] as $i) {
      $html .= '<div class="entry"><div class="label" style="--match-accent:' . $couleur . '">' . afficheMatch($suite, $t4, $groupe * 2 + $i + 1, false, $tireursIndex) . '</div>';
      $html .= '<div class="branch lv2">';
      foreach ([0, 1] as $j) {
        $matchLv2 = $groupe * 4 + $i * 2 + $j + 1;
        $html .= '<div class="entry"><div class="label" style="--match-accent:' . $couleur . '">' . afficheMatch($suite, $t2, $matchLv2, false, $tireursIndex) . '</div>';
        $html .= '<div class="branch lv3">';
        foreach ([0, 1] as $k) {
          $matchLv3 = $groupe * 8 + $i * 4 + $j * 2 + $k + 1;
          $html .= '<div class="entry"><div class="label" style="--match-accent:' . $couleur . '">' . afficheMatch($suite, $taille, $matchLv3, true, $tireursIndex) . '</div></div>';
        }
        $html .= '</div></div>';
      }
      $html .= '</div></div>';
    }
    $html .= '</div></div>';
    return $html;
  }
}
?>
  <?php
  if (!function_exists('bracketHasParticipants')) {
    function bracketHasParticipants(array $suite, int $size, int $matchId, int $maxSize): bool
    {
      $start = $end = $matchId;
      for ($round = $size; $round <= $maxSize; $round *= 2) {
        foreach ($suite['tableaux'][$round] ?? [] as $id => $match) {
          if ($id < $start || $id > $end) continue;
          foreach ($match['equipes'] ?? $match['tireurs'] ?? [] as $participant) {
            if ((int)($participant['ref'] ?? 0) > 0) return true;
          }
        }
        $start = $start * 2 - 1;
        $end *= 2;
      }
      return false;
    }
  }
  if (!function_exists('renderContinuousBracket')) {
    function renderContinuousBracket(array $suite, int $size, int $matchId, int $maxSize, array $index, array $colors, bool $root = false, int $minSize = 2): string
    {
      if (!bracketHasParticipants($suite, $size, $matchId, $maxSize)) {
        return $root ? '' : '<div class="entry bracket-empty" aria-hidden="true" style="min-height:calc(' . (int)($maxSize / $size) . ' * var(--bracket-row-height,110px))"></div>';
      }
      $match = $suite['tableaux'][$size][$matchId] ?? [];
      $hasMatch = (bool)array_filter($match['equipes'] ?? $match['tireurs'] ?? [], static fn($p) => (int)($p['ref'] ?? 0) > 0);
      $finalSize = 4;
      $quarter = min(3, (int)floor(($matchId - 1) / max(1, $size / 8)));
      $color = $size <= $finalSize ? $colors[4] : $colors[$quarter];
      $class = ($root ? 'root' : 'entry') . ($hasMatch ? '' : ' bracket-missing');
      $width = max(360, ((int)log($maxSize / $minSize, 2) + 1) * 360);
      $html = '<div class="' . $class . '"' . ($root ? ' style="width:' . $width . 'px !important"' : '') . '>';
      if ($hasMatch) $html .= '<div class="label' . ($root ? ' final' : '') . '" style="--match-accent:' . $color . '">'
          . afficheMatch($suite, $size, $matchId, true, $index) . '</div>';
      if ($hasMatch && count($match['equipes'] ?? $match['tireurs'] ?? []) > 1) $html .= bracketMatchMetadata($match);
      if ($size < $maxSize) {
        $html .= '<div class="branch">';
        $html .= renderContinuousBracket($suite, $size * 2, $matchId * 2 - 1, $maxSize, $index, $colors, false, $minSize);
        $html .= renderContinuousBracket($suite, $size * 2, $matchId * 2, $maxSize, $index, $colors, false, $minSize);
        $html .= '</div>';
      }
      return $html . '</div>';
    }
  }
  $colors = ['#9bbfdf', '#a4ceb4', '#e3cf8d', '#dfabab', '#555d68'];
  $suites = $data['suites'] ?? [];
  $suiteTableau16 = null;
  foreach ($suites as $numeroSuite => $suite) {
    if ((int)($suite['taillePrincipale'] ?? 0) >= 16 && bracketHasParticipants($suite, 2, 1, 16)) {
      $suiteTableau16 = $numeroSuite;
      break;
    }
  }
  ?>
<!DOCTYPE html>
<html lang="fr">
<?php require __DIR__ . '/../_head.php'; ?>
<body class="competition-page competition-tableau bracket-individual">
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.3/jquery.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <script type="text/javascript" src="js/jquery.tablesorter.min.js"></script>
  <script src="js/sorttable.js"></script>
  <?php $activeMode = 'Tableau';
  require __DIR__ . '/../_navbar.php'; ?>
<main class="competition-layout">
  <div>
    <center>
      <?php require __DIR__ . '/../_competition_view_heading.php'; ?>
    </center>
  </div>
  <?php foreach ($suites as $numeroSuite => $suite):
    $suite['_params'] = $params;
    $maxSize = (int)($suite['taillePrincipale'] ?? 0);
    if ($maxSize < 2) continue;
    $title = trim((string)($suite['titre'] ?? ''));
    $index = $data['tireursIndex'] ?? [];
    // Reserve the same row height everywhere so long metadata cannot overlap the next match.
    $rowHeight = 84;
    foreach ($suite['tableaux'] ?? [] as $matches) {
      foreach ($matches as $matchInfo) {
        $metadata = trim(($matchInfo['arbitre'] ?? '') . ' ' . ($matchInfo['heure'] ?? '') . ' ' . ($matchInfo['piste'] ?? ''));
        $metadataLines = max(1, (int)ceil((mb_strlen($metadata, 'UTF-8') + 10) / 45));
        $rowHeight = max($rowHeight, 70 + 14 * $metadataLines);

      }
    }

    $upper = '';
    $lower = '';
    if ($maxSize > 16) {
      for ($matchId = 1; $matchId <= 8; $matchId++) {
        $upper .= renderContinuousBracket($suite, 16, $matchId, $maxSize, $index, $colors, true, 16);
      }
      $lower = renderContinuousBracket($suite, 2, 1, 16, $index, $colors, true);
    } else {
      $upper = renderContinuousBracket($suite, 2, 1, $maxSize, $index, $colors, true);
    }
  ?>
    <?php if ($upper !== ''): ?>
    <?php $ancreTableau16 = $numeroSuite === $suiteTableau16 && $maxSize === 16; ?>
    <section<?= $ancreTableau16 ? ' id="tableau-16"' : '' ?> class="cbb table-responsive vue bracket-continuous" style="--bracket-row-height:<?= $rowHeight ?>px<?= $ancreTableau16 ? ';scroll-margin-top:85px' : '' ?>" tabindex="0" role="region" aria-label="<?= h($title ?: 'Tableau') ?>">
      <?php if ($title !== '' && mb_strtolower($title, 'UTF-8') !== 'tableau direct'): ?>
        <h3><?= h($title) ?></h3>
      <?php endif; ?>
      <div class="bracket-to-sixteen"><?= $upper ?></div>
    </section>
    <?php endif; ?>
    <?php if ($lower !== ''): ?>
      <?php $ancreTableau16 = $numeroSuite === $suiteTableau16; ?>
      <section<?= $ancreTableau16 ? ' id="tableau-16"' : '' ?> class="cbb table-responsive vue bracket-continuous" style="--bracket-row-height:<?= $rowHeight ?>px<?= $ancreTableau16 ? ';scroll-margin-top:85px' : '' ?>" tabindex="0" role="region" aria-label="<?= h(($title ? $title . ' - ' : '') . 'Tableau 16') ?>">
        <?php if ($upper === '' && $title !== '' && mb_strtolower($title, 'UTF-8') !== 'tableau direct'): ?><h3><?= h($title) ?></h3><?php endif; ?>
        <h3>Tableau 16</h3>
        <?= $lower ?>
      </section>
    <?php endif; ?>
  <?php endforeach; ?>
</main>
</body>
</html>
