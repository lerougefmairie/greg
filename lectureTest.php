
<!doctype html>
<html lang="fr">
<head><title>Greg 2.5</title><?php require __DIR__ . '/templates/_favicon.php'; ?>
<meta charset="UTF-8">
</head>
<body>

<?php    

require_once __DIR__ . '/includes/legacy/outils.php';
require_once __DIR__ . '/includes/legacy/Connection.php';
require_once __DIR__ . '/includes/legacy/outilsLecture.php';	
require_once __DIR__ . '/includes/legacy/lectureIndividuel.php';	
 //$fichier = '20170212.xml' ;

 $fichier='resultats\FDM17\Z\20190914Neufchateau _ Belgique indiv.xml';


 echo $fichier;
 echo '<br/>';
echo LieuFromNomFichier($fichier);
echo '<br/>';



 $baltic_xml  = file_get_contents($fichier);
 //$unicode_xml = iconv("iso-8859-1", "UTF-8", $baltic_xml);
 //$unicode_xml = str_replace('encoding="iso-8859-1"', 'encoding="UTF-8"', $unicode_xml);

 if ( !mb_detect_encoding($baltic_xml, 'UTF-8', true) ) {
    $unicode_xml = utf8_encode($baltic_xml);//=iconv("ISO-8859-1","UTF-8",$baltic_xml);
    $unicode_xml = str_replace('encoding="iso-8859-1"', 'encoding="UTF-8"', $unicode_xml);
 }
 
 echo $unicode_xml;
	 //$xml = simplexml_load_file($fichier);
        $xml = new SimpleXMLElement($unicode_xml);
	 
	 //print_r($xml->Tireurs);

	 ///print_r ($xml);
	 //echo $xml->doctype;
     echo $xml->getName();
     echo ' '.$xml['Organisateur']; 
     
		echo '<br/>';
	 echo creerCle($xml->getName().$xml['Arme'].$xml['Sexe'].$xml['Categorie'].$xml['Date'].$xml['Lieu'].$xml['TitreLong']);
     echo '<br/>';
     



	 /*
	 foreach($xml->Equipes->Equipe as $equipe) {
		 	
        $nom = $equipe['Nom'] ;
        echo $nom ;
        echo '<br/>';
        foreach($equipe->Tireur as $tireur) {
            $tnom = $tireur['Nom'] ;
            $num = $tireur['Prenom'] ;
            echo '- '.$tnom.' '.$num ;
            echo '<br/>';
        }
    }
*/



  /*   $conn = CreateConnexion();

     ///echo getIDDiscipline($xml['Arme'],$xml['Sexe'],$xml['Categorie'],$conn);
     if ($xml->getName()=="CompetitionIndividuelle") {
        EnregitreEpreuveIndiv($fichier,$xml,$conn);
     } else {
        if ($xml->getName()=="CompetitionParEquipes") {
            EnregitreEpreuveEquipe($fichier,$xml,$conn);
        } 
     }

     

    $conn->close();*/

    

?>
</body>
</html>