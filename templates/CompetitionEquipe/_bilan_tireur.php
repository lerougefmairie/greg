<?php $difference = $bilanTireur['difference'] ?? null; ?> &mdash;
<strong><?= $bilanTireur['scoreCumule'] ?? '&#8212;' ?></strong> pour,
<strong><?= $bilanTireur['touchesContre'] ?? '&#8212;' ?></strong> contre,
<strong class="team-difference <?= $difference > 0 ? 'team-positive' : ($difference < 0 ? 'team-negative' : '') ?>"><?= $difference === null ? '&#8212;' : ($difference > 0 ? '+' . $difference : $difference) ?></strong>
