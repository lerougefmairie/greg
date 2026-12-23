<?php

function classementMedailles($medailles, $champ)
{
    $groupes = array();
    foreach ($medailles as $medaille)
    {
        $libelle = $medaille[$champ];
        if ($libelle === '')
            $libelle = $champ === 'club' ? 'Club non renseigné' : 'Nation non renseignée';
        if (!isset($groupes[$libelle]))
        {
            $groupes[$libelle] = array(
                'libelle' => $libelle,
                'compte' => array(1 => 0, 2 => 0, 3 => 0),
                'detail' => array()
            );
        }
        $groupes[$libelle]['compte'][$medaille['place']]++;
        $groupes[$libelle]['detail'][] = $medaille;
    }

    usort($groupes, function ($a, $b)
    {
        foreach (array(1, 2, 3) as $place)
        {
            $ecart = $b['compte'][$place] - $a['compte'][$place];
            if ($ecart !== 0)
                return $ecart;
        }
        return strcasecmp($a['libelle'], $b['libelle']);
    });

    $precedent = null;
    foreach ($groupes as $index => $groupe)
    {
        if ($precedent !== $groupe['compte'])
            $rang = $index + 1;
        $groupes[$index]['rang'] = $rang;
        $precedent = $groupe['compte'];
    }
    return $groupes;
}

function preparerMedailles(&$data, $pdo, $idCourant)
{
    $depot = new EpreuveRepository($pdo);
    $medailles = array();
    $data['incompletes'] = array();
    foreach ($data['tournoi'] as $id => $competition)
    {
        $podium = $data['podium'];
        if ($id != $idCourant)
        {
            $ligne = $depot->findById($id);
            if (!$ligne)
            {
                $data['incompletes'][] = $competition['titre'];
                continue;
            }

            try
            {
                $parser = new EpreuveParser($ligne['donnees']);
                $podium = $parser->podium();
                if ($parser->aDesArbitres())
                    $data['availableModes']['Arbitres'] = true;
            }
            catch (RuntimeException $erreur)
            {
                $data['incompletes'][] = $competition['titre'];
                continue;
            }
            unset($parser);
        }
        if (!$podium)
            $data['incompletes'][] = $competition['titre'];
        foreach ($podium as $medaille)
        {
            $medaille['epreuve'] = $id;
            $medailles[] = $medaille;
        }
    }

    usort($medailles, function ($a, $b)
    {
        if ($a['place'] !== $b['place'])
            return $a['place'] - $b['place'];
        return strcasecmp($a['nom'], $b['nom']);
    });
    $data['nbMedailles'] = count($medailles);
    $data['medailles']['nation'] = classementMedailles($medailles, 'nation');
    $data['medailles']['club'] = classementMedailles($medailles, 'club');
}

