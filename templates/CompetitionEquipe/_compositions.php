<?php require_once __DIR__ . '/_helpers.php'; ?>
    <?php foreach ($compositionMatch['equipes'] as $participant): $team = $participant['equipe']; ?>
      <?php if (($activeMode ?? '') === 'Parcours'): ?>
      <h4><?= teamEscape($team['nom']) ?></h4>
      <?php else: ?>
      <h4><a href="<?= teamUrl($params, (int)$participant['ref']) ?>"><?= teamEscape($team['nom']) ?> — Parcours de l’équipe</a></h4>
      <?php endif; ?>
      <ul><?php foreach ($team['membres'] as $member): ?>
        <li><?= teamEscape(trim($member['prenom'] . ' ' . $member['nom'])) ?><?php if (!empty($compositionMatch['assauts'])) {
            $bilanTireur = $member;
            require __DIR__ . '/_bilan_tireur.php';
        } ?></li>
      <?php endforeach; ?></ul>
      <?php if (!$team['membres']): ?><p>Composition non renseignée.</p><?php endif; ?>
    <?php endforeach; ?>
