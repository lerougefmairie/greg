<?php
include('fonctions_communes_bis.php');
$LastModified = filemtime("./blocs/bloc_derniers_resultats.html");

if (isset($_GET["refresh"]) || ((mktime(date("H") , date("i") , date("s") , date("m") , date("d") , date("Y")) -  $LastModified) > (10*60)))
{
$result = Rafraichir_listes_derniers_resultats();
echo $result;
}
else
{
  // Envoyer le fichier
  $result = file_get_contents("./blocs/bloc_derniers_resultats.html");
  echo $result;
}


?>
