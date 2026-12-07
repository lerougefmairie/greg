<?php 
    function str_without_accents($str, $charset='utf-8')
    {
        $str = htmlentities($str, ENT_NOQUOTES, $charset);
    
        $str = preg_replace('#&([A-za-z])(?:acute|cedil|caron|circ|grave|orn|ring|slash|th|tilde|uml);#', '\1', $str);
        $str = preg_replace('#&([A-za-z]{2})(?:lig);#', '\1', $str); // pour les ligatures e.g. '&oelig;'
        $str = preg_replace('#&[^;]+;#', '', $str); // supprime les autres caractères
    
        return preg_replace('#(.)\1+#', '$1',mb_strtolower($str));   // or add this : for uppercase :)
    }
    
    function nettoyerChaine($string) {
        //$string = str_replace(' ', '-', $string);
        //$string = preg_replace('[^A-Za-z0-9]', '', $string);
        $string =preg_replace("#[^a-zA-Z0-9]#", "", $string);
        /*return preg_replace('/pratique/-+/', '-', $string);*/
        return $string;
    }
    
    function creerCle($str) {
        return nettoyerChaine(str_without_accents($str));
    }
    function creerClePersonne($nom,$prenom,$date) {
        return nettoyerChaine(str_without_accents($nom)).nettoyerChaine(str_without_accents($prenom)).nettoyerChaine($date);
    }


    function TraiteDate($str) {
        if ($str=="") {
            return "";
        }
        return date("Y-m-d",strtotime($str));
    }

    function TraiteDateFichier($str) {
        return substr($str,0,4).'-'.substr($str,4,2).'-'.substr($str,6,2);
    }

    function GetKey() {
        require_once dirname(__DIR__, 2).'/config.php';
        if (!defined('GREG_JWT_SECRET') || GREG_JWT_SECRET === '')
            throw new RuntimeException('Configurer GREG_JWT_SECRET dans config.php.');
        return GREG_JWT_SECRET;
    }
?>