<?php if (!empty($match['assauts'])): ?>
<h3>Détail des relais</h3>
<div class="table-responsive">
<table class="table table-striped table-bordered team-relays">
  <thead>
    <tr><th rowspan="2" scope="col">Relais</th>
    <?php foreach ($match['equipes'] as $participant): ?><th colspan="3" scope="colgroup"><?= teamEscape($participant['equipe']['nom']) ?></th><?php endforeach; ?></tr>
    <tr><th scope="col">Tireur</th><th scope="col">Touches</th><th scope="col">Score</th><th scope="col">Score</th><th scope="col">Touches</th><th scope="col">Tireur</th></tr>
  </thead>
  <tbody>
  <?php foreach ($match['assauts'] as $assaut): ?>
    <tr><th scope="row"><?= teamEscape($assaut['id']) ?></th>
    <?php $left = $assaut['cotes'][0]; $right = $assaut['cotes'][1]; ?>
      <td><?= teamEscape($left['nom']) ?></td>
      <td class="centre"><?= $left['touches'] ?? '&#8212;' ?></td>
      <td class="centre"><strong><?= $left['score'] ?? '&#8212;' ?></strong></td>
      <td class="centre"><strong><?= $right['score'] ?? '&#8212;' ?></strong></td>
      <td class="centre"><?= $right['touches'] ?? '&#8212;' ?></td>
      <td><?= teamEscape($right['nom']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php elseif (count($match['equipes']) > 1): ?>
<p>Le détail des relais n’est pas renseigné dans les résultats.</p>
<?php endif; ?>
