<?php
$armes = ['E' => 'Épée', 'F' => 'Fleuret', 'S' => 'Sabre'];
$arme = trim((string)($data['arme'] ?? ''));
$headingSex = trim((string)($data['sexe'] ?? ''));
$sexes = ['M' => 'Hommes', 'H' => 'Hommes', 'F' => 'Dames', 'X' => 'Mixte', 'MF' => 'Mixte'];
$categorie = trim((string)($data['categorie'] ?? ''));
$categories = ['S' => 'Seniors', 'J' => 'Juniors', 'C' => 'Cadets', 'V' => 'Veterans'];
$details = array_filter([
    trim((string)($data['date'] ?? '')),
    trim((string)($data['organisateur'] ?? '')),
    $armes[strtoupper($arme)] ?? $arme,
    $sexes[strtoupper($headingSex)] ?? $headingSex,
    $categories[strtoupper($categorie)] ?? $categorie,
    trim((string)($data['lieu'] ?? '')),
], static fn(string $value): bool => $value !== '');
?>
<h4><?= htmlspecialchars((string)($data['titreLong'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h4>
<h5><?= htmlspecialchars(implode(' - ', $details), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h5>
