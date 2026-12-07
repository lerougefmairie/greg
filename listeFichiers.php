<!doctype html>
<html lang="fr">
<head><title>Greg 2.5</title><?php require __DIR__ . '/templates/_favicon.php'; ?>
<meta charset="UTF-8">
</head>
<body>

<?php  

require_once __DIR__ . '/includes/legacy/outils.php';
require_once __DIR__ . '/includes/legacy/Connection.php';


$conn = CreateConnexion();

    chdir(__DIR__);
  

	EnregistreFichiers(getcwd().'/resultats',$conn );
	$conn->close();



    function EnregistreFichiers($chemin,$conn) {
        
        chdir($chemin);

		$files1 = scandir($chemin);
        
        foreach ($files1 as $file) {
			
			if ($file!="." && $file!=".." ) {
				
				$fichier = $chemin.'/'.$file;
				if (!is_dir($fichier)) {
					
					$info = new SplFileInfo($fichier);
                    echo $info->getPathname().'<br/>';
					if ($info->getExtension()=="xml" || $info->getExtension()=="cotcot") {

						try {

                            $requete = "SELECT * FROM fichiers where nom=?";

                            $stmt = $conn->prepare($requete);

        

                            $stmt->bind_param("s",$fichier );
                            if (!$stmt->execute()) {
                                echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                            }
                            $stmt -> store_result();
                            $nb= $stmt->num_rows;
                            $stmt->close();
                            if ($nb==0) {
                                $requete = "insert into fichiers (nom) value (?)";

                                if ($stmt = $conn->prepare($requete)) {
                                    $stmt->bind_param("s", $fichier);
                                    if (!$stmt->execute()) {
                                        echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                                    } else {
                                        
                                    
                                    }
                                    $stmt->close();
                                } else {
                                    echo "Execute failed: (" . $conn->errno . ") " . $conn->error;
                                }
                            }



                        } catch (Exception $e) {
                            //echo 'Exception reçue : ',  $e->getMessage(), "\n";
                        }
                    }
                } else {
                    EnregistreFichiers($fichier,$conn);
                }   


                
            }
        }
    }

?>