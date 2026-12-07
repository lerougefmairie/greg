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
				echo "<OPTION VALUE=\"".$cheminComplet."\">".$temp[2]."&nbsp;&nbsp;".$temp[3]."&nbsp;&nbsp;".substr($temp[4],6,2).".".substr($temp[4],4,2).".".substr($temp[4],0,4)."&nbsp;&nbsp;".substr($temp[4],8,strlen(substr($temp[4],8))-4)."</OPTION>";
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

</HEAD>
<BODY>
<img src="./images/greg.png"/>
<H1>Rechercher un fichier de résultats EnGarde (Saisons précédentes)</H1>

<FORM NAME="myform" ACTION="" onsubmit="Cree_RegExp();return false">

<fieldset class="listefic">
					<legend>
						Fichiers trouv&eacute;s
					</legend>
					<img style="float:left;position:absolute;" src="./images/archives.png"/>
					<SELECT NAME="myselect" class="liste" SIZE=5 ondblclick="window.location = 'index.php?fichier='+document.myform.myselect.value+'&mode=Classement';">

<?php
// Définition du chemin à explorer
$home = "./archives_resultats";
// L'appel à la fonction
explore($home);
?>
</SELECT>
</fieldset>
<SCRIPT TYPE="text/javascript">
<!--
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
	case "E" : RE = 'E'; break;   	case "S" : RE = 'S'; break; 
	default : RE = '(F|E|S)'; break;
}
  switch (document.myform.genre.value)
{
	case "0" : RE = RE+'(H|D|M)'; break;
	case "H" : RE = RE+'H'; break; 
	case "D" : RE = RE+'D'; break;   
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
	case "0" : RE = RE+'(Z|L|CN|N1|N2|A|F|IE|X)'; break;
	case "Z" : RE = RE+'Z'; break; 
	case "L" : RE = RE+'L'; break;   
	case "CN" : RE = RE+'CN'; break;
    case "N1" : RE = RE+'N1'; break;
    case "N2" : RE = RE+'N2'; break;		
	case "A" : RE = RE+'A'; break; 
	case "F" : RE = RE+'F'; break; 
	case "IE" : RE = RE+'IE'; break; 
	case "X" : RE = RE+'X'; break; 
	default : RE = RE+'(Z|L|CN|N1|N2|A|F|IE|X)'; break;
}
if(document.myform.saison.value.length==4 && document.myform.saison2.value.length==4){
RE = RE+'/';
RE = RE+'(';
RE = RE+"("+document.myform.saison.value +"(09|10|11|12))";
RE = RE+'|';
RE = RE+"("+document.myform.saison2.value +"0[1-8]{1})";
RE = RE+')';
RE = RE+'[0-9]{2}';

}else{
RE = RE+'/'+'[0-9]{8}';
}


RE = RE+no_accent(document.myform.lieu.value);
//alert(RE);
myfilter.set_ignore_case(true);
myfilter.set(RE);
}
function calculSaison(){
if(document.myform.saison.value.length==4){
document.myform.saison2.value=parseInt(document.myform.saison.value)+1;
Cree_RegExp();
}
}
//-->
</SCRIPT>
				<fieldset class="participants">
					<legend>
						Trier les résultats
					</legend>
					<label for="arme">Arme</label>
					<select name="arme" onchange="javascript:Cree_RegExp();">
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
					<input id="categorie" name="categorie" type="text" onchange="Cree_RegExp();"/>
					<br/>
					<label for="niveau">Niveau</label>
					<select id="niveau" name="niveau" onchange="Cree_RegExp();">
					    <option value="0">Toutes</option>
						<option value="Z">Zone</option>
						<option value="L">Ligue</option>
						<option value="CN">Circuit national</option>
						<option value="N1">National 1</option>
						<option value="N2">National 2</option>
						<option value="A">Coupe du monde</option>
						<option value="F">Ch. de France</option>
						<option value="IE">JO, Ch. du monde</option>
						<option value="X">Autre</option>
					</select>
					<br/>
					<label for="saison">Saison</label>
					<input id="saison" name="saison" type="text" value="" onchange="calculSaison()" style="width:60px;"/> - <input id="saison2" readonly="true" name="saison2" type="text" value="" style="width:60px;"/>
					<br/>
					<label for="Lieu">Lieu</label>
					<input id="lieu" name="lieu" type="text" value=""/>
					<br/>
					
					<input type="submit" class="button" style="margin-left:20px;width:auto;" value="Trier" name="Trier"/>
					
				</fieldset>
				
	<!--
Note: if you have a very large select list,
you should deactivate the real-time filtering
on the INPUT field below - remove the onKeyUp attribute.
-->
<a class="button" style="margin-left:20px;" onclick="history.back();">Retour</a>

<a class="button" style="margin-left:175px;" onclick="javascript:window.location = 'index.php?fichier='+document.myform.myselect.value+'&mode=Classement';">Afficher</a>		
</FORM>

</BODY>
</HTML>
