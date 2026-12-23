<?php 
require_once __DIR__ . '/fonctions_communes.php';
require_once("includes/legacy/outils.php");
require_once("includes/legacy/Connection.php");
require_once("includes/legacy/outilsLecture.php");	
require_once("includes/legacy/lectureIndividuel.php");	

function erreurValidationImport($message, $statut)
{
	http_response_code($statut);
	if (isset($_POST['reponse_import']) && $_POST['reponse_import'] === 'json')
	{
		header('Content-Type: application/json; charset=UTF-8');
		echo json_encode(['erreur' => html_entity_decode($message, ENT_QUOTES, 'UTF-8')]);
		exit;
	}
	exit($message);
}

function verifierTypeXmlResultats($type)
{
	if (in_array($type, ['CompetitionIndividuelle', 'CompetitionParEquipes'], true))
	{
		return;
	}

	if (in_array($type, ['BaseCompetitionIndividuelle', 'BaseCompetitionParEquipes'], true))
	{
		erreurValidationImport('Ce XML sert &agrave; pr&eacute;parer une comp&eacute;tition. Dans Engarde, exportez le fichier XML des r&eacute;sultats, puis envoyez-le ici.', 422);
	}

	erreurValidationImport('Ce XML ne correspond pas &agrave; une comp&eacute;tition individuelle ou par &eacute;quipes au format Engarde.', 422);
}

if (isset($_GET["fichier"]))
{
	if (isset($_GET["valide"]))
	{
        if (!is_string($_GET['fichier']) || !preg_match('/^greg_[a-f0-9]{32}\.xml$/D', $_GET['fichier']))
            erreurValidationImport('D&eacute;p&ocirc;t temporaire incorrect. Veuillez renvoyer le XML.', 422);

		if ( ($_POST['categorie'] == 'V1')||($_POST['categorie'] == 'V2')||($_POST['categorie'] == 'V3')||($_POST['categorie'] == 'V4')||($_POST['categorie'] == 'V34'))
		{
			$cat = 'V';
			$detail = " ".$_POST['categorie'];
		}
		else
		{
			$cat = $_POST['categorie'];
			$detail ='';
		}
		//
		if (isset($_POST["Division"])){
			$detail = $detail.' '.$_POST['Division'];
		}
		if ($_POST['indivouequipe'] == 'equipe'){
			$detail = $detail." equipes";
		}else{
			$detail = $detail." indiv";
		}
		
		
		list($jj, $mm, $aaaa) = explode(".", $_POST['dp-normal-1']);
		$userfile_name=$cheminResultats.$_POST['arme'].$_POST['genre'].$cat."/".$_POST['niveau']."/".$aaaa.$mm.$jj.str_remove_accents($_POST['lieu'].$detail).".xml";
		//supprimer les doubles espaces
		$userfile_name = preg_replace('/\s{2,}/', ' ', $userfile_name);
		
        // Conserver le chemin relatif pour la base et les liens de classement.
        if (!preg_match('~^\./resultats/[A-Za-z0-9]+/[A-Za-z0-9]+/[^/]+\.xml$~D', $userfile_name)
            || strpos($userfile_name, chr(92)) !== false || strpos($userfile_name, chr(0)) !== false)
            erreurValidationImport('Chemin de destination incorrect. V&eacute;rifiez les informations de la comp&eacute;tition.', 422);

        $destination = __DIR__ . '/' . $userfile_name;
        $dossierResultat = dirname($destination);
		if (!is_dir($dossierResultat) && !@mkdir($dossierResultat, 0777, true) && !is_dir($dossierResultat))
		{
			erreurValidationImport('Impossible de cr&eacute;er le dossier de destination des r&eacute;sultats.', 500);
		}

		$dossierBlocs = __DIR__ . '/blocs';
		if (!is_dir($dossierBlocs) && !@mkdir($dossierBlocs, 0777) && !is_dir($dossierBlocs))
		{
			erreurValidationImport('Impossible de cr&eacute;er le dossier des listes de r&eacute;sultats.', 500);
		}

		cleanFichierXML( $aaaa,$mm,$jj, $userfile_name, $_POST['xmlFileId']) ;
		//// envoyer le fichier dans la base de données
		//$conn = CreateConnexion();

		$fichier = $userfile_name;

		$pieces = explode("/", str_replace("\\", "/", str_replace(" ", "", $fichier)));

		$discipine = $pieces[count($pieces)-3];
        $niveau= $pieces[count($pieces)-2];


		$lieu=LieuFromNomFichier($fichier);
        $datestr = DateFromNomFichier($fichier);


        $fichierTemporaire = __DIR__ . '/temp/' . $_GET['fichier'];
        $baltic_xml = @file_get_contents($fichierTemporaire);
		if ($baltic_xml === false)
		{
			erreurValidationImport('Impossible de lire le fichier XML temporaire. Veuillez le renvoyer.', 500);
		}
        //$unicode_xml = iconv("iso-8859-1", "UTF-8", $baltic_xml);
        if ( !mb_detect_encoding($baltic_xml, 'UTF-8', true) ) {
            $unicode_xml = mb_convert_encoding($baltic_xml, 'UTF-8', 'ISO-8859-1');
            $unicode_xml = str_replace('encoding="iso-8859-1"', 'encoding="UTF-8"', $unicode_xml);
        } else {

            $unicode_xml = $baltic_xml;
		}
		
		try
		{
			$xml = new SimpleXMLElement($unicode_xml, LIBXML_NOERROR | LIBXML_NOWARNING);
		}
		catch (Exception $exception)
		{
			erreurValidationImport('Impossible de lire le contenu du fichier XML.', 422);
		}
            
		verifierTypeXmlResultats($xml->getName());

		try
		{
			$conn = CreateConnexion();
			$verification = $conn->query('SELECT epreuve FROM matchsintegres LIMIT 0');
			if ($verification === false)
			{
				throw new mysqli_sql_exception($conn->error, $conn->errno);
			}
			$verification->free();
		}
		catch (mysqli_sql_exception $exception)
		{
			error_log('Greg : ' . $exception->getMessage());
			if ((int)$exception->getCode() === 1146)
			{
				erreurValidationImport('Import interrompu : la table matchsintegres manque dans la base Greg. Contactez l\'administrateur.', 500);
			}
			erreurValidationImport('Impossible de v&eacute;rifier la base Greg avant l\'import.', 500);
		}

		$ajouterAuLive = $_POST['status'] == 'L' && !file_exists($destination);
		if (!@rename($fichierTemporaire, $destination))
		{
			erreurValidationImport('Impossible de d&eacute;placer le fichier XML vers le dossier des r&eacute;sultats.', 500);
		}

		if ($ajouterAuLive)
		{
			$result = '<tr class="gregeven" onclick="window.open(\'index.php?fichier='.$userfile_name.'&mode=Classement\'); return false;"><td>'.str_remove_accents($_POST['lieu']).'</td><td>'.$_POST['arme'].$_POST['genre'].$cat.$detail.'</td><td>'.$_POST['niveau'].'</td></tr>';
			$nomfichier = $dossierBlocs.'/bloc_resultats_live.html';
			if (@file_put_contents($nomfichier, $result, FILE_APPEND | LOCK_EX) === false)
			{
				erreurValidationImport('Impossible de mettre &agrave; jour la liste des r&eacute;sultats en direct.', 500);
			}
		}

		ob_start();
		try
		{
			$idEpreuve = enregistreEpreuve($fichier, $xml, $discipine, $niveau, $lieu, $datestr, $conn);
			if ($idEpreuve <= 0)
			{
				throw new RuntimeException('Aucune épreuve enregistrée.');
			}
		}
		catch (Throwable $exception)
		{
			ob_end_clean();
			error_log('Greg : ' . $exception->getMessage());
			erreurValidationImport('Le XML a été déposé, mais son enregistrement dans la base Greg a échoué.', 500);
		}

		try
		{
			Rafraichir_listes_derniers_resultats();
		}
		catch (Throwable $exception)
		{
			error_log('Greg : ' . $exception->getMessage());
		}
		finally
		{
			ob_end_clean();
		}

		$urlClassement = './index.php?' . http_build_query([
			'fichier' => $userfile_name,
			'mode' => 'Classement',
		]);
		if (isset($_POST['reponse_import']) && $_POST['reponse_import'] === 'json')
		{
			header('Content-Type: application/json; charset=UTF-8');
			echo json_encode(['classement' => $urlClassement]);
			exit;
		}
		echo '<html><head><link rel="icon" type="image/svg+xml" href="images/favicon.svg?v=20261116-greg"><script type="text/javascript">function delayer(){ window.location = '.json_encode($urlClassement, JSON_HEX_TAG).'}</script><link href="./css/stylesheet.css" rel="stylesheet" type="text/css" /><link rel="stylesheet" href="css/site-navigation.css?v=20261116d"/><script src="js/site-navigation.js?v=20261116b" defer></script></head>';
		echo '<body onLoad="setTimeout(\'delayer()\', 3000)">';
		echo '<img src="./images/greg.png"/>';
		echo '<div class="assistant">';
		echo '<h2 >Merci pour votre envoi !</h2>';
		echo '<p>Vous allez  être redirigé  vers la page d\'affichage de votre fichier de résultat.</p>';
		echo '</div>';
		echo '</body></html>';		
	}
	else
	{
        if (!isset($_FILES['ficXML']['error']) || $_FILES['ficXML']['error'] !== UPLOAD_ERR_OK)
            erreurValidationImport('Veuillez envoyer un fichier XML valide.', 400);

        $xml = new DomDocument;
        if (!@$xml->load($_FILES['ficXML']['tmp_name'], LIBXML_NONET))
            erreurValidationImport("Erreur lors de l'analyse du document, êtes-vous certain qu'il s'agit d'un fichier XML ?", 422);

        $root = $xml->documentElement;
        $type_competition = $root->nodeName;
        verifierTypeXmlResultats($type_competition);

        // Deux envois portant le même nom doivent rester indépendants.
        $dossierTemporaire = __DIR__ . '/temp';
        if (!is_dir($dossierTemporaire) || !is_writable($dossierTemporaire))
            erreurValidationImport('Le dossier temp de Greg est absent ou non accessible en &eacute;criture.', 500);

        if (function_exists('random_bytes'))
            $identifiant = random_bytes(16);
        else
        {
            $identifiant = openssl_random_pseudo_bytes(16, $fort);
            if (!$fort || strlen($identifiant) !== 16)
                erreurValidationImport('Impossible de cr&eacute;er le fichier temporaire.', 500);
        }
        $fichierTemporaire = $dossierTemporaire . '/greg_' . bin2hex($identifiant) . '.xml';
        if (!move_uploaded_file($_FILES['ficXML']['tmp_name'], $fichierTemporaire))
            erreurValidationImport('Impossible de d&eacute;poser le fichier XML.', 500);

		$xmlFileId = "0";
		if ($root->hasAttribute("ID")) {
			$xmlFileId = $root->getAttribute("ID");
		}




		echo '<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="fr"><head><link rel="icon" type="image/svg+xml" href="images/favicon.svg?v=20261116-greg"><LINK rel="stylesheet" type="text/css" href="css/Tableau2.css" /><meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" /><LINK rel="stylesheet" type="text/css" href="css/Classement1.css" /><link href="css/bootstrap.css" rel="stylesheet" />
	<title>Greg 2.5</title><script type="text/javascript" src="./js/datepicker.js"></script><link href="./css/stylesheet.css" rel="stylesheet" type="text/css" /><link href="./css/datepicker.css" rel="stylesheet" type="text/css" />
			<link rel="stylesheet" href="css/site-navigation.css?v=20261116d"/><script src="js/site-navigation.js?v=20261116b" defer></script></head><body>';
		require __DIR__ . '/templates/_site_navbar.php';
		echo '<div id="verification-import" class="cbb table-responsive">
		<div class="col-xs-12 col-md-7 col-md-offset-2">
		<div class="panel panel-warning">
		<div class="panel-heading" style="text-align:center; font-weight:bold;">Vérifier les informations</div>';    	
		echo '<div class="assistant">A partir du fichier "'.htmlspecialchars($_FILES['ficXML']['name'], ENT_QUOTES, 'UTF-8').'", nous avons pu déterminer les paramètres suivants pour la compétition. Veuillez vérifier ces informations avant de valider votre envoi.</div>';
		echo '<div class="container"><div class="col-md-8 col-md-offset-2"><h3>Compétition</h3>';
		$actionValidation = './envoyer.php?' . http_build_query(['fichier' => basename($fichierTemporaire), 'valide' => 1]);
		echo '<form name="ValidationResultat" id="ValidationResultat" action="' . htmlspecialchars($actionValidation, ENT_QUOTES, 'UTF-8') . '" method="post" enctype="multipart/form-data">';
		echo '<input type="hidden" name="type_competition" value="'.$type_competition.'">';
		echo '<fieldset id="Cat" class="Categorie">';
		echo '<label class="control-label" for="dp-normal-1" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;">Date :</label>';
        echo '<input type="text" class="form-control w8em format-d-m-y divider-dot highlight-days-67" id="dp-normal-1" name="dp-normal-1" value="';
		echo $root->getAttribute('Date');
		echo '" maxlength="10" onclick="datePickerController.datePickers[\'dp-normal-1\'].show();"/><br/>';
		echo '<label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;" for="Lieu">Lieu :</label>';
	    echo '<input class="form-control" id="lieu" name="lieu" type="text" value="'.ucwords(strtolower(str_remove_accents($root->getAttribute('Lieu')))).'" /><br/>';
		
	
		echo '<label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;" for="niveau">Niveau :</label>';
		echo '<select class="form-control" name="niveau"><option value="Z"';
		if($root->getAttribute('Niveau') == "Z")  echo ' selected';
		echo '>Zone</option><option value="L"';
		if($root->getAttribute('Niveau') == "L")  echo ' selected';
		echo '>CID / Ligue</option><option value="CN"';
		if($root->getAttribute('Niveau') == "CN")  echo ' selected';
		echo '>Elite / Circuit National</option><option value="A"';
		if($root->getAttribute('Niveau') == "A")  echo ' selected';
		echo '>Coupe du Monde</option><option value="F"';
		if($root->getAttribute('Niveau') == "F")  echo ' selected';
		echo '>Championnats de France</option><option value="IE"';
		if($root->getAttribute('Niveau') == "IE")  echo ' selected';
		echo '>JO, Ch. du monde</option><option value="X"';
		if($root->getAttribute('Niveau') == "X")  echo ' selected';
		echo '>Autre</option></select><br/>';

		echo '<label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;" for="Division">Division :</label>';
		echo '<select class="form-control" name="Division">';
		
		echo '<option value="">Pas de division</option>';
		echo '<option value="N1">N1</option>';
		echo '<option value="N2">N2</option>';
		echo '<option value="N3">N3</option>';
		echo '<option value="D1">D1</option>';
		echo '<option value="D2">D2</option>';
		echo '<option value="D3">D3</option>';
		echo '</select><br/>';

		echo '<label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;" for="status">Statut :</label>';
		echo '<select class="form-control" id="status" name="status"><option value="D" selected="selected">R&eacute;sultats complets et d&eacute;finitifs</option><option value="L">R&eacute;sultats partiels / Live</option></select>';
		echo '<input style="visibility:hidden;" id="indivouequipe" name="indivouequipe" type="text" value="';
		if ($type_competition === "CompetitionIndividuelle") echo 'indiv"/>'; else echo 'equipe"/>';
		echo '</fieldset><h3>Participants</h3><fieldset class="participants">';
		//arme
		echo '<label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;" for="arme">Arme :</label>';
		echo '<select class="form-control" name="arme"><option value="F"';
		if($root->getAttribute('Arme') == "F")  echo ' selected';
		echo '>Fleuret</option><option value="E"';
		if($root->getAttribute('Arme') == "E")  echo ' selected';
		echo '>Epée</option><option value="S"';
		if($root->getAttribute('Arme') == "S")  echo ' selected';
		echo '>Sabre</option></select><br/>';
		//genre
		echo '<label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;" for="genre">Genre :</label>';
		echo '<select class="form-control" name="genre"><option value="H"';
		if($root->getAttribute('Sexe') == "H")  echo ' selected';
		echo'>Homme</option><option value="D"';
		if($root->getAttribute('Sexe') == "F")  echo ' selected';		
		echo '>Dame</option>';
		echo '<option value="M"'.(($root->getAttribute('Sexe') == "FM")?' selected':'').'>Mixte</option>';
		echo '</select><br/>';
		//cat gorie
		echo '<label class="control-label" style="font-size: 100%;font-weight: 700;margin-bottom: 5px;display: inline-block;" for="categorie">Catégorie :</label>';
		echo '<select class="form-control" name="categorie" id="categorie">';
		
		echo '<option value="M5"';
  if($root->getAttribute('Categorie') == "M5")  echo ' selected';
  echo '>M5</option>';
echo '<option value="M6"';
  if($root->getAttribute('Categorie') == "M6")  echo ' selected';
  echo '>M6</option>';
echo '<option value="M7"';
  if($root->getAttribute('Categorie') == "M7")  echo ' selected';
  echo '>M7</option>';
echo '<option value="M8"';
  if($root->getAttribute('Categorie') == "M8")  echo ' selected';
  echo '>M8</option>';
echo '<option value="M9"';
  if($root->getAttribute('Categorie') == "M9")  echo ' selected';
  echo '>M9</option>';
echo '<option value="M10"';
  if($root->getAttribute('Categorie') == "M10")  echo ' selected';
  echo '>M10</option>';
echo '<option value="M11"';
  if($root->getAttribute('Categorie') == "M11")  echo ' selected';
  echo '>M11</option>';
echo '<option value="M12"';
  if($root->getAttribute('Categorie') == "M12")  echo ' selected';
  echo '>M12</option>';
echo '<option value="M13"';
  if($root->getAttribute('Categorie') == "M13")  echo ' selected';
  echo '>M13</option>';
echo '<option value="M14"';
  if($root->getAttribute('Categorie') == "M14")  echo ' selected';
  echo '>M14</option>';
echo '<option value="M15"';
  if($root->getAttribute('Categorie') == "M15")  echo ' selected';
  echo '>M15</option>';
echo '<option value="M16"';
  if($root->getAttribute('Categorie') == "M16")  echo ' selected';
  echo '>M16</option>';
echo '<option value="M17"';
  if($root->getAttribute('Categorie') == "M17")  echo ' selected';
  echo '>M17</option>';
echo '<option value="M18"';
  if($root->getAttribute('Categorie') == "M18")  echo ' selected';
  echo '>M18</option>';
echo '<option value="M19"';
  if($root->getAttribute('Categorie') == "M19")  echo ' selected';
  echo '>M19</option>';
echo '<option value="M20"';
  if($root->getAttribute('Categorie') == "M20")  echo ' selected';
  echo '>M20</option>';
echo '<option value="M23"';
  if($root->getAttribute('Categorie') == "M23")  echo ' selected';
  echo '>M23</option>';
echo '<option value="S"';
  if($root->getAttribute('Categorie') == "S")  echo ' selected';
  echo '>S&eacute;nior</option>';
echo '<option value="V"';
  if($root->getAttribute('Categorie') == "VET")  echo ' selected';
  echo '>V&eacute;t&eacute;ran</option>';
echo '<option value="GV"';
  if($root->getAttribute('Categorie') == "GVET")  echo ' selected';
  echo '>Grand V&eacute;t&eacute;ran</option>';
echo '<option value="V1"';
  if($root->getAttribute('Categorie') == "V1")  echo ' selected';
  echo '>V&eacute;t&eacute;ran 1</option>';
echo '<option value="V2"';
  if($root->getAttribute('Categorie') == "V2")  echo ' selected';
  echo '>V&eacute;t&eacute;ran 2</option>';
echo '<option value="V3"';
  if($root->getAttribute('Categorie') == "V3")  echo ' selected';
  echo '>V&eacute;t&eacute;ran 3</option>';
echo '<option value="V4"';
  if($root->getAttribute('Categorie') == "V4")  echo ' selected';
  echo '>V&eacute;t&eacute;ran 4</option>';
echo '<option value="V34"';
  if($root->getAttribute('Categorie') == "V34")  echo ' selected';
  echo '>V&eacute;t&eacute;ran34</option>';

		
		echo '</select>';
		echo '</fieldset>';


		echo '<input type="hidden" name="xmlFileId" value="'.$xmlFileId.'">';
	
		
		echo ' <button type="reset" class="btn btn-danger" onclick="history.back();">Retour</button>';
		echo ' <button type="submit" class="btn btn-primary pull-right">Terminer</button>';
			
		echo '</form>';
		?>
							<p id="erreur-import" class="alert alert-danger" role="alert" hidden></p>
						</div>
					</div>
				</div>
			</div>
		</div>
		<div id="attente-import" class="cbb" hidden>
			<div class="col-xs-12 col-md-7 col-md-offset-2">
				<div class="panel panel-warning">
					<div class="panel-heading text-center"><strong>Import des résultats</strong></div>
					<div class="panel-body text-center" role="status">
						<p class="assistant">Veuillez patienter pendant le traitement du fichier XML.</p>
						<div class="progress" aria-hidden="true">
							<div class="progress-bar progress-bar-striped active" style="width:100%"></div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<script>
			const formulaireValidation = document.getElementById('ValidationResultat');
			const boutonTerminer = formulaireValidation.querySelector('button[type="submit"]');
			const attenteImport = document.getElementById('attente-import');
			const verificationImport = document.getElementById('verification-import');
			const erreurImport = document.getElementById('erreur-import');

			formulaireValidation.addEventListener('submit', async function (event) {
				event.preventDefault();
				if (!attenteImport.hidden) {
					return;
				}

				erreurImport.hidden = true;
				erreurImport.textContent = 'Impossible de confirmer l’import. Consultez les derniers résultats avant de réessayer.';
				verificationImport.hidden = true;
				attenteImport.hidden = false;
				boutonTerminer.disabled = true;

				try {
					const donnees = new FormData(formulaireValidation);
					donnees.set('reponse_import', 'json');
					const reponse = await fetch(formulaireValidation.action, {method: 'POST', body: donnees});
					const resultat = await reponse.json().catch(() => null);
					if (!reponse.ok || !resultat) {
						erreurImport.textContent = resultat?.erreur ||
							'Le serveur n’a pas confirmé l’import (HTTP ' + reponse.status + '). Consultez les derniers résultats avant de réessayer.';
						throw new Error('Import non confirmé');
					}
					if (typeof resultat.classement !== 'string' || !resultat.classement.startsWith('./index.php?')) {
						throw new Error('Adresse du classement manquante');
					}
					window.location.assign(resultat.classement);
				} catch (erreur) {
					attenteImport.hidden = true;
					verificationImport.hidden = false;
					boutonTerminer.disabled = false;
					erreurImport.hidden = false;
				}
			});

			window.addEventListener('pageshow', function (event) {
				if (event.persisted) {
					attenteImport.hidden = true;
					verificationImport.hidden = false;
					boutonTerminer.disabled = false;
				}
			});
		</script>
		</body></html>
		<?php
	}
}
else
{
    // Depuis l'ancien site, envoyer directement le formulaire au nouveau Greg.
    $actionEnvoi = './envoyer.php?fichier=1';
    if (isset($_SERVER['HTTP_HOST']) && preg_match('/^(www\.)?escrime-info\.com(:[0-9]+)?$/iD', $_SERVER['HTTP_HOST']))
        $actionEnvoi = $cheminGreg . 'envoyer.php?fichier=1';
    ?>
	<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="fr">
	<head><link rel="icon" type="image/svg+xml" href="images/favicon.svg?v=20261116-greg">
		<title>Greg 2.5</title>
		<LINK rel="stylesheet" type="text/css" href="css/Tableau2.css" />
		<meta http-equiv="X-UA-Compatible" content="IE=edge" />
    	<meta name="viewport" content="width=device-width, initial-scale=1" />
    	<LINK rel="stylesheet" type="text/css" href="css/Classement1.css" />
    	<link href="css/bootstrap.css" rel="stylesheet" />
		<link href="./css/stylesheet.css" rel="stylesheet" type="text/css" />
	<link rel="stylesheet" href="css/site-navigation.css?v=20261116d"/><script src="js/site-navigation.js?v=20261116b" defer></script></head>
	
	<body>
		<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.3/jquery.min.js"></script>
		<script src="js/bootstrap.min.js"></script>
		<script type="text/javascript" src="js/jquery.tablesorter.min.js"></script>
		<script src="js/sorttable.js"></script>
		<script> function bs_input_file() {
    $(".input-file").before(
        function() {
            if ( ! $(this).prev().hasClass('input-ghost') ) {
                var element = $("<input type='file' class='input-ghost' style='visibility:hidden; height:0'>");
                element.attr("name",$(this).attr("name"));
                element.change(function(){
                    element.next(element).find('input').val((element.val()).split('\\').pop());
                });
                $(this).find("button.btn-choose").click(function(){
                    element.click();
                });
                $(this).find("button.btn-reset").click(function(){
                    element.val(null);
                    $(this).parents(".input-file").find('input').val('');
                });
                $(this).find('input').css("cursor","pointer");
                $(this).find('input').mousedown(function() {
                    $(this).parents('.input-file').prev().click();
                    return false;
                });
                return element;
            }
        }
    );
}
$(function() {
    bs_input_file();
});
	</script>


	<?php require __DIR__ . '/templates/_site_navbar.php'; ?>

<div class="cbb table-responsive">
		<div class="col-xs-12 col-md-7 col-md-offset-2">
			<div class="panel panel-warning">
				<div class="panel-heading" style="text-align:center; font-weight:bold;">Envoyer un fichier de résultats
				</div>
				<div class="assistant">Veuillez choisir grâce au formulaire ci-dessous le fichier XML que vous souhaitez nous envoyer.
				</div>
				<div class="container">
					<div class="col-md-8 col-md-offset-2">      
        			<h3>Fichier XML</h3>
					<form name="PosterFichier" id="PosterFichier" action="<?= htmlspecialchars($actionEnvoi, ENT_QUOTES, 'UTF-8') ?>" method="post" enctype="multipart/form-data">
    
    					<div class="form-group">
        					<div class="input-group input-file" name="ficXML">
            				<input type="text" class="form-control" placeholder='Choisir un fichier...' />
            				<span class="input-group-btn">
                			<button class="btn btn-default btn-choose" type="button">Choisir</button>
            				</span>
        				</div>
    				</div>
    
    				<div class="form-group">
        			<button type="submit" class="btn btn-primary pull-right">Envoyer</button>
        			<button type="reset" class="btn btn-danger" onclick="history.back();">Retour</button>
    				</div>
					</form>
				</div>
			</div>
		</div>
	</div>
	</form></body></html>
	<?php	
}
?>