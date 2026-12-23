<?php require_once __DIR__ . '/_helpers.php'; ?>
<div class="team-match-trigger <?= isset($scoreLabel) ? 'team-pool-trigger' : 'match' ?>" tabindex="0" role="button" aria-label="D&#233;tail du match <?= teamEscape((string)$match['id']) ?>" aria-haspopup="dialog">
<?php if (isset($scoreLabel)): ?>
<?= teamEscape($scoreLabel) ?>
<?php else: ?>
<?php
$solo = count($match['equipes']) === 1;
$rows = [];
foreach ($match['equipes'] as $participant) {
    $team = $participant['equipe'];
    $bold = $solo || $participant['statut'] === 'V' ? ' style="font-weight:bold"' : '';
    $rank = (int)($participant['rangInitial'] ?? 0);
    $name = ($rank > 0 ? '<span style="font-size:0.7em">' . $rank . ' </span>' : '');
    if ($team['nation'] !== '') $name .= '<img src="images/drapeaux/' . teamEscape($team['nation']) . '.png" alt="' . teamEscape($team['nation']) . '" style="height:11px;vertical-align:baseline"> ';
    $name .= teamEscape($team['nom']);
    $rows[] = '<div class="tireur"><div class="intitule" data-membres="' . membresRechercheEquipe($team) . '"' . $bold . '>' . $name . '</div>'
        . ($solo && !bracketSpecialStatus($participant['statut']) ? '' : '<div class="score"' . $bold . '>' . teamEscape(bracketScoreLabel($participant['statut'], $participant['score'])) . '</div>') . '</div>';
}
if ($solo) {
    $exempt = '<div class="tireur"><div class="intitule"></div></div>';
    echo bracketSoloSlot($match['equipes'][0], $size ?? 0) === 1 ? $exempt . $rows[0] : $rows[0] . $exempt;
} else {
    echo implode('', $rows);

}
?>
<?php endif; ?>
<template class="team-match-content">
<h2>D&#233;tail du match <?= teamEscape((string)$match['id']) ?></h2>
<?php foreach ($match['equipes'] as $participant): ?>
<p><strong><?= teamEscape($participant['equipe']['nom']) ?></strong><?php if (count($match['equipes']) > 1): ?> : <?= teamEscape(bracketScoreLabel($participant['statut'], $participant['score'])) ?><?php endif; ?></p>
<?php endforeach; ?>
  <div class="team-match-detail">
    <p><?= teamEscape($match['contexte']) ?></p>
    <dl>
      <dt>Horaire</dt><dd><?= teamEscape($match['heure'] ?: 'Non renseigné') ?></dd>
      <dt>Piste</dt><dd><?= teamEscape($match['piste'] ?: 'Non renseignée') ?></dd>
      <?php if (trim($match['arbitre']) !== ''): ?><dt>Arbitre</dt><dd><?= teamEscape($match['arbitre']) ?></dd><?php endif; ?>
    </dl>
    <?php require __DIR__ . '/_relays.php'; ?>
    <?php $compositionMatch = $match; require __DIR__ . '/_compositions.php'; ?>
  </div>
</template>
</div>
