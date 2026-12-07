<?php
include('fonctions_communes.php');

// La fonction d'exploration
function copier_renommer($sourcedir, $destdir) {
    
    $dir = openDir($sourcedir);

    while ($file = readDir($dir)) {
        if (($file!=".")&&($file!="..")) {
            // Est-ce que $file est un répertoire ?
            // Pour le savoir il suffit d'appeler is_dir()
            // mais attention n'oublions pas d'ajouter
            // le chemin au nom du fichier
            if (is_dir("$sourcedir/$file")) {
                // oui ? alors explorons-le
                // REM: On pourrait en plus l'afficher
				$file2 = preg_replace('/([EFS])(F)([A-za-z]{0,2})/', '\\1D\\3', $file);
				if (!is_dir("$destdir/$file2"))
				{
					mkdir($destdir."/".$file2."/",0777);
					$old = umask(0000);
					chmod($destdir."/".$file2."/",0777);
					umask($old);
				}
			    copier_renommer("$sourcedir/$file","$destdir/$file2");          
            } else {
                // sinon, c'est un fichier et on l'affiche
                $cheminComplet = $sourcedir."/".$file;
				$cheminComplet2 = $destdir."/".str_remove_accents(utf8_encode($file));
				if (!copy($cheminComplet, $cheminComplet2)) {
				  echo "La copie du fichier $file n'a pas réussi...\n";
				}
            }
		}
    }    
    // C'est fini. On ferme !
    closeDir($dir);
}

// Définition du chemin à explorer
$source ="../Results/resultats";
$dest = "./archives_resultats";
// L'appel à la fonction
copier_renommer($source,$dest);

?>