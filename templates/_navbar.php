<?php // Composant commun aux pages publiques et aux competitions.
$isSiteNavigation = !empty($siteNavigation);
$tournoi = isset($data['tournoi']) ? $data['tournoi'] : array();
if ($tournoi)
    $lieuTournoi = lieuTournoi($params['metadata']['lieu']);
?>
<?php if ($tournoi): ?>
<link rel="stylesheet" href="css/tournoi.css">
<?php endif; ?>
<nav class="navbar navbar-default">
  <div class="container-fluid">
    <div class="navbar-header">
      <button type="button" class="navbar-toggle collapsed"
              data-toggle="collapse" data-target="#navbar-main" aria-expanded="false">
        <span class="sr-only">Toggle navigation</span>
        <span class="icon-bar"></span>
        <span class="icon-bar"></span>
        <span class="icon-bar"></span>
      </button>
      <a class="navbar-brand" href="https://greg.escrime-info.com">
        <img class="greg-logo" alt="Greg escrime-info" src="images/greg.png" width="90" height="46">
      </a>
    </div>
    <div class="collapse navbar-collapse" id="navbar-main">
      <ul class="nav navbar-nav">
        <?php if ($isSiteNavigation): ?>
          <?php $sitePage = basename(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : ''); ?>
          <?php foreach (['competitions.php' => 'Derni&#232;res comp&#233;titions', 'ChercheEpreuve.php' => 'Comp&#233;titions', 'ChercheTireur.php' => 'Tireurs', 'ChercheArbitre.php' => 'Arbitres'] as $href => $title): ?>
          <li<?= $sitePage === $href ? ' class="active"' : '' ?>><a href="<?= $href ?>"><?= $title ?></a></li>
          <?php endforeach; ?>
        <?php else: ?>
        <?php if ($tournoi): ?>
            <li class="dropdown" id="tournoi">
                <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button"
                   aria-haspopup="true" aria-expanded="false">Tournoi <span class="caret"></span></a>
                <ul class="dropdown-menu">
                    <li class="dropdown-header"><?= htmlspecialchars($lieuTournoi, ENT_QUOTES, 'UTF-8') ?> · <?= count($tournoi) ?> compétitions</li>
                    <?php foreach ($tournoi as $idTournoi => $competitionTournoi): ?>
                        <li>
                            <a href="index.php?epreuve=<?= (int)$idTournoi ?>"
                               title="<?= htmlspecialchars($competitionTournoi['libelle'], ENT_QUOTES, 'UTF-8') ?>"
                               <?= $idTournoi == $params['epreuve'] ? 'aria-current="page"' : '' ?>>
                                <?= htmlspecialchars($competitionTournoi['titre'], ENT_QUOTES, 'UTF-8') ?>
                                <small><?= htmlspecialchars($competitionTournoi['detail'], ENT_QUOTES, 'UTF-8') ?></small>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </li>
        <?php endif; ?>
        <?php foreach ([
          'Inscrits'    => 'Inscrits',
          'Poules'      => 'Poules',
          'Tableau'=> 'Tableau',
          'Classement'  => 'Classement Final',
          'Arbitres'    => 'Arbitres',
          'Medailles'   => 'Médailles',
        ] as $mode => $label):
          if ($mode === 'Medailles' && !$tournoi) continue;
          if ($mode === 'Arbitres' && empty($data['availableModes']['Arbitres'])) continue;
          if (isset($data['availableModes']) && empty($data['availableModes'][$mode])) continue;
        ?>
          <li<?= $activeMode === $mode ? ' class="active"' : '' ?>>
            <a href="index.php?<?= htmlspecialchars(http_build_query(isset($params['fichier']) ? ['fichier' => $params['fichier']] : ['epreuve' => $epreuve]), ENT_QUOTES, 'UTF-8') ?>&amp;mode=<?= $mode ?>">
              <?= $label ?>
              <?php if ($activeMode === $mode): ?>
                <span class="sr-only">(current)</span>
              <?php endif; ?>
            </a>
          </li>
        <?php endforeach; ?>
        <?php endif; ?>
      </ul>
      <ul class="nav navbar-nav navbar-right">
        <li><a href="https://www.escrime-info.com" target="_blank" rel="noopener noreferrer">Retour à EI</a></li>
        <li class="dropdown">
          <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button"
             aria-haspopup="true" aria-expanded="false">Autres <span class="caret"></span></a>
          <ul class="dropdown-menu">
            <?php if (!$isSiteNavigation): ?>
            <li><a href="index.php?<?= htmlspecialchars(http_build_query(isset($params['fichier']) ? ['fichier' => $params['fichier']] : ['epreuve' => $epreuve]), ENT_QUOTES, 'UTF-8') ?>&amp;mode=<?= $activeMode ?>&amp;scroll=1">Défilement Auto</a></li>
            <li role="separator" class="divider"></li>
            <?php endif; ?>
            <li><a href="envoyer.php">Envoyer un résultat</a></li>
            <?php if (!$isSiteNavigation): ?>
            <li><a href="ChercheEpreuve.php">Rechercher une compétition</a></li>
            <li><a href="ChercheTireur.php">Rechercher un tireur</a></li>
            <li><a href="ChercheArbitre.php">Rechercher un arbitre</a></li>
            <?php endif; ?>
            <?php if (!$isSiteNavigation): ?>
            <li role="separator" class="divider"></li>
            <li><a class="pdf" href="dossier.php?<?= htmlspecialchars(http_build_query(isset($params['fichier']) ? ['fichier' => $params['fichier']] : ['epreuve' => $epreuve]), ENT_QUOTES, 'UTF-8') ?>">Fichier PDF</a></li>
            <li><a class="fff" href="index.php?<?= htmlspecialchars(http_build_query(isset($params['fichier']) ? ['fichier' => $params['fichier']] : ['epreuve' => $epreuve]), ENT_QUOTES, 'UTF-8') ?>&amp;mode=fff">Fichier FFF</a></li>
            <?php endif; ?>
            <li><a href="/api/">API</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>
