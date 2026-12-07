<?php

// La fonction d'exploration
function explore($homedir) {
    
    if (!is_dir($homedir)) return;
    $dir = openDir($homedir);
    if ($dir === false) return;

    while ($file = readDir($dir)) {
        if (($file!=".")&&($file!="..")) {
            // Est-ce que $file est un répertoire ?
            // Pour le savoir il suffit d'appeler is_dir()
            // mais attention n'oublions pas d'ajouter
            // le chemin au nom du fichier
            if (is_dir("$homedir/$file")) {
                // oui ? alors explorons-le
                // REM: On pourrait en plus l'afficher
                explore("$homedir/$file");
            } else {
                // sinon, c'est un fichier et on l'affiche
                $cheminComplet = $homedir."/".$file;
                $temp = explode("/",$cheminComplet);
                //echo "<OPTION>".$cheminComplet;
				
				echo "<li>";
				echo "<input type='radio'  name='myselect' value='".$cheminComplet."' /><span>".$temp[2]."&nbsp;&nbsp;".$temp[3]."&nbsp;&nbsp;".substr($temp[4],6,2).".".substr($temp[4],4,2).".".substr($temp[4],0,4)."&nbsp;&nbsp;".substr($temp[4],8,strlen(substr($temp[4],8))-4)."</span>";
				echo "</li>";
				
            }
        }
    }
    
    // C'est fini. On ferme !
    closeDir($dir);
}
?>

<HTML>
<HEAD>
<TITLE>Rechercher un fichier de résultats EnGarde</TITLE>

<!-- Load the javascript code -->
<link href="./css/stylesheet.css" rel="stylesheet" type="text/css" />
<SCRIPT TYPE="text/javascript" SRC="./js/filterlist.js"></SCRIPT>
<style>
ul{
list-style-type:none;
}
input[type="checkbox"] {
    width: 10px;
}
</style>
</HEAD>
<BODY>

<img src="./images/greg.png"/>
<H1>Rechercher un fichier de résultats EnGarde</H1>

<FORM NAME="myform" ACTION="" onsubmit="Cree_RegExp();return false">

<fieldset class="listefic">
					<legend>
						Fichiers trouv&eacute;s
					</legend>
					<img style="float:left;position:absolute;" src="./images/file-manager.png"/>
<br/><br/><br/><br/>
<div style="overflow-y: scroll; height:400px;">
<ul id="listCompet">

<?php
// Définition du chemin à explorer
$home = "./resultats";
// L'appel à la fonction
explore($home);
?>
</ul>
</div>
</fieldset>
<script type="text/javascript">
<!--
function afficher(){
	var radios = document.getElementsByName('myselect');
	var valeur;
	for(var i = 0; i < radios.length; i++){
	 if(radios[i].checked){
	 valeur = radios[i].value;
	 window.location.href = 'index.php?fichier='+valeur+'&mode=Classement';
	 
	 }
	}
	return false;
}
    function preg_replace (array_pattern, array_pattern_replace, my_string)  {
    var new_string = String (my_string);
        for (i=0; i<array_pattern.length; i++) {
            var reg_exp= RegExp(array_pattern[i], "gi");
            var val_to_replace = array_pattern_replace[i];
            new_string = new_string.replace (reg_exp, val_to_replace);
        }
        return new_string;
    }
function no_accent (my_string) {
        var new_string = "";
        var pattern_accent = new Array("é", "è", "ê", "ë", "ç", "à", "â", "ä", "î", "ï", "ù", "ô", "ó", "ö");
        var pattern_replace_accent = new Array("e", "e", "e", "e", "c", "a", "a", "a", "i", "i", "u", "o", "o", "o");
        if (my_string && my_string!= "") {
            new_string = preg_replace (pattern_accent, pattern_replace_accent, my_string);
        }
        return new_string;
    }

var myfilter = new filterlist(document.myform.myselect);

function Cree_RegExp()
{
  switch (document.myform.arme.value)
{
    case "0" : RE = '(F|E|S)'; break;
    case "F" : RE = 'F'; break;
    case "E" : RE = 'E'; break;       
    case "S" : RE = 'S'; break;
    default : RE = '(F|E|S)'; break;
}
  switch (document.myform.genre.value)
{
    case "0" : RE = RE+'(H|D|M)'; break;
    case "H" : RE = RE+'H'; break;
    case "D" : RE = RE+'D'; break;  
	case "M" : RE = RE+'M'; break; 	
    default : RE = RE+'(H|D|M)'; break;
}
var tabCat=['M5','M6','M7','M8','M9','M10','M11','M12','M13','M14','M15','M16','M17','M18','M19','M20','M23','S','VET',
'U5','U6','U7','U8','U9','U10','U11','U12','U13','U14','U15','U16','U17','U18','U19','U20','U23',
'V1','V2','V3','V4','V34','Po','Pu','B','M','C','J','V'];
	if(tabCat.indexOf(document.myform.categorie.value.toUpperCase())>0){
		switch (document.myform.categorie.value.toUpperCase())
		{		
			case "V1" :
			case "V2" :
			case "V3" :
			case "V" : RE = RE+'V'; break;    
			default : RE = RE+document.myform.categorie.value.toUpperCase(); break;
		}
	}else{	
		RE = RE+'('+tabCat.join('|')+')'; 
	}

	RE = RE+'/';

  switch (document.myform.niveau.value)
{
    case "0" : RE = RE+'(Z|L|CN|A|F|IE|X)'; break;
    case "Z" : RE = RE+'Z'; break;
    case "L" : RE = RE+'L'; break;   
    case "CN" : RE = RE+'CN'; break;
    case "A" : RE = RE+'A'; break;
    case "F" : RE = RE+'F'; break;
    case "IE" : RE = RE+'IE'; break;
    case "X" : RE = RE+'X'; break;
    default : RE = RE+'(Z|L|C|N|A|F|IE|X)'; break;
}
//DATE
RE = RE+'/'+'[0-9]{8}';

//lieu
if (document.myform.lieu.value != '')
{
RE = RE+no_accent(document.myform.lieu.value);
}
RE = RE+'(.*)';
//CAS VETERAN 1/2/3
switch (document.myform.categorie.value)
{
case "V1" :RE = RE+'V1'; break;    
case "V2" :RE = RE+'V2'; break;    
case "V3" :RE = RE+'V3'; break;    
default : break;
}

switch (document.myform.type.value)
{
case "I" :RE = RE+'indiv'; break;    
case "E" :RE = RE+'equipes'; break;    

default : break;
}

RE = RE+'(.*)';


var ulElt=document.getElementById("listCompet");
var regexp = new RegExp(RE,'i');
var liList=ulElt.getElementsByTagName('li');
for(i=0;i<liList.length;i++){
	var spanElt=liList[i].getElementsByTagName('span');
	var radioEltt=liList[i].getElementsByTagName('input');
	var texte=spanElt[0].textContent;
	var texte2=radioEltt[0].value;
		
	 if (regexp.test(texte) || regexp.test(texte2)) {
		
		liList[i].style.display = 'block';
	 }else{
		liList[i].style.display = 'none';
		
	 }
} 
}
//-->
</script>
				<fieldset class="participants">
					<legend>
						Trier les résultats
					</legend>
					<label for="arme">Arme</label>
					<select name="arme" onchange="javascript:Cree_RegExp();" >
						<option value="0">Toutes</option>
						<option value="F">Fleuret</option>
						<option value="E">Ep&eacute;e</option>
						<option value="S">Sabre</option>
					</select>
					<br/>
					<label for="genre">Genre</label>
					<select name="genre"  onchange="javascript:Cree_RegExp();">
						<option value="0">&nbsp;</option>
						<option value="H">Homme</option>
						<option value="D">Dame</option>
						<option value="M">Mixte</option>
					</select>
					<br/>
					<label for="categorie">Cat&eacute;gorie</label>
					<select name="categorie" id="categorie" onchange="javascript:Cree_RegExp();">
						<option value="0">Toutes</option>
						<option value="M5" >M5</option>
					<option value="M6">M6</option>
					<option value="M7">M7</option>
					<option value="M8">M8</option>
					<option value="M9">M9</option>
					<option value="M10">M10</option>
					<option value="M11">M11</option>
					<option value="M12">M12</option>
					<option value="M13">M13</option>
					<option value="M14">M14</option>
					<option value="M15">M15</option>
					<option value="M16">M16</option>
					<option value="M17">M17</option>
					<option value="M18">M18</option>
					<option value="M19">M19</option>
					<option value="M20">M20</option>
					<option value="M23">M23</option>
					<option value="S">S&eacute;nior</option>
					<option value="V">V&eacute;t&eacute;ran TC</option>
					<option value="V1">V&eacute;t&eacute;ran 1</option>
					<option value="V2">V&eacute;t&eacute;ran 2</option>
					<option value="V3">V&eacute;t&eacute;ran 3</option>
					<option value="V4">V&eacute;t&eacute;ran 4</option>
					<option value="V34">V&eacute;t&eacute;ran34</option>
					</select>
	
					<br/>
					<label for="niveau">Niveau</label>
					<select id="niveau" name="niveau" onchange="javascript:Cree_RegExp();">
					    <option value="0">Toutes</option>
						<option value="Z">Zone</option>
						<option value="L">CID / Ligue</option>
						<option value="CN">Elite / Circuit national</option>
						<option value="A">Coupe du monde</option>
						<option value="F">Ch. de France</option>
						<option value="IE">JO, Ch. du monde</option>
						<option value="X">Challenge / Autre</option>
					</select>
					<br/>
					<label for="Lieu">Lieu</label><input id="lieu" name="lieu" type="text" value=""/>
					<br/>
                     <label for="niveau">Type</label>
                    <select id="type" name="type" onchange="javascript:Cree_RegExp();">
                        <option value="0">Toutes</option>
                        <option value="I">Individuelle</option>
                        <option value="E">Equipes</option>
                        
                    </select>
					<br/>
					<input type="submit" class="button" style="margin-left:20px;width:auto;" value="Trier" name="Trier"/>
				</fieldset>
				
	<!--
Note: if you have a very large select list,
you should deactivate the real-time filtering
on the INPUT field below - remove the onKeyUp attribute.
-->
<a class="button" style="margin-left:20px;" onclick="history.back();">Retour</a>

<a class="button" style="margin-left:175px;" onclick="javascript:afficher()">Afficher</a>		
</FORM>

</BODY>
</HTML>
