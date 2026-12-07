<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Connection.php';
require_once __DIR__ . '/EpreuveRepository.php';
require_once __DIR__ . '/EpreuveParser.php';
require_once __DIR__ . '/Renderer.php';

require_once __DIR__ . '/CompetitionSource.php';
const MODES_AUTORISES = ['Classement', 'Inscrits', 'Poules', 'Tableau', 'Parcours', 'fff'];
if (!isset($_GET['epreuve']) && !isset($_GET['fichier'])) {
    header('Location: competitions.php', true, 302);
    exit;
}

$rawMode = filter_input(INPUT_GET, 'mode', FILTER_DEFAULT) ?? 'Classement';
if (!is_string($rawMode)) {
    http_response_code(400);
    exit('Mode non reconnu.');
}
$mode = $rawMode;

if (!in_array($mode, MODES_AUTORISES, true)) {
    http_response_code(400);
    exit('Mode non reconnu.');
}

// --- Paramètres optionnels ---
$params = array_filter([
    'tireur_id' => filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT),
    'phasetab'  => filter_input(INPUT_GET, 'phasetab', FILTER_VALIDATE_INT),
    'suitetab'  => filter_input(INPUT_GET, 'suitetab', FILTER_VALIDATE_INT),
    'tab'       => filter_input(INPUT_GET, 'tab', FILTER_VALIDATE_INT),
    'match'     => filter_input(INPUT_GET, 'match', FILTER_VALIDATE_INT),
], static fn($v) => $v !== null && $v !== false && $v !== '');

// --- Récupération & parsing ---
try {
    [$xml, $sourceParams] = loadCompetitionSource();
    $params = array_merge($params, $sourceParams);
    $parser = new EpreuveParser($xml);
    $data   = $parser->parse($mode, $params);

    $renderer = new Renderer();
    echo $renderer->render($parser->doctype, $mode, $data, $params);

} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo '<p class="error">' . htmlspecialchars($e->getMessage()) . '</p>';
} catch (PDOException $e) {
    http_response_code(503);
    error_log($e->getMessage());
    echo '<p class="error">La base de donnees est momentanement inaccessible.</p>';
} catch (RuntimeException $e) {
    http_response_code(500);
    echo '<p class="error">' . htmlspecialchars($e->getMessage()) . '</p>';
}