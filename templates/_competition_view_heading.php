<?php
$viewTitles = ['Classement' => 'Classement Final', 'Inscrits' => 'Inscrits', 'Poules' => 'Poules', 'Tableau' => 'Tableau'];
?>
<link rel="stylesheet" href="css/recherche_competition.css?v=defilement1">
<script src="js/recherche_competition.js?v=noms2" defer></script>
<header class="competition-heading">
  <?php require __DIR__ . '/_competition_heading.php'; ?>
  <div class="competition-view-title">
    <h1><?= htmlspecialchars(isset($viewTitles[$activeMode]) ? $viewTitles[$activeMode] : $activeMode, ENT_QUOTES, 'UTF-8') ?></h1>
    <?php if ($activeMode === 'Tableau' && isset($suiteTableau16)): ?>
      <a class="btn btn-default btn-sm competition-t16" href="#tableau-16" aria-label="Aller au tableau de 16"><span aria-hidden="true">&#8595;</span> T16</a>
    <?php endif; ?>
    <div class="recherche-competition">
        <input type="search" id="recherche-competition" placeholder="Rechercher" aria-label="Rechercher" autocomplete="off">
        <?php if ($activeMode === 'Arbitres' && !empty($data['tournoi'])): ?>
            <select id="choix-competition" aria-label="Compétition">
                <option value="toutes">Toutes les compétitions</option>
                <?php foreach ($data['tournoi'] as $idChoix => $choix): ?>
                    <?php if (isset($data['competitionsArbitrees'][$idChoix])): ?>
                        <option value="<?= (int)$idChoix ?>"><?= htmlspecialchars($choix['titre'] . ' · ' . $choix['detail'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <span id="etat-recherche" role="status"></span>
    </div>
  </div>
</header>
