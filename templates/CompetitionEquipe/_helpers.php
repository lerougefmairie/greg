<?php
require_once __DIR__ . '/../_bracket_helpers.php';
function teamEscape(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function membresRechercheEquipe($equipe)
{
    $noms = array();
    foreach ($equipe['membres'] as $membre)
        $noms[] = $membre['prenom'] . ' ' . $membre['nom'];
    return teamEscape(implode(' ', $noms));
}

function teamUrl(array $params, int $id): string {
    $source = isset($params['fichier']) ? ['fichier' => $params['fichier']] : ['epreuve' => $params['epreuve'] ?? ''];
    return teamEscape('index.php?' . http_build_query($source + ['mode' => 'Parcours', 'id' => $id]));
}

function renderTeamMatch(array $match, array $params, ?string $scoreLabel = null, int $size = 0): string {
    ob_start();
    require __DIR__ . '/_match.php';
    return ob_get_clean();
}
