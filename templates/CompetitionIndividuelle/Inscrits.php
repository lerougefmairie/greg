<?php


$epreuve  = (int)($params['epreuve'] ?? 0);


$tireurs  = $data['tireurs'] ?? [];


$arbitres = $data['arbitres'] ?? [];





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


?>


<!DOCTYPE html>


<html lang="fr">


<?php require __DIR__ . '/../_head.php'; ?>


<body class="competition-page competition-inscrits">





<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.3/jquery.min.js"></script>


<script src="js/bootstrap.min.js"></script>


<script type="text/javascript" src="js/jquery.tablesorter.min.js"></script>


<script src="js/sorttable.js"></script>





<?php $activeMode = 'Inscrits'; require __DIR__ . '/../_navbar.php'; ?>
<main class="competition-layout">





<div>


  <center>


    <?php require __DIR__ . '/../_competition_view_heading.php'; ?>


  </center>


</div>





<div class="cbb">





  <!-- Tireurs -->


  <h5><?= count($tireurs) ?> Tireurs</h5>


  <div class="table-responsive">


    <table class="table table-striped table-hover sortable">


      <tr class="overheader">


        <th class="centre">Série</th>


        <th class="centre">Nom</th>


        <th class="centre3 sorttable_nosort">Prénom</th>


        <th class="centre">Club</th>


        <th class="centre">Catégorie</th>


        <th class="centre3 sorttable_nosort">Nation</th>


        <th class="centre" style="width:7%">Statut</th>


      </tr>


      <?php foreach ($tireurs as $t): ?>


        <tr onclick="window.location='index.php?<?= htmlspecialchars(http_build_query(isset($params['fichier']) ? ['fichier' => $params['fichier']] : ['epreuve' => $epreuve]), ENT_QUOTES, 'UTF-8') ?>&amp;mode=Parcours&amp;id=<?= (int)$t['id'] ?>';"


        style="cursor:pointer<?= !in_array($t['statut_libelle'], ['Présent', 'Abandon'], true) ? ';opacity:0.45;background-color:#f0f0f0' : '' ?>">


          <td class="centre"><?= h((string)($t['ranking'] ?? '')) ?></td>


          <td class="centre"><?= h($t['nom']) ?></td>


          <td class="centre"><?= h($t['prenom']) ?></td>


          <td class="centre"><?= h($t['club']) ?></td>


          <td class="centre"><?= h($t['categorie']) ?></td>


          <td class="centre"><?= drapeau($t['nation']) ?></td>


          <td class="centre">


            <?= h($t['statut_libelle']) ?>


          </td>


        </tr>


      <?php endforeach; ?>


    </table>


  </div>





  <br/><hr/>





  <!-- Arbitres -->


  <h5><?= count($arbitres) ?> Arbitres</h5>


  <div class="table-responsive">


    <table class="table table-striped table-hover sortable">


      <tr class="overheader">


        <th class="centre">Nom</th>


        <th class="centre3 sorttable_nosort">Prénom</th>


        <th class="centre">Club</th>


        <th class="centre">Catégorie</th>


        <th class="centre">Diplôme</th>


        <th class="centre3 sorttable_nosort">Nation</th>


      </tr>


      <?php foreach ($arbitres as $a): ?>


        <tr>


          <td class="centre"><?= h($a['nom']) ?></td>


          <td class="centre3"><?= h($a['prenom']) ?></td>


          <td class="centre"><?= h($a['club']) ?></td>


          <td class="centre"><?= h($a['categorie']) ?></td>


          <td class="centre"><?= h($a['diplome']) ?></td>


          <td class="centre"><?= drapeau($a['nation']) ?></td>


        </tr>


      <?php endforeach; ?>


    </table>


    <br/>


  </div>





</div>





</main>
</body>


</html>