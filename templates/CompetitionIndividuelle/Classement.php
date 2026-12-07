<?php


$epreuve = (int)($params['epreuve'] ?? 0);


$tireurs = $data['tireurs'];





$urlOrga = $data['urlOrganisateur'];


$urlOrga = (!empty($urlOrga) && stripos($urlOrga, 'javascript') === false) ? $urlOrga : '';


if (!empty($urlOrga) && stripos($urlOrga, 'http') === false) {


    $urlOrga = 'http://' . $urlOrga;


}


?>


<!DOCTYPE html>


<html lang="fr">


<?php require __DIR__ . '/../_head.php'; ?>


<body class="competition-page competition-classement">





  <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.3/jquery.min.js"></script>


  <script src="js/bootstrap.min.js"></script>


  <script type="text/javascript" src="js/jquery.tablesorter.min.js"></script>


  <script src="js/sorttable.js"></script>





<?php $activeMode = 'Classement'; require __DIR__ . '/../_navbar.php'; ?>
<main class="competition-layout">





<div>


  <center>


    <?php require __DIR__ . '/../_competition_view_heading.php'; ?>


  </center>


</div>





<div class="cbb">


  <br />


  <div class="table-responsive">


    <table class="table table-striped table-hover sortable">


      <thead>


        <tr class="overheader">


          <th class="centre">Place</th>


          <th class="centre">Nom</th>


          <th class="centre3">Prénom</th>


          <th class="centre">Club</th>


          <th class="centre">Catégorie</th>


          <th class="centre3">Nation</th>


        </tr>


      </thead>


      <tbody>


        <?php foreach ($tireurs as $i => $t): ?>


        <tr class="<?= $i % 2 === 0 ? 'paire' : 'impaire' ?> <?= match ((int)$t['classement']) { 1 => 'podium-gold', 2 => 'podium-silver', 3 => 'podium-bronze', default => '' } ?>"


            onclick="window.location='index.php?<?= htmlspecialchars(http_build_query(isset($params['fichier']) ? ['fichier' => $params['fichier']] : ['epreuve' => $epreuve]), ENT_QUOTES, 'UTF-8') ?>&amp;mode=Parcours&amp;id=<?= $t['id'] ?>';"


            style="cursor:pointer">


          <td class="centre"><?= (int)$t['classement'] > 0 ? $t['classement'] : htmlspecialchars($t['statut'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>


          <td class="centre"><?= htmlspecialchars($t['nom']) ?></td>


          <td class="centre"><?= htmlspecialchars($t['prenom']) ?></td>


          <td class="centre"><?= htmlspecialchars(ucwords(strtolower($t['club']))) ?></td>


          <td class="centre"><?= htmlspecialchars($t['categorie']) ?></td>


          <td class="centre">


            <img src="images/drapeaux/<?= htmlspecialchars($t['nation']) ?>.png"


                 alt="<?= htmlspecialchars($t['nation']) ?>"


                 title="<?= htmlspecialchars($t['nation']) ?>"


                 loading="lazy" />


          </td>


        </tr>


        <?php endforeach; ?>


      </tbody>


    </table>


    <br />


  </div>


</div>





<?php if (!empty($urlOrga)): ?>


<br />


<h5>


  <b>Organisateur : </b>


  <a href="<?= htmlspecialchars($urlOrga) ?>" target="_blank" rel="noopener noreferrer">


    <?= htmlspecialchars($data['urlOrganisateur']) ?>


  </a>


</h5>


<?php endif; ?>


</main>
</body>


</html>