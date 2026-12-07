<?php    

require_once __DIR__ . '/includes/legacy/outils.php';
require_once __DIR__ . '/includes/legacy/Connection.php';
require_once __DIR__ . '/includes/legacy/outilsLecture.php';	
require_once __DIR__ . '/includes/legacy/lectureIndividuel.php';	

	

	echo getcwd()."<br/>";

	$conn = CreateConnexion();
	LitRepertoire(getcwd().'/archives_resultats',$conn );
	$conn->close();



	function LitRepertoire($chemin,$conn) {
		
		chdir($chemin);

		$files1 = scandir($chemin);
		

		foreach ($files1 as $file) {
			
			if ($file!="." && $file!=".." ) {
				
				$fichier = $chemin.'/'.$file;
				if (!is_dir($fichier)) {
					
					$info = new SplFileInfo($fichier);

					if ($info->getExtension()=="xml" || $info->getExtension()=="cotcot") {

						try {
							echo $fichier.'<br/>';

							$pieces = explode("/", str_replace("\\", "/", str_replace(" ", "", $fichier)));

							$discipine = $pieces[count($pieces)-3];
							$niveau= $pieces[count($pieces)-2];
							
							echo $discipine.'<br/>';
							echo $niveau.'<br/>';
							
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
								EnregitreEpreuveIndiv($fichier,$xml,$conn,$discipine,$niveau,$lieu,$datestr);
							} else {
								if ($xml->getName()=="CompetitionParEquipes") {
									EnregitreEpreuveEquipe($fichier,$xml,$conn,$discipine,$niveau,$lieu,$datestr);
								} 
							}
						} catch (Exception $ece) {
							echo 'Exception reçue : ',  $ece->getMessage(), "\n";
						}
					}
					
				} else {
					LitRepertoire($fichier,$conn);
				}
			}
		}
	}


	
?>