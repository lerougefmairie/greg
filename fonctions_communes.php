<?php
$cheminResultats = "./resultats/";
$cheminModule = "http://www.escrime-info.com/gregxml/Results/";
$cheminGreg = "http://www.escrime-info.com/gregxml/Greg/";



function cleanFichierXML( $aaaa, $mm, $jj, $userfile_name, $xmlFileId ) {
/*/
	if( isset($xmlFileId) && $xmlFileId!=""){
		session_name('gregXML');
		session_start();
		//session.gc_maxlifetime( 72000 );//20 h
		ini_set("session.lifetime", 72000 ); 

		if( !isset( $_SESSION['lastUpdate'] ) ){
			$_SESSION['lastUpdate'] = $date;
			$_SESSION['fichiers ']= array();

		}

		$lastUpdate = $_SESSION['lastUpdate'] ;
		$fichiers = $_SESSION['fichiers '];
	
		if($aaaa.$mm.$jj != $lastUpdate){
			$lastUpdate = $aaaa.$mm.$jj;
			$fichiers= array();
		}

		if( isset($fichiers[$xmlFileId]) ){
			if($fichiers[$xmlFileId] != $userfile_name ){
				if (file_exists($fichiers[$xmlFileId])) {
					unlink($fichiers[$xmlFileId]);
				}		

			}
		}
		

		$fichiers[$xmlFileId]=$userfile_name;

		$_SESSION['lastUpdate'] = $lastUpdate;
		$_SESSION['fichiers '] = $fichiers;

 		session_write_close();  
	}    
*/ 
 }



function LoadFiles($dir,$filter="")
{
 $Files = array();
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
   $Files[] = array($dir .$Filename, $LastModified);
   }
   
  else
   continue;
  
 }
}
  return $Files;
}
function LoadFilesTime($dir,$maintenant, $duree)
{
 $Files = array();
 $It =  opendir($dir);
 if (! $It)
  die('Cannot list files for ' . $dir);
 while ($Filename = readdir($It))
 {
 if ($Filename != '.' && $Filename != '..'  )
 {
  if(is_dir($dir . $Filename))
   {
   $Files = array_merge($Files, LoadFilesTime($dir . $Filename.'/', $maintenant, $duree));
   }
 else{	 
	 
  if ( ($maintenant -filemtime($dir . $Filename)) < $duree)
   {   
	$etlTitre=substr($Filename,8,strlen($Filename)-8);
	$Files[] = array($dir .$Filename, $etlTitre);
   }
   
  else
   continue;
 }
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
function Rafraichir_listes_derniers_resultats_tree(){
	$Files = LoadFilesTime("./resultats/", (mktime(date("H") , date("i") , date("s") , date("m") , date("d") , date("Y")) -  filemtime($Files[$j][0])) , 8*24*60*60);	
	
	SortByDate($Files);	
	
	
$result = '<link href="http://www.escrime-info.com/gregxml/Greg/css/accordeon.css" rel="stylesheet"><div id="accordeon" class="accordeon"><ul>';
reset($Files);
$titreUl='aaa';
for ($j=count($Files)-1; $j >= count($Files)-100; $j--)
{  
	if($Files[$j][0]!=''){
		$indexIndiv=strrpos($Files[$j][1],"indiv");
		$indexEquipe=strrpos($Files[$j][1],"equipes");
		$indexFile=$indexIndiv+$indexEquipe;
		
		$etlTitre=substr($Files[$j][1],0, $indexFile);//du debut jusqu a indiv ou equipe 20180929Paris Lutetia indiv.xml->20180929Paris Lutetia
	  if(strpos($etlTitre,"[")>0){
		$etlTitre=substr($etlTitre,0,strpos($etlTitre,"["));
	  }
	  $temp = explode("/",$Files[$j][0]);
	  $lgdebuttitre=8;
	  $lgfintitre=strlen($temp[4]);
	  $etlTitreReduit= substr($temp[4], $lgdebuttitre, $lgfintitre) ;
	  $eltLigne='<ul><a class="gregodd" onclick="window.open(\'index.php?fichier='.$Files[$j][0].'&mode=Classement\'); return false;"> <span>'.$temp[2].'</span> : <span>'.$temp[3].' '.$etlTitreReduit.'</span></a> </ul>';
	  
	  if($titreUl!=$etlTitre and $titreUl!='aaa'){
		  $result = $result.'</div></li>';
	  }
	  if($titreUl!=$etlTitre ){
		  $titreUl=$etlTitre;
		  $result = $result.'<li><a href="javascript:void(0);"><p class="titre">'.$etlTitre.'</p></a>';
		  $result = $result.'<div>';
		  $result = $result.$eltLigne;
		  
	  }else{
		  $result = $result.$eltLigne;
	  }
	}
}
$result = $result.'</div>';
$result = $result.'</li></ul></div>';  
file_put_contents("./blocs/bloc_derniers_resultats_tree.html",$result);
return $result;
	
}
function Rafraichir_listes_derniers_resultats()
{
 // Rafraîchir le fichier, le sauver et l'envoyer
  
$Files = LoadFiles("./resultats/");
SortByDate($Files);
$result = '<table class="gregouter">';
reset($Files);
for ($j = count($Files) - 1; $j >= max(0, count($Files) - 100); $j--)
{
  if ($Files[$j][0] != '' and ((mktime(date("H") , date("i") , date("s") , date("m") , date("d") , date("Y")) -  filemtime($Files[$j][0])) < (8*24*60*60)))
  {
	  $temp = explode("/",$Files[$j][0]);
	  if (($j%2)==1) 
	  {
	  $result = $result.'<tr class="gregeven" onclick="window.open(\'index.php?fichier='.$Files[$j][0].'&mode=Classement\'); return false;"><td>'.substr($temp[4],6,2)."/".substr($temp[4],4,2).'</td><td>'.htmlspecialchars(substr($temp[4], 8, -4), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</td><td>'.$temp[2].'</td><td>'.$temp[3].'</td></tr>';
	  }
	  else
	  {
	  $result = $result.'<tr class="gregodd" onclick="window.open(\'index.php?fichier='.$Files[$j][0].'&mode=Classement\'); return false;"><td>'.substr($temp[4],6,2)."/".substr($temp[4],4,2).'</td><td>'.htmlspecialchars(substr($temp[4], 8, -4), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</td><td>'.$temp[2].'</td><td>'.$temp[3].'</td></tr>';
	  }
   }
}
$result = $result.'</table>';  
file_put_contents("./blocs/bloc_derniers_resultats.html",$result);
return $result;
}

function Rafraichir_listes_derniers_resultats_d()
{
 // Rafraîchir le fichier, le sauver et l'envoyer
  
$Files = LoadFiles("./resultats/");
SortByDate($Files);
$result = '<table class="gregouter">';
reset($Files);
for ($j=count($Files)-1; $j >= count($Files)-100; $j--)
{
  if ($Files[$j][0] != '' and ((mktime(date("H") , date("i") , date("s") , date("m") , date("d") , date("Y")) -  filemtime($Files[$j][0])) < (7*24*60*60)))
  {
	  $temp = explode("/",$Files[$j][0]);
	  if (($j%2)==1) 
	  {
	  $result = $result.'<tr class="gregeven" onclick="window.open(\'index.php?fichier='.$Files[$j][0].'&mode=Classement\'); return false;"><td>'.htmlspecialchars(substr($temp[4], 8, -4), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</td><td>'.$temp[2].'</td><td>'.$temp[3].'</td></tr>';
	  }
	  else
	  {
	  $result = $result.'<tr class="gregodd" onclick="window.open(\'index.php?fichier='.$Files[$j][0].'&mode=Classement\'); return false;"><td>'.htmlspecialchars(substr($temp[4], 8, -4), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</td><td>'.$temp[2].'</td><td>'.$temp[3].'</td></tr>';
	  }
   }
}
$result = $result.'</table>';  
file_put_contents("./blocs/bloc_derniers_resultats_d.html",$result);
return $result;
}

function str_remove_accents($str, $charset='utf-8')
{
    $str = htmlentities($str, ENT_QUOTES, $charset);
    
    $str = preg_replace('#\&([A-za-z])(?:acute|cedil|circ|grave|ring|tilde|uml)\;#', '\1', $str);
    $str = preg_replace('#\&([A-za-z]{2})(?:lig)\;#', '\1', $str); // pour les ligatures e.g. '&oelig;'
    $str = preg_replace('#\&[^;]+\;#', '', $str); // supprime les autres caractères
    
    return $str;
}

?>