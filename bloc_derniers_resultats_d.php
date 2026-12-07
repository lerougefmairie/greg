<?php

include('fonctions_communes.php');
$LastModified = filemtime("./blocs/bloc_derniers_resultats_d.html");

if (isset($_GET["refresh"]) || ((mktime(date("H") , date("i") , date("s") , date("m") , date("d") , date("Y")) -  $LastModified) > (15*60)))
{
$result = Rafraichir_listes_derniers_resultats_d();
echo $result;
}
else
{
  // Envoyer le fichier
  $result = file_get_contents("./blocs/bloc_derniers_resultats_d.html");
  echo $result;
}


?>
