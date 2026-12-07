<?php
// Connection.php
declare(strict_types=1);

function createConnexion(): PDO
{
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    // Pas de charset dans le DSN — on gère l'encodage manuellement
    // pour éviter la conversion automatique des blobs ISO-8859-1
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}