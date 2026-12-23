<?php

function lieuTournoi($lieu, &$categorieVeteran = null)
{
    $categorieVeteran = '';
    $parties = explode('[', (string)$lieu, 2);
    $ville = trim(preg_replace('/\s+/u', ' ', $parties[0]));
    if (preg_match('/ V([0-9]+)$/i', $ville, $suffixe))
    {
        $categorieVeteran = 'V' . $suffixe[1];
        $ville = substr($ville, 0, -strlen($suffixe[0]));
    }
    // Le lieu peut inclure le jour de l'épreuve, par exemple Melun Samedi.
    return preg_replace('/ (lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche)$/i', '', $ville);
}

function competitionsTournoi($pdo, $id, $lieu, $date)
{
    $lieu = mb_strtolower(lieuTournoi($lieu), 'UTF-8');
    $jour = DateTime::createFromFormat('!d.m.Y', $date);
    if ($lieu === '' || !$jour || $jour->format('d.m.Y') !== $date)
        return array();

    $debut = clone $jour;
    $fin = clone $jour;
    $debut->modify('-4 days');
    $fin->modify('+5 days');

    $sql = "SELECT e.id, e.date, e.lieu, e.libelle, e.equipe, a.libelle AS arme,
                   d.sexe, c.libelle AS categorie
            FROM epreuve e
            LEFT JOIN discipline d ON d.id = e.discipline
            LEFT JOIN armes a ON a.id = d.armes
            LEFT JOIN categorie c ON c.id = d.categorie
            WHERE e.date >= :debut AND e.date < :fin
              AND (e.effacee IS NULL OR e.effacee <> 1)
            ORDER BY e.date, e.id";
    $requete = $pdo->prepare($sql);
    $requete->execute(array(
        ':debut' => $debut->format('Y-m-d'),
        ':fin' => $fin->format('Y-m-d')
    ));

    $armes = array('E' => 'Épée', 'F' => 'Fleuret', 'S' => 'Sabre');
    $sexes = array(0 => 'H', 1 => 'D');
    $categories = array('S' => 'Seniors', 'J' => 'Juniors', 'C' => 'Cadets', 'V' => 'Vétérans');
    $mois = array(1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
        'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre');
    $competitions = array();
    while ($ligne = $requete->fetch(PDO::FETCH_ASSOC))
    {
        // Comparer les lieux après avoir limité la recherche aux dates du tournoi.
        $ville = lieuTournoi($ligne['lieu'], $categorieVeteran);
        if (mb_strtolower($ville, 'UTF-8') !== $lieu)
            continue;

        $arme = trim((string)$ligne['arme']);
        $categorie = trim((string)$ligne['categorie']);
        if ($categorieVeteran !== '')
            $categorie = $categorieVeteran;
        elseif (isset($categories[$categorie]))
            $categorie = $categories[$categorie];

        $sexe = isset($sexes[$ligne['sexe']]) ? $sexes[$ligne['sexe']] : '';
        $poulesMixtes = false;
        // Certaines disciplines mixtes distinguent les épreuves dans le suffixe du lieu.
        if (preg_match('/\[(M[0-9]+)\s+(Dames|Hommes|Poules Mixtes)\]/iu', $ligne['lieu'], $precision))
        {
            $categorie = strtoupper($precision[1]);
            $mention = strtolower($precision[2]);
            $poulesMixtes = $mention === 'poules mixtes';
            if (!$poulesMixtes)
                $sexe = $mention === 'dames' ? 'D' : 'H';
        }

        $titre = trim((string)$ligne['libelle']);
        if ($arme !== '' && $categorie !== '' && $ligne['sexe'] !== null)
        {
            $nomArme = isset($armes[$arme]) ? $armes[$arme] : $arme;
            if ($poulesMixtes)
                $titre = $nomArme . ' · ' . $categorie . ' · Poules mixtes';
            elseif ($sexe === '')
                $titre = $nomArme . ' Mixte · ' . $categorie;
            else
                $titre = $arme . $sexe . ' · ' . $categorie;
        }
        if ($titre === '')
            $titre = 'Épreuve ' . $ligne['id'];

        $dateEpreuve = new DateTime($ligne['date']);
        $format = $ligne['equipe'] == 1 ? 'Par équipes' : 'Individuel';
        $competitions[$ligne['id']] = array(
            'titre' => $titre,
            'detail' => $dateEpreuve->format('j') . ' ' . $mois[$dateEpreuve->format('n')] . ' · ' . $format,
            'libelle' => (string)$ligne['libelle']
        );
    }

    if (count($competitions) < 2 || !isset($competitions[$id]))
        return array();

    return $competitions;
}

function ajouterArbitrages(&$data, $id, $epreuve)
{
    if (empty($epreuve['arbitrages']))
        return;

    $data['competitionsArbitrees'][$id] = true;
    $data['tailles'] += $epreuve['tailles'];
    foreach ($epreuve['arbitrages'] as $cle => $arbitre)
    {
        if (!isset($data['activites'][$cle]))
        {
            $data['activites'][$cle] = $arbitre;
            $data['activites'][$cle]['epreuves'] = array();
        }
        $data['activites'][$cle]['epreuves'][$id] = array(
            'poules' => $arbitre['poules'],
            'tours' => $arbitre['tours'],
            'matchs' => $arbitre['matchs']
        );
    }
}

function preparerTournoi(&$data, $params, $mode)
{
    $id = isset($params['epreuve']) ? (int)$params['epreuve'] : 0;
    $afficher = $mode === 'Arbitres';
    if ($afficher)
    {
        $data['activites'] = array();
        ajouterArbitrages($data, $id, $data);
    }
    if (!$id || empty($params['metadata']['lieu']) || empty($params['metadata']['date']))
        return;

    try
    {
        $pdo = createConnexion();
        $data['tournoi'] = competitionsTournoi($pdo, $id, $params['metadata']['lieu'], $params['metadata']['date']);
        if (!$data['tournoi'])
            return;
        $data['availableModes']['Medailles'] = true;
        if ($mode === 'Medailles')
        {
            require_once __DIR__ . '/medailles_tournoi.php';
            preparerMedailles($data, $pdo, $id);
            return;
        }
        if (!$afficher && $data['availableModes']['Arbitres'])
            return;

        // Charger uniquement les autres épreuves susceptibles de contenir des arbitres.
        $ids = array_keys($data['tournoi']);
        $parametres = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT id, CAST(donnees AS BINARY) AS donnees FROM epreuve
                WHERE id IN ($parametres) AND id <> ? AND donnees LIKE '%<Arbitre%Nom=%'";
        $ids[] = $id;
        $requete = $pdo->prepare($sql);
        $requete->execute($ids);
        while ($ligne = $requete->fetch(PDO::FETCH_ASSOC))
        {
            try
            {
                $autre = new EpreuveParser($ligne['donnees']);
                if (!$autre->aDesArbitres())
                    continue;

                $data['availableModes']['Arbitres'] = true;
                if (!$afficher)
                    break;

                ajouterArbitrages($data, $ligne['id'], $autre->parse('Arbitres'));
            }
            catch (RuntimeException $erreur)
            {
                error_log('Arbitres indisponibles pour l’épreuve ' . $ligne['id']);
            }
        }
    }
    catch (PDOException $erreur)
    {
        if ($afficher || $mode === 'Medailles')
            throw $erreur;
        error_log('Menu tournoi indisponible : ' . $erreur->getMessage());
    }
}
