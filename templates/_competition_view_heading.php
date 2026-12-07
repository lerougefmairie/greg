<?php
$viewTitles = ['Classement' => 'Classement Final', 'Inscrits' => 'Inscrits', 'Poules' => 'Poules', 'Tableau' => 'Tableau'];
?>
<header class="competition-heading">
  <?php require __DIR__ . '/_competition_heading.php'; ?>
  <div class="competition-view-title">
    <h1><?= htmlspecialchars($viewTitles[$activeMode] ?? $activeMode, ENT_QUOTES, 'UTF-8') ?></h1>
  </div>
</header>
