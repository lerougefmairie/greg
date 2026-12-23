<?php
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function repondre($statut, $contenu)
{
    http_response_code($statut);
    $json = json_encode($contenu, JSON_UNESCAPED_UNICODE);
    if ($json === false)
    {
        http_response_code(500);
        exit('{"erreur":"Encodage impossible"}');
    }
    exit($json);
}

function erreurApi($statut, $texte)
{
    repondre($statut, array('erreur' => $texte));
}

function incidentApi($exception)
{
    error_log('Greg API : ' . get_class($exception) . ' ' . $exception->getCode());
    erreurApi(500, 'Service indisponible.');
}

set_exception_handler('incidentApi');
if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off')
{
    if (!in_array($_SERVER['REMOTE_ADDR'], array('127.0.0.1', '::1'), true))
        erreurApi(403, 'HTTPS obligatoire.');
}
require_once dirname(__DIR__) . '/config.php';

function connexionApi()
{
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    return new PDO($dsn, DB_USER, DB_PASS, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ));
}

function requeteApi($db, $sql, $valeurs = array())
{
    $requete = $db->prepare($sql);
    $requete->execute($valeurs);
    return $requete;
}

function secretApi()
{
    if (function_exists('random_bytes'))
        return bin2hex(random_bytes(32));

    $octets = openssl_random_pseudo_bytes(32, $fort);
    if (!$fort || strlen($octets) !== 32)
        erreurApi(500, 'Génération impossible.');
    return bin2hex($octets);
}

function refuserQuota($delai)
{
    header('Retry-After: ' . $delai);
    repondre(429, array('erreur' => 'Quota atteint.', 'reessayer_dans' => $delai));
}

function limiterIp($db, $usage, $secondes, $limite)
{
    $maintenant = time();
    $id = hash('sha256', $usage . '|' . $_SERVER['REMOTE_ADDR']);
    $fin = $maintenant + $secondes;
    // Le compteur et sa date de renouvellement sont modifiés ensemble.
    requeteApi($db, 'INSERT INTO api_limite_ip (identifiant, fin, total) VALUES (?, ?, 1)
        ON DUPLICATE KEY UPDATE total = IF(fin <= ?, 1, total + 1), fin = IF(fin <= ?, ?, fin)',
        array($id, $fin, $maintenant, $maintenant, $fin));
    $ligne = requeteApi($db, 'SELECT fin, total FROM api_limite_ip WHERE identifiant = ?', array($id))->fetch();
    if ($ligne && $ligne['total'] > $limite)
        refuserQuota(max(1, $ligne['fin'] - $maintenant));
    if (mt_rand(1, 100) === 1)
        requeteApi($db, 'DELETE FROM api_limite_ip WHERE fin <= ? LIMIT 200', array($maintenant));
}

function entierApi($valeur, $maximum)
{
    if (!is_scalar($valeur) || !preg_match('/^[1-9][0-9]{0,9}$/D', (string)$valeur) || $valeur > $maximum)
        erreurApi(400, 'Valeur numérique hors limites.');
    return (int)$valeur;
}
