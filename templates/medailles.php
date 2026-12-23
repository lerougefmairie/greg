<?php
$epreuve = (int)$params['epreuve'];
$activeMode = 'Medailles';
$metaux = array(1 => 'Or', 2 => 'Argent', 3 => 'Bronze');
$libelles = array('nation' => 'Nation', 'club' => 'Club');
$echapper = function ($texte)
{
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
};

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
<body class="competition-page competition-medailles">
<link rel="stylesheet" href="css/medailles.css?v=podium2">
<?php require __DIR__ . '/_navbar.php'; ?>
<main class="competition-layout">
    <header class="competition-heading">
        <h4><?= $echapper($lieuTournoi) ?></h4>
        <h5><?= count($tournoi) ?> épreuves</h5>
        <div class="competition-view-title">
            <h1>Tableau des médailles</h1>
        </div>
    </header>
    <?php foreach ($libelles as $champ => $libelle): ?>
        <div class="cbb">
            <h5>Par <?= strtolower($libelle) ?></h5>
            <div class="table-responsive">
                <div class="palmares">
                    <div class="ligne-medaille entete-medaille">
                        <span>Rang</span><span><?= $libelle ?></span>
                        <?php foreach ($metaux as $place => $metal): ?>
                            <span><i class="metal-<?= $place ?>"></i><?= $metal ?></span>
                        <?php endforeach; ?>
                        <span>Total</span>
                    </div>
                    <?php foreach ($data['medailles'][$champ] as $groupe): ?>
                        <details>
                            <summary class="ligne-medaille rang-<?= $groupe['rang'] ?>">
                                <span><?= $groupe['rang'] ?></span>
                                <span>
                                    <?php if ($champ === 'nation' && preg_match('/^[A-Z]{3}$/', $groupe['libelle'])): ?>
                                        <img src="images/drapeaux/<?= $groupe['libelle'] ?>.png" height="12" alt="">
                                    <?php endif; ?>
                                    <?= $groupe['libelle'] === 'FRA' && $champ === 'nation' ? 'France' : $echapper($groupe['libelle']) ?>
                                </span>
                                <?php foreach ($groupe['compte'] as $nombre): ?>
                                    <span><?= $nombre ? $nombre : '–' ?></span>
                                <?php endforeach; ?>
                                <strong><?= count($groupe['detail']) ?></strong>
                            </summary>
                            <?php foreach ($groupe['detail'] as $detail): ?>
                                <?php $competition = $tournoi[$detail['epreuve']]; ?>
                                <div class="detail-medaille">
                                    <span><i class="metal-<?= $detail['place'] ?>"></i><?= $metaux[$detail['place']] ?></span>
                                    <strong><?= $echapper($detail['nom']) ?></strong>
                                    <span><?= $echapper($detail['club']) ?></span>
                                    <a href="index.php?epreuve=<?= (int)$detail['epreuve'] ?>&amp;mode=Classement">
                                        <?= $echapper($competition['titre'] . ' · ' . $competition['detail']) ?>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </details>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</main>
</body>
</html>
