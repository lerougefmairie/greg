<?php
$viewTitles = ['Classement' => 'Classement Final', 'Inscrits' => 'Inscrits', 'Poules' => 'Poules', 'Tableau' => 'Tableau'];
?>
<header class="competition-heading">
  <?php require __DIR__ . '/_competition_heading.php'; ?>
  <div class="competition-view-title">
    <h1><?= htmlspecialchars($viewTitles[$activeMode] ?? $activeMode, ENT_QUOTES, 'UTF-8') ?></h1>
    <?php if ($activeMode === 'Tableau' && isset($suiteTableau16)): ?>
      <a class="btn btn-default btn-sm competition-t16" href="#tableau-16" aria-label="Aller au tableau de 16"><span aria-hidden="true">&#8595;</span> T16</a>
    <?php endif; ?>
  </div>
</header>
