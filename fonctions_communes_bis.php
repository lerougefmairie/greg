<?php
$cheminResultats = "./resultats/";
$cheminModule = "http://www.escrime-info.com/gregxml/Results/";
$cheminGreg = "http://127.0.0.1/Greg/";

function LoadFiles($dir,$filter="")
{
 $Files = array();
 $Niveau = array('Z'=>'Zone','L'=>'Ligue','CN'=>'Circuit national','A'=>'Coupe du monde','F'=>'Ch. de France','IE'=>'JO, Ch. du monde','X'=>'Autre');
 
 $It =  opendir($dir);
 if (! $It)
  die('Cannot list files for ' . $dir);
 while ($Filename = readdir($It))
 {
 if ($Filename != '.' && $Filename != '..'  )
 {
  if(is_dir($dir . $Filename))
   {
   $Files = array_merge($Files, LoadFiles($dir . $Filename.'/'));
   }
 else
  if ($filter=="" || preg_match( $filter, $Filename ) )
   {
   $LastModified = filemtime($dir . $Filename);
   $temp = explode("/",$dir .$Filename);   
   $Files[] = array('fichier' => $dir .$Filename, 'date_envoi' => $LastModified, 'date_competition' => substr($temp[4],0,8), 'lieu_competition' => utf8_decode(substr($temp[4],8,strlen(substr($temp[4],8))-4)), 'cat_niv' => $temp[2].' - '.$Niveau[$temp[3]]);
   }
   
  else
   continue;
  
 }
}
  return $Files;
}
function DateCmp($a, $b)
{
  return  strnatcasecmp($a[1] , $b[1]) ;
}

function SortByDate(&$Files)
{
  usort($Files, 'DateCmp');
}

function Rafraichir_listes_derniers_resultats()
{
 // Rafra�chir le fichier, le sauver et l'envoyer
 $Mois = array(	'01'=>'jan','02'=>'fev','03'=>'mar',
				'04'=>'avr','05'=>'mai','06'=>'jun',
				'07'=>'jul','08'=>'aou','09'=>'sep',
				'10'=>'oct','11'=>'nov','12'=>'dec');
				
$Files = LoadFiles("./resultats/");
//SortByDate($Files);
foreach ($Files as $key => $row) {
    $fichier[$key]  = $row['fichier'];
    $date_envoi[$key] = $row['date_envoi'];
	$date_competition[$key] = $row['date_competition'];
	$lieu_competition[$key] = $row['lieu_competition'];
	$cat_niv[$key] = $row['cat_niv'];
}
array_multisort($date_competition, SORT_DESC, $date_envoi, SORT_DESC, $lieu_competition, SORT_DESC, $Files);

//var_dump($Files);
$result = '<HTML><HEAD><TITLE>Derniers resultats</TITLE><link href="./css/simpletree.css" rel="stylesheet" type="text/css" /><script type="text/javascript"><!--//--><![CDATA[//><!--

sfHover = function() {
	var sfEls = document.getElementById("nav").getElementsByTagName("LI");
	for (var i=0; i<sfEls.length; i++) {
		sfEls[i].onmouseover=function() {
			this.className+=" sfhover";
		}
		sfEls[i].onmouseout=function() {
			this.className=this.className.replace(new RegExp(" sfhover\\b"), "");
		}
	}
}
if (window.attachEvent) window.attachEvent("onload", sfHover);

//--><!]]></script></HEAD><BODY><ul id="nav">';
reset($Files);
$index=0;
while ($index <= 10):
	$tmp = substr($Files[$index]['date_competition'],4,2);
    $result = $result.'<li><a href="#" class="date"><span class="month">
	'.$Mois[$tmp].'
	</span>
	<span class="day">'.substr($Files[$index]['date_competition'],6,2).'
	</span></a>';
	$result = $result.'<ul><li><a href="#" class="lieu">'.$Files[$index]['lieu_competition'].'</a><ul><li><a href="index.php?fichier='.$Files[$index]['fichier'].'&mode=Classement" class="epreuve">'.$Files[$index]['cat_niv'].'</a>';
	  while ($Files[$index]['lieu_competition'] == $Files[$index+1]['lieu_competition']):
		$index++;
		$result = $result.'</li><li><a href=""index.php?fichier='.$Files[$index]['fichier'].'&mode=Classement"" class="epreuve">'.$Files[$index]['cat_niv'].'</a>';
	  endwhile;
	  $result = $result.'</li></ul></ul></li>';
	if ($Files[$index]['date_competition'] != $Files[$index+1]['date_competition']) 
		$result = $result.'</li>';
    $index++;
endwhile;
$result = $result.'</ul></body></HTML>';

return $result;

/*
$result = '<table class="gregouter">';
reset($Files);
for ($j=count($Files)-1; $j >= count($Files)-10; $j--)
{
  if ($Files[$j][0] != '')
  {
	  $temp = explode("/",$Files[$j][0]);
	  if (($j%2)==1) 
	  {
	  $result = $result.'<tr class="gregeven" onclick="window.open(\'index.php?fichier='.$Files[$j][0].'&mode=Classement\'); return false;"><td>'.substr($temp[4],6,2)."/".substr($temp[4],4,2).'</td><td>'.utf8_decode(substr($temp[4],8,strlen(substr($temp[4],8))-4)).'</td><td>'.$temp[2].'</td><td>'.$temp[3].'</td></tr>';
	  }
	  else
	  {
	  $result = $result.'<tr class="gregodd" onclick="window.open(\'index.php?fichier='.$Files[$j][0].'&mode=Classement\'); return false;"><td>'.substr($temp[4],6,2)."/".substr($temp[4],4,2).'</td><td>'.utf8_decode(substr($temp[4],8,strlen(substr($temp[4],8))-4)).'</td><td>'.$temp[2].'</td><td>'.$temp[3].'</td></tr>';
	  }
   }
}
$result = $result.'</table>';  
file_put_contents("./blocs/bloc_derniers_resultats.html",$result);
return $result;
*/
}

function str_remove_accents($str, $charset='utf-8')
{
    $str = htmlentities($str, ENT_QUOTES, $charset);
    
    $str = preg_replace('#\&([A-za-z])(?:acute|cedil|circ|grave|ring|tilde|uml)\;#', '\1', $str);
    $str = preg_replace('#\&([A-za-z]{2})(?:lig)\;#', '\1', $str); // pour les ligatures e.g. '&oelig;'
    $str = preg_replace('#\&[^;]+\;#', '', $str); // supprime les autres caract�res
    
    return $str;
}

?>