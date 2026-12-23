<?php
require __DIR__ . '/commun.php';

function verifierAcces($db)
{
    limiterIp($db, 'lecture', 60, 300);
    $autorisation = '';
    foreach (array('HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION') as $champ)
    {
        if (!empty($_SERVER[$champ]))
            $autorisation = $_SERVER[$champ];
    }
    if (!preg_match('/^Bearer (greg_[a-f0-9]{64})$/D', $autorisation, $capture))
        erreurApi(401, 'Clé requise.');

    // Verrouiller le client pour partager ses quotas entre les appels simultanés.
    $db->beginTransaction();
    $client = requeteApi($db, "SELECT * FROM api_client WHERE cle = ? AND statut = 'actif' FOR UPDATE",
        array(hash('sha256', $capture[1])))->fetch();
    if (!$client)
    {
        $db->rollBack();
        erreurApi(401, 'Clé invalide ou inactive.');
    }
    if (!$client['competitions'] && !$client['classements'])
    {
        $db->rollBack();
        erreurApi(403, 'Droit insuffisant.');
    }

    $maintenant = time();
    $attente = 0;
    $totaux = array();
    foreach (array('minute' => 60, 'heure' => 3600, 'jour' => 86400) as $periode => $duree)
    {
        $debut = $maintenant - $maintenant % $duree;
        $total = 0;
        if ($client['derniere_requete'] >= $debut)
            $total = (int)$client['total_' . $periode];
        if ($total >= $client['limite_' . $periode])
            $attente = max($attente, $debut + $duree - $maintenant);
        $totaux[] = $total + 1;
    }
    if ($attente)
    {
        $db->rollBack();
        refuserQuota($attente);
    }
    $totaux[] = $maintenant;
    $totaux[] = $client['id'];
    requeteApi($db, 'UPDATE api_client SET total_minute=?, total_heure=?, total_jour=?,
        derniere_requete=? WHERE id=?', $totaux);
    $db->commit();
    header('X-Quota-Jour-Restant: ' . ($client['limite_jour'] - $totaux[2]));
}

function listeApi($db, $sql, $valeurs)
{
    $page = isset($_GET['page']) ? entierApi($_GET['page'], 1000000) : 1;
    $taille = isset($_GET['limite']) ? entierApi($_GET['limite'], 100) : 25;
    $decalage = ($page - 1) * $taille;
    $lignes = requeteApi($db, $sql . ' LIMIT ' . ($taille + 1) . ' OFFSET ' . $decalage, $valeurs)->fetchAll();
    $suite = count($lignes) > $taille;
    if ($suite)
        array_pop($lignes);
    repondre(200, array('page' => $page, 'suite' => $suite, 'resultats' => $lignes));
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET')
{
    header('Allow: GET');
    erreurApi(405, 'Lecture uniquement.');
}
$chemin = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!preg_match('~^/api/v1/(competitions(?:/([1-9][0-9]{0,9})(?:/(classement|matchs|arbitres|resultats))?)?|arbitres|matchs|resultats)/?$~D', $chemin, $route))
    erreurApi(404, 'Adresse inconnue.');

$db = connexionApi();
verifierAcces($db);
$ressource = $route[1];
if ($ressource === 'arbitres')
{
    listeApi($db, 'SELECT a.id, a.nom, a.prenom FROM arbitre a
        WHERE EXISTS (SELECT 1 FROM epreuvearbitre ea JOIN epreuve e ON e.id=ea.epreuve
            WHERE ea.arbitre=a.id AND (e.effacee IS NULL OR e.effacee <> 1))
        ORDER BY a.id', array());
}

function matchsApi($db, $id)
{
    $sql = 'SELECT p.id, p.epreuve, p.chemin, p.tableau, p.equipe,
        p.tireur1 AS adversaire1, p.score1, p.tireur2 AS adversaire2, p.score2, p.vainqueur,
        CASE WHEN p.equipe=1 THEN e1.nom ELSE CONCAT_WS(CHAR(32), t1.prenom, t1.nom) END AS nom1,
        CASE WHEN p.equipe=1 THEN e2.nom ELSE CONCAT_WS(CHAR(32), t2.prenom, t2.nom) END AS nom2
        FROM partie p JOIN epreuve e ON e.id=p.epreuve
        LEFT JOIN tireur t1 ON p.equipe=0 AND t1.id=p.tireur1
        LEFT JOIN tireur t2 ON p.equipe=0 AND t2.id=p.tireur2
        LEFT JOIN equipe e1 ON p.equipe=1 AND e1.id=p.tireur1
        LEFT JOIN equipe e2 ON p.equipe=1 AND e2.id=p.tireur2
        WHERE (e.effacee IS NULL OR e.effacee <> 1)';
    $valeurs = array();
    if ($id !== null)
    {
        $sql .= ' AND p.epreuve = ?';
        $valeurs[] = $id;
    }
    listeApi($db, $sql . ' ORDER BY p.id DESC', $valeurs);
}

if ($ressource === 'matchs')
    matchsApi($db, null);
$sql = 'SELECT id, libelle, date, lieu, niveau, equipe, modification FROM epreuve WHERE (effacee IS NULL OR effacee <> 1)';
if (!isset($route[2]))
{
    $valeurs = array();
    if (isset($_GET['annee']))
    {
        $annee = entierApi($_GET['annee'], 9998);
        if ($annee < 1900)
            erreurApi(400, 'Année incorrecte.');
        $sql .= ' AND date >= ? AND date < ?';
        $valeurs[] = $annee . '-01-01';
        $valeurs[] = ($annee + 1) . '-01-01';
    }
    if (isset($_GET['lieu']))
    {
        if (!is_string($_GET['lieu']) || strlen($_GET['lieu']) > 120 || trim($_GET['lieu']) === '')
            erreurApi(400, 'Lieu incorrect.');
        $sql .= ' AND lieu = ?';
        $valeurs[] = trim($_GET['lieu']);
    }
    if ($ressource === 'resultats')
        listeApi($db, $sql . ' ORDER BY modification DESC, id DESC', $valeurs);
    listeApi($db, $sql . ' ORDER BY date DESC, id DESC', $valeurs);
}

$id = entierApi($route[2], 4294967295);
$epreuve = requeteApi($db, $sql . ' AND id = ?', array($id))->fetch();
if (!$epreuve)
    erreurApi(404, 'Compétition introuvable.');
if (!isset($route[3]))
    repondre(200, $epreuve);

if ($route[3] === 'arbitres')
{
    listeApi($db, 'SELECT DISTINCT a.id, a.nom, a.prenom, ea.categorie FROM epreuvearbitre ea
        JOIN arbitre a ON a.id=ea.arbitre WHERE ea.epreuve=? ORDER BY a.nom, a.prenom, a.id, ea.categorie', array($id));
}
if ($route[3] === 'matchs')
    matchsApi($db, $id);

if ($epreuve['equipe'] == 1)
    $sql = 'SELECT id, classement, nom, club, pays FROM equipe';
else
    $sql = 'SELECT tireur AS id, classement, nom, prenom, club, pays FROM participant';
$sql .= ' WHERE epreuve = ?';
if ($route[3] === 'classement')
    $sql .= ' AND classement > 0';
listeApi($db, $sql . ' ORDER BY CASE WHEN classement > 0 THEN 0 ELSE 1 END, classement + 0, nom, REF', array($id));
