<?php
$nomfichier = "./blocs/bloc_resultats_live.html";
$duree_bloc = 72*3600; // 24 heures

$LastModified = filemtime($nomfichier);
if (isset($_GET["refresh"]) || ((mktime(date("H") , date("i") , date("s") , date("m") , date("d") , date("Y")) -  $LastModified) > $duree_bloc))
{
 $handle=fopen($nomfichier,'w');
 fclose($handle);
 echo "Les rencontres de ce week end sont termin&eacute;es. Vous pouvez retrouver les reacute;sultats d&eacute;finitifs dans la colonne de droite ou dans la rubrique <a href =\"\">Résultats</a>.";
}
else
{
  // Envoyer le fichier
  $result = file_get_contents($nomfichier);
  echo "Compétitions en cours :<br/><table class=\"gregouter\">";
  echo $result;
  echo "</table>";
}
?>