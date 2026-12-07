<?php
require_once __DIR__ . '/../includes/legacy/outils.php';
require_once __DIR__ . '/../includes/legacy/outilsLecture.php';
require_once __DIR__ . '/../includes/legacy/lectureIndividuel.php';
require_once __DIR__ . '/../includes/legacy/Connection.php';

include_once __DIR__ . '/BeforeValidException.php';
include_once __DIR__ . '/ExpiredException.php';
include_once __DIR__ . '/SignatureInvalidException.php';
include_once __DIR__ . '/JWT.php';

use \Firebase\JWT\JWT;




$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = explode('/', $uri);

$commande = $_SERVER['PATH_INFO']; //$uri[count($uri)-1];



/*  

if (!isset($_SESSION)) {
        session_start();
}
// anti flood protection
if($_SESSION['last_session_request'] < time() - 2 || !estBrowser()){
        // users will be redirected to this page if it makes requests faster than 2 seconds
        header("location: http://www.example.com/403.html");
        exit;
}
$_SESSION['last_session_request'] = time();*/



$conn = CreateConnexion();

if ($commande == "/init") {
    $resultat = array();
    $resultat['genres'] = GenreIHM($conn);
    $resultat['categories'] = CategorieIHM($conn);
    $resultat['armes'] = ArmesIHM($conn);
    $resultat['equipes'] = EquipeIHM($conn);
    $resultat['niveaux'] = NiveauIHM($conn);
    echo json_encode($resultat);
}


if ($commande == "/epreuves") {

    // recherche du nom dans la base
    $resultat = array();


    $libelle = '';
    $lieu = "";
    $sexe = -1;
    $categorie = 0;
    $arme = 0;
    $equipe = -1;
    $annee = 2020;
    $debut = 0;
    $fin = 1000000;

    if (array_key_exists('libelle', $_POST)) {
        $libelle = $_POST["libelle"];
    } else if (array_key_exists('libelle', $_GET)) {
        $libelle = $_GET["libelle"];
    }

    if (array_key_exists('lieu', $_POST)) {
        $lieu = $_POST["lieu"];
    } else if (array_key_exists('lieu', $_GET)) {
        $lieu = $_GET["lieu"];
    }


    if (array_key_exists('sexe', $_POST)) {
        $sexe = $_POST["sexe"];
    } else if (array_key_exists('sexe', $_GET)) {
        $sexe = $_GET["sexe"];
    }
    if (array_key_exists('categorie', $_POST)) {
        $categorie = intval($_POST["categorie"]);
    } else if (array_key_exists('categorie', $_GET)) {
        $categorie = intval($_GET["categorie"]);
    }
    if (array_key_exists('arme', $_POST)) {
        $arme = intval($_POST["arme"]);
    } else if (array_key_exists('arme', $_GET)) {
        $arme = intval($_GET["arme"]);
    }
    if (array_key_exists('equipe', $_POST)) {
        $equipe = intval($_POST["equipe"]);
    } else if (array_key_exists('equipe', $_GET)) {
        $equipe = intval($_GET["equipe"]);
    }
    if (array_key_exists('debut', $_POST)) {
        $debut = intval($_POST["debut"]);
    } else if (array_key_exists('debut', $_GET)) {
        $debut = intval($_GET["debut"]);
    }
    if (array_key_exists('fin', $_POST)) {
        $fin = intval($_POST["fin"]);
    } else if (array_key_exists('fin', $_GET)) {
        $fin = intval($_GET["fin"]);
    }
    if (array_key_exists('annee', $_POST)) {
        $annee = intval($_POST["annee"]);
    } else if (array_key_exists('annee', $_GET)) {
        $annee = intval($_GET["annee"]);
    }


    $res = ChercheEpreuveDirect($libelle, $lieu, $categorie, $sexe, $arme, $equipe, $annee, $debut, $fin, $conn);
    //$res = ChercheEpreuveSTM($libelle,$lieu,$categorie,$sexe,$arme,$equipe,$annee,$debut,$fin,$conn);


    $resultat['epreuves'] = $res["epreuve"];
    $resultat['requete'] = $res["requete"];
    $resultat['genres'] = GenreIHM($conn);
    $resultat['categories'] = CategorieIHM($conn);
    $resultat['armes'] = ArmesIHM($conn);
    $resultat['equipes'] = EquipeIHM($conn);

    echo json_encode($resultat);
}





if ($commande == "/tireurs") {

    // recherche du nom dans la base
    $tireurs = array();

    /* if ($_GET["nom"]!="" && $_GET["club"]=="") {
            $tireurs=ChercheSportilfs($_GET["nom"],$conn);
        } */
    if ($_GET["nom"] != "" || $_GET["club"] != "") {
        $tireurs = ChercheSportilfsClub($_GET["nom"], $_GET["club"], $conn);
    }
    //$conn->close();

    echo json_encode($tireurs);
}


if ($commande == "/arbitres") {

    // recherche du nom dans la base
    $tireurs = array();

    /* if ($_GET["nom"]!="" && $_GET["club"]=="") {
         $tireurs=ChercheSportilfs($_GET["nom"],$conn);
     } */
    if ($_GET["nom"] != "") {
        $tireurs = ChercheArbitres($_GET["nom"], $conn);
    }
    //$conn->close();

    echo json_encode($tireurs);
}


if ($commande == "/tireur") {

    if (array_key_exists('id', $_GET)) {
        // recherche du nom dans la base

        $tireurs = infoSportilfs($_GET["id"], $conn);
        //$conn->close();

        echo json_encode($tireurs);
    }
}

if ($commande == "/arbitre") {

    if (array_key_exists('id', $_GET)) {
        // recherche du nom dans la base

        $tireurs = infoArbitre($_GET["id"], $conn);
        //$conn->close();

        echo json_encode($tireurs);
    }
}


if ($commande == "/fichier") {

    if (array_key_exists('id', $_GET)) {
        // recherche du nom dans la base

        $res = Fichier(intval($_GET["id"]), $conn);
        //$conn->close();

        echo $res;
    }
}
if ($commande == "/json") {

    if (array_key_exists('id', $_GET)) {
        // recherche du nom dans la base

        $res = FichierJson(intval($_GET["id"]), $conn);
        //$conn->close();

        echo $res;
    }
}


if ($commande == "/matchs") {

    if (array_key_exists('id', $_GET)) {
        // recherche du nom dans la base

        $res = ListeMatch(intval($_GET["id"]), $conn);
        //$conn->close();


        echo json_encode($res);
    }
}


if ($commande == "/stats") {

    if (array_key_exists('id', $_GET)) {
        // recherche du nom dans la base

        $res = Stats(intval($_GET["id"]), $conn);
        //$conn->close();


        echo json_encode($res);
    }
}


if ($commande == "/matchsArbitre") {

    if (array_key_exists('id', $_GET)) {
        // recherche du nom dans la base

        $res = ListeMatch(intval($_GET["id"]), $conn);
        //$conn->close();


        echo json_encode($res);
    }
}


if ($commande == "/statsArbitre") {

    if (array_key_exists('id', $_GET)) {
        // recherche du nom dans la base

        $res = StatsArbitres(intval($_GET["id"]), $conn);
        //$conn->close();


        echo json_encode($res);
    }
}


if ($commande == "/epreuve") {

    if (array_key_exists('id', $_GET)) {
        // recherche du nom dans la base

        $res = Epreuve(intval($_GET["id"]), $conn);
        //$conn->close();


        echo json_encode($res);
    }
}

if ($commande == "/charge") {

    if (array_key_exists('id', $_GET)) {

        $res = Charge(intval($_GET["id"]), $conn);
        echo json_encode($res);
    }
}
if ($commande == "/enregistre") {

    if (array_key_exists('id', $_GET)) {

        $res = Enregistre(intval($_GET["id"]), $conn);
        echo json_encode($res);
    }
}

if ($commande == "/rechargeFichier") {

    if (array_key_exists('id', $_GET)) {

        $res = Recharge(intval($_GET["id"]), $conn);
        echo json_encode($res);
    }
}

if ($commande == "/rechargeArbitre") {

    if (array_key_exists('id', $_GET)) {

        RechargeArbitres(intval($_GET["id"]), $conn);
        echo 'ok';
    }
}

/*if ($commande=="/MAJAll") {
    
    $epreuve = Array();

    //$requete = "call chercheepreuve('".$libelle."','".$lieu."',".$genre.",".$categorie.",".$arme.",".$equipe.",".$debut.",".$fin.")";
    $requete = "SELECT id,libelle FROM epreuve ";
    if (array_key_exists ('start',$_GET)) {
        $requete = "SELECT id,libelle FROM epreuve where id>=".$_GET["start"];
    }
    
    $result = $conn->query($requete); 
    $id =0;
    $libelle="";
    while ($row = $result->fetch_assoc()) {
        $epreuve[] = $row;
    }

    $resultat['epreuves'] =$epreuve;
    echo json_encode($resultat);
}*/


if ($commande == "/liaison") {

    if (estAuthorise()) {

        $res = Liaison($conn);
        echo "";
    }
}
if ($commande == "/liaisonArbitre") {

    if (estAuthorise()) {

        $res = LiaisonArbitre($conn);
        echo "";
    }
}

if ($commande == "/effaceEpreuve") {
    if (estAuthorise()) {
        if (array_key_exists('id', $_GET)) {

            effaceEpreuve(intval($_GET["id"]), $conn);
            echo "";
        }
    }
}

if ($commande == "/login") {

    /*if (array_key_exists ('login',$_GET) && array_key_exists ('mdp',$_GET)) {
        
        $res=Login($_GET["login"],$_GET["mdp"],$conn);
        echo json_encode($res);
    }*/

    $rawdata = file_get_contents("php://input");

    $element = json_decode($rawdata);


    $res = Login($element->pseudo, $element->mdp, $conn);
    echo json_encode($res);
}


if ($commande == "/derniersResultats") {

    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    $jours = filter_input(INPUT_GET, 'jours', FILTER_VALIDATE_INT, [
        'options' => ['default' => 8, 'min_range' => 1],
    ]);

    $res = derniersResultats($conn, $jours);
    echo json_encode($res, JSON_INVALID_UTF8_SUBSTITUTE);
}
//http_response_code(400); exit;

$conn->close();


function derniersResultats($conn, int $jours)
{
    $requete = "SELECT  ";
    $requete .= "epreuve.id  AS id,  ";
    $requete .= "epreuve.lieu as lieu,  ";
    $requete .= "epreuve.date as date,  ";
    $requete .= "epreuve.modification as modification,  ";
    $requete .= "epreuve.libelle as libelle,  ";
    $requete .= "(to_days(now()) - to_days(modification)) as deltaJour,  ";
    $requete .= "hour(timediff(now(),modification)) as deltaHeures,  ";
    $requete .= "minute(timediff(now(),modification)) as deltaMinutes,  ";
    $requete .= "second(timediff(now(),modification)) as deltaSecondes,  ";
    $requete .= "case when discipline.sexe=0 then 'H' when discipline.sexe=1 then 'D' else 'M' end as libSexe,  ";
    $requete .= "armes.libelle as libArme,  ";
    $requete .= "categorie.libelle as libCategorie,  ";
    $requete .= "epreuve.equipe,  ";
    $requete .= "case when epreuve.equipe=1 then 'équipe' else 'indiv.' end as libEquipe  ";
    $requete .= "FROM  ";
    $requete .= "epreuve  ";
    $requete .= "inner join discipline on discipline.id = epreuve.discipline  ";
    //$requete .= "left join sexe on discipline.sexe = sexe.id  ";
    $requete .= "left join armes on discipline.armes = armes.id  ";
    $requete .= "left join categorie on discipline.categorie = categorie.id  ";
    $requete .= "where (((now() + interval -(" . $jours . ") day) < modification) AND (modification < (now() + interval 1 hour))) and (epreuve.effacee IS NULL OR epreuve.effacee <> 1) ";
    $requete .= "ORDER BY epreuve.modification desc";


    $epreuves = array();
    $result = $conn->query($requete);

    if ($result->num_rows > 0) {


        while ($row = $result->fetch_assoc()) {

            $epreuves[] = $row;
        }
    }

    return $epreuves;
}



function ChercheEpreuveSTM($libelle, $lieu, $categorie, $genre, $arme, $equipe, $annee, $debut, $fin, $conn)
{


    //echo $genre;
    $epreuve = array();

    $requete = "call chercheepreuve(?,?,?,?,?,?,?,?,?)";






    $stmt = $conn->prepare($requete);
    $stmt->bind_param("sssssssss", $libelle, $lieu, $genre, $categorie, $arme, $equipe, $debut, $fin, $annee);
    if (!$stmt->execute()) {
        //    echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }
    $stmt->store_result();
    $nb = $stmt->num_rows;



    if ($nb > 0) {
        $id = 0;
        $discipline = "";

        $date = date("Y/m/d");
        $lieu = "";
        $libelle = "";
        $equipe = 0;
        $categorie = 0;
        $sexe = 0;
        $armes = 0;
        $libArme = "";
        $libSexe = "";
        $libcate = "";
        $stmt->bind_result($id, $discipline, $date, $lieu, $libelle, $equipe, $categorie, $sexe, $armes, $libArme, $libSexe, $libcate);
        while ($stmt->fetch()) {

            $res = array();
            $res["id"] = $id;
            $res["discipline"] = $discipline;
            $res["date"] = $date;
            $res["lieu"] = $lieu;
            $res["libelle"] = $libelle;
            $res["equipe"] = $equipe;
            $res["categorie"] = $categorie;
            $res["sexe"] = $sexe;
            $res["armes"] = $armes;
            $res["libArme"] = $libArme;
            $res["libSexe"] = $libSexe;
            $res["libcate"] = $libcate;
            $epreuve[] = $res;
        }
    }
    $stmt->close();
    return $epreuve;
}

function ChercheEpreuveDirect($libelle, $lieu, $categorie, $genre, $arme, $equipe, $annee, $debut, $fin, $conn)
{



    $epreuve = array();

    //$requete = "call chercheepreuve('".$libelle."','".$lieu."',".$genre.",".$categorie.",".$arme.",".$equipe.",".$debut.",".$fin.")";

    $typeparams = 'ss';
    $params = array();

    array_push($params,$lieu, $libelle );

    $requete = "SELECT * FROM vepreuve ";
    $requete .= "where vepreuve.lieu like concat('%',concat(?,'%')) ";
    $requete .= " and vepreuve.libelle like concat('%',concat(?,'%')) ";
    if ($genre > -1) {
        $sexe = $genre == 1 ? 1 : 0;
        $requete .= " and (vepreuve.sexe=" . $sexe . ") ";
    }
    if ($categorie > 0) {
        $requete .= " and (vepreuve.categorie=?) ";
        $typeparams = $typeparams . 'i';
        array_push($params, $categorie);
    }
    if ($arme > 0) {
        $requete .= " and (vepreuve.armes=?) ";
        $typeparams = $typeparams . 'i';
        array_push($params, $arme);
    }
    if ($equipe > 0) {
        $requete .= " and (vepreuve.equipe=1) ";
        // $typeparams+='b';
    }

    if ($annee > 0) {
        $requete .= " and year(vepreuve.date)=?";
        $typeparams .= 'i';
        array_push($params, $annee);
    }
    $requete .= " limit ?,?";
    $typeparams .= 'i';
    array_push($params, $debut);
    $typeparams .= 'i';
    array_push($params, $fin);

    $stmt = $conn->prepare($requete);
    $stmt->bind_param($typeparams, ...$params);
    if (!$stmt->execute()) {
        //    echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }



    $result = $stmt->get_result();


    while ($row = $result->fetch_assoc()) {

        $epreuve[] = $row;
    }


    $res["requete"] = $requete;
    $res["epreuve"] = $epreuve;

    return $res;
}



function ChercheEpreuveDirectOld($libelle, $lieu, $categorie, $genre, $arme, $equipe, $annee, $debut, $fin, $conn)
{



    $epreuve = array();

    //$requete = "call chercheepreuve('".$libelle."','".$lieu."',".$genre.",".$categorie.",".$arme.",".$equipe.",".$debut.",".$fin.")";

    $requete = "SELECT * FROM vepreuve ";
    $requete .= "where vepreuve.lieu like concat('%',concat('" . $lieu . "','%')) ";
    $requete .= " and vepreuve.libelle like concat('%',concat('" . $libelle . "','%')) ";
    if ($genre > -1) {
        $requete .= " and (vepreuve.sexe=" . $genre . ") ";
    }
    if ($categorie > 0) {
        $requete .= " and (vepreuve.categorie=" . $categorie . ") ";
    }
    if ($arme > 0) {
        $requete .= " and (vepreuve.armes=" . $arme . ") ";
    }
    if ($equipe > 0) {
        $requete .= " and (vepreuve.equipe=" . $equipe . ") ";
    }

    if ($annee > 0) {
        $requete .= " and year(vepreuve.date)=" . $annee;
    }
    $requete .= " limit " . $debut . "," . $fin;







    $result = $conn->query($requete);





    $id = 0;
    $discipline = "";

    $date = date("Y/m/d");
    $lieu = "";
    $libelle = "";
    $equipe = 0;
    $categorie = 0;
    $sexe = 0;
    $armes = 0;
    $libArme = "";
    $libSexe = "";
    $libcate = "";

    while ($row = $result->fetch_assoc()) {

        /*$res=Array();
            $res["id"]=$id;
            $res["discipline"]=$discipline;
            $res["date"]=$date;
            $res["lieu"]=$lieu;
            $res["libelle"]=$libelle;
            $res["equipe"]=$equipe;
            $res["categorie"]=$categorie;
            $res["sexe"]=$sexe;
            $res["armes"]=$armes;
            $res["libArme"]=$libArme;
            $res["libSexe"]=$libSexe;
            $res["libcate"]=$libcate;*/
        $epreuve[] = $row;
    }

    /*}*/
    $res["requete"] = $requete;
    $res["epreuve"] = $epreuve;

    return $res;
}

function ChercheSportilfs($nom, $conn)
{
    $requete = "select distinct tireur.id AS id,tireur.nom AS nom,tireur.prenom AS prenom,tireur.naissance AS naissance,(case when (tireur.sexe = 0) then 'H' else 'F' end) AS genre from tireur where nom like ?";
    $tireurs = array();

    if ($nom != "") {
        $stmt = $conn->prepare($requete);

        $nomRecher = $nom . '%';

        $stmt->bind_param("s", $nomRecher);
        if (!$stmt->execute()) {
            //   echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
        }
        $stmt->store_result();
        $nb = $stmt->num_rows;
        if ($nb > 0) {
            $id = 0;
            $nom = "";
            $prenom = "";
            $naissance = date("Y/m/d");
            $genre = 'M';
            $stmt->bind_result($id, $nom, $prenom, $naissance, $genre);
            while ($stmt->fetch()) {

                $res = array();
                $res["id"] = $id;
                $res["nom"] = $nom . ' ' . $prenom;

                $res["naissance"] = $naissance;
                $res["genre"] = $genre;
                $tireurs[] = $res;
            }
        }
        $stmt->close();
    }
    return $tireurs;
}


function ChercheSportilfsClub($nom, $club, $conn)
{



    //$requete = "SELECT distinct id,nom,prenom,naissance,genre,'' as club FROM vTireurClub where nom like ? and club like ?";


    $requete = "SELECT distinct case when tireur.pere=0 then tireur.id else tireur.pere end AS id,tireur.nom AS nom,tireur.prenom AS prenom,tireur.naissance AS naissance,(case when (tireur.sexe = 0) then 'H' else 'F' end) AS genre, participant.club FROM participant inner join tireur on tireur.id = participant.tireur where tireur.pere=0 and tireur.nom like ? and participant.club like ? order by pere";

    $tireurs = array();


    $stmt = $conn->prepare($requete);

    $nomRecher = $nom . '%';
    $clubRecher = $club . '%';

    $stmt->bind_param("ss", $nomRecher, $clubRecher);
    if (!$stmt->execute()) {
        //   echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }




    $stmt->store_result();



    $nb = $stmt->num_rows;

    if ($nb > 0) {
        $id = 0;
        $nom = "";
        $prenom = "";
        $naissance = date("Y/m/d");
        $genre = 'M';
        $club = "";
        $stmt->bind_result($id, $nom, $prenom, $naissance, $genre, $club);
        while ($stmt->fetch()) {

            $res = array();
            $res["id"] = $id;
            $res["nom"] = $nom . ' ' . $prenom;

            $res["naissance"] = $naissance;
            $res["genre"] = $genre;
            $res["club"] = $club;
            if (array_key_exists($id, $tireurs)) {
                if ($club != "" && !(strpos($tireurs[$id]["club"] . ',', $club . ',') > -1)) {
                    $tireurs[$id]["club"] = $tireurs[$id]["club"] . ", " . $club;
                }
            } else {
                $tireurs[$id] = $res;
            }
        }
    }

    $resultat = array();
    foreach ($tireurs as $cle => $valeur) {
        // Set Array From XML
        $resultat[] = $valeur;
    }


    $stmt->close();

    return $resultat;
}

function infoSportilfs($idtireur, $conn)
{
    //$requete = "select id,nom,prenom,naissance, genre from vtireur where id = ?";
    $requete = "select tireur.id AS id,tireur.nom AS nom,tireur.prenom AS prenom,tireur.naissance AS naissance,(case when (tireur.sexe = 0) then 'H' else 'F' end) AS genre,miseAJourEpreuve,jsonEpreuve from tireur where id = ?";
    $tireurs = null;

    $stmt = $conn->prepare($requete);



    $stmt->bind_param("i", $idtireur);
    if (!$stmt->execute()) {
        // echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }




    $stmt->store_result();



    $nb = $stmt->num_rows;

    if ($nb > 0) {
        $id = 0;
        $nom = '';
        $prenom = '';
        $naissance = date("Y/m/d");
        $genre = 'M';
        $miseAjour = null;
        $donnees = null;
        $stmt->bind_result($id, $nom, $prenom, $naissance, $genre, $miseAjour, $donnees);
        while ($stmt->fetch()) {

            $res = array();
            $res["id"] = $id;
            $res["nom"] = $nom;
            $res["prenom"] = $prenom;
            $res["naissance"] = $naissance;
            $res["genre"] = $genre;


            $requete = "SELECT id FROM tireur where pere=" . $id;
            $listeID = $id;
            $result = $conn->query($requete);
            while ($row = $result->fetch_assoc()) {
                $listeID .= "," . $row["id"];
            }



            $clubs = array();

            if (/*$donnees == null || $miseAjour == null*/true) {
                // recupération des compétitions associées
                //$requetParticipant = "select id,epreuve,classement,nom,prenom,club,pays,nomEquipe from vparticipant where tireur = ?";
                //$requetParticipant = "select participant.id AS id,participant.epreuve AS epreuve,participant.classement AS classement,participant.nom AS nom,participant.prenom AS prenom,(case when isnull(equipe.club) then participant.club else equipe.club end) AS club,(case when isnull(equipe.pays) then participant.pays else equipe.pays end) AS pays,(case when isnull(equipe.nom) then '' else equipe.nom end) AS nomEquipe from (participant left join equipe on((equipe.id = participant.equipe)))  where tireur = ?";

                /*$requetParticipant = "select participant.id AS id,participant.epreuve AS epreuve,participant.classement AS classement,participant.nom AS nom,participant.prenom AS prenom,(case when isnull(equipe.club) then participant.club else equipe.club end) AS club,(case when isnull(equipe.pays) then participant.pays else equipe.pays end) AS pays,(case when isnull(equipe.nom) then '' else equipe.nom end) AS nomEquipe ";
                $requetParticipant .= "from (participant left join equipe on((equipe.id = participant.equipe)))  where tireur = ? ";
                $requetParticipant .= "union ";*/
                $requetParticipant = "select participant.id AS id,participant.epreuve AS epreuve,participant.classement AS classement,participant.nom AS nom,participant.prenom AS prenom,(case when isnull(equipe.club) then participant.club else equipe.club end) AS club,(case when isnull(equipe.pays) then participant.pays else equipe.pays end) AS pays,(case when isnull(equipe.nom) then '' else equipe.nom end) AS nomEquipe ";
                $requetParticipant .= "from (participant inner join epreuve on epreuve.id = participant.epreuve left join equipe on((equipe.id = participant.equipe)))  where participant.classement<1000 and epreuve.effacee<>1 and tireur in (" . $listeID . ")";


                $stmtPart = $conn->prepare($requetParticipant);
                //$stmtPart->bind_param("ii", $id,$id);
                if (!$stmtPart->execute()) {
                    //  echo "Execute failed: (" . $stmtPart->errno . ") " . $stmtPart->error;
                }
                $stmtPart->store_result();

                $participation = array();
                $idpart = 0;
                $epreuve = 0;
                $classement = 0;
                $nomPart = '';
                $prenomPart = '';
                $club = '';
                $pays = '';
                $nomEquipe = '';

                $stmtPart->bind_result($idpart, $epreuve, $classement, $nomPart, $prenomPart, $club, $pays, $nomEquipe);
                while ($stmtPart->fetch()) {
                    //$requetEpreuve = "select id,date,lieu,libelle,libArme,libSexe,libcate from vepreuve where id = ?";

                    $requetEpreuve = "select epreuve.id AS id,epreuve.date AS date,epreuve.lieu AS lieu,epreuve.libelle AS libelle,armes.libelle AS libArme,sexe.libelle AS libSexe,categorie.libelle AS libcate from epreuve left join discipline on discipline.id = epreuve.discipline left join armes on armes.id = discipline.armes left join sexe on sexe.id = discipline.sexe left join categorie on categorie.id = discipline.categorie   where  epreuve.id = ?";
                    $stmtEp = $conn->prepare($requetEpreuve);
                    $stmtEp->bind_param("i", $epreuve);
                    if (!$stmtEp->execute()) {
                        //   echo "Execute failed: (" . $stmtPart->errno . ") " . $stmtPart->error;
                    }
                    $stmtEp->store_result();
                    $idep = 0;
                    $date = date("Y/m/d");
                    $lieu = '';
                    $libelleEp = '';
                    $libArme = '';
                    $libSexe = '';
                    $libcate = '';
                    $stmtEp->bind_result($idep, $date, $lieu, $libelleEp, $libArme, $libSexe, $libcate);
                    $stmtEp->fetch();


                    $resEp = array();
                    $resEp["id"] = $epreuve;
                    $resEp["libelle"] = $libelleEp;
                    $resEp["lieu"] = $lieu;
                    $resEp["date"] = $date;
                    $resEp["arme"] = $libArme;
                    $resEp["sexe"] = $libSexe;
                    $resEp["categorie"] = $libcate;
                    $resEp["club"] = $club;
                    $resEp["pays"] = $pays;
                    $resEp["equipe"] = $nomEquipe;
                    $resEp["classement"] = $classement;
                    $participation[] = $resEp;

                    if (!(array_search($club, $clubs) > -1) && $club != "") {
                        $clubs[] = $club;
                    }

                    $stmtEp->close();
                }


                $res["competitions"] = $participation;
                $res["clubs"] = $clubs;
                /*
                $val1 = json_encode($participation);
                $val2 = date("Y-m-d");

                $requeteMAJ = "update tireur set miseAJourEpreuve=?,jsonEpreuve=? where id=".$idtireur;
                $stmtMAJ = $conn->prepare($requeteMAJ);
                $stmtMAJ->bind_param("ss", $val2,$val1);
                if (!$stmtMAJ->execute()) {
                    //  echo "Execute failed: (" . $stmtPart->errno . ") " . $stmtPart->error;
                }
                $stmtMAJ->close();
                */
                $stmtPart->close();
            } else {
                //$res["competitions"] = json_decode($donnees,true);
            }
            $tireurs = $res;
        }
    }
    $stmt->close();

    return $tireurs;
}


function ChercheArbitresNew($nom, $conn)
{
    $requete = "with ids as ( ";
    $requete .= "SELECT id, pere from arbitre where nom like ? ";
    $requete .= "), ";
    $requete .= "compte as ( ";
    $requete .= "SELECT  ";
    $requete .= "case when ids.pere=0 then ids.id else ids.pere end as arbitre, ";
    $requete .= "count(epreuvearbitre.epreuve) as nb, ";
    $requete .= "count(case when discipline.armes=1 then 1 else null end) as nbepee, ";
    $requete .= "count(case when discipline.armes=2 then 1 else null end) as nbfleuret, ";
    $requete .= "count(case when discipline.armes=3 then 1 else null end) as nbsabre, ";
    $requete .= "count(case when not discipline.armes in (1,2,3) then 1 else null end) as nbautre, ";
    $requete .= "count(case when epreuve.niveau='CN' then 1 else null end) as nbcn ";
    $requete .= "FROM ";
    $requete .= "epreuvearbitre  ";
    $requete .= "inner join ids on ids.id = epreuvearbitre.arbitre ";
    $requete .= "inner join epreuve on epreuve.id = epreuvearbitre.epreuve and epreuve.effacee<>1 ";
    $requete .= "inner join discipline on discipline.id = epreuve.discipline ";
    $requete .= "GROUP BY epreuvearbitre.arbitre) ";
    $requete .= "SELECT compte.arbitre, ";
    $requete .= "sum(compte.nb) as nb, ";
    $requete .= "sum(compte.nbepee) as nbepee, ";
    $requete .= "sum(compte.nbfleuret) as nbfleuret, ";
    $requete .= "sum(compte.nbsabre) as nbsabre, ";
    $requete .= "sum(compte.nbautre) as nbautre, ";
    $requete .= "sum(compte.nbcn) as nbcn, ";
    $requete .= "arbitre.nom, arbitre.prenom FROM arbitre  ";
    $requete .= "inner join compte on compte.arbitre = arbitre.id ";
    //   $requete .= "order by  arbitre.nom, arbitre.prenom ";
    $requete .= "group by compte.arbitre,arbitre.nom, arbitre.prenom ";


    //$requete = "SELECT distinct case when arbitre.pere=0 then arbitre.id else arbitre.pere end as id, arbitre.nom, arbitre.prenom FROM arbitre where arbitre.pere=0 and arbitre.nom like ? ORDER BY pere";

    $tireurs = array();


    $stmt = $conn->prepare($requete);

    $nomRecher = $nom . '%';


    $stmt->bind_param("s", $nomRecher);
    if (!$stmt->execute()) {
        //   echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }




    $stmt->store_result();



    $nb = $stmt->num_rows;

    if ($nb > 0) {
        $id = 0;
        $nom = "";
        $prenom = "";
        $nb = 0;
        $nbepee = 0;
        $nbfleuret = 0;
        $nbsabre = 0;
        $nbautre = 0;
        $nbcn = 0;

        $stmt->bind_result($id, $nb, $nbepee, $nbfleuret, $nbsabre, $nbautre, $nbcn, $nom, $prenom);
        while ($stmt->fetch()) {

            $res = array();
            $res["id"] = $id;
            $res["nom"] = $nom . ' ' . $prenom;
            $res["nb"] = $nb;
            $res["nbepee"] = $nbepee;
            $res["nbfleuret"] = $nbfleuret;
            $res["nbsabre"] = $nbsabre;
            $res["nbautre"] = $nbautre;
            $res["nbcn"] = $nbcn;
            $tireurs[$id] = $res;
        }
    }

    $resultat = array();
    foreach ($tireurs as $cle => $valeur) {
        // Set Array From XML
        $resultat[] = $valeur;
    }


    $stmt->close();

    return $resultat;
}




function ChercheArbitres($nom, $conn)
{



    //$requete = "SELECT distinct id,nom,prenom,naissance,genre,'' as club FROM vTireurClub where nom like ? and club like ?";


    $requete = "SELECT distinct case when arbitre.pere=0 then arbitre.id else arbitre.pere end as id, arbitre.nom, arbitre.prenom FROM arbitre where arbitre.pere=0 and arbitre.nom like ? ORDER BY pere";

    $tireurs = array();


    $stmt = $conn->prepare($requete);

    $nomRecher = $nom . '%';


    $stmt->bind_param("s", $nomRecher);
    if (!$stmt->execute()) {
        //   echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }




    $stmt->store_result();



    $nb = $stmt->num_rows;

    if ($nb > 0) {
        $id = 0;
        $nom = "";
        $prenom = "";

        $stmt->bind_result($id, $nom, $prenom);
        while ($stmt->fetch()) {

            $res = array();
            $res["id"] = $id;
            $res["nom"] = $nom . ' ' . $prenom;
            $tireurs[$id] = $res;
        }
    }

    $resultat = array();
    foreach ($tireurs as $cle => $valeur) {
        // Set Array From XML
        $resultat[] = $valeur;
    }


    $stmt->close();

    return $resultat;
}



function Fichier($idepreuve, $conn)
{
    //$sql = "select donnees,nomfichier from epreuve where id = " . $idepreuve;
    //$result = mysqli_query($conn, $sql); // o or die("<b>Error:</b> Problem on Retrieving Image BLOB<br/>" . mysqli_error($conn));
    //$row = mysqli_fetch_array($result);


    $requete = "select donnees,nomfichier from epreuve where id = ?";
    $stmt = $conn->prepare($requete);
    $stmt->bind_param("i", $idepreuve);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = mysqli_fetch_array($result);

    header("Content-type: application/xml");
    $nomfichier = basename($row["nomfichier"]);
    header('Content-Disposition: attachment; filename="' . $nomfichier . '"');
    echo $row["donnees"];
}

function FichierJson($idepreuve, $conn)
{
    //$sql = "select donnees from epreuve where id = " . $idepreuve;
    //$result = mysqli_query($conn, $sql); // or die("<b>Error:</b> Problem on Retrieving Image BLOB<br/>" . mysqli_error($conn));
    //$row = mysqli_fetch_array($result);

    $requete = "select donnees from epreuve where id = ?";
    $stmt = $conn->prepare($requete);
    $stmt->bind_param("i", $idepreuve);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = mysqli_fetch_array($result);

    header("application/json");
    $xml = simplexml_load_string($row["donnees"]);
    $json = json_encode($xml);

    echo $json;
}


function ListeMatchOld($idtireur, $conn)
{

    $requete = "select tireur.id AS id,tireur.nom AS nom,tireur.prenom AS prenom,tireur.naissance AS naissance,(case when (tireur.sexe = 0) then 'H' else 'F' end) AS genre,miseAJourPartie,jsonParties from tireur where id = ?";


    $stmt = $conn->prepare($requete);



    $stmt->bind_param("i", $idtireur);
    if (!$stmt->execute()) {
        echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }




    $stmt->store_result();



    $nb = $stmt->num_rows;

    if ($nb > 0) {
        $id = 0;
        $nom = '';
        $prenom = '';
        $naissance = date("Y/m/d");
        $genre = 'M';
        $miseAjour = null;
        $donnees = null;
        $stmt->bind_result($id, $nom, $prenom, $naissance, $genre, $miseAjour, $donnees);
        while ($stmt->fetch()) {

            $res = array();
            $res["id"] = $id;
            $res["nom"] = $nom;
            $res["prenom"] = $prenom;
            $res["naissance"] = $naissance;
            $res["genre"] = $genre;

            if ($donnees == null || $miseAjour == null || true) {
                //if (false) {
                $requete = "SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe FROM partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where partie.equipe=0 and tireur1 in (select id from tireur where id=? or pere=?)";
                $requete = $requete . " UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe FROM partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where partie.equipe=0 and tireur2 in (select id from tireur where id=? or pere=?)";
                $requete = $requete . " UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,1 FROM assaut as partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur1 in (select id from tireur where id=? or pere=?)";
                $requete = $requete . " UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,1 FROM assaut as partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur2 in (select id from tireur where id=? or pere=?)";


                $tireurs = array();

                $stmt2 = $conn->prepare($requete);

                $stmt2->bind_param("iiiiiiii", $idtireur, $idtireur, $idtireur, $idtireur, $idtireur, $idtireur, $idtireur, $idtireur);
                if (!$stmt2->execute()) {
                    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                }

                $stmt2->store_result();



                $nb = $stmt2->num_rows;

                if ($nb > 0) {

                    $nom = '';
                    $prenom = '';
                    $club = "";
                    $pays = "";
                    $tireur = 0;
                    $statut = "";
                    $score1 = 0;
                    $score2 = 0;
                    $libelle = "";
                    $epreuve = 0;
                    $lieu = "";
                    $date = date("Y/m/d");
                    $equipe = false;

                    $stmt2->bind_result($nom, $prenom, $club, $pays, $tireur, $statut, $score1, $score2, $libelle, $lieu, $date, $epreuve, $equipe);
                    while ($stmt2->fetch()) {

                        $resEp = array();

                        $resEp["nom"] = $nom;
                        $resEp["prenom"] = $prenom;
                        $resEp["club"] = $club;
                        $resEp["pays"] = $pays;
                        $resEp["tireur"] = $tireur;
                        $resEp["statut"] = $statut;
                        $resEp["score1"] = $score1;
                        $resEp["score2"] = $score2;
                        $resEp["libelle"] = $libelle;
                        $resEp["epreuve"] = $epreuve;
                        $resEp["lieu"] = $lieu;
                        $resEp["date"] = $date;
                        $resEp["equipe"] = $equipe;
                        $tireurs[] = $resEp;
                    }
                }
                $res["parties"] = $tireurs;

                /*  $val1 = json_encode($tireurs);
                $val2 = date("Y-m-d");

                $requeteMAJ = "update tireur set miseAJourPartie=?,jsonParties=? where id=" . $idtireur;
                // echo $requeteMAJ ;
                $stmtMAJ = $conn->prepare($requeteMAJ);
                $stmtMAJ->bind_param("ss", $val2, $val1);
                if (!$stmtMAJ->execute()) {
                    //echo "Execute failed: (" . $stmtMAJ->errno . ") " . $stmtMAJ->error;
                }
                $stmtMAJ->close();*/

                $stmt2->close();
            } else {
                //echo $donnees;
                $res["parties"] = json_decode($donnees);
            }
            $res["clubs"] = getClubs($idtireur, $conn);
        }
    }
    //$requete ="SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe FROM partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur1=".$idtireur." UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve FROM partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur2=".$idtireur;




    // $requete = "select tireur.id AS id,tireur.nom AS nom,tireur.prenom AS prenom,tireur.naissance AS naissance,(case when (tireur.sexe = 0) then 'H' else 'F' end) AS genre from tireur where nom like ?";
    return $res;
}

function ListeMatch($idtireur, $conn)
{

    $requete = "select tireur.id AS id,tireur.nom AS nom,tireur.prenom AS prenom,tireur.naissance AS naissance,(case when (tireur.sexe = 0) then 'H' else 'F' end) AS genre,miseAJourPartie,jsonParties from tireur where id = ?";


    $stmt = $conn->prepare($requete);



    $stmt->bind_param("i", $idtireur);
    if (!$stmt->execute()) {
        echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }




    $stmt->store_result();



    $nb = $stmt->num_rows;

    if ($nb > 0) {
        $id = 0;
        $nom = '';
        $prenom = '';
        $naissance = date("Y/m/d");
        $genre = 'M';
        $miseAjour = null;
        $donnees = null;
        $stmt->bind_result($id, $nom, $prenom, $naissance, $genre, $miseAjour, $donnees);
        while ($stmt->fetch()) {

            $res = array();
            $res["id"] = $id;
            $res["nom"] = $nom;
            $res["prenom"] = $prenom;
            $res["naissance"] = $naissance;
            $res["genre"] = $genre;

            $requete = "SELECT id FROM tireur where pere=" . $id;
            $listeID = $id;
            $result = $conn->query($requete);
            while ($row = $result->fetch_assoc()) {
                $listeID .= "," . $row["id"];
            }









            if ($donnees == null || $miseAjour == null || true) {
                //if (false) {
                $requete = "SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe,partie.id FROM partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where epreuve.effacee<>1 and partie.equipe=0 and tireur1 in (" . $listeID . ")";
                $requete = $requete . " UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe,partie.id FROM partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where epreuve.effacee<>1 and partie.equipe=0 and tireur2 in (" . $listeID . ")";
                $requete = $requete . " UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,1,partie.id FROM assaut as partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where epreuve.effacee<>1 and tireur1 in (" . $listeID . ")";
                $requete = $requete . " UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,1,partie.id FROM assaut as partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where epreuve.effacee<>1 and tireur2 in (" . $listeID . ")";


                $tireurs = array();

                $stmt2 = $conn->prepare($requete);

                // $stmt2->bind_param("iiiiiiii", $idtireur, $idtireur, $idtireur, $idtireur, $idtireur, $idtireur, $idtireur, $idtireur);
                if (!$stmt2->execute()) {
                    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                }

                $stmt2->store_result();



                $nb = $stmt2->num_rows;

                if ($nb > 0) {

                    $nom = '';
                    $prenom = '';
                    $club = "";
                    $pays = "";
                    $tireur = 0;
                    $statut = "";
                    $score1 = 0;
                    $score2 = 0;
                    $libelle = "";
                    $epreuve = 0;
                    $lieu = "";
                    $date = date("Y/m/d");
                    $equipe = false;
                    $id = 0;

                    $stmt2->bind_result($nom, $prenom, $club, $pays, $tireur, $statut, $score1, $score2, $libelle, $lieu, $date, $epreuve, $equipe, $id);
                    while ($stmt2->fetch()) {

                        $resEp = array();

                        $resEp["nom"] = $nom;
                        $resEp["prenom"] = $prenom;
                        $resEp["club"] = $club;
                        $resEp["pays"] = $pays;
                        $resEp["tireur"] = $tireur;
                        $resEp["statut"] = $statut;
                        $resEp["score1"] = $score1;
                        $resEp["score2"] = $score2;
                        $resEp["libelle"] = $libelle;
                        $resEp["epreuve"] = $epreuve;
                        $resEp["lieu"] = $lieu;
                        $resEp["date"] = $date;
                        $resEp["equipe"] = $equipe;
                        $resEp["id"] = $id;
                        $tireurs[] = $resEp;
                    }
                }
                $res["parties"] = $tireurs;

                /*  $val1 = json_encode($tireurs);
                $val2 = date("Y-m-d");

                $requeteMAJ = "update tireur set miseAJourPartie=?,jsonParties=? where id=" . $idtireur;
                // echo $requeteMAJ ;
                $stmtMAJ = $conn->prepare($requeteMAJ);
                $stmtMAJ->bind_param("ss", $val2, $val1);
                if (!$stmtMAJ->execute()) {
                    //echo "Execute failed: (" . $stmtMAJ->errno . ") " . $stmtMAJ->error;
                }
                $stmtMAJ->close();*/

                $stmt2->close();
            } else {
                //echo $donnees;
                $res["parties"] = json_decode($donnees);
            }
            $res["clubs"] = getClubs($idtireur, $conn);
        }
    }
    //$requete ="SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe FROM partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur1=".$idtireur." UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve FROM partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur2=".$idtireur;




    // $requete = "select tireur.id AS id,tireur.nom AS nom,tireur.prenom AS prenom,tireur.naissance AS naissance,(case when (tireur.sexe = 0) then 'H' else 'F' end) AS genre from tireur where nom like ?";
    return $res;
}


function ListeMatchArbitre($idarbitre, $conn)
{

    $requete = "select tireur.id AS id,tireur.nom AS nom,tireur.prenom AS prenom,tireur.naissance AS naissance,(case when (tireur.sexe = 0) then 'H' else 'F' end) AS genre,miseAJourPartie,jsonParties from tireur where id = ?";


    $stmt = $conn->prepare($requete);



    $stmt->bind_param("i", $idarbitre);
    if (!$stmt->execute()) {
        echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }




    $stmt->store_result();



    $nb = $stmt->num_rows;

    if ($nb > 0) {
        $id = 0;
        $nom = '';
        $prenom = '';
        $naissance = date("Y/m/d");
        $genre = 'M';
        $miseAjour = null;
        $donnees = null;
        $stmt->bind_result($id, $nom, $prenom, $naissance, $genre, $miseAjour, $donnees);
        while ($stmt->fetch()) {

            $res = array();
            $res["id"] = $id;
            $res["nom"] = $nom;
            $res["prenom"] = $prenom;
            $res["naissance"] = $naissance;
            $res["genre"] = $genre;

            $requete = "SELECT id FROM tireur where pere=" . $id;
            $listeID = $id;
            $result = $conn->query($requete);
            while ($row = $result->fetch_assoc()) {
                $listeID .= "," . $row["id"];
            }









            if ($donnees == null || $miseAjour == null || true) {
                //if (false) {
                $requete = "SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe,partie.id FROM partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where epreuve.effacee<>1 and partie.equipe=0 and tireur1 in (" . $listeID . ")";
                $requete = $requete . " UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe,partie.id FROM partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where epreuve.effacee<>1 and partie.equipe=0 and tireur2 in (" . $listeID . ")";
                $requete = $requete . " UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,1,partie.id FROM assaut as partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where epreuve.effacee<>1 and tireur1 in (" . $listeID . ")";
                $requete = $requete . " UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,1,partie.id FROM assaut as partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where epreuve.effacee<>1 and tireur2 in (" . $listeID . ")";


                $tireurs = array();

                $stmt2 = $conn->prepare($requete);

                // $stmt2->bind_param("iiiiiiii", $idtireur, $idtireur, $idtireur, $idtireur, $idtireur, $idtireur, $idtireur, $idtireur);
                if (!$stmt2->execute()) {
                    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                }

                $stmt2->store_result();



                $nb = $stmt2->num_rows;

                if ($nb > 0) {

                    $nom = '';
                    $prenom = '';
                    $club = "";
                    $pays = "";
                    $tireur = 0;
                    $statut = "";
                    $score1 = 0;
                    $score2 = 0;
                    $libelle = "";
                    $epreuve = 0;
                    $lieu = "";
                    $date = date("Y/m/d");
                    $equipe = false;
                    $id = 0;

                    $stmt2->bind_result($nom, $prenom, $club, $pays, $tireur, $statut, $score1, $score2, $libelle, $lieu, $date, $epreuve, $equipe, $id);
                    while ($stmt2->fetch()) {

                        $resEp = array();

                        $resEp["nom"] = $nom;
                        $resEp["prenom"] = $prenom;
                        $resEp["club"] = $club;
                        $resEp["pays"] = $pays;
                        $resEp["tireur"] = $tireur;
                        $resEp["statut"] = $statut;
                        $resEp["score1"] = $score1;
                        $resEp["score2"] = $score2;
                        $resEp["libelle"] = $libelle;
                        $resEp["epreuve"] = $epreuve;
                        $resEp["lieu"] = $lieu;
                        $resEp["date"] = $date;
                        $resEp["equipe"] = $equipe;
                        $resEp["id"] = $id;
                        $tireurs[] = $resEp;
                    }
                }
                $res["parties"] = $tireurs;

                /*  $val1 = json_encode($tireurs);
                $val2 = date("Y-m-d");

                $requeteMAJ = "update tireur set miseAJourPartie=?,jsonParties=? where id=" . $idtireur;
                // echo $requeteMAJ ;
                $stmtMAJ = $conn->prepare($requeteMAJ);
                $stmtMAJ->bind_param("ss", $val2, $val1);
                if (!$stmtMAJ->execute()) {
                    //echo "Execute failed: (" . $stmtMAJ->errno . ") " . $stmtMAJ->error;
                }
                $stmtMAJ->close();*/

                $stmt2->close();
            } else {
                //echo $donnees;
                $res["parties"] = json_decode($donnees);
            }
            $res["clubs"] = getClubs($idarbitre, $conn);
        }
    }
    //$requete ="SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe FROM partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur1=".$idtireur." UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve FROM partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur2=".$idtireur;




    // $requete = "select tireur.id AS id,tireur.nom AS nom,tireur.prenom AS prenom,tireur.naissance AS naissance,(case when (tireur.sexe = 0) then 'H' else 'F' end) AS genre from tireur where nom like ?";
    return $res;
}


function StatsOld($idtireur, $conn)
{
    $requete = "select tireur.id AS id,tireur.nom AS nom,tireur.prenom AS prenom,tireur.naissance AS naissance,(case when (tireur.sexe = 0) then 'H' else 'F' end) AS genre,miseAJourPartie,jsonParties from tireur where id = ?";


    $stmt = $conn->prepare($requete);



    $stmt->bind_param("i", $idtireur);
    if (!$stmt->execute()) {
        echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }




    $stmt->store_result();



    $nb = $stmt->num_rows;

    if ($nb > 0) {
        $id = 0;
        $nom = '';
        $prenom = '';
        $naissance = date("Y/m/d");
        $genre = 'M';
        $miseAjour = null;
        $donnees = null;
        $stmt->bind_result($id, $nom, $prenom, $naissance, $genre, $miseAjour, $donnees);
        while ($stmt->fetch()) {

            $res = array();
            $res["id"] = $id;
            $res["nom"] = $nom;
            $res["prenom"] = $prenom;
            $res["naissance"] = $naissance;
            $res["genre"] = $genre;

            if ($donnees == null || $miseAjour == null || true) {
                //if (false) {
                $requete = "select distinct count(case when statut='V' then 1 else null end) as victoires,count(case when statut='D' then 1 else null end) as defaites,year(date) as annee FROM (";
                $requete = $requete . "SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe FROM partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where partie.equipe=0 and tireur1=?";
                $requete = $requete . " UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe FROM partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where partie.equipe=0 and tireur2=?";
                //$requete = $requete . " UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,1 FROM assaut as partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur1=?";
                //$requete = $requete . " UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,1 FROM assaut as partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur2=?";
                $requete = $requete . ") as req group by YEAR(date)";

                $tireurs = array();

                $stmt2 = $conn->prepare($requete);

                //$stmt2->bind_param("iiii", $idtireur, $idtireur, $idtireur, $idtireur);
                $stmt2->bind_param("ii", $idtireur, $idtireur);
                if (!$stmt2->execute()) {
                    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                }

                $stmt2->store_result();



                $nb = $stmt2->num_rows;

                if ($nb > 0) {


                    $victoires = 0;
                    $defaites = 0;
                    $annee = 0;


                    $stmt2->bind_result($victoires, $defaites, $annee);
                    while ($stmt2->fetch()) {

                        $resEp = array();

                        $resEp["victoires"] = $victoires;
                        $resEp["defaites"] = $defaites;
                        $resEp["annee"] = $annee;
                        $tireurs[] = $resEp;
                    }
                }
                $res["annuelVD"] = $tireurs;
                $stmt2->close();

                $requete = "SELECT ";
                $requete = $requete . "count(case when classement=1 then 1 else null end) as Top1, ";
                $requete = $requete . "count(case when classement=2 then 1 else null end) as Top2, ";
                $requete = $requete . "count(case when classement=3 then 1 else null end) as Top3, ";
                $requete = $requete . "count(case when 3<classement and classement<9 then 1 else null end) as Top8, ";
                $requete = $requete . "count(case when 8<classement and classement<17 then 1 else null end) as Top16, ";
                $requete = $requete . "count(case when 16<classement and classement<33 then 1 else null end) as Top32, ";
                $requete = $requete . "count(case when classement>32 then 1 else null end) as autre, ";
                $requete = $requete . "year(date) as annee ";
                $requete = $requete . "FROM participant ";
                $requete = $requete . "inner join epreuve on epreuve.id = participant.epreuve ";
                $requete = $requete . "WHERE tireur=? and epreuve.equipe=0 ";
                $requete = $requete . "group by year(date) ";


                $tireurs = array();

                $stmt2 = $conn->prepare($requete);

                $stmt2->bind_param("i", $idtireur);
                if (!$stmt2->execute()) {
                    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                }

                $stmt2->store_result();



                $nb = $stmt2->num_rows;

                if ($nb > 0) {


                    $Top1 = 0;
                    $Top2 = 0;
                    $Top3 = 0;
                    $Top8 = 0;
                    $Top16 = 0;
                    $Top32 = 0;
                    $autre = 0;
                    $annee = 0;
                    $stmt2->bind_result(
                        $Top1,
                        $Top2,
                        $Top3,
                        $Top8,
                        $Top16,
                        $Top32,
                        $autre,
                        $annee
                    );
                    while ($stmt2->fetch()) {

                        $resEp = array();

                        $resEp["Top1"] = $Top1;
                        $resEp["Top2"] = $Top2;
                        $resEp["Top3"] = $Top3;
                        $resEp["Top8"] = $Top8;
                        $resEp["Top16"] = $Top16;
                        $resEp["Top32"] = $Top32;
                        $resEp["autre"] = $autre;
                        $resEp["annee"] = $annee;
                        $tireurs[] = $resEp;
                    }
                }
                $res["annuelTop"] = $tireurs;
                $stmt2->close();
            } else {
                //echo $donnees;
                $res["parties"] = json_decode($donnees);
            }
            $res["clubs"] = getClubs($idtireur, $conn);
        }
    }
    //$requete ="SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe FROM partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur1=".$idtireur." UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve FROM partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur2=".$idtireur;




    // $requete = "select tireur.id AS id,tireur.nom AS nom,tireur.prenom AS prenom,tireur.naissance AS naissance,(case when (tireur.sexe = 0) then 'H' else 'F' end) AS genre from tireur where nom like ?";
    return $res;
}



function Stats($idtireur, $conn)
{
    $requete = "select tireur.id AS id,tireur.nom AS nom,tireur.prenom AS prenom,tireur.naissance AS naissance,(case when (tireur.sexe = 0) then 'H' else 'F' end) AS genre,miseAJourPartie,jsonParties from tireur where id = ?";


    $stmt = $conn->prepare($requete);



    $stmt->bind_param("i", $idtireur);
    if (!$stmt->execute()) {
        echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }




    $stmt->store_result();



    $nb = $stmt->num_rows;

    if ($nb > 0) {
        $id = 0;
        $nom = '';
        $prenom = '';
        $naissance = date("Y/m/d");
        $genre = 'M';
        $miseAjour = null;
        $donnees = null;
        $stmt->bind_result($id, $nom, $prenom, $naissance, $genre, $miseAjour, $donnees);
        while ($stmt->fetch()) {

            $res = array();
            $res["id"] = $id;
            $res["nom"] = $nom;
            $res["prenom"] = $prenom;
            $res["naissance"] = $naissance;
            $res["genre"] = $genre;

            $requete = "SELECT id FROM tireur where pere=" . $id;
            $listeID = $id;
            $result = $conn->query($requete);
            while ($row = $result->fetch_assoc()) {
                $listeID .= "," . $row["id"];
            }



            if ($donnees == null || $miseAjour == null || true) {
                //if (false) {
                /*       $requete = "select distinct count(case when statut='V' then 1 else null end) as victoires,count(case when statut='D' then 1 else null end) as defaites,year(date) as annee FROM (";
                $requete = $requete . "SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe FROM partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where  epreuve.effacee<>1 and partie.equipe=0 and tireur1 in (".$listeID.")";
                $requete = $requete . " UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe FROM partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where epreuve.effacee<>1 and  partie.equipe=0 and tireur2 in (".$listeID.")";
                $requete = $requete . ") as req group by YEAR(date)";*/


                $requete = "SELECT ";
                $requete = $requete . "count(case when vainqueur in (" . $listeID . ") then 1 else null end) as victoires, ";
                $requete = $requete . "count(case when not vainqueur in (" . $listeID . ")  then 1 else null end) as defaites, ";
                $requete = $requete . "year(epreuve.date) as annee ";
                $requete = $requete . "FROM ";
                $requete = $requete . "partie  ";
                $requete = $requete . "inner join epreuve on epreuve.id = partie.epreuve ";
                $requete = $requete . "where (tireur1 in (" . $listeID . ") or tireur2 in (" . $listeID . "))  ";
                //$requete = $requete . "and abs(score1-score2)=1 ";
                $requete = $requete . "group by annee";


                $tireurs = array();

                $stmt2 = $conn->prepare($requete);

                //$stmt2->bind_param("iiii", $idtireur, $idtireur, $idtireur, $idtireur);
                //$stmt2->bind_param("ii", $idtireur, $idtireur);
                if (!$stmt2->execute()) {
                    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                }

                $stmt2->store_result();



                $nb = $stmt2->num_rows;

                if ($nb > 0) {


                    $victoires = 0;
                    $defaites = 0;
                    $annee = 0;


                    $stmt2->bind_result($victoires, $defaites, $annee);
                    while ($stmt2->fetch()) {

                        $resEp = array();

                        $resEp["victoires"] = $victoires;
                        $resEp["defaites"] = $defaites;
                        $resEp["annee"] = $annee;
                        $tireurs[] = $resEp;
                    }
                }
                $res["annuelVD"] = $tireurs;
                $stmt2->close();


                $requete = "SELECT ";
                $requete = $requete . "count(case when vainqueur in (" . $listeID . ") then 1 else null end) as victoires, ";
                $requete = $requete . "count(case when not vainqueur in (" . $listeID . ")  then 1 else null end) as defaites, ";
                $requete = $requete . "year(epreuve.date) as annee ";
                $requete = $requete . "FROM ";
                $requete = $requete . "partie  ";
                $requete = $requete . "inner join epreuve on epreuve.id = partie.epreuve ";
                $requete = $requete . "where (tireur1 in (" . $listeID . ") or tireur2 in (" . $listeID . "))  ";
                $requete = $requete . "and abs(score1-score2)=1 ";
                $requete = $requete . "group by annee";


                $tireurs = array();

                $stmt2 = $conn->prepare($requete);

                //$stmt2->bind_param("iiii", $idtireur, $idtireur, $idtireur, $idtireur);
                //$stmt2->bind_param("ii", $idtireur, $idtireur);
                if (!$stmt2->execute()) {
                    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                }

                $stmt2->store_result();



                $nb = $stmt2->num_rows;

                if ($nb > 0) {


                    $victoires = 0;
                    $defaites = 0;
                    $annee = 0;


                    $stmt2->bind_result($victoires, $defaites, $annee);
                    while ($stmt2->fetch()) {

                        $resEp = array();

                        $resEp["victoires"] = $victoires;
                        $resEp["defaites"] = $defaites;
                        $resEp["annee"] = $annee;
                        $tireurs[] = $resEp;
                    }
                }
                $res["annuelVD1"] = $tireurs;
                $stmt2->close();


                $requete = "SELECT ";
                $requete = $requete . "count(case when vainqueur in (" . $listeID . ") then 1 else null end) as victoires, ";
                $requete = $requete . "count(case when not vainqueur in (" . $listeID . ")  then 1 else null end) as defaites, ";
                $requete = $requete . "year(epreuve.date) as annee ";
                $requete = $requete . "FROM ";
                $requete = $requete . "partie  ";
                $requete = $requete . "inner join epreuve on epreuve.id = partie.epreuve ";
                $requete = $requete . "where (tireur1 in (" . $listeID . ") or tireur2 in (" . $listeID . "))  ";
                $requete = $requete . "and abs(score1-score2)=1 ";
                $requete = $requete . "and (score1=15 or score2=15) ";
                $requete = $requete . "group by annee";


                $tireurs = array();

                $stmt2 = $conn->prepare($requete);

                //$stmt2->bind_param("iiii", $idtireur, $idtireur, $idtireur, $idtireur);
                //$stmt2->bind_param("ii", $idtireur, $idtireur);
                if (!$stmt2->execute()) {
                    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                }

                $stmt2->store_result();



                $nb = $stmt2->num_rows;

                if ($nb > 0) {


                    $victoires = 0;
                    $defaites = 0;
                    $annee = 0;


                    $stmt2->bind_result($victoires, $defaites, $annee);
                    while ($stmt2->fetch()) {

                        $resEp = array();

                        $resEp["victoires"] = $victoires;
                        $resEp["defaites"] = $defaites;
                        $resEp["annee"] = $annee;
                        $tireurs[] = $resEp;
                    }
                }
                $res["annuelVD15"] = $tireurs;
                $stmt2->close();





                $requete = "SELECT ";
                $requete = $requete . "count(case when classement=1 then 1 else null end) as Top1, ";
                $requete = $requete . "count(case when classement=2 then 1 else null end) as Top2, ";
                $requete = $requete . "count(case when classement=3 || classement=4 then 1 else null end) as Top3, ";
                $requete = $requete . "count(case when 4<classement and classement<9 then 1 else null end) as Top8, ";
                $requete = $requete . "count(case when 8<classement and classement<17 then 1 else null end) as Top16, ";
                $requete = $requete . "count(case when 16<classement and classement<33 then 1 else null end) as Top32, ";
                //$requete = $requete . "count(case when 32<classement and classement<65 then 1 else null end) as Top64, ";
                $requete = $requete . "count(case when classement>32 then 1 else null end) as autre, ";
                $requete = $requete . "year(date) as annee ";
                $requete = $requete . "FROM participant ";
                $requete = $requete . "inner join epreuve on epreuve.id = participant.epreuve ";
                $requete = $requete . "WHERE  participant.classement<1000 and  epreuve.effacee<>1 and  tireur in (" . $listeID . ") and epreuve.equipe=0 ";
                $requete = $requete . "group by year(date) ";


                $tireurs = array();

                $stmt2 = $conn->prepare($requete);

                //$stmt2->bind_param("i", $idtireur);
                if (!$stmt2->execute()) {
                    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                }

                $stmt2->store_result();



                $nb = $stmt2->num_rows;

                if ($nb > 0) {


                    $Top1 = 0;
                    $Top2 = 0;
                    $Top3 = 0;
                    $Top8 = 0;
                    $Top16 = 0;
                    $Top32 = 0;
                    $autre = 0;
                    $annee = 0;
                    $stmt2->bind_result(
                        $Top1,
                        $Top2,
                        $Top3,
                        $Top8,
                        $Top16,
                        $Top32,
                        $autre,
                        $annee
                    );
                    while ($stmt2->fetch()) {

                        $resEp = array();

                        $resEp["Top1"] = $Top1;
                        $resEp["Top2"] = $Top2;
                        $resEp["Top3"] = $Top3;
                        $resEp["Top8"] = $Top8;
                        $resEp["Top16"] = $Top16;
                        $resEp["Top32"] = $Top32;
                        $resEp["autre"] = $autre;
                        $resEp["annee"] = $annee;
                        $tireurs[] = $resEp;
                    }
                }
                $res["annuelTop"] = $tireurs;
                $stmt2->close();
            } else {
                //echo $donnees;
                $res["parties"] = json_decode($donnees);
            }
            $res["clubs"] = getClubs($idtireur, $conn);
        }
    }
    //$requete ="SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur1 then 'V' else 'D' end as statut, score1,score2, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve,partie.equipe FROM partie inner join participant on participant.tireur=partie.tireur2 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur1=".$idtireur." UNION SELECT participant.nom,participant.prenom,participant.club,participant.pays,participant.tireur, case when vainqueur=tireur2 then 'V' else 'D' end as statut, score2,score1, epreuve.libelle,epreuve.lieu,epreuve.date,partie.epreuve FROM partie inner join participant on participant.tireur=partie.tireur1 and participant.epreuve=partie.epreuve inner join epreuve on partie.epreuve = epreuve.id where tireur2=".$idtireur;




    // $requete = "select tireur.id AS id,tireur.nom AS nom,tireur.prenom AS prenom,tireur.naissance AS naissance,(case when (tireur.sexe = 0) then 'H' else 'F' end) AS genre from tireur where nom like ?";
    return $res;
}

function StatsArbitres($idarbitre, $conn)
{
    $requete = "select arbitre.id AS id,arbitre.nom AS nom,arbitre.prenom AS prenom from arbitre where id = ?";


    $stmt = $conn->prepare($requete);
    $stmt->bind_param("i", $idarbitre);
    if (!$stmt->execute()) {
        echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }
    $stmt->store_result();
    $nb = $stmt->num_rows;

    if ($nb > 0) {
        $id = 0;
        $nom = '';
        $prenom = '';

        $stmt->bind_result($id, $nom, $prenom);
        $stmt->fetch();
        $stmt->close();
        $res = array();
        $res["id"] = $id;
        $res["nom"] = $nom;
        $res["prenom"] = $prenom;


        $requete = "SELECT id FROM arbitre where pere=" . $id;
        $listeID = $id;
        $result = $conn->query($requete);
        while ($row = $result->fetch_assoc()) {
            $listeID .= "," . $row["id"];
        }

        $epreuvesannes = array();
        $requete = "SELECT ";
        $requete .= "year(epreuve.date) as annee, ";
        $requete .= "count(case when discipline.armes = 1 then 1 else null end) as epee, ";
        $requete .= "count(case when discipline.armes = 2 then 1 else null end) as fleuret, ";
        $requete .= "count(case when discipline.armes = 3 then 1 else null end) as sabre, ";
        $requete .= "count(case when discipline.armes is null or discipline.armes>3  then 1 else null end) as autre, ";
        $requete .= "count(case when epreuve.equipe = 0 then 1 else null end) as nbindiv, ";
        $requete .= "count(case when epreuve.equipe = 1 then 1 else null end) as nbequipe ";
        $requete .= "FROM  ";
        $requete .= "epreuvearbitre ";
        $requete .= "inner join epreuve on epreuve.id = epreuvearbitre.epreuve ";
        $requete .= "inner join discipline on epreuve.discipline = discipline.id ";
        $requete .= "where arbitre in (" . $listeID . ") and epreuve.effacee<>1 ";
        $requete .= "group by year(epreuve.date)";
        $requete .= "order by year(epreuve.date)";
        /*   $result = $conn->query($requete);
        while ($row = $result->fetch_assoc()) {
            $epreuvesannes[] = $row;
        }*/
        $stmt2 = $conn->prepare($requete); // impossible de gérer avec $conn->query php sort les entiers en chaine dans ce cas
        $stmt2->execute();
        $stmt2->store_result();
        $nb = $stmt2->num_rows;
        if ($nb > 0) {
            $annee = 0;
            $nbindiv = 0;
            $nbequipe = 0;
            $epee = 0;
            $fleuret = 0;
            $sabre = 0;
            $autre = 0;
            $stmt2->bind_result(
                $annee,
                $epee,
                $fleuret,
                $sabre,
                $autre,
                $nbindiv,
                $nbequipe
            );
            while ($stmt2->fetch()) {
                $resEp = array();
                $resEp["nbequipe"] = $nbequipe;
                $resEp["nbindiv"] = $nbindiv;
                $resEp["annee"] = $annee;
                $resEp["epee"] = $epee;
                $resEp["fleuret"] = $fleuret;
                $resEp["sabre"] = $sabre;
                $resEp["autre"] = $autre;
                $epreuvesannes[] = $resEp;
            }
            $stmt2->close();
        }
        $res["annuelEpreuve"] = $epreuvesannes;


        $epreuvesannesarmes = array();
        $requete = "SELECT ";
        $requete .= "year(epreuve.date) as annee, ";
        $requete .= "armes.libelle as arme, ";
        $requete .= "count(case when epreuve.equipe = 0 then 1 else null end) as nbindiv, ";
        $requete .= "count(case when epreuve.equipe = 1 then 1 else null end) as nbequipe ";
        $requete .= "FROM  ";
        $requete .= "epreuvearbitre ";
        $requete .= "inner join epreuve on epreuve.id = epreuvearbitre.epreuve ";
        $requete .= "inner join discipline on epreuve.discipline = discipline.id ";
        $requete .= "inner join armes on armes.id = discipline.armes ";
        $requete .= "where arbitre in (" . $listeID . ") and epreuve.effacee<>1 ";
        $requete .= "group by year(epreuve.date),armes.libelle ";
        $requete .= "order by year(epreuve.date),armes.libelle";

        $stmt2 = $conn->prepare($requete); // impossible de gérer avec $conn->query php sort les entiers en chaine dans ce cas
        $stmt2->execute();
        $stmt2->store_result();
        $nb = $stmt2->num_rows;
        if ($nb > 0) {
            $annee = 0;
            $nbindiv = 0;
            $nbequipe = 0;
            $arme = "";
            $stmt2->bind_result(
                $annee,
                $arme,
                $nbindiv,
                $nbequipe
            );
            while ($stmt2->fetch()) {
                $resEp = array();
                $resEp["nbequipe"] = $nbequipe;
                $resEp["nbindiv"] = $nbindiv;
                $resEp["arme"] = $arme;
                $resEp["annee"] = $annee;
                $epreuvesannesarmes[] = $resEp;
            }
            $stmt2->close();
        }
        $res["annuelEpreuveArme"] = $epreuvesannesarmes;


        $matchsannees = array();
        $requete = "SELECT ";
        $requete .= "year(epreuve.date) as annee, ";
        $requete .= "count(case when partie.tableau = 1 then 1 else null end) as nbtableau, ";
        $requete .= "count(case when partie.tableau = 0 then 1 else null end) as nbpoule, ";
        $requete .= "count(case when partie.tableau = 1 and left(partie.chemin,3)='A2.' then 1 else null end) as nbfinale, ";
        $requete .= "count(case when partie.tableau = 1 and left(partie.chemin,3)='A4.' then 1 else null end) as nbdemie, ";
        $requete .= "count(case when partie.tableau = 1 and left(partie.chemin,3)='A8.' then 1 else null end) as nbquart ";
        $requete .= "FROM ";
        $requete .= "partiearbitre ";
        $requete .= "inner join partie on partie.id = partiearbitre.partie ";
        $requete .= "inner join epreuve on epreuve.id = partie.epreuve ";
        $requete .= "where epreuve.effacee<>1 and partiearbitre.arbitre in (" . $listeID . ") ";
        $requete .= "group by year(epreuve.date) ";
        $requete .= "order by year(epreuve.date) ";

        $stmt2 = $conn->prepare($requete); // impossible de gérer avec $conn->query php sort les entiers en chaine dans ce cas
        $stmt2->execute();
        $stmt2->store_result();
        $nb = $stmt2->num_rows;
        if ($nb > 0) {
            $annee = 0;

            $nbtableau = 0;
            $nbpoule = 0;
            $nbfinale = 0;
            $nbdemie = 0;
            $nbquart = 0;
            $stmt2->bind_result(
                $annee,

                $nbtableau,
                $nbpoule,
                $nbfinale,
                $nbdemie,
                $nbquart
            );
            while ($stmt2->fetch()) {
                $resEp = array();

                $resEp["annee"] = $annee;
                $resEp["nbtableau"] = $nbtableau;
                $resEp["nbpoule"] = $nbpoule;
                $resEp["nbfinale"] = $nbfinale;
                $resEp["nbdemie"] = $nbdemie;
                $resEp["nbquart"] = $nbquart;
                $matchsannees[] = $resEp;
            }
            $stmt2->close();
        }
        $res["annuelPartie"] = $matchsannees;



        $matchsanneesarmes = array();
        $requete = "SELECT ";
        $requete .= "year(epreuve.date) as annee, ";
        $requete .= "discipline.armes as arme, ";
        $requete .= "count(case when partie.tableau = 1 then 1 else null end) as nbtableau, ";
        $requete .= "count(case when partie.tableau = 0 then 1 else null end) as nbpoule, ";
        $requete .= "count(case when partie.tableau = 1 and left(partie.chemin,3)='A2.' then 1 else null end) as nbfinale, ";
        $requete .= "count(case when partie.tableau = 1 and left(partie.chemin,3)='A4.' then 1 else null end) as nbdemie, ";
        $requete .= "count(case when partie.tableau = 1 and left(partie.chemin,3)='A8.' then 1 else null end) as nbquart ";
        $requete .= "FROM ";
        $requete .= "partiearbitre ";
        $requete .= "inner join partie on partie.id = partiearbitre.partie ";
        $requete .= "inner join epreuve on epreuve.id = partie.epreuve ";
        $requete .= "inner join discipline on epreuve.discipline = discipline.id ";
        $requete .= "inner join armes on armes.id = discipline.armes ";
        $requete .= "where epreuve.effacee<>1 and partiearbitre.arbitre in (" . $listeID . ") ";
        $requete .= "group by year(epreuve.date) ";
        $requete .= "order by year(epreuve.date) ";

        $stmt2 = $conn->prepare($requete); // impossible de gérer avec $conn->query php sort les entiers en chaine dans ce cas
        $stmt2->execute();
        $stmt2->store_result();
        $nb = $stmt2->num_rows;
        if ($nb > 0) {
            $annee = 0;
            $arme = 0;
            $nbtableau = 0;
            $nbpoule = 0;
            $nbfinale = 0;
            $nbdemie = 0;
            $nbquart = 0;
            $stmt2->bind_result(
                $annee,
                $arme,
                $nbtableau,
                $nbpoule,
                $nbfinale,
                $nbdemie,
                $nbquart
            );
            while ($stmt2->fetch()) {
                $resEp = array();

                $resEp["annee"] = $annee;
                $resEp["arme"] = $arme;
                $resEp["nbtableau"] = $nbtableau;
                $resEp["nbpoule"] = $nbpoule;
                $resEp["nbfinale"] = $nbfinale;
                $resEp["nbdemie"] = $nbdemie;
                $resEp["nbquart"] = $nbquart;
                $matchsanneesarmes[] = $resEp;
            }
            $stmt2->close();
        }
        $res["annuelPartieArmes"] = $matchsanneesarmes;



        $rawepreuves = array();
        $requete = "SELECT ";
        $requete .= "DISTINCT ";
        $requete .= "vepreuve.id, ";
        $requete .= "vepreuve.libelle, ";
        $requete .= "vepreuve.date, ";
        $requete .= "vepreuve.lieu, ";
        $requete .= "IFNULL(vepreuve.libCate,'') as categorie, ";
        $requete .= "IFNULL(vepreuve.libArme,'')  as arme, ";
        $requete .= "IFNULL(vepreuve.libSexe,'') as genre, ";
        $requete .= "IFNULL(vepreuve.niveau,'') as niveau, ";
        $requete .= "vepreuve.equipe, ";
        $requete .= "year(vepreuve.date) as annee ";
        $requete .= "FROM ";
        $requete .= "vepreuve ";
        $requete .= "inner join epreuvearbitre on epreuvearbitre.epreuve = vepreuve.id ";
        $requete .= "where epreuvearbitre.arbitre in (" . $listeID . ") ";
        $requete .= "order by date desc";

        $stmt2 = $conn->prepare($requete); // impossible de gérer avec $conn->query php sort les entiers en chaine dans ce cas
        $stmt2->execute();
        $stmt2->store_result();
        $nb = $stmt2->num_rows;
        if ($nb > 0) {
            $id = 0;
            $libelle = "";
            $date = "";
            $lieu = "";
            $categorie = "";
            $arme = "";
            $genre = "";
            $niveau = "";
            $equipe = false;
            $annee = 0;
            $stmt2->bind_result(
                $id,
                $libelle,
                $date,
                $lieu,
                $categorie,
                $arme,
                $genre,
                $niveau,
                $equipe,
                $annee
            );
            while ($stmt2->fetch()) {
                $resEp = array();
                $resEp["id"] = $id;
                $resEp["libelle"] = $libelle;
                $resEp["date"] = $date;
                $resEp["lieu"] = $lieu;
                $resEp["categorie"] = $categorie;
                $resEp["arme"] = $arme;
                $resEp["genre"] = $genre;
                $resEp["niveau"] = $niveau;
                $resEp["equipe"] = $equipe;
                $resEp["annee"] = $annee;
                $rawepreuves[] = $resEp;
            }
            $stmt2->close();
        }
        $res["epreuves"] = $rawepreuves;
    }


    return $res;
}


function infoArbitre($idarbitre, $conn)
{
    $requete = "select arbitre.id AS id,arbitre.nom AS nom,arbitre.prenom AS prenom from arbitre where id = ?";


    $stmt = $conn->prepare($requete);
    $stmt->bind_param("i", $idarbitre);
    if (!$stmt->execute()) {
        echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }
    $stmt->store_result();
    $nb = $stmt->num_rows;

    if ($nb > 0) {
        $id = 0;
        $nom = '';
        $prenom = '';

        $stmt->bind_result($id, $nom, $prenom);
        $stmt->fetch();
        $stmt->close();
        $res = array();
        $res["id"] = $id;
        $res["nom"] = $nom;
        $res["prenom"] = $prenom;


        $requete = "SELECT id FROM arbitre where pere=" . $id;
        $listeID = $id;
        $result = $conn->query($requete);
        while ($row = $result->fetch_assoc()) {
            $listeID .= "," . $row["id"];
        }

        $epreuvesannes = array();
        $requete = "SELECT ";
        $requete .= "DISTINCT ";
        $requete .= "vepreuve.id, ";
        $requete .= "vepreuve.libelle, ";
        $requete .= "vepreuve.date, ";
        $requete .= "vepreuve.lieu, ";
        $requete .= "vepreuve.libCate as categorie, ";
        $requete .= "vepreuve.libArme  as arme, ";
        $requete .= "vepreuve.libSexe as genre, ";
        $requete .= "vepreuve.niveau ";
        $requete .= "FROM ";
        $requete .= "vepreuve ";
        $requete .= "inner join epreuvearbitre on epreuvearbitre.epreuve = vepreuve.id ";
        $requete .= "where epreuvearbitre.arbitre in (" . $listeID . ") ";
        $requete .= "order by date desc";

        $stmt2 = $conn->prepare($requete); // impossible de gérer avec $conn->query php sort les entiers en chaine dans ce cas
        $stmt2->execute();
        $stmt2->store_result();
        $nb = $stmt2->num_rows;
        if ($nb > 0) {
            $id = 0;
            $libelle = "";
            $date = "";
            $lieu = "";
            $categorie = "";
            $arme = "";
            $genre = "";
            $niveau = "";
            $stmt2->bind_result(
                $id,
                $libelle,
                $date,
                $lieu,
                $categorie,
                $arme,
                $genre,
                $niveau
            );
            while ($stmt2->fetch()) {
                $resEp = array();
                $resEp["id"] = $id;
                $resEp["libelle"] = $libelle;
                $resEp["date"] = $date;
                $resEp["lieu"] = $lieu;
                $resEp["categorie"] = $categorie;
                $resEp["arme"] = $arme;
                $resEp["genre"] = $genre;
                $resEp["niveau"] = $niveau;
                $epreuvesannes[] = $resEp;
            }
            $stmt2->close();
        }
        $res["Epreuves"] = $epreuvesannes;
    }


    return $res;
}


function getClubs($idtireur, $conn)
{
    //"SELECT DISTINCT club FROM participant WHERE tireur="

    //$requete = "SELECT id FROM tireur where pere=" . $idtireur;
    $requete = "SELECT id FROM tireur where pere=?";
    $listeID = $idtireur;

    $stmt = $conn->prepare($requete);
    $stmt->bind_param("i", $idtireur);
    $stmt->execute();
    $result = $stmt->get_result();
    //$result = $conn->query($requete);
    while ($row = $result->fetch_assoc()) {
        $listeID .= "," . $row["id"];
    }




    $clubs = array();
    $requete = "SELECT DISTINCT club FROM participant WHERE club<>'' and tireur in (" . $listeID . ")";


    $stmt = $conn->prepare($requete);



    //$stmt->bind_param("i", $idtireur);
    if (!$stmt->execute()) {
    }
    $stmt->store_result();
    $nb = $stmt->num_rows;
    $club = 0;
    if ($nb > 0) {
        $stmt->bind_result($club);
        while ($stmt->fetch()) {
            $clubs[] = $club;
        }
    }

    return $clubs;
}

//SELECT DISTINCT niveau FROM `epreuve` order by niveau 

function GenreIHM($conn)
{
    $liste = array();

    $requete = "SELECT '-1' as id, 'tous' as libelle union select concat(id),libelle from sexe";
    $result = $conn->query($requete);
    while ($row = $result->fetch_assoc()) {
        $liste[] = $row;
    }
    return $liste;
}

function CategorieIHM($conn)
{
    $liste = array();

    $requete = "SELECT '0' as id, 'toutes' as libelle,' ' as ordre union select concat(id),libelle,libelle as ordre from categorie order by ordre, id";
    $result = $conn->query($requete);
    while ($row = $result->fetch_assoc()) {
        $liste[] = $row;
    }
    return $liste;
}
function NiveauIHM($conn)
{
    $liste = array();

    $requete = "SELECT '0' as id, 'tous' as libelle,' ' as ordre union select  DISTINCT niveau,niveau,niveau FROM epreuve order by ordre";
    $result = $conn->query($requete);
    while ($row = $result->fetch_assoc()) {
        $liste[] = $row;
    }
    return $liste;
}

function ArmesIHM($conn)
{
    $liste = array();

    $requete = "SELECT '0' as id, 'toutes' as libelle,' ' as ordre union select concat(id) as id,libelle,libelle as ordre from armes order by ordre, id";
    $result = $conn->query($requete);
    while ($row = $result->fetch_assoc()) {
        $liste[] = $row;
    }
    return $liste;
}

function EquipeIHM($conn)
{
    $liste = array();

    $requete = "SELECT '-1' as id, 'tous' as libelle,' ' as ordre union SELECT '0' as id, 'individuel' as libelle,' ' as ordre union SELECT '1' as id, 'équipe' as libelle,' ' as ordre order by ordre, id";
    $result = $conn->query($requete);
    while ($row = $result->fetch_assoc()) {
        $liste[] = $row;
    }
    return $liste;
}

function Epreuve($idepreuve, $conn)
{



    $epreuve = null;
    //$requete = "call chercheepreuve('".$libelle."','".$lieu."',".$genre.",".$categorie.",".$arme.",".$equipe.",".$debut.",".$fin.")";

    //$requete = "SELECT * FROM vepreuve where id=" . $idepreuve;
    //$result = $conn->query($requete);

    $requete = "SELECT * FROM vepreuve where id=?";
    $stmt = $conn->prepare($requete);
    $stmt->bind_param("i", $idepreuve);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {


        $epreuve = $row;
    }

    /*}*/

    $res["epreuve"] = $epreuve;

    return $res;
}

function Charge($idepreuve, $conn)
{



    $rawdata = file_get_contents("php://input");

    $element = json_decode($rawdata);

    $strxml = base64_decode(str_replace('data:text/xml;base64,', '', $element->donnees));
    //echo  base64_decode(str_replace('data:text/xml,base64,','',$element["donnees"]));


    if (!mb_detect_encoding($strxml, 'UTF-8', true)) {
        $unicode_xml = utf8_encode($strxml); //=iconv("ISO-8859-1","UTF-8",$baltic_xml);
        $unicode_xml = str_replace('encoding="iso-8859-1"', 'encoding="UTF-8"', $strxml);
    } else {

        $unicode_xml = $strxml;
    }
    $xml = new SimpleXMLElement($unicode_xml);




    $epreuve =  array();
    $epreuve["id"] = $idepreuve;
    $epreuve["categorie"] = (string) getIDCategorie($xml['Categorie'], $conn);
    $epreuve["armes"] = (string) getIDArme($xml['Arme'], $conn);
    $epreuve["sexe"] = (string) getIDSexe($xml['Sexe'], $conn);

    $epreuve["lieu"] = (string) $xml['Lieu'];
    $epreuve["libelle"] = (string) $xml['TitreLong'];


    $res = array();
    $res["epreuve"] = $epreuve;


    return $res;
}

function Enregistre($idepreuve, $conn)
{



    $rawdata = file_get_contents("php://input");

    $element = json_decode($rawdata);



    $xml = null;
    if ($element->donnees->data != "") {
        $strxml = base64_decode(str_replace('data:text/xml;base64,', '', $element->donnees->data));
        //echo  base64_decode(str_replace('data:text/xml,base64,','',$element["donnees"]));
        if (!mb_detect_encoding($strxml, 'UTF-8', true)) {
            $unicode_xml = utf8_encode($strxml); //=iconv("ISO-8859-1","UTF-8",$baltic_xml);
            $unicode_xml = str_replace('encoding="iso-8859-1"', 'encoding="UTF-8"', $strxml);
        } else {

            $unicode_xml = $strxml;
        }
        $xml = new SimpleXMLElement($unicode_xml);
    } else {
        //$sql = "select donnees from epreuve where id = " . $idepreuve;
        //$result = mysqli_query($conn, $sql); // o or die("<b>Error:</b> Problem on Retrieving Image BLOB<br/>" . mysqli_error($conn));
        //$row = mysqli_fetch_array($result);

        $sql = "select donnees from epreuve where id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $idepreuve);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = mysqli_fetch_array($result);
        $xml = new SimpleXMLElement($row["donnees"]);
    }

    $libelle = $element->epreuve->libelle;
    $lieu = $element->epreuve->lieu;
    $categorie = $element->epreuve->categorie;
    $armes = $element->epreuve->armes;
    $sexe = $element->epreuve->sexe;
    $fichier = $element->donnees->nom;
    $niveau = $element->epreuve->niveau;
    $equipe = $xml->getName() == "CompetitionParEquipes";

    $idepreuve = modifierEpreuve($idepreuve, $libelle, $lieu, $categorie, $armes, $sexe, $niveau, $fichier, $equipe, $xml, $conn);

    $epreuve = null;
    //$requete = "call chercheepreuve('".$libelle."','".$lieu."',".$genre.",".$categorie.",".$arme.",".$equipe.",".$debut.",".$fin.")";

   /* $requete = "SELECT * FROM vepreuve where id=" . $idepreuve;
    $result = $conn->query($requete);*/
    $requete = "SELECT * FROM vepreuve where id=?";
    $stmt = $conn->prepare($requete);
    $stmt->bind_param("i", $idepreuve);
    $stmt->execute();
    $result = $stmt->get_result();




    while ($row = $result->fetch_assoc()) {


        $epreuve = $row;
    }

    /*}*/

    $res["epreuve"] = $epreuve;

    return $res;
}


function Recharge($idepreuve, $conn)
{

    MAJEpreuve($idepreuve, $conn);

    $epreuve = null;
    //$requete = "call chercheepreuve('".$libelle."','".$lieu."',".$genre.",".$categorie.",".$arme.",".$equipe.",".$debut.",".$fin.")";

    $requete = "SELECT * FROM vepreuve where id=?";
    $stmt = $conn->prepare($requete);
    $stmt->bind_param("i", $idepreuve);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $epreuve = $row;
    }
    $res["epreuve"] = $epreuve;

    return $res;
}


function RechargeArbitres($idepreuve, $conn)
{

    MAJEpreuveArbitre($idepreuve, $conn);

    /*    $epreuve = null;
    //$requete = "call chercheepreuve('".$libelle."','".$lieu."',".$genre.",".$categorie.",".$arme.",".$equipe.",".$debut.",".$fin.")";

    $requete = "SELECT * FROM vepreuve where id=".$idepreuve;
    $result = $conn->query($requete); 
    while ($row = $result->fetch_assoc()) {
        $epreuve= $row;
    }
   // $res["epreuve"]=$epreuve;
   
   // return $res;*/
}



function effaceEpreuve($idepreuve, $conn)
{
    /*$requete = "update epreuve set effacee=true where id=" . $idepreuve;
    $result = $conn->query($requete);*/

    $requete = "update epreuve set effacee=true where id=?";
    $stmt = $conn->prepare($requete);
    $stmt->bind_param("i", $idepreuve);
    $stmt->execute();
}



function Liaison($conn)
{
    $rawdata = file_get_contents("php://input");

    $element = json_decode($rawdata);

    if ($element->pere > 0) {
        //$requete = "update tireur set pere=0 where id=" . $element->pere . " or pere=" . $element->pere;
        //$conn->query($requete);

        $requete = "update tireur set pere=0 where id=? or pere=?";
        $stmt = $conn->prepare($requete);
        $stmt->bind_param("ii", $element->pere, $element->pere);
        $stmt->execute();
    }

    foreach ($element->fils as $fils) {
        //$requete = "update tireur set pere=" . $element->pere . " where id=" . $fils;
        //$conn->query($requete);
        $requete = "update tireur set pere=? where id=?";
        $stmt = $conn->prepare($requete);
        $stmt->bind_param("ii", $element->pere, $fils);
        $stmt->execute();
    }
}

function LiaisonArbitre($conn)
{
    $rawdata = file_get_contents("php://input");

    $element = json_decode($rawdata);

    if ($element->pere > 0) {
       // $requete = "update arbitre set pere=0 where id=" . $element->pere . " or pere=" . $element->pere;
       // $conn->query($requete);
        $requete = "update arbitre set pere=0 where id=? or pere=?";
        $stmt = $conn->prepare($requete);
        $stmt->bind_param("ii", $element->pere, $element->pere);
        $stmt->execute();
    }

    foreach ($element->fils as $fils) {
        //$requete = "update arbitre set pere=" . $element->pere . " where id=" . $fils;
        //$conn->query($requete);
        $requete = "update arbitre set pere=? where id=?";
        $stmt = $conn->prepare($requete);
        $stmt->bind_param("ii", $element->pere, $fils);
        $stmt->execute();
    }
}

function Login($login, $mdp, $conn)
{
    $requete = "select utilisateur.id AS id,utilisateur.nom AS nom,utilisateur.prenom AS prenom from utilisateur where login = ? and mdp=?";
    $stmt = $conn->prepare($requete);
    $stmt->bind_param("ss", $login, $mdp);
    if (!$stmt->execute()) {
        echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }
    $stmt->store_result();
    $nb = $stmt->num_rows;
    if ($nb == 1) {
        $id = "";
        $nom = "";
        $prenom = "";
        $stmt->bind_result($id, $nom, $prenom);
        $stmt->fetch();
        $token = array(
            "iss" => "GREG",
            "aud" => "GREG",
            "iat" => time(),
            "nbf" => time() - 20,
            "data" => array(
                "id" => $id,
                "firstname" => $prenom,
                "lastname" => $nom,
            )
        );
        $jwt = JWT::encode($token, GetKey());

        $res["token"] = $jwt;
        $_SESSION["token"] = $jwt;
    } else {
        $res["token"] = null;
        $_SESSION["token"] = null;
    }
    return $res;
}

function getAuthorizationHeader()
{
    $headers = null;
    if (isset($_SERVER['Authorization'])) {
        $headers = trim($_SERVER["Authorization"]);
    } else if (isset($_SERVER['HTTP_AUTHORIZATION'])) { //Nginx or fast CGI
        $headers = trim($_SERVER["HTTP_AUTHORIZATION"]);
    } elseif (function_exists('apache_request_headers')) {
        $requestHeaders = apache_request_headers();
        // Server-side fix for bug in old Android versions (a nice side-effect of this fix means we don't care about capitalization for Authorization)
        $requestHeaders = array_combine(array_map('ucwords', array_keys($requestHeaders)), array_values($requestHeaders));
        //print_r($requestHeaders);
        if (isset($requestHeaders['Authorization'])) {
            $headers = trim($requestHeaders['Authorization']);
        }
    }
    return $headers;
}
/**
 * get access token from header
 * */
function getBearerToken()
{
    $headers = getAuthorizationHeader();
    // HEADER: Get the access token from the header
    if (!empty($headers)) {
        if (preg_match('/Bearer\s(\S+)/', $headers, $matches)) {
            return $matches[1];
        }
    }
    return null;
}

function estAuthorise()
{
    $token = getBearerToken();
    if ($token != null) {
        $decoded = JWT::decode($token, GetKey(), array('HS256'));
        return $decoded != null;
    }
    return null;
}


function estBrowser()
{
    $u_agent  = strtolower($_SERVER['HTTP_USER_AGENT']);
    if (preg_match('/MSIE/i', $u_agent) && !preg_match('/Opera/i', $u_agent)) {
        return true;
    } elseif (preg_match('/Trident/i', $u_agent)) { // this condition is for IE11
        return true;
    } elseif (preg_match('/Firefox/i', $u_agent)) {
        return true;
    } elseif (preg_match('/Chrome/i', $u_agent)) {
        return true;
    } elseif (preg_match('/Safari/i', $u_agent)) {
        return true;
    } elseif (preg_match('/Opera/i', $u_agent)) {
        return true;
    } elseif (preg_match('/Netscape/i', $u_agent)) {
        return true;
    }
    return false;
}
