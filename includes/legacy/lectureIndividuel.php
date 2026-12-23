<?php
/* Lecture du fichier xml 
    - inscription de la compétition dans la base
    - inscription des tireurs
*/



function LieuFromNomFichier($fichier)
{
    //$pieces = explode("/", str_replace("\\", "/", str_replace(" ", "", $fichier)));
    $pieces = explode("/", str_replace("\\", "/", $fichier));
    $res = $pieces[count($pieces) - 1];
    $res = str_replace(".xml", "", $res);
    $res = str_replace(".cotcot", "", $res);
    $res = str_replace("indiv", "", $res);
    $res = str_replace("equipes", "", $res);
    $res = ltrim($res);
    $res = rtrim($res);
    $res = substr($res, 8);

    return $res;
}


function DateFromNomFichier($fichier)
{
    $pieces = explode("/", str_replace("\\", "/", str_replace(" ", "", $fichier)));
    $res = $pieces[count($pieces) - 1];
    $res = substr($res, 0, 8);


    return $res;
}






function CreerEpreuve($fichier, $xml, $conn, $equipe, $discipline, $niveau, $lieu, $date)
{
    $idepeuve = 0;
    try {
        $libelle = $xml['TitreLong'] != null ? $xml['TitreLong'] : '';

        //echo $libelle.'<br/>';



        $cle = creerCle($xml->getName() . $discipline . $date . $lieu . $libelle);

        // je cherche si l'éprueve existe 




        $requete = "select id from epreuve where remote_id = ?";



        // $stmt = $conn->prepare($requete);

        if ($stmt = $conn->prepare($requete)) {


            $stmt->bind_param("s", $cle);
            if (!$stmt->execute()) {
                //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
            }



            $stmt->store_result();

            $nb = $stmt->num_rows;
            if ($nb > 0) {
                $stmt->bind_result($idepeuve);
                $stmt->fetch();
            }
            $stmt->close();

            $idDicipline =  getIDDisciplineFromSTR($discipline, $conn);
            if ($idDicipline == 0) {
                $idDicipline = getIDDiscipline($xml['Arme'], $xml['Sexe'], $xml['Categorie'], $conn);
            }
            $date = TraiteDateFichier($date);

            $rawData = $xml->asXml();

            // je crée l'épreuve si elle existe pas
            if ($idepeuve == 0) {

                

               

                $requete = "insert into epreuve (date,lieu,remote_id,discipline,donnees,libelle,nomfichier,equipe,niveau,modification) value (?,?,?,?,?,?,?,?,?,now())";

                //$date = TraiteDate($xml['Date']);

               




                if ($stmt = $conn->prepare($requete)) {
                    $stmt->bind_param("sssssssis", $date, $lieu, $cle, $idDicipline, $rawData, $libelle, $fichier, $equipe, $niveau);
                    if (!$stmt->execute()) {
                        //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                        EnregistreErreur($conn, $fichier, $stmt->error);
                    } else {

                        $idepeuve = $stmt->insert_id;
                    }
                    $stmt->close();
                } else {
                    //echo "Execute failed: (" . $conn->errno . ") " . $conn->error;
                }
            } else {
                
                    $requete = "update epreuve set lieu=?,libelle=?,discipline=?,niveau=?,donnees=?,modification=now() where id=?";
                    //$requete = "update epreuve set libelle=? where id=?";
                    if ($stmt = $conn->prepare($requete)) {
                        $stmt->bind_param("ssissi",  $lieu, $libelle, $idDicipline, $niveau,$rawData, $idepeuve);
                        //$stmt->bind_param("si",   $libelle, $idepeuve);
                        $stmt->execute();
                        //$stmt->close();
                    }
               
            }
        } else {
            //echo "Execute failed: (" . $conn->errno . ") " . $conn->error;
        }
    } catch (Exception $e) {
        //echo 'Exception reçue : ',  $e->getMessage(), "\n";
        EnregistreErreur($conn, $fichier, $e->getMessage());
    }
    return $idepeuve;
}



function MAJEpreuve($idepreuve, $conn)
{

  /*  $requete = "delete from partie where epreuve=" . $idepreuve;
    $res = $conn->query($requete);
    $requete = "delete from participant where epreuve=" . $idepreuve;
    $res = $conn->query($requete);*/
    $requete = "SELECT donnees,nomfichier,equipe,niveau,discipline,lieu,date FROM epreuve where id=" . $idepreuve;


    $result = $conn->query($requete);
    $row = $result->fetch_assoc();
    $xml = new SimpleXMLElement($row["donnees"]);
    if ($row["equipe"]) {
        TraiteEpreuveEquipe($idepreuve, $row["nomfichier"], $xml, $conn);
        TraiteArbitres($idepreuve, $row["nomfichier"], $xml, $conn);
        EnregistreMatchsEquipe($conn, $idepreuve);
    } else {
        TraiteEpreuveIndiv($idepreuve, $row["nomfichier"], $xml, $conn);
        TraiteArbitres($idepreuve, $row["nomfichier"], $xml, $conn);
        EnregistreMatchsIndividuel($conn, $idepreuve);
    }
}

function MAJEpreuveArbitre($idepreuve, $conn)
{
    $requete = "SELECT donnees,nomfichier,equipe,niveau,discipline,lieu,date FROM epreuve where id=" . $idepreuve;


    $result = $conn->query($requete);
    $row = $result->fetch_assoc();
    $xml = new SimpleXMLElement($row["donnees"]);
    if ($row["equipe"]) {
 //       TraiteEpreuveEquipe($idepreuve, $row["nomfichier"], $xml, $conn);
        TraiteArbitres($idepreuve, $row["nomfichier"], $xml, $conn);
        EnregistreMatchsEquipe($conn, $idepreuve);
    } else {
 //       TraiteEpreuveIndiv($idepreuve, $row["nomfichier"], $xml, $conn);
        TraiteArbitres($idepreuve, $row["nomfichier"], $xml, $conn);
        EnregistreMatchsIndividuel($conn, $idepreuve);
    }
}




function EnregitreEpreuveIndiv($fichier, $xml, $conn, $disc, $niveau, $lieu, $date)
{

    //echo 'EnregitreEpreuveIndiv '.$fichier.'<br/>';
    $idepeuve = CreerEpreuve($fichier, $xml, $conn, 0, $disc, $niveau, $lieu, $date);
    TraiteEpreuveIndiv($idepeuve, $fichier, $xml, $conn);
    TraiteArbitres($idepeuve, $fichier, $xml, $conn);
    EnregistreMatchsIndividuel($conn, $idepeuve);
    return $idepeuve;
}


function TraiteEpreuveIndiv($idepeuve, $fichier, $xml, $conn)
{
    if ($idepeuve > 0) {
        $conn->query('DELETE FROM participant where epreuve=' . $idepeuve);
        $conn->query('DELETE FROM epreuvearbitre where epreuve=' . $idepeuve);
        /// je cree les tireurs et je les met dans la table participant
        //print_r($xml->Tireurs);
        foreach ($xml->Tireurs->Tireur as $tireur) {

            try {
                $nom = $tireur['Nom'];
                $prenom = $tireur['Prenom'];
                $naissance = TraiteDate($tireur['DateNaissance']);
                $nation = $tireur['Nation'] != null ? $tireur['Nation'] : '';
                $sexe = $tireur['Sexe'];
                $club = $tireur['Club'] != null ? $tireur['Club'] : '';
                $Classement = $tireur['Classement'] != null ? $tireur['Classement'] : '10000';
                $ref = $tireur['ID'] != null ? $tireur['ID'] : '10000'; //$tireur['ID'];



                $idtireur = getIDTireur($nom, $prenom, $naissance, $sexe, $conn);

                /* echo $ref. " = ".$idtireur;
                echo "<br/>";*/

                $requete = "insert into participant (epreuve,tireur,classement,nom,prenom,club,pays,naissance,REF,equipe) value (?,?,?,?,?,?,?,?,?,0)";
                $stmt2 = $conn->prepare($requete);
                $stmt2->bind_param("iisssssss", $idepeuve, $idtireur, $Classement, $nom, $prenom, $club, $nation, $naissance, $ref);
                if (!$stmt2->execute()) {
                    // echo "Execute failed: (" . $stmt2->errno . ") " . $stmt2->error;
                    EnregistreErreur($conn, $fichier, $stmt2->error);
                } else {

                    $idparticant = $stmt2->insert_id;
                }
                $stmt2->close();
            } catch (Exception $e) {
                EnregistreErreur($conn, $fichier, $e->getMessage());
            }
        }

        //// enregistrement des arbitres
       
        

    }
}

function TraiteArbitres($idepeuve, $fichier, $xml, $conn) {
    if ($xml->Arbitres!=null && $xml->Arbitres->Arbitre!=null) {
        foreach ($xml->Arbitres->Arbitre as $arbitre) {
            try {
                $nom = $arbitre['Nom'];
                $prenom = $arbitre['Prenom'];
                $naissance = TraiteDate($arbitre['DateNaissance']);
                $nation = $arbitre['Nation'] != null ? $arbitre['Nation'] : '';
                $sexe = $arbitre['Sexe']!= null ?$arbitre['Sexe'] : '';
                $club = $arbitre['Club'] != null ? $arbitre['Club'] : '';
                $Categorie = $arbitre['Categorie'] != null ? $arbitre['Categorie'] : '';
                $ref = $arbitre['ID'] != null ? $arbitre['ID'] : '10000'; //$tireur['ID'];



                $idarbitre = getIDArbitre($nom, $prenom, $conn);

                /* echo $ref. " = ".$idtireur;
                echo "<br/>";*/

                $requete = "insert into epreuvearbitre (epreuve,arbitre,categorie,REF) value (?,?,?,?)";
                $stmt2 = $conn->prepare($requete);
                $stmt2->bind_param("iiss", $idepeuve, $idarbitre, $Categorie, $ref);
                if (!$stmt2->execute()) {
                    // echo "Execute failed: (" . $stmt2->errno . ") " . $stmt2->error;
                    EnregistreErreur($conn, $fichier, $stmt2->error);
                } else {

                   // $idparticant = $stmt2->insert_id;
                }
                $stmt2->close();
            } catch (Exception $e) {
                EnregistreErreur($conn, $fichier, $e->getMessage());
            }
        }
    }
}



function EnregitreEpreuveEquipe($fichier, $xml, $conn, $disc, $niveau, $lieu, $date)
{
    $idepeuve = CreerEpreuve($fichier, $xml, $conn, 1, $disc, $niveau, $lieu, $date);

    TraiteEpreuveEquipe($idepeuve, $fichier, $xml, $conn);
    TraiteArbitres($idepeuve, $fichier, $xml, $conn);
    EnregistreMatchsEquipe($conn, $idepeuve);
    return $idepeuve;
}


function TraiteEpreuveEquipe($idepeuve, $fichier, $xml, $conn)
{
    if ($idepeuve > 0) {
        $conn->query('DELETE FROM participant where epreuve=' . $idepeuve);
        $conn->query('DELETE FROM equipe where epreuve=' . $idepeuve);
        $conn->query('DELETE FROM epreuvearbitre where epreuve=' . $idepeuve);


        foreach ($xml->Equipes->Equipe as $equipe) {
            $nomeq = $equipe['Nom'];
            $clubeq = $equipe['Club'] != null ? $equipe['Club'] : '';
            $nationeq = $equipe['Nation'] != null ? $equipe['Nation'] : '';
            $Classement = $equipe['Classement'] != null ? $equipe['Classement'] : '10000';
            $refeq = $equipe['ID'] != null ? $equipe['ID'] : '10000';
            $idequipe = 0;

            $requeteEQ = "insert into equipe (epreuve,nom,classement,club,pays,REF) value (?,?,?,?,?,?)";
            $stmtEQ = $conn->prepare($requeteEQ);

            $stmtEQ->bind_param("isisss", $idepeuve, $nomeq, $Classement, $clubeq, $nationeq, $refeq);
            if (!$stmtEQ->execute()) {
                EnregistreErreur($conn, $fichier, $stmtEQ->error);
            } else {

                $idequipe = $stmtEQ->insert_id;
            }
            if ($idequipe > 0) {
                /// je cree les tireurs et je les met dans la table participant

                foreach ($equipe->Tireur as $tireur) {

                    $nom = $tireur['Nom'];
                    $prenom = $tireur['Prenom'];
                    $naissance = TraiteDate($tireur['DateNaissance']);
                    $nation = $tireur['Nation'] != null ? $tireur['Nation'] : '';
                    $sexe = $tireur['Sexe'];
                    $club = $tireur['Club'] != null ? $tireur['Club'] : '';
                    $ref = $tireur['ID'] != null ? $tireur['ID'] : '10000'; //$tireur['ID'];


                    $idtireur = getIDTireur($nom, $prenom, $naissance, $sexe, $conn);

                    if ($idtireur != 0) {
                        $requete = "insert into participant (epreuve,tireur,classement,nom,prenom,club,pays,naissance,REF,equipe) value (?,?,?,?,?,?,?,?,?,?)";
                        if ($stmt2 = $conn->prepare($requete)) {
                            $stmt2->bind_param("iisssssssi", $idepeuve, $idtireur, $Classement, $nom, $prenom, $club, $nation, $naissance, $ref, $idequipe);
                            if (!$stmt2->execute()) {
                                EnregistreErreur($conn, $fichier, $stmt2->error);
                            } else {

                                $idparticant = $stmt2->insert_id;
                            }
                            $stmt2->close();
                        } else {
                            //echo "Execute failed: (" . $conn->errno . ") " . $conn->error;
                        }
                    }
                }
            }
        }
        
    }
}




function EnregistreErreur($conn, $fichier, $strerr)
{
    $requete = "insert into erreur (fichier,erreur) value (?,?)";

    if ($stmt = $conn->prepare($requete)) {
        $stmt->bind_param("ss", $fichier, $strerr);
        if (!$stmt->execute()) {
            //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
        } else {
        }
        $stmt->close();
    } else {
        //echo "Execute failed: (" . $conn->errno . ") " . $conn->error;
    }
}

function EnregistreMatchsIndividuel($conn, $idepreuve)
{

    $sql = "DELETE FROM matchsintegres where epreuve=" . $idepreuve;
    $conn->query($sql);

    $sql = "insert into matchsintegres (epreuve) value (" . $idepreuve . ")";
    $conn->query($sql);

    $sql = "delete from partiearbitre where partie in (SELECT id FROM partie where epreuve=" . $idepreuve.")";
    $conn->query($sql);

    $sql = "delete from partie where epreuve = " . $idepreuve;
    $conn->query($sql);

    

    $participants = array();
    $sql = "select * from participant where epreuve= " . $idepreuve;
    $result  = $conn->query($sql);



    


    if ($result->num_rows > 0) {
        // output data of each row
        while ($row = $result->fetch_assoc()) {
            $participants[$row['REF']] = $row['tireur'];
        }

        $arbitres = array();
        $sql = "select * from epreuvearbitre where epreuve= " . $idepreuve;
        $result  = $conn->query($sql);
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $arbitres[$row['REF']] = $row['arbitre'];
            }
        }



        $sql = "select donnees from epreuve where id = " . $idepreuve;
        $result = $conn->query($sql);
        $row = $result->fetch_assoc();


        //  print_r ($participants);


        $xml = new SimpleXMLElement($row["donnees"]);

        /// gestion des matchs de poules
        $res = $xml->xpath("//Poule/Match/parent::*");

        foreach ($res as $poule) {
            $idpoule=$poule['ID'];

            try {

                foreach ($poule->Match as $match) {


                    $id  = $match['ID'];
                    if ($match->Tireur->count() == 2) {
                        $ref1 = intval($match->Tireur[0]['REF']);
                        $score1 = $match->Tireur[0]['Score'];
                        $ref2 = intval($match->Tireur[1]['REF']);
                        $score2 = $match->Tireur[1]['Score'];
                        $chemin = $idpoule.'.'.$id;

                        if ($ref1 > 0 && $ref2 > 0 && array_key_exists($ref1, $participants) && array_key_exists($ref2, $participants) && $score1!=null && $score2!=null) {
                            $tireur1 = $participants[$ref1];
                            $tireur2 = $participants[$ref2];
                            $vaiqueur = $tireur2;
                            $equipe = 0;
                            $istableau = 0;
                            if ($match->Tireur[0]['Statut'] == 'V') {
                                $vaiqueur = $tireur1;
                            }

                            $sql = "insert into partie (epreuve,chemin,tireur1,score1,tireur2,score2,vainqueur,equipe,tableau) VALUES (" . $idepreuve . ",'" . $chemin . "'," . $tireur1 . "," . $score1 . "," . $tireur2 . "," . $score2 . "," . $vaiqueur . "," . $equipe . ",".$istableau.")";
                            $stmt = $conn->prepare($sql);
                            $stmt->execute();
                            $idmatch = $stmt -> insert_id;
                            $stmt->close();
                            $sql = "delete from partiearbitre where partie = " . $idmatch;
                            $conn->query($sql);
                            
                            foreach ($poule->Arbitre as $arbitre)  {
                                $ref1 = intval($arbitre['REF']);
                                $idarbitre = $arbitres[$ref1];
                                $role = $arbitre["Role"]!=null?$arbitre["Role"]:"";
                                $sql = "insert into partiearbitre (partie,arbitre,role) VALUES (" . $idmatch . "," . $idarbitre .",'".$role."') ON DUPLICATE KEY UPDATE role='".$role."'";
                                $result  = $conn->query($sql);

                            }
                            /// insertion des arbitres
                             
                            //$conn->query($sql);
                        }
                    }
                }
            } catch (Exception $e) {
                echo($e);
            }
        }

        $res = $xml->xpath("//Tableau/Match/parent::*");

        foreach ($res as $tableau) {
            $idtableau=$tableau['ID'];

            try {

                foreach ($tableau->Match as $match) {


                    $id  = $match['ID'];
                    if ($match->Tireur->count() == 2) {
                        $ref1 = intval($match->Tireur[0]['REF']);
                        $score1 = $match->Tireur[0]['Score'];
                        $ref2 = intval($match->Tireur[1]['REF']);
                        $score2 = $match->Tireur[1]['Score'];
                        $chemin = $idtableau.'.'.$id;

                        if ($ref1 > 0 && $ref2 > 0 && array_key_exists($ref1, $participants) && array_key_exists($ref2, $participants)  && $score1!=null && $score2!=null) {
                            $tireur1 = $participants[$ref1];
                            $tireur2 = $participants[$ref2];
                            $vaiqueur = $tireur2;
                            $equipe = 0;
                            $istableau = 1;

                            if ($match->Tireur[0]['Statut'] == 'V') {
                                $vaiqueur = $tireur1;
                            }

                            $sql = "insert into partie (epreuve,chemin,tireur1,score1,tireur2,score2,vainqueur,equipe,tableau) VALUES (" . $idepreuve . ",'" . $chemin . "'," . $tireur1 . "," . $score1 . "," . $tireur2 . "," . $score2 . "," . $vaiqueur . "," . $equipe . ",".$istableau.")";
                            $stmt = $conn->prepare($sql);
                            $stmt->execute();
                            $idmatch = $stmt -> insert_id;
                            $stmt->close();
                            $sql = "delete from partiearbitre where partie = " . $idmatch;
                            $conn->query($sql);
                            
                            foreach ($match->Arbitre as $arbitre)  {
                                $ref1 = intval($arbitre['REF']);
                                $idarbitre = $arbitres[$ref1];
                                $role = $arbitre["Role"]!=null?$arbitre["Role"]:"";
                                $sql = "insert into partiearbitre (partie,arbitre,role) VALUES (" . $idmatch . "," . $idarbitre .",'".$role."') ON DUPLICATE KEY UPDATE role='".$role."'";
                                $result  = $conn->query($sql);

                            }
                            /// insertion des arbitres
                             
                            //$conn->query($sql);
                        }
                    }
                }
            } catch (Exception $e) {
                //EnregistreErreur($conn,$fichier,$e->getMessage());
            }
        }

    }
}


function EnregistreMatchsEquipe($conn, $idepreuve)
{

    $sql = "DELETE FROM matchsintegres where epreuve=" . $idepreuve;
    $conn->query($sql);

    $sql = "insert into matchsintegres (epreuve) value (" . $idepreuve . ")";
    $conn->query($sql);


    $sql = "delete from partiearbitre where partie in (SELECT id FROM partie where epreuve=" . $idepreuve.")";
    $conn->query($sql);

    $sql = "delete from assaut where epreuve = " . $idepreuve;
    $conn->query($sql);

    $sql = "delete from partie where epreuve = " . $idepreuve;
    $conn->query($sql);


    $participants = array();
    $sql = "select * from participant where epreuve= " . $idepreuve;
    $result  = $conn->query($sql);

    if ($result->num_rows > 0) {
        // output data of each row
        while ($row = $result->fetch_assoc()) {
            $participants[$row['REF']] = $row['tireur'];
        }
    }



    $equipes = array();
    $sql = "select * from equipe where epreuve= " . $idepreuve;
    $result  = $conn->query($sql);





    if ($result->num_rows > 0) {
        // output data of each row
        while ($row = $result->fetch_assoc()) {
            $equipes[$row['REF']] = $row['id'];
        }

        $arbitres = array();
        $sql = "select * from epreuvearbitre where epreuve= " . $idepreuve;
        $result  = $conn->query($sql);
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $arbitres[$row['REF']] = $row['arbitre'];
            }
        }
        //print_r($equipes);





        $sql = "select donnees from epreuve where id = " . $idepreuve;
        $result = $conn->query($sql);
        $row = $result->fetch_assoc();


        //  print_r ($participants);


        $xml = new SimpleXMLElement($row["donnees"]);

        $res = $xml->xpath("//Poule/Match/parent::*");


        foreach ($res as $poule) {
            $idpoule=$poule['ID'];
            try {
                foreach ($poule->Match as $match) {
                    $id  = $match['ID'];
                    if ($match->Equipe->count() == 2) {
                        $ref1 = intval($match->Equipe[0]['REF']);
                        $score1 = $match->Equipe[0]['Score'];
                        $ref2 = intval($match->Equipe[1]['REF']);
                        $score2 = $match->Equipe[1]['Score'];
                        $chemin = $idpoule.'.'.$id;
                        if ($ref1 > 0 && $ref2 > 0 && array_key_exists($ref1, $equipes) && array_key_exists($ref2, $equipes)   && $score1!=null && $score2!=null) {

                            $tireur1 = $equipes[$ref1];
                            $tireur2 = $equipes[$ref2];
                            $vaiqueur = $tireur2;
                            $equipe = 1;
                            $istableau = 0;
                            if ($match->Tireur[0]['Statut'] == 'V') {
                                $vaiqueur = $tireur1;
                            }
                            $sql = "insert into partie (epreuve,chemin,tireur1,score1,tireur2,score2,vainqueur,equipe,tableau) VALUES (" . $idepreuve . ",'" . $chemin . "'," . $tireur1 . "," . $score1 . "," . $tireur2 . "," . $score2 . "," . $vaiqueur . "," . $equipe  . ",".$istableau.")";

                            $conn->query($sql);

                            $idpartie = $conn->insert_id;

                            $sql = "delete from partiearbitre where partie = " . $idpartie;
                            $conn->query($sql);
                            
                            foreach ($poule->Arbitre as $arbitre)  {
                                $ref1 = intval($arbitre['REF']);
                                $idarbitre = $arbitres[$ref1];
                                $role = $arbitre["Role"]!=null?$arbitre["Role"]:"";
                                $sql = "insert into partiearbitre (partie,arbitre,role) VALUES (" . $idpartie . "," . $idarbitre .",'".$role."') ON DUPLICATE KEY UPDATE role='".$role."'";
                                $result  = $conn->query($sql);
                            }


                            if ($match->Assaut->count() > 0) {
                                $prev1 = 0;
                                $prev2 = 0;

                                foreach ($match->Assaut as $assaut) {

                                    try {
                                        $id  = $assaut['ID'];
                                        if ($assaut->Tireur->count() == 2) {
                                            $ref1 = intval($assaut->Tireur[0]['REF']);
                                            $sc1 = $assaut->Tireur[0]['Score'];
                                            $ref2 = intval($assaut->Tireur[1]['REF']);
                                            $sc2 = $assaut->Tireur[1]['Score'];
                                            $chemin = '';

                                            if ($ref1 > 0 && $ref2 > 0 && array_key_exists($ref1, $participants) && array_key_exists($ref2, $participants) && $sc1!=null && $sc2!=null) {
                                                $tireur1 = $participants[$ref1];
                                                $tireur2 = $participants[$ref2];
                                                $vaiqueur = $tireur2;


                                                $score1 = $sc1 - $prev1;
                                                $score2 = $sc2 - $prev2;
                                                $prev1 = $sc1;
                                                $prev2 = $sc2;


                                                if ($score1 >= $score2) {
                                                    $vaiqueur = $tireur1;
                                                }
                                                $sql = "insert into assaut (epreuve,partie,chemin,tireur1,score1,tireur2,score2,vainqueur) VALUES (" . $idepreuve . "," . $idpartie . ",'" . $chemin . "'," . $tireur1 . "," . $score1 . "," . $tireur2 . "," . $score2 . "," . $vaiqueur . ")";
                                                /*echo($sql);
                                                    echo '<br/>';*/
                                                $conn->query($sql);
                                            }
                                        }
                                    } catch (Exception $e) {
                                        // echo($e);
                                        //EnregistreErreur($conn,$fichier,$e->getMessage());
                                    }
                                }
                            }
                        }
                    }
                }
            } catch (Exception $e) {
                //EnregistreErreur($conn,$fichier,$e->getMessage());
            }
        }


        $res = $xml->xpath("//Tableau/Match/parent::*");


        foreach ($res as $tableau) {
            $idtableau=$tableau['ID'];
            try {
                foreach ($tableau->Match as $match) {
                    $id  = $match['ID'];
                    if ($match->Equipe->count() == 2) {
                        $ref1 = intval($match->Equipe[0]['REF']);
                        $score1 = $match->Equipe[0]['Score'];
                        $ref2 = intval($match->Equipe[1]['REF']);
                        $score2 = $match->Equipe[1]['Score'];
                        $chemin = $idtableau.'.'.$id;
                        if ($ref1 > 0 && $ref2 > 0 && array_key_exists($ref1, $equipes) && array_key_exists($ref2, $equipes)   && $score1!=null && $score2!=null) {

                            $tireur1 = $equipes[$ref1];
                            $tireur2 = $equipes[$ref2];
                            $vaiqueur = $tireur2;
                            $equipe = 1;
                            $istableau = 1;
                            if ($match->Tireur[0]['Statut'] == 'V') {
                                $vaiqueur = $tireur1;
                            }
                            $sql = "insert into partie (epreuve,chemin,tireur1,score1,tireur2,score2,vainqueur,equipe,tableau) VALUES (" . $idepreuve . ",'" . $chemin . "'," . $tireur1 . "," . $score1 . "," . $tireur2 . "," . $score2 . "," . $vaiqueur . "," . $equipe  . ",".$istableau.")";

                            $conn->query($sql);

                            $idpartie = $conn->insert_id;

                            $sql = "delete from partiearbitre where partie = " . $idpartie;
                            $conn->query($sql);
                            
                            foreach ($match->Arbitre as $arbitre)  {
                                $ref1 = intval($arbitre['REF']);
                                $idarbitre = $arbitres[$ref1];
                                $role = $arbitre["Role"]!=null?$arbitre["Role"]:"";
                                $sql = "insert into partiearbitre (partie,arbitre,role) VALUES (" . $idpartie . "," . $idarbitre .",'".$role."') ON DUPLICATE KEY UPDATE role='".$role."'";
                                $result  = $conn->query($sql);

                            }


                            if ($match->Assaut->count() > 0) {
                                $prev1 = 0;
                                $prev2 = 0;

                                foreach ($match->Assaut as $assaut) {

                                    try {
                                        $id  = $assaut['ID'];
                                        if ($assaut->Tireur->count() == 2) {
                                            $ref1 = intval($assaut->Tireur[0]['REF']);
                                            $sc1 = $assaut->Tireur[0]['Score'];
                                            $ref2 = intval($assaut->Tireur[1]['REF']);
                                            $sc2 = $assaut->Tireur[1]['Score'];
                                            $chemin = '';

                                            if ($ref1 > 0 && $ref2 > 0 && array_key_exists($ref1, $participants) && array_key_exists($ref2, $participants) && $sc1!=null && $sc2!=null) {
                                                $tireur1 = $participants[$ref1];
                                                $tireur2 = $participants[$ref2];
                                                $vaiqueur = $tireur2;


                                                $score1 = $sc1 - $prev1;
                                                $score2 = $sc2 - $prev2;
                                                $prev1 = $sc1;
                                                $prev2 = $sc2;


                                                if ($score1 >= $score2) {
                                                    $vaiqueur = $tireur1;
                                                }
                                                $sql = "insert into assaut (epreuve,partie,chemin,tireur1,score1,tireur2,score2,vainqueur) VALUES (" . $idepreuve . "," . $idpartie . ",'" . $chemin . "'," . $tireur1 . "," . $score1 . "," . $tireur2 . "," . $score2 . "," . $vaiqueur . ")";
                                                /*echo($sql);
                                                    echo '<br/>';*/
                                                $conn->query($sql);
                                            }
                                        }
                                    } catch (Exception $e) {
                                        // echo($e);
                                        //EnregistreErreur($conn,$fichier,$e->getMessage());
                                    }
                                }
                            }
                        }
                    }
                }
            } catch (Exception $e) {
                //EnregistreErreur($conn,$fichier,$e->getMessage());
            }
        }


    }
}

function CreerEpreuve2($fichier, $xml, $conn, $libelle, $equipe, $discipline, $niveau, $lieu, $date)
{
    $idepeuve = 0;
    try {


        $cle = creerCle($xml->getName() . $discipline . $date . $lieu . $libelle);

        $requete = "select id from epreuve where remote_id = ?";
        if ($stmt = $conn->prepare($requete)) {


            $stmt->bind_param("s", $cle);
            if (!$stmt->execute()) {
                //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
            }



            $stmt->store_result();

            $nb = $stmt->num_rows;
            if ($nb > 0) {
                $stmt->bind_result($idepeuve);
                $stmt->fetch();
            } else {
                $idepeuve = 0;
            }
            //$stmt->close();
        }
        // je crée l'épreuve si elle existe pas
        if ($idepeuve == 0) {




            $requete = "insert into epreuve (date,lieu,remote_id,discipline,donnees,libelle,nomfichier,equipe,niveau,modification) value (?,?,?,?,?,?,?,?,?,now())";

            //$date = TraiteDate($xml['Date']);

            //$date = TraiteDateFichier($date);

            $rawData = $xml->asXml();




            if ($stmt = $conn->prepare($requete)) {
                $stmt->bind_param("sssssssis", $date, $lieu, $cle, $discipline, $rawData, $libelle, $fichier, $equipe, $niveau);
                if (!$stmt->execute()) {
                    //echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                    EnregistreErreur($conn, $fichier, $stmt->error);
                } else {

                    $idepeuve = $stmt->insert_id;
                }
                //$stmt->close();
            } else {
                //echo "Execute failed: (" . $conn->errno . ") " . $conn->error;
            }
        }
    } catch (Exception $e) {
        //echo 'Exception reçue : ',  $e->getMessage(), "\n";
        EnregistreErreur($conn, $fichier, $e->getMessage());
    }
    return $idepeuve;
}



function modifierEpreuve($idepeuve, $libelle, $lieu, $categorie, $armes, $sexe, $niveau, $fichier, $equipe, $xml, $conn)
{
    

    // recherche de la discipline
    $requete = "SELECT id FROM discipline where categorie=" . $categorie . " and sexe=" . $sexe . " and armes=" . $armes;
    $result = $conn->query($requete);

    $row = $result->fetch_assoc();

    $discipline = $row["id"];

    $rawData = $xml->asXml();

    if ($idepeuve > 0) {
        $requete = "update epreuve set lieu=?,libelle=?,discipline=?,niveau=?,donnees=?,modification=now() where id=?";
        //$requete = "update epreuve set libelle=? where id=?";
        if ($stmt = $conn->prepare($requete)) {
            $stmt->bind_param("ssissi",  $lieu, $libelle, $discipline, $niveau,$rawData, $idepeuve);
            //$stmt->bind_param("si",   $libelle, $idepeuve);
            $stmt->execute();
            //$stmt->close();
        }
    } else {
        $date = TraiteDate($xml["Date"]);
        $idepeuve = CreerEpreuve2($fichier, $xml, $conn, $libelle, $equipe, $discipline, $niveau, $lieu, $date);
    }

  /*  if ($equipe == false) {
        TraiteEpreuveIndiv($idepeuve, $fichier, $xml, $conn);
        TraiteArbitres($idepeuve, $fichier, $xml, $conn);
        EnregistreMatchsIndividuel($conn, $idepeuve);
    } else {
        TraiteEpreuveEquipe($idepeuve, $fichier, $xml, $conn);
        TraiteArbitres($idepeuve, $fichier, $xml, $conn);
        EnregistreMatchsEquipe($conn, $idepeuve);
    }*/

    MAJEpreuve($idepeuve, $conn);

    return $idepeuve;
}


function enregistreEpreuve($fichier, $xml, $discipine, $niveau, $lieu, $date, $conn = null) {
    $type = $xml->getName();
    if ($type === 'CompetitionIndividuelle') {
        return EnregitreEpreuveIndiv($fichier, $xml, $conn ?? CreateConnexion(), $discipine, $niveau, $lieu, $date);
    }
    if ($type === 'CompetitionParEquipes') {
        return EnregitreEpreuveEquipe($fichier, $xml, $conn ?? CreateConnexion(), $discipine, $niveau, $lieu, $date);
    }

    throw new InvalidArgumentException('Type de competition XML non pris en charge.');
}