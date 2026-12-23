<?php
require __DIR__ . '/commun.php';

// Le portail envoie exclusivement du JSON depuis la même origine.
$type = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';
if ($type === '' && isset($_SERVER['HTTP_CONTENT_TYPE']))
    $type = $_SERVER['HTTP_CONTENT_TYPE'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SERVER['HTTP_X_GREG_PORTAIL'])
    || $_SERVER['HTTP_X_GREG_PORTAIL'] !== '1' || $type !== 'application/json')
    erreurApi(403, 'Requête refusée.');
$donnees = json_decode(file_get_contents('php://input', false, null, 0, 16384), true);
if (!is_array($donnees) || empty($donnees['action']))
    erreurApi(400, 'Requête incorrecte.');

function champApi($donnees, $nom, $taille)
{
    if (!isset($donnees[$nom]) || !is_string($donnees[$nom]))
        erreurApi(400, 'Champ manquant.');
    $texte = trim($donnees[$nom]);
    if ($texte === '' || mb_strlen($texte, 'UTF-8') > $taille)
        erreurApi(400, 'Champ vide ou trop long.');
    return $texte;
}

$db = connexionApi();
$action = $donnees['action'];
if ($action === 'demander')
{
    limiterIp($db, 'demande', 3600, 5);
    $application = champApi($donnees, 'application', 100);
    $email = champApi($donnees, 'email', 190);
    $usage = champApi($donnees, 'usage', 800);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        erreurApi(400, 'Adresse e-mail incorrecte.');
    $suivi = secretApi();
    requeteApi($db, 'INSERT INTO api_client (application,email,usage_prevu,creation,suivi)
        VALUES (?,?,?,UTC_TIMESTAMP(),?)', array($application, $email, $usage, hash('sha256', $suivi)));
    repondre(201, array('suivi' => $suivi));
}

if ($action === 'suivi' || $action === 'retirer')
{
    limiterIp($db, 'suivi', 60, 30);
    $empreinte = hash('sha256', champApi($donnees, 'suivi', 64));
    if ($action === 'suivi')
    {
        $client = requeteApi($db, 'SELECT application,statut FROM api_client WHERE suivi=?', array($empreinte))->fetch();
        if (!$client)
            erreurApi(404, 'Lien inconnu ou déjà utilisé.');
        repondre(200, $client);
    }

    // Le premier retrait consomme le lien. Une simple consultation ne délivre rien.
    $cle = 'greg_' . secretApi();
    $retrait = requeteApi($db, "UPDATE api_client SET cle=?, suivi=NULL, statut='actif'
        WHERE suivi=? AND statut='accepte'", array(hash('sha256', $cle), $empreinte));
    if ($retrait->rowCount() !== 1)
        erreurApi(409, 'Clé indisponible ou déjà retirée.');
    repondre(200, array('cle' => $cle));
}

if (!defined('GREG_API_ADMIN_HASH') || !GREG_API_ADMIN_HASH)
    erreurApi(503, 'Mot de passe administrateur non configuré.');

ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');
if (PHP_VERSION_ID >= 70300)
    ini_set('session.cookie_samesite', 'Strict');
session_name('greg_api_admin');
session_set_cookie_params(0, '/api/', '', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', true);
session_start();
if ($action === 'deconnexion')
{
    session_destroy();
    repondre(200, array('ok' => true));
}
if ($action === 'connexion')
{
    limiterIp($db, 'connexion', 900, 10);
    if (empty($donnees['mot_de_passe']) || !is_string($donnees['mot_de_passe'])
        || !password_verify($donnees['mot_de_passe'], GREG_API_ADMIN_HASH))
        erreurApi(401, 'Accès refusé.');
    session_regenerate_id(true);
    $_SESSION['admin'] = hash('sha256', GREG_API_ADMIN_HASH);
    $_SESSION['activite'] = time();
}
if (empty($_SESSION['admin']) || $_SESSION['admin'] !== hash('sha256', GREG_API_ADMIN_HASH)
    || $_SESSION['activite'] < time() - 1800)
    erreurApi(401, 'Connexion nécessaire.');
$_SESSION['activite'] = time();
session_write_close();

if ($action === 'modifier')
{
    $id = entierApi(isset($donnees['id']) ? $donnees['id'] : 0, 4294967295);
    $statut = champApi($donnees, 'statut', 12);
    $ancien = champApi($donnees, 'ancien', 12);
    $choix = array(
        'attente' => array('accepte', 'refuse'),
        'accepte' => array('accepte', 'revoque'),
        'actif' => array('actif', 'suspendu', 'revoque'),
        'suspendu' => array('suspendu', 'actif', 'revoque')
    );
    if (!isset($choix[$ancien]) || !in_array($statut, $choix[$ancien], true))
        erreurApi(400, 'Changement de statut impossible.');
    $db->beginTransaction();
    $client = requeteApi($db, 'SELECT statut FROM api_client WHERE id=? FOR UPDATE', array($id))->fetch();
    if (!$client || $client['statut'] !== $ancien)
    {
        $db->rollBack();
        erreurApi(409, 'Statut modifié. Actualisez la liste.');
    }
    if ($statut === 'revoque' || $statut === 'refuse')
        requeteApi($db, 'UPDATE api_client SET statut=?, cle=NULL WHERE id=?', array($statut, $id));
    else
    {
        // Les deux colonnes historiques correspondent désormais au même accès.
        $valeurs = array($statut, 1, 1);
        foreach (array('minute','heure','jour') as $periode)
            $valeurs[] = entierApi(isset($donnees[$periode]) ? $donnees[$periode] : 0, 1000000);
        $valeurs[] = $id;
        requeteApi($db, 'UPDATE api_client SET statut=?, competitions=?, classements=?,
            limite_minute=?, limite_heure=?, limite_jour=? WHERE id=?', $valeurs);
    }
    $db->commit();
}
elseif ($action !== 'liste' && $action !== 'connexion')
    erreurApi(400, 'Action inconnue.');

$page = isset($donnees['page']) ? entierApi($donnees['page'], 100000) : 1;
$decalage = ($page - 1) * 25;
$clients = requeteApi($db, "SELECT id, application, email, usage_prevu, creation, statut, competitions,
    classements, limite_minute, limite_heure, limite_jour,
    IF(derniere_requete >= ?, total_jour, 0) AS aujourd_hui
    FROM api_client ORDER BY statut='attente' DESC, id DESC LIMIT 26 OFFSET " . $decalage,
    array(time() - time() % 86400))->fetchAll();
repondre(200, array('clients' => array_slice($clients, 0, 25), 'suite' => count($clients) > 25));
