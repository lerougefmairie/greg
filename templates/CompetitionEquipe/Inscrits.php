<?php
$competitionIsTeam = true;
/**
 * Vue Inscrits — CompetitionParEquipes
 * $data = $parser->parseInscritsPE()
 */
require_once __DIR__ . '/_helpers.php';
$epreuve      = htmlspecialchars($params['epreuve'] ?? '', ENT_QUOTES);
$equipes      = $data['equipes']     ?? [];
$arbitres     = $data['arbitres']    ?? [];
$titreLong    = $data['titreLong']   ?? '';
$date         = $data['date']        ?? '';
$lieu         = $data['lieu']        ?? '';
$organisateur = $data['organisateur'] ?? '';
$nbEquipes    = count($equipes);
$nbArbitres   = count($arbitres);
if (!function_exists('h')) {
    function h(string $v): string {
        return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('drapeau')) {
    function drapeau(string $nation): string
    {
        if ($nation === '') return '';
        $code = h($nation);
        return '<img src="images/drapeaux/' . $code . '.png"'
            . ' alt="' . $code . '"'
            . ' title="' . $code . '"'
            . ' style="height:16px;vertical-align:middle">';
    }
}
// Tri par rangInitial (Série)
usort($equipes, fn($a, $b) => ($a['ranking'] ?: 999) <=> ($b['ranking'] ?: 999));
?>
<!DOCTYPE html>
<html lang="fr">
<?php require __DIR__ . '/../_head.php'; ?>
<body class="competition-page competition-inscrits">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.3/jquery.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script type="text/javascript" src="js/jquery.tablesorter.min.js"></script>
    <script src="js/sorttable.js"></script>
    <?php $activeMode = 'Inscrits';
    require __DIR__ . '/../_navbar.php'; ?>
<main class="competition-layout">
    <!-- ===== EN-TÊTE ===== -->
    <div>
        <center>
            <?php require __DIR__ . '/../_competition_view_heading.php'; ?>
        </center>
    </div>
    <!-- ===== TABLEAU DES ÉQUIPES ===== -->
    <h5><?= $nbEquipes ?> Équipe<?= $nbEquipes > 1 ? 's' : '' ?></h5>
    <div class="table-responsive">
        <table class="table table-striped table-hover sortable">
            <tr class="overheader">
                <th class="centre">Série</th>
                <th class="centre">Nation</th>
                <th class="centre">Équipe</th>
                <th class="centre sorttable_nosort">Membres</th>
            </tr>
            <?php foreach ($equipes as $i => $equipe):
                $rowClass = ($i % 2 === 0) ? 'impaire' : 'paire';
                $nation   = htmlspecialchars($equipe['nation']);
                $nomEq    = htmlspecialchars($equipe['nom']);
                $serie    = ($equipe['ranking'] > 0) ? $equipe['ranking'] : '';
            ?>
                <tr class="<?= $rowClass ?>">
                    <!-- Série (RangInitial) -->
                    <td class="centre"><?= $serie ?></td>
                    <!-- Drapeau -->
                    <td class="centre"><?= drapeau($nation) ?></td>
                    <!-- Nom équipe -->
                    <td class="centre"><span class="team-row-name" data-parcours="<?= teamUrl($params, (int)$equipe['id']) ?>"><?= $nomEq ?></span></td>
                    <!-- Membres : Prénom NOM, un par ligne -->
                    <td class="centre">
                        <?php foreach ($equipe['membres'] as $membre): ?>
                            <?= htmlspecialchars($membre) ?><br>
                        <?php endforeach ?>
                    </td>
                </tr>
            <?php endforeach ?>
        </table>
    </div>
    <br>
    <hr>
    <!-- ===== TABLEAU DES ARBITRES ===== -->
    <h5><?= $nbArbitres ?> Arbitre<?= $nbArbitres > 1 ? 's' : '' ?></h5>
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
            <?php foreach ($arbitres as $arbitre): ?>
                <tr>
                    <td class="centre"><?= htmlspecialchars($arbitre['nom']) ?></td>
                    <td class="centre3"><?= htmlspecialchars($arbitre['prenom']) ?></td>
                    <td class="centre">
                        <?= ($arbitre['club'] !== '' && $arbitre['club'] !== 'xxxxx')
                            ? htmlspecialchars($arbitre['club']) : '' ?>
                    </td>
                    <td class="centre">
                        <?= ($arbitre['categorie'] !== 'xxxxx')
                            ? htmlspecialchars($arbitre['categorie']) : '' ?>
                    </td>
                    <td class="centre">
                        <?= ($arbitre['diplome'] !== 'xxxxx')
                            ? htmlspecialchars($arbitre['diplome']) : '' ?>
                    </td>
                    <td class="centre">
                        <img src="./images/drapeaux/<?= htmlspecialchars($arbitre['nation']) ?>.png"
                            alt="<?= htmlspecialchars($arbitre['nation']) ?>"
                            title="<?= htmlspecialchars($arbitre['nation']) ?>">
                    </td>
                </tr>
            <?php endforeach ?>
        </table>
    </div>
    <br>
</main>
</body>
</html>
