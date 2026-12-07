<?php

require_once __DIR__ . '/includes/legacy/outils.php';
require_once __DIR__ . '/includes/legacy/Connection.php';
require_once __DIR__ . '/includes/legacy/outilsLecture.php';	
require_once __DIR__ . '/includes/legacy/lectureIndividuel.php';	



$conn = CreateConnexion();


$requete = "SELECT id,nom FROM fichiers WHERE epreuve is null LIMIT 1 ";

$stmt = $conn->prepare($requete);

//$stmt->bind_param("s", $cle);
if (!$stmt->execute()) {
    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
}

$id =0;
$fichier ="";

$stmt -> store_result();

$nb= $stmt->num_rows;
if ($nb>0) {
    $stmt -> bind_result($id,$fichier);
    $stmt -> fetch();
    
}
$stmt->close();


$res=0;

if ($fichier!="")  
{
    try {
       // echo $fichier.'<br/>';

        $pieces = explode("/", str_replace("\\", "/", str_replace(" ", "", $fichier)));

        $discipine = $pieces[count($pieces)-3];
        $niveau= $pieces[count($pieces)-2];
        
       // echo $discipine.'<br/>';
      //  echo $niveau.'<br/>';
        
        $baltic_xml  = file_get_contents($fichier);
        //$unicode_xml = iconv("iso-8859-1", "UTF-8", $baltic_xml);
        if ( !mb_detect_encoding($baltic_xml, 'UTF-8', true) ) {
            $unicode_xml = utf8_encode($baltic_xml);//=iconv("ISO-8859-1","UTF-8",$baltic_xml);
            $unicode_xml = str_replace('encoding="iso-8859-1"', 'encoding="UTF-8"', $unicode_xml);
        } else {

            $unicode_xml = $baltic_xml;
        }
    

        

        $lieu=LieuFromNomFichier($fichier);
        $datestr = DateFromNomFichier($fichier);
    
            //$xml = simplexml_load_file($fichier);
            $xml = new SimpleXMLElement($unicode_xml);
            
        if ($xml->getName()=="CompetitionIndividuelle") {
            $res=EnregitreEpreuveIndiv($fichier,$xml,$conn,$discipine,$niveau,$lieu,$datestr);
            EnregistreMatchsIndividuel($conn,$res);
        } else {
            if ($xml->getName()=="CompetitionParEquipes") {
                $res=EnregitreEpreuveEquipe($fichier,$xml,$conn,$discipine,$niveau,$lieu,$datestr);
                EnregistreMatchsEquipe($conn,$res);
            } 
        }
    } catch (Exception $ece) {
        EnregistreErreur($conn,$fichier,$ece->getMessage());
    }   
        
    
    
    $requete = "update fichiers set epreuve = ? where id=".$id;

    if ($stmt = $conn->prepare($requete)) {
        

        $stmt->bind_param("i", $res);
        if (!$stmt->execute()) {
            //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
        }

        $stmt->close();
    }


    


    


    ///EnregistreErreur($conn,$fichier,$stmt2->error);
}


    $requete = "SELECT count(id) FROM fichiers WHERE epreuve is null LIMIT 1 ";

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
    $res["fichier"]=$fichier;
    echo json_encode($res);



?>