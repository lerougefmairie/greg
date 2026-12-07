<?php
$competitionIsTeam = true;
require_once __DIR__ . '/_helpers.php';
$epreuve      = htmlspecialchars($params['epreuve'] ?? '', ENT_QUOTES);
$titreLong    = $data['titreLong']    ?? '';
$date         = $data['date']         ?? '';
$lieu         = $data['lieu']         ?? '';
$organisateur = $data['organisateur'] ?? '';
if (!function_exists('h')) {
    function h(string $v): string {
        return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('drapeau')) {
    function drapeau(string $nation): string {
        if ($nation === '') return '';
        $code = h($nation);
        return '<img src="images/drapeaux/' . $code . '.png"'
             . ' alt="' . $code . '"'
             . ' title="' . $code . '"'
             . ' style="height:16px;vertical-align:middle">';
    }
}
// Les équipes sont déjà triées par classement par le parser
$equipes = $data['equipes'] ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<?php require __DIR__ . '/../_head.php'; ?>
<body class="competition-page competition-classement">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.3/jquery.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script type="text/javascript" src="js/jquery.tablesorter.min.js"></script>
<script src="js/sorttable.js"></script>
<?php $activeMode = 'Classement';
require __DIR__ . '/../_navbar.php'; ?>
<main class="competition-layout">
<div class="cbb">
    <center>
        <?php require __DIR__ . '/../_competition_view_heading.php'; ?>
    </center>
</div>
<div class="cbb">
    <br />
    <div class="table-responsive">
        <table class="table table-striped table-hover sortable">
            <tr class="overheader">
                <th class="centre">Place</th>
                <th class="centre">Nation</th>
                <th class="centre">Équipe</th>
                <th class="centre sorttable_nosort">Membres</th>
            </tr>
            <?php
            $position = 0;
            foreach ($equipes as $equipe):
                // parseClassementPE filtre déjà classement <= 0,
                // mais on garde la sécurité ici
                if (($equipe['classement'] ?? 0) <= 0) continue;
                $position++;
                $classe = ($position % 2 === 0) ? 'paire' : 'impaire';
                $nation    = $equipe['nation']  ?? '';
                $nomEquipe = $equipe['nom']      ?? '';
                $membres   = $equipe['membres']  ?? [];
            ?>
            <tr class="<?= $classe ?> <?= match ((int)$equipe['classement']) { 1 => 'podium-gold', 2 => 'podium-silver', 3 => 'podium-bronze', default => '' } ?>">
                <td class="centre"><?= h((string)($equipe['classement'])) ?></td>
                <td class="centre"><?= drapeau($nation) ?></td>
                <td class="centre"><span class="team-row-name" data-parcours="<?= teamUrl($params, (int)$equipe['id']) ?>"><?= h($nomEquipe) ?></span></td>
                <td class="centre">
                    <?php foreach ($membres as $m): ?>
                        <?= h(trim(($m['prenom'] ?? '') . ' ' . ($m['nom'] ?? ''))) ?><br>
                    <?php endforeach ?>
                </td>
            </tr>
            <?php endforeach ?>
        </table>
        <br />
    </div>
</div>
</main>
</body>
</html>
