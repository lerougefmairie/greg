<?php
include('fonctions_communes.php');
$LastModified = filemtime("./blocs/bloc_derniers_resultats.html");

if (isset($_GET["refresh"]) || ((mktime(date("H") , date("i") , date("s") , date("m") , date("d") , date("Y")) -  $LastModified) > (15*60)))
{
$result = Rafraichir_listes_derniers_resultats();
echo $result;

echo "<hr/>";
echo "<hr/>";
echo $LastModified;
echo "<hr/>";
}
else
{
  // Envoyer le fichier
  $result = file_get_contents("./blocs/bloc_derniers_resultats.html");
  echo $result;
  echo "<hr/>";
  echo $LastModified;
echo "<hr/>";
echo (mktime(date("H") , date("i") , date("s") , date("m") , date("d") , date("Y")) -  $LastModified);
echo "<hr/>";
  
}


?>
