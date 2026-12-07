<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Connection.php';
require_once __DIR__ . '/EpreuveRepository.php';
require_once __DIR__ . '/EpreuveParser.php';
require_once __DIR__ . '/CompetitionSource.php';
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/CompetitionPdf.php';
try {
    [$xml, $params] = loadCompetitionSource();
    $parser = new EpreuveParser($xml);
    $cacheDir = __DIR__ . '/temp/pdf';
    if (!is_dir($cacheDir)) @mkdir($cacheDir, 0775, true);
    $cacheFile = $cacheDir . '/' . CompetitionPdf::cacheKey($xml, $params) . '.pdf';
    $pdf = is_file($cacheFile) ? file_get_contents($cacheFile) : false;
    $hit = is_string($pdf) && str_starts_with($pdf, '%PDF-');
    if (!$hit) {
        $pdf = CompetitionPdf::generate($parser, $params);
        // Ecriture atomique : les autres visiteurs ne lisent jamais un PDF incomplet.
        if (is_dir($cacheDir) && is_writable($cacheDir)) {
            $tmp = tempnam($cacheDir, 'pdf-');
            if ($tmp !== false) {
                if (file_put_contents($tmp, $pdf) !== false) @rename($tmp, $cacheFile);
                if (is_file($tmp)) unlink($tmp);
            }
        }
    }
    $id = isset($params['epreuve']) ? (int)$params['epreuve'] : 'competition';
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="greg-' . $id . '.pdf"');
    header('Content-Length: ' . strlen($pdf));
    header('X-Content-Type-Options: nosniff');
    header('X-Greg-Pdf-Cache: ' . ($hit ? 'HIT' : 'MISS'));
    echo $pdf;
} catch (PDOException $e) {
    http_response_code(503);
    error_log($e->getMessage());
    echo 'Les resultats sont momentanement inaccessibles.';
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
} catch (Throwable $e) {
    http_response_code(500);
    error_log($e->getMessage());
    echo 'Le PDF ne peut pas etre genere pour le moment.';
}
