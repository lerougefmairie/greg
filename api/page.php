<?php
// Les anciennes adresses HTML et les liens privés de suivi restent valables.
$page = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (!in_array($page, array('admin.html', 'test.html'), true))
    $page = 'index.html';

$siteNavigation = true;
ob_start();
require dirname(__DIR__) . '/templates/_navbar.php';
$menu = ob_get_clean();
// Les liens de Greg sont relatifs à la racine du site.
$menu = preg_replace('~(href|src)="(?![a-z]+:|/|#)~i', '$1="../', $menu);
header('Content-Type: text/html; charset=UTF-8');
echo str_replace('<!-- MENU GREG -->', $menu, file_get_contents(__DIR__ . '/' . $page));
