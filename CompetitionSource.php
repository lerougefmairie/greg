<?php
declare(strict_types=1);

/** Charge une epreuve en base, ou un ancien fichier XML local. */
function loadCompetitionSource(): array
{
    $id = filter_input(INPUT_GET, 'epreuve', FILTER_VALIDATE_INT);
    if ($id !== null && $id !== false && $id > 0) {
        $row = (new EpreuveRepository(createConnexion()))->findById($id);
        if (!$row) { throw new RuntimeException('Epreuve introuvable.'); }
        return [$row['donnees'], [
            'epreuve' => $id,
            'metadata' => [
                'titreLong' => (string)($row['libelle'] ?? ''),
                'lieu' => (string)($row['lieu'] ?? ''),
                'date' => empty($row['date']) ? '' : date('d.m.Y', strtotime($row['date'])),
            ],
        ]];
    }
    if (isset($_GET['epreuve'])) {
        throw new InvalidArgumentException('Identifiant epreuve invalide.');
    }
    $file = $_GET['fichier'] ?? null;
    if (!is_string($file) || $file === '') {
        throw new InvalidArgumentException('Epreuve ou fichier XML manquant.');
    }
    $path = realpath(__DIR__ . '/' . $file);
    $allowed = false;
    foreach (['xml', 'resultats', 'archives_resultats', 'temp'] as $folder) {
        $root = realpath(__DIR__ . '/' . $folder);
        if ($path !== false && $root !== false && str_starts_with($path, $root . DIRECTORY_SEPARATOR)) {
            $allowed = true;
        }
    }
    if (!$allowed || !is_file($path) || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'xml') {
        throw new InvalidArgumentException('Fichier XML non autorise ou introuvable.');
    }
    $xml = file_get_contents($path);
    if ($xml === false) { throw new RuntimeException('Lecture du fichier XML impossible.'); }
    return [$xml, ['fichier' => $file]];
}
