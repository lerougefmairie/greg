<?php
/* test si la catégorie existe
    le crée si il existe pas 
    renvoie l'id
*/

require_once __DIR__ . '/outils.php';

function getIDCategorie($cate,$conn) {

    
    
    $res =0;
    
    
    $requete = "select id from categorie where libelle = ?";

    $stmt = $conn->prepare($requete);

    $stmt->bind_param("s", $cate);
    if (!$stmt->execute()) {
        //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }

    $id =0;

    $stmt -> store_result();

    $nb= $stmt->num_rows;
    if ($nb>0) {
        $stmt -> bind_result($id);
        $stmt -> fetch();
        $res = $id;
    }
    $stmt->close();
    

    if ($nb==0) {
        $requete = "insert into categorie (libelle) value (?)";
        $stmt = $conn->prepare($requete);
        $stmt->bind_param("s", $cate);
        if (!$stmt->execute()) {
            //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
        } else {
            
            $res=$stmt -> insert_id;
        }
        $stmt->close();
    }
    

    

   

     return $res;

 

    
}


function getIDArme($arme,$conn) {

    
    
    $res =0;
    
    
    $requete = "select id from armes where libelle = ?";

    $stmt = $conn->prepare($requete);

    $stmt->bind_param("s", $arme);
    if (!$stmt->execute()) {
        //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }

    $id =0;

    $stmt -> store_result();

    $nb= $stmt->num_rows;
    if ($nb>0) {
        $stmt -> bind_result($id);
        $stmt -> fetch();
        $res = $id;
    }
    $stmt->close();
    

    if ($nb==0) {
        $requete = "insert into armes (libelle) value (?)";
        $stmt = $conn->prepare($requete);
        $stmt->bind_param("s", $arme);
        if (!$stmt->execute()) {
            //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
        } else {
            
            $res=$stmt -> insert_id;
        }
        $stmt->close();
    }
    

    

   

     return $res;

 

    
}

function getIDSexe($sexe,$conn) {

    
    
    $res =0;
    
    if ($sexe=='D') {
        $sexe='F';
    }

    if ($sexe=='M') {
        $sexe='H';
    }
    
    $requete = "select id from sexe where libelle = ?";

    $stmt = $conn->prepare($requete);

    $stmt->bind_param("s", $sexe);
    if (!$stmt->execute()) {
        //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }

    $id =0;

    $stmt -> store_result();

    $nb= $stmt->num_rows;
    if ($nb>0) {
        $stmt -> bind_result($id);
        $stmt -> fetch();
        $res = $id;
    }
    $stmt->close();
    
    return $res;

 

    
}


function getIDDisciplineFromSTR($disc,$conn) {

    
    
    $res =0;

    


    
    $idcate = getIDCategorie(substr($disc,2),$conn);
    $idarme = getIDArme(substr($disc,0,1),$conn);
    $idsexe = getIDSexe(substr($disc,1,1),$conn);

    
    
    $requete = "select id from discipline where categorie = ? and sexe=? and armes=?";


    $stmt = $conn->prepare($requete);

    $stmt->bind_param("iii", $idcate,$idsexe,$idarme);
    if (!$stmt->execute()) {
       // echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }

    $id =0;

    $stmt -> store_result();

    $nb= $stmt->num_rows;
    if ($nb>0) {
        $stmt -> bind_result($id);
        $stmt -> fetch();
        $res = $id;
    }
    $stmt->close();


    if ($nb==0) {
        $requete = "insert into discipline (categorie,sexe,armes) value (?,?,?)";
        $stmt = $conn->prepare($requete);
        $stmt->bind_param("iii", $idcate,$idsexe,$idarme);
        if (!$stmt->execute()) {
           // echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
        } else {
            
            $res=$stmt -> insert_id;
        }
        $stmt->close();
    }
    
    return $res;

 

    
}




function getIDDiscipline($arme,$sexe,$cate,$conn) {

    
    
    $res =0;

    
    $idcate = getIDCategorie($cate,$conn);
    $idarme = getIDArme($arme,$conn);
    $idsexe = getIDSexe($sexe,$conn);

    
    
    $requete = "select id from discipline where categorie = ? and sexe=? and armes=?";


    $stmt = $conn->prepare($requete);

    $stmt->bind_param("iii", $idcate,$idsexe,$idarme);
    if (!$stmt->execute()) {
        //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    }

    $id =0;

    $stmt -> store_result();

    $nb= $stmt->num_rows;
    if ($nb>0) {
        $stmt -> bind_result($id);
        $stmt -> fetch();
        $res = $id;
    }
    $stmt->close();


    if ($nb==0) {
        $requete = "insert into discipline (categorie,sexe,armes) value (?,?,?)";
        $stmt = $conn->prepare($requete);
        $stmt->bind_param("iii", $idcate,$idsexe,$idarme);
        if (!$stmt->execute()) {
            //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
        } else {
            
            $res=$stmt -> insert_id;
        }
        $stmt->close();
    }
    
    return $res;

 

    
}


function getIDTireur($nom,$prenom,$naissance,$sexe,$conn) {
    $res =0;

    try {
        //$cle=creerCle($nom.$prenom.$naissance.$sexe);


        $nb=0;
        


        $clecourte=creerCle($nom.$prenom);
        $cle=creerClePersonne($nom,$prenom,$naissance);
        

        if ($naissance=='') {

            $requete = "select id from tireur where clecourte = ?";


            $stmt = $conn->prepare($requete);

            $stmt->bind_param("s", $clecourte);
            if (!$stmt->execute()) {
                //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
            }

            $id =0;

            $stmt -> store_result();

            $nb= $stmt->num_rows;
            if ($nb>0) {
                $stmt -> bind_result($id);
                $stmt -> fetch();
                $res = $id;
            }
            $stmt->close();
        } else {
            $requete = "select id from tireur where cle = ?";


            $stmt = $conn->prepare($requete);

            $stmt->bind_param("s", $cle);
            if (!$stmt->execute()) {
                //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
            }

            $id =0;

            $stmt -> store_result();

            $nb= $stmt->num_rows;
            if ($nb>0) {
                $stmt -> bind_result($id);
                $stmt -> fetch();
                $res = $id;
            }
            $stmt->close();
        }

        $idsexe = getIDSexe($sexe,$conn);

        if ($nb==0) {
            $requete = "insert into tireur (nom,prenom,naissance,sexe,cle,clecourte) value (?,?,?,?,?,?)";
            if ($stmt = $conn->prepare($requete)) {
                $stmt->bind_param("ssssss", $nom,$prenom,$naissance,$idsexe,$cle,$clecourte);
                if (!$stmt->execute()) {
                    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                } else {
                    
                    $res=$stmt -> insert_id;
                }
            } else {
               // echo "Execute failed: (" . $conn->errno . ") " . $conn->error;
            }
            $stmt->close();
        }

        if ($naissance=='') {
            $requete = "update tireur set clecourte=? where id=".$res;

            if ($stmt = $conn->prepare($requete)) {
                $stmt->bind_param("s", $clecourte);
                $stmt->execute();
                $stmt->close();
            } 
        } else {
            $requete = "update tireur set cle=?,naissance=? where id=".$res;
            if ($stmt = $conn->prepare($requete)) {
                $stmt->bind_param("ss", $cle,$naissance);
                $stmt->execute();
                $stmt->close();
            } 
        }
        $requete = "update tireur set miseAJourEpreuve=null,miseAJourPartie=null where id=".$res;
        if ($stmt = $conn->prepare($requete)) {
            $stmt->execute();
            $stmt->close();
        }




    } catch (Exception $e) {

    }
    
    return $res;

}


function getIDArbitre($nom, $prenom, $conn)
{
    $res = 0;
    try {
        $nb = 0;
        $clecourte = creerCle($nom . $prenom);
        $requete = "select id from arbitre where cle = ?";
        $stmt = $conn->prepare($requete);
        $stmt->bind_param("s", $clecourte);
        if (!$stmt->execute()) {
            //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
        }

        $id = 0;

        $stmt->store_result();

        $nb = $stmt->num_rows;
        if ($nb > 0) {
            $stmt->bind_result($id);
            $stmt->fetch();
            $res = $id;
        }
        $stmt->close();
        if ($nb == 0) {
            $requete = "insert into arbitre (nom,prenom,cle) value (?,?,?)";
            if ($stmt = $conn->prepare($requete)) {
                $stmt->bind_param("sss", $nom, $prenom, $clecourte);
                if (!$stmt->execute()) {
                    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                } else {

                    $res = $stmt->insert_id;
                }
            } else {
                // echo "Execute failed: (" . $conn->errno . ") " . $conn->error;
            }
            $stmt->close();
        }
    } catch (Exception $e) {
    }

    return $res;
}

?>