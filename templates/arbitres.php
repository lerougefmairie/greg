<?php
$epreuve = isset($params['epreuve']) ? (int)$params['epreuve'] : 0;
$activeMode = 'Arbitres';
$tailles = $data['tailles'];
rsort($tailles, SORT_NUMERIC);
$titres = array(8 => 'Quarts', 4 => 'Demies', 2 => 'Finale');
$colonnes = array('Nom', 'Prénom', 'Club', 'Catégorie', 'Diplôme', 'Nation', 'Poules');
foreach ($tailles as $taille)
    $colonnes[] = isset($titres[$taille]) ? $titres[$taille] : 'T' . $taille;
$colonnes[] = 'Total';
$tri = array('Nom', 'Club', 'Catégorie', 'Diplôme', 'Nation', 'Total');

/*
888    888 88888888888 888b     d888 888
888    888     888     8888b   d8888 888
888    888     888     88888b.d88888 888
8888888888     888     888Y88888P888 888
888    888     888     888 Y888P 888 888
888    888     888     888  Y8P  888 888
888    888     888     888   "   888 888
888    888     888     888       888 88888888
*/
?>
<!DOCTYPE html>
<html lang="fr">
<?php require __DIR__ . '/_head.php'; ?>
<body class="competition-page competition-arbitres">
<?php require __DIR__ . '/_navbar.php'; ?>
<main class="competition-layout">
    <?php require __DIR__ . '/_competition_view_heading.php'; ?>
    <div class="cbb">
        <h5 id="nombre-arbitres"><?= count($data['activites']) ?> Arbitres</h5>
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="activite-arbitres">
                <thead>
                    <tr class="overheader">
                        <?php foreach ($colonnes as $colonne): ?>
                            <th class="centre"<?= in_array($colonne, $tri, true) ? ' tabindex="0"' : '' ?>><?= $colonne ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['activites'] as $arbitre): ?>
                        <?php
                        $parEpreuve = array();
                        $matchs = array();
                        $cumul = array_fill(0, count($tailles) + 2, 0);
                        foreach ($arbitre['epreuves'] as $id => $activite)
                        {
                            $valeurs = array($activite['poules']);
                            foreach ($tailles as $taille)
                                $valeurs[] = isset($activite['tours'][$taille]) ? $activite['tours'][$taille] : 0;
                            $valeurs[] = array_sum($activite['tours']);
                            foreach ($valeurs as $position => $valeur)
                                $cumul[$position] += $valeur;
                            $parEpreuve[$id] = $valeurs;
                            $matchs[$id] = $activite['matchs'];
                        }
                        $nation = htmlspecialchars($arbitre['nation'], ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr data-matchs="<?= htmlspecialchars(json_encode($matchs), ENT_QUOTES, 'UTF-8') ?>"
                            data-activite="<?= htmlspecialchars(json_encode($parEpreuve), ENT_QUOTES, 'UTF-8') ?>">
                            <td class="centre"><button type="button" class="ouvrir-matchs" aria-expanded="false"><?= htmlspecialchars($arbitre['nom'], ENT_QUOTES, 'UTF-8') ?></button></td>
                            <?php foreach (array('prenom', 'club', 'categorie', 'diplome') as $champ): ?>
                                <td class="centre"><?= htmlspecialchars($arbitre[$champ], ENT_QUOTES, 'UTF-8') ?></td>
                            <?php endforeach; ?>
                            <td class="centre" data-nation="<?= $nation ?>">
                                <?php if (preg_match('/^[A-Za-z]{3}$/', $nation)): ?>
                                    <img src="images/drapeaux/<?= $nation ?>.png" alt="<?= $nation ?>" title="<?= $nation ?>" height="11">
                                <?php endif; ?>
                            </td>
                            <?php foreach ($cumul as $position => $valeur): ?>
                                <td class="centre" data-tour="<?= $colonnes[6 + $position] ?>"><?= $valeur ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
</body>
</html>
