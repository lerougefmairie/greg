<?php 
	include("fonctions.php");

		$Fnm = cheminResultats()."dixder.fic";
		$inF = fopen($Fnm,"r");
		
		while (!feof ($inF)) 
		{
			$line =fgets($inF, 4096);
			echo nl2br($line);
		}
		
		fclose($inF); 


?> 