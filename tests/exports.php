<?php
require __DIR__ . '/teams.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../includes/CompetitionPdf.php';
foreach (['Inscrits', 'Classement', 'Poules', 'Tableau', 'Parcours'] as $mode) {
    $indXml = file_get_contents(__DIR__.'/../xml/20240331Melun Dimanche indiv.xml');
    $ind = new EpreuveParser($indXml);
    $params = ['fichier' => 'xml/20240331Melun Dimanche indiv.xml', 'tireur_id' => 1];
    $html = (new Renderer())->render($ind->doctype, $mode, $ind->parse($mode, $params), $params);
    check(str_contains($html, 'class="fff"'), 'Menu FFF disponible : '.$mode);
    $teamHtml = (new Renderer())->render($p->doctype, $mode, $p->parse($mode, ['tireur_id' => 1]), ['epreuve' => 42]);
    check(str_contains($teamHtml, 'class="fff"'), 'FFF equipe disponible : '.$mode);
}
// Le menu reste complet meme sans l'indicateur ajoute par Renderer.
$menuHtml = (static function (): string {
    $data = []; $params = ['epreuve' => 42]; $epreuve = 42; $activeMode = 'Classement';
    ob_start(); require __DIR__ . '/../templates/_navbar.php'; return ob_get_clean();
})();
check(str_contains($menuHtml, 'mode=fff') && str_contains($menuHtml, 'Fichier FFF'), 'FFF toujours visible sans indicateur');
$teamFff = $p->parse('fff');
check($teamFff['formatCompetition'] === 'equipe' && count($teamFff['tireurs']) === 3, 'FFF equipe contient le classement des equipes');
file_put_contents(__DIR__.'/../temp/export-team.xml', $xml);
$placeholderParser = new EpreuveParser(str_replace('Nom="Aix &amp; Provence"', 'Nom="xxxxx"', $xml));
foreach (['Classement', 'Inscrits', 'Poules', 'Tableau', 'fff'] as $mode) {
    $clean = $placeholderParser->parse($mode);
    array_walk_recursive($clean, static function($value) { check(!is_string($value) || !preg_match('/^x{5,}$/i', trim($value)), 'Aucune valeur de remplissage'); });
}
check(simplexml_load_file(__DIR__.'/../images/favicon.svg') !== false, 'SVG du favicon valide');
check(is_file(__DIR__.'/../images/favicon.png') && is_file(__DIR__.'/../favicon.ico'), 'Fallbacks du favicon presents');
$sections = CompetitionPdf::sections($ind, []);
check(count($sections) === 4, 'Toutes les sections PDF');
foreach ($sections as $section) {
    check(!preg_match('/<script|https?:|<nav|<template|position:absolute/i', $section['html']), 'Rendu PDF sans scripts ni ressources externes');
}
check(CompetitionPdf::cacheKey($indXml, []) !== CompetitionPdf::cacheKey($indXml.' ', []), 'Cache invalide si resultats modifies');
check(CompetitionPdf::cacheKey($indXml, []) !== CompetitionPdf::cacheKey($indXml, ['metadata' => ['lieu' => 'Aix']]), 'Cache invalide si metadonnees modifiees');
$start = microtime(true);
$pdf = CompetitionPdf::generate($ind, []);
check(str_starts_with($pdf, '%PDF-'), 'PDF individuel genere');
file_put_contents(__DIR__.'/../temp/export-preview.pdf', $pdf);
echo 'PDF individuel : '.strlen($pdf).' octets, '.round(microtime(true)-$start, 2).' s'.PHP_EOL;
$pdf = CompetitionPdf::generate($p, []);
check(str_starts_with($pdf, '%PDF-'), 'PDF equipe genere');
file_put_contents(__DIR__.'/../temp/export-team-preview.pdf', $pdf);
echo "OK menus FFF, sections PDF et invalidation du cache\n";
