<?php

trait ActiviteArbitres
{
    private function arbitreRenseigne($arbitre)
    {
        $nom = trim((string)$arbitre['Nom'] . ' ' . (string)$arbitre['Prenom']);
        return $nom !== '' && !preg_match('/^[x ]+$/i', $nom);
    }

    public function aDesArbitres()
    {
        foreach ($this->xml->xpath('./Arbitres/Arbitre') as $arbitre)
            if ($this->arbitreRenseigne($arbitre))
                return true;

        return false;
    }

    private function arbitresDuMatch($references, $index)
    {
        $presents = array();
        foreach ($references as $arbitre)
        {
            $ref = (string)$arbitre['REF'];
            if (isset($index[$ref]))
                $presents[$index[$ref]] = true;
        }
        return array_keys($presents);
    }

    private function detailArbitrage($match, $duel, $noms, $tour, $poule = null)
    {
        $heure = (string)$match['Heure'];
        $piste = (string)$match['Piste'];
        if ($poule !== null)
        {
            if ($heure === '' && (string)$poule['Heure'] !== '')
                $heure = (string)$poule['Heure'] . ' (poule)';
            if ($piste === '')
                $piste = (string)$poule['Piste'];
        }

        $adversaires = array();
        $scores = array();
        foreach ($duel as $participant)
        {
            $ref = (string)$participant['REF'];
            $adversaires[] = isset($noms[$ref]) ? $noms[$ref] : 'N° ' . $ref;
            $score = (string)$participant['Score'];
            $statut = strtoupper((string)$participant['Statut']);
            if (in_array($statut, array('A', 'AB', 'ABD', 'F', 'E', 'MED', 'EXC', 'DSQ'), true))
                $score = trim($score . ' ' . $statut);
            $scores[] = $score !== '' ? $score : '–';
        }

        return array(
            'heure' => $heure, 'piste' => $piste, 'tour' => $tour,
            'gauche' => $adversaires[0], 'droite' => $adversaires[1],
            'score' => implode(' – ', $scores)
        );
    }

    private function activiteArbitres()
    {
        $activites = array();
        $index = array();
        foreach ($this->xml->xpath('./Arbitres/Arbitre') as $arbitre)
        {
            if (!$this->arbitreRenseigne($arbitre))
                continue;

            $nom = trim((string)$arbitre['Nom']);
            $prenom = trim((string)$arbitre['Prenom']);
            $club = trim((string)$arbitre['Club']);
            $nation = trim((string)$arbitre['Nation']);
            $licence = trim((string)$arbitre['Licence']);
            $identite = array($nation, $nom, $prenom, $club);
            if ($licence !== '' && $licence !== '0')
                $identite = array($nation, $licence);

            $cle = mb_strtoupper(implode('|', $identite), 'UTF-8');
            $id = (string)$arbitre['ID'];
            if ($id !== '')
                $index[$id] = $cle;

            $activites[$cle] = array(
                'nom' => $nom, 'prenom' => $prenom,
                'club' => mb_convert_case($club, MB_CASE_TITLE, 'UTF-8'),
                'categorie' => self::calcCategorie((string)$arbitre['DateNaissance'], (string)$this->xml['Date']),
                'diplome' => $this->libelleDiplome((string)$arbitre['Categorie']),
                'nation' => $nation, 'poules' => 0, 'tours' => array(), 'matchs' => array()
            );
        }

        $participant = $this->doctype === 'CompetitionParEquipes' ? 'Equipe' : 'Tireur';
        $noms = array();
        foreach ($this->xml->xpath('./' . $participant . 's/' . $participant) as $inscrit)
        {
            $nom = trim((string)$inscrit['Nom'] . ' ' . (string)$inscrit['Prenom']);
            if ($nom === '')
                $nom = trim((string)$inscrit['Club']);
            if ($nom !== '')
                $noms[(string)$inscrit['ID']] = $nom;
        }

        // Une seule affectation par arbitre et par poule, même si les matchs le répètent.
        foreach ($this->xml->xpath('./Phases/TourDePoules/Poule') as $poule)
        {
            $presents = $this->arbitresDuMatch($poule->xpath('./Arbitre | ./Match/Arbitre'), $index);
            foreach ($presents as $cle)
                $activites[$cle]['poules']++;

            $affectes = $this->arbitresDuMatch($poule->Arbitre, $index);
            $libelle = 'Poule ' . (string)$poule['ID'];
            foreach ($poule->Match as $match)
            {
                $duel = $match->xpath('./' . $participant . '[@REF > 0]');
                if (count($duel) !== 2)
                    continue;

                $arbitres = $this->arbitresDuMatch($match->Arbitre, $index);
                // Ne pas attribuer tous les assauts à chaque coarbitre.
                if (!count($match->Arbitre) && count($affectes) === 1)
                    $arbitres = $affectes;
                foreach ($arbitres as $cle)
                    $activites[$cle]['matchs'][] = $this->detailArbitrage($match, $duel, $noms, $libelle, $poule);
            }
        }

        $tailles = array();
        $titres = array(8 => 'Quart', 4 => 'Demi-finale', 2 => 'Finale');
        foreach ($this->xml->xpath('./Phases/PhaseDeTableaux/SuiteDeTableaux/Tableau') as $tableau)
        {
            $taille = (int)$tableau['Taille'];
            if ($taille < 2)
                continue;
            $tailles[$taille] = $taille;
            foreach ($tableau->Match as $match)
            {
                $duel = $match->xpath('./' . $participant . '[@REF > 0]');
                if (count($duel) !== 2)
                    continue;
                if ((string)$duel[0]['Statut'] === 'MED' || (string)$duel[1]['Statut'] === 'MED')
                    continue;

                $tour = isset($titres[$taille]) ? $titres[$taille] : 'T' . $taille;
                foreach ($this->arbitresDuMatch($match->Arbitre, $index) as $cle)
                {
                    if (!isset($activites[$cle]['tours'][$taille]))
                        $activites[$cle]['tours'][$taille] = 0;
                    $activites[$cle]['tours'][$taille]++;
                    $activites[$cle]['matchs'][] = $this->detailArbitrage($match, $duel, $noms, $tour);
                }
            }
        }
        return array('arbitrages' => $activites, 'tailles' => $tailles);
    }
}
