<?php

require_once __DIR__ . '/includes/legacy/outils.php';
require_once __DIR__ . '/includes/legacy/Connection.php';
require_once __DIR__ . '/includes/legacy/outilsLecture.php';	
require_once __DIR__ . '/includes/legacy/lectureIndividuel.php';	



$conn = CreateConnexion();


//$requete = "SELECT distinct id FROM epreuve where not id in (SELECT distinct epreuve FROM partie) and epreuve.equipe=0 LIMIT 1 ";
$requete = "SELECT distinct id FROM epreuve where not id in (SELECT distinct epreuve FROM matchsintegres) and epreuve.equipe=0 LIMIT 1 ";
$stmt = $conn->prepare($requete);

//$stmt->bind_param("s", $cle);
if (!$stmt->execute()) {
    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
}

$id =0;


$stmt -> store_result();

$nb= $stmt->num_rows;
if ($nb>0) {
    $stmt -> bind_result($idepreuve);
    $stmt -> fetch();
    
}
$stmt->close();


$res=0;

if ($idepreuve!=0)  
{
    try {
       // echo $fichier.'<br/>';
       MAJEpreuve($idepreuve,$conn);
       EnregistreMatchsIndividuel($conn, $idepreuve);
        
    } catch (Exception $ece) {
        
    }   
        
    ///EnregistreErreur($conn,$fichier,$stmt2->error);
}


    $requete = "SELECT count(id) FROM epreuve where not id in (SELECT distinct epreuve FROM matchsintegres) and epreuve.equipe=0 LIMIT 1 ";

    $stmt = $conn->prepare($requete);

    //$stmt->bind_param("s", $cle);
    if (!$stmt->execute()) {
        //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }

    $nbres =0;
    

    $stmt -> store_result();

    $nb= $stmt->num_rows;
    if ($nb>0) {
        $stmt -> bind_result($nbres);
        $stmt -> fetch();
        
    }
    $stmt->close();

    $tireurs=null;

    $res=Array();
    $res["nb"]=$nbres;
    $res["fichier"]=$idepreuve;
    echo json_encode($res);



?>