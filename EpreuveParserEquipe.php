<?php

declare(strict_types=1);

/**
 * Extension de EpreuveParser pour gérer CompetitionParEquipes.
 * 
 * Brancher dans parse() de EpreuveParser :
 *   'parseInscritsPE' => match($mode) {
 *       'Inscrits' => $this->parseInscritsPE(),
 *       'Poules'   => $this->parsePoulesPE(),
 *       'Tableau'  => $this->parseTableauPE(),
 *       default    => $this->parseClassementPE(),
 *   },
 */
trait EpreuveParserEquipeTrait
{
    // -------------------------------------------------------------------------
    // Helpers communs équipe
    // -------------------------------------------------------------------------

    /**
     * Construit l'index des équipes : [ID => [...]]
     * Inclut la liste des membres (tireurs).
     */
    
    private function buildEquipesIndex(): array
    {
        $index = [];
        foreach ($this->xml->Equipes->Equipe ?? [] as $e) {
            $ea  = $e->attributes();
            $id  = (int)($ea['ID'] ?? 0);
            $membres = [];
            foreach ($e->Tireur ?? [] as $t) {
                $ta = $t->attributes();
                $membres[] = [
                    'id'            => (int)($ta['ID'] ?? 0),
                    'nom'           => (string)($ta['Nom'] ?? ''),
                    'prenom'        => (string)($ta['Prenom'] ?? ''),
                    'nation'        => (string)($ta['Nation'] ?? ''),
                    'dateNaissance' => (string)($ta['DateNaissance'] ?? ''),
                    'lateralite'    => (string)($ta['Lateralite'] ?? ''),
                    'licence'       => (string)($ta['Licence'] ?? ''),
                ];
            }
            $index[$id] = [
                'id'         => $id,
                'nation'     => (string)($ea['Nation'] ?? ''),
                'nom'        => (string)($ea['Nom'] ?? ''),
                'classement' => (int)($ea['Classement'] ?? 0),
                'statut' => (string)($ea['Statut'] ?? ''),
                'membres'    => $membres,
            ];
        }
        return $index;
    }

    /**
     * Construit l'index des arbitres : [ID => 'Prénom NOM']
     */
    private function buildArbitresIndex(): array
    {
        $index = [];
        foreach ($this->xml->Arbitres->Arbitre ?? [] as $a) {
            $aa  = $a->attributes();
            $id  = (int)($aa['ID'] ?? 0);
            $index[$id] = trim(
                (string)($aa['Prenom'] ?? '') . ' ' . (string)($aa['Nom'] ?? '')
            );
        }
        return $index;
    }

    /**
     * Construit un index RangInitial / RangFinal depuis la PhaseDeTableaux principale.
     * Retourne [equipeId => ['rangInitial' => x, 'rangFinal' => y]]
     */
    private function buildRangInitialIndexEquipe(): array
    {
        $index = [];
        $phase = $this->xml->Phases->PhaseDeTableaux[0] ?? null;
        if ($phase === null) return $index;
        foreach ($phase->Equipe ?? [] as $e) {
            $ea  = $e->attributes();
            $ref = (int)($ea['REF'] ?? 0);
            if ($ref <= 0) continue;
            $index[$ref] = [
                'rangInitial' => (int)($ea['RangInitial'] ?? 0),
                'rangFinal'   => (int)($ea['RangFinal']   ?? 0),
            ];
        }
        return $index;
    }

    // -------------------------------------------------------------------------
    // parseInscritsPE
    // -------------------------------------------------------------------------

    private function parseInscritsPE(): array
    {
        $attr       = $this->xml->attributes();
        $dateCompet = (string)($attr['Date'] ?? '');

        $rangInitialIndex = [];
        $premierTour = $this->xml->Phases->TourDePoules[0] ?? null;
        if ($premierTour === null) {
            $premierTour = $this->xml->Phases->PhaseDeTableaux[0] ?? null;
        }
        if ($premierTour !== null) {
            foreach ($premierTour->Equipe ?? [] as $e) {
                $ea  = $e->attributes();
                $ref = (int)($ea['REF'] ?? 0);
                if ($ref > 0) {
                    $rangInitialIndex[$ref] = (int)($ea['RangInitial'] ?? 0);
                }
            }
        }

        $equipes = [];
        foreach ($this->xml->Equipes->Equipe ?? [] as $e) {
            $ea     = $e->attributes();
            $id     = (int)($ea['ID'] ?? 0);
            $statut = (string)($ea['Statut'] ?? '');

            $membres = [];
            foreach ($e->Tireur ?? [] as $t) {
                $ta = $t->attributes();
                $membres[] = trim((string)($ta['Prenom'] ?? '') . ' ' . (string)($ta['Nom'] ?? ''));
            }

            $equipes[] = [
                'id'             => $id,
                'nom'            => (string)($ea['Nom'] ?? ''),
                'nation'         => (string)($ea['Nation'] ?? ''),
                'ranking'        => $rangInitialIndex[$id] ?? 999,
                'statut'         => $statut,
                'statut_libelle' => $this->libelleStatut($statut),
                'membres'        => $membres,
            ];
        }

        $ordreStatut = ['' => 0, 'N' => 0, 'Q' => 0, 'DNS' => 1, 'MED' => 2, 'A' => 3, 'F' => 4, 'E' => 5];
        usort($equipes, function ($a, $b) use ($ordreStatut) {
            $oa = $ordreStatut[$a['statut']] ?? 99;
            $ob = $ordreStatut[$b['statut']] ?? 99;
            return $oa <=> $ob ?: $a['ranking'] <=> $b['ranking'];
        });

        $arbitres = [];
        foreach ($this->xml->Arbitres->Arbitre ?? [] as $a) {
            $aa      = $a->attributes();
            $clubArb = trim((string)($aa['Club'] ?? ''));
            $arbitres[] = [
                'nom'       => (string)($aa['Nom'] ?? ''),
                'prenom'    => (string)($aa['Prenom'] ?? ''),
                'club'      => $clubArb !== '' ? mb_convert_case(mb_strtolower($clubArb, 'UTF-8'), MB_CASE_TITLE, 'UTF-8') : 'xxxxx',
                'nation'    => (string)($aa['Nation'] ?? ''),
                'diplome'   => $this->libelleDiplome((string)($aa['Categorie'] ?? '')),
                'categorie' => self::calcCategorie((string)($aa['DateNaissance'] ?? ''), $dateCompet),
            ];
        }
        usort($arbitres, fn($a, $b) => $a['nom'] <=> $b['nom']);

        return [
            'titreLong'    => (string)($attr['TitreLong'] ?? ''),
            'date'         => $dateCompet,
            'organisateur' => (string)($attr['Organisateur'] ?? ''),
            'equipes'      => $equipes,
            'arbitres'     => $arbitres,
        ];
    }

    // -------------------------------------------------------------------------
    // parsePoulesPE
    // -------------------------------------------------------------------------

    public function parsePoulesPE(): array
    {
        $attr        = $this->xml->attributes();
        $dateCompet  = (string)($attr['Date'] ?? '');
        $equipesIdx  = $this->buildEquipesIndex();
        $arbitresIdx = $this->buildArbitresIndex();

        $tours = [];
        foreach ($this->xml->Phases->TourDePoules ?? [] as $tour) {
            $ta     = $tour->attributes();
            $tourId = preg_replace('/^(?:Tour\s*)?n[°º]\s*/iu', '', trim((string)($ta['ID'] ?? '')));

            $classementTour = [];
            foreach ($tour->Equipe ?? [] as $e) {
                $ea  = $e->attributes();
                $ref = (int)($ea['REF'] ?? 0);
                $classementTour[$ref] = [
                    'ref'       => $ref,
                    'rangFinal' => (int)($ea['RangFinal'] ?? 0),
                    'statut'    => (string)($ea['Statut'] ?? ''),
                ];
            }

            $poules = [];
            foreach ($tour->Poule ?? [] as $poule) {
                $pa      = $poule->attributes();
                $pouleId = (string)($pa['ID'] ?? '');
                $heure   = (string)($pa['Heure'] ?? '');
                $piste   = (string)($pa['Piste'] ?? '');
                $arbRef  = (int)(($poule->Arbitre[0] ?? null)?->attributes()['REF'] ?? 0);

                $equipesDansPoule = [];
                foreach ($poule->Equipe ?? [] as $e) {
                    $ea  = $e->attributes();
                    $ref = (int)($ea['REF'] ?? 0);
                    $equipesDansPoule[] = [
                        'ref'         => $ref,
                        'inactive' => $this->isPoolInactive((string)($ea['Statut'] ?? ''), $classementTour[$ref]['statut'] ?? '', $equipesIdx[$ref]['statut'] ?? ''),
                        'noDansPoule' => (int)($ea['NoDansLaPoule'] ?? 0),
                        'nbVictoires' => (int)($ea['NbVictoires'] ?? 0),
                        'nbMatches'   => (int)($ea['NbMatches'] ?? 0),
                        'td'          => (int)($ea['TD'] ?? 0),
                        'tr'          => (int)($ea['TR'] ?? 0),
                        'rangPoule'   => (int)($ea['RangPoule'] ?? 0),
                        'equipe'      => $equipesIdx[$ref] ?? null,
                    ];
                }
                usort($equipesDansPoule, fn($a, $b) => $a['noDansPoule'] <=> $b['noDansPoule']);

                $scores = [];
                foreach ($poule->Match ?? [] as $match) {
                    $e1 = $match->Equipe[0] ?? null;
                    $e2 = $match->Equipe[1] ?? null;
                    if ($e1 === null || $e2 === null) continue;
                    $a1 = $e1->attributes();
                    $a2 = $e2->attributes();
                    $r1 = (int)($a1['REF'] ?? 0);
                    $r2 = (int)($a2['REF'] ?? 0);
                    $s1 = (string)($a1['Statut'] ?? '') . (string)($a1['Score'] ?? '');
                    $s2 = (string)($a2['Statut'] ?? '') . (string)($a2['Score'] ?? '');
                    $scores[$r1][$r2] = $s1;
                    $scores[$r2][$r1] = $s2;
                }

                $poules[] = [
                    'id'            => $pouleId,
                    'heure'         => $heure,
                    'piste'         => $piste,
                    'arbitre'       => $arbitresIdx[$arbRef] ?? '',
                    'equipes'       => $equipesDansPoule,
                    'scores'        => $scores,
                    'matchs'        => array_map(fn($m) => $this->describeMatchPE($m, $equipesIdx, $arbitresIdx, 'Tour n°' . $tourId . ' - Poule ' . $pouleId, $poule), iterator_to_array($poule->Match, false)),
                    'avecResultats' => count($equipesDansPoule) > 0,
                ];
            }

            $tours[] = [
                'id'           => $tourId,
                'classement'   => $classementTour,
                'equipesIndex' => $equipesIdx,
                'poules'       => $poules,
            ];
        }

        return [
            'titreLong'    => (string)($attr['TitreLong'] ?? ''),
            'date'         => $dateCompet,
            'lieu'         => (string)($attr['Lieu'] ?? ''),
            'organisateur' => (string)($attr['Organisateur'] ?? ''),
            'tours'        => $tours,
        ];
    }

    // -------------------------------------------------------------------------
    // parseTableauPE
    // -------------------------------------------------------------------------

    public function parseTableauPE(): array
    {
        $attr        = $this->xml->attributes();
        $equipesIdx  = $this->buildEquipesIndex();
        $arbitresIdx = $this->buildArbitresIndex();

        $suites = [];
        $suitesXml = $this->xml->xpath('//PhaseDeTableaux/SuiteDeTableaux');
        foreach ($suitesXml as $suite) {
            $sa      = $suite->attributes();
            $titre   = (string)($sa['Titre'] ?? '');
            $suiteId = (string)($sa['ID'] ?? '');

            $tableaux         = [];
            $taillePrincipale = 0;

            foreach ($suite->Tableau ?? [] as $tableau) {
                $ta     = $tableau->attributes();
                $taille = (int)($ta['Taille'] ?? 0);
                if ($taille > $taillePrincipale) {
                    $taillePrincipale = $taille;
                }

                foreach ($tableau->Match ?? [] as $match) {
                    $ma      = $match->attributes();
                    $matchId = (int)($ma['ID'] ?? 0);
                    $tableaux[$taille][$matchId] = $this->describeMatchPE(
                        $match, $equipesIdx, $arbitresIdx, $titre . ' - ' . $this->teamRoundLabel($taille)
                    );
                }
            }

            $suites[] = [
                'id'               => $suiteId,
                'titre'            => $titre,
                'taillePrincipale' => $taillePrincipale,
                'tableaux'         => $tableaux,
            ];
        }

        return [
            'titreLong'    => (string)($attr['TitreLong'] ?? ''),
            'date'         => (string)($attr['Date'] ?? ''),
            'lieu'         => (string)($attr['Lieu'] ?? ''),
            'organisateur' => (string)($attr['Organisateur'] ?? ''),
            'equipesIndex' => $equipesIdx,
            'suites'       => $suites,
        ];
    }

    // -------------------------------------------------------------------------
    // parseClassementPE  (utilise @Classement sur <Equipe>)
    // -------------------------------------------------------------------------

    public function parseClassementPE(): array
    {
        $attr       = $this->xml->attributes();
        $equipesIdx = $this->buildEquipesIndex();
        $rangIdx    = $this->buildRangInitialIndexEquipe();

        $equipes = [];
        foreach ($equipesIdx as $id => $eq) {
            if ($eq['classement'] <= 0) continue;
            $equipes[] = array_merge($eq, [
                'rangInitial' => $rangIdx[$id]['rangInitial'] ?? 0,
                'rangFinal'   => $rangIdx[$id]['rangFinal']   ?? $eq['classement'],
            ]);
        }

        usort($equipes, fn($a, $b) => $a['classement'] <=> $b['classement']);

        return [
            'titreLong'    => (string)($attr['TitreLong'] ?? ''),
            'date'         => (string)($attr['Date'] ?? ''),
            'lieu'         => (string)($attr['Lieu'] ?? ''),
            'organisateur' => (string)($attr['Organisateur'] ?? ''),
            'equipes'      => $equipes,
        ];
    }
    /** Indexe les rencontres par nœud XML, car les ID peuvent se répéter entre poules et tableaux. */
    private function collectMatchsPE(): array
    {
        $equipes = $this->buildEquipesIndex();
        $arbitres = $this->buildArbitresIndex();
        $matchs = [];
        foreach ($this->xml->Phases->children() ?? [] as $phase) {
            if ($phase->getName() === 'TourDePoules') {
                foreach ($phase->Poule ?? [] as $poule) {
                    foreach ($poule->Match ?? [] as $match) {
                        if (!$this->parcoursMatchPlayed($match, 'Equipe')) continue;
                        $matchs[dom_import_simplexml($match)->getNodePath()] = $this->describeMatchPE($match, $equipes, $arbitres,
                            'Tour ' . (string)$phase['ID'] . ' - Poule ' . (string)$poule['ID'], $poule);
                    }
                }
            } elseif ($phase->getName() === 'PhaseDeTableaux') {
                foreach ($phase->SuiteDeTableaux ?? [] as $suite) {
                    foreach ($suite->Tableau ?? [] as $tableau) {
                        foreach ($tableau->Match ?? [] as $match) {
                            if (!$this->parcoursMatchPlayed($match, 'Equipe')) continue;
                            $matchs[dom_import_simplexml($match)->getNodePath()] = $this->describeMatchPE($match, $equipes, $arbitres,
                                (string)$suite['Titre'] . ' - ' . $this->teamRoundLabel((int)$tableau['Taille']));
                        }
                    }
                }
            }
        }
        return $matchs;
    }

    private function teamRoundLabel(int $taille): string
    {
        return match ($taille) { 2 => 'Finale', 4 => 'Demi-finales', 8 => 'Quarts de finale', default => 'Tableau de ' . $taille };
    }

    private function describeMatchPE(SimpleXMLElement $match, array $index, array $arbitres, string $contexte, ?SimpleXMLElement $parent = null): array
    {
        $equipes = [];
        $rangs = $this->buildRangInitialIndexEquipe();
        $xmlSlot = 0;
        $xmlCount = count($match->Equipe);
        foreach ($match->Equipe ?? [] as $e) {
            $ref = (int)($e['REF'] ?? 0);
            $slot = $xmlSlot++;
            if ($ref <= 0) continue;
            $equipes[] = ['ref' => $ref, 'slot' => $xmlCount > 1 ? $slot : null,
                'rangInitial' => $rangs[$ref]['rangInitial'] ?? (int)($e['RangInitial'] ?? $e['Place'] ?? 0), 'score' => (string)($e['Score'] ?? ''),
                'statut' => (string)($e['Statut'] ?? ''),
                'equipe' => $index[$ref] ?? ['id' => $ref, 'nom' => 'Equipe ' . $ref, 'nation' => '', 'membres' => []]];
        }
        $noms = [];
        foreach ($match->Arbitre ?? [] as $a) {
            $nom = $arbitres[(int)$a['REF']] ?? '';
            if ($nom !== '') $noms[] = $nom;
        }
        if (!$noms && $parent !== null) {
            foreach ($parent->Arbitre ?? [] as $a) {
                $nom = $arbitres[(int)$a['REF']] ?? '';
                if ($nom !== '') $noms[] = $nom;
            }
        }
        $assauts = $this->describeAssautsPE($match, $equipes);
        foreach ($equipes as $side => &$participant) {
            foreach ($participant['equipe']['membres'] as &$member) {
                $pour = $assauts ? 0 : null;
                $contre = $assauts ? 0 : null;
                foreach ($assauts as $assaut) {
                    $relay = $assaut['cotes'][$side] ?? null;
                    if ($relay === null || $relay['ref'] !== $member['id']) continue;
                    $opponent = $assaut['cotes'][1 - $side] ?? null;
                    $pour = $pour !== null && $relay['touches'] !== null ? $pour + $relay['touches'] : null;
                    $contre = $contre !== null && ($opponent['touches'] ?? null) !== null ? $contre + $opponent['touches'] : null;
                }
                $member['scoreCumule'] = $pour;
                $member['touchesContre'] = $contre;
                $member['difference'] = $pour !== null && $contre !== null ? $pour - $contre : null;
            }
            unset($member);
        }
        unset($participant);
        return ['id' => (string)($match['ID'] ?? ''), 'contexte' => trim($contexte, ' -'), 'equipes' => $equipes,
            'arbitre' => implode(', ', $noms),
            'assauts' => $assauts,
            'heure' => (string)($match['Heure'] ?? $parent?->attributes()['Heure'] ?? ''),
            'piste' => (string)($match['Piste'] ?? $parent?->attributes()['Piste'] ?? '')];
    }

    /** Scores cumules Engarde et difference par relais, sans inventer les scores absents. */
    private function describeAssautsPE(SimpleXMLElement $match, array $equipes): array
    {
        $result = [];
        $previous = [0, 0];
        foreach ($match->Assaut ?? [] as $assaut) {
            $sides = [];
            for ($side = 0; $side < 2; $side++) {
                $tireur = $assaut->Tireur[$side] ?? null;
                $ref = (int)($tireur?->attributes()['REF'] ?? 0);
                $name = '';
                // Les numeros des membres peuvent etre locaux a leur equipe.
                foreach ([$side, 1 - $side] as $teamSide) {
                    foreach ($equipes[$teamSide]['equipe']['membres'] ?? [] as $member) {
                        if ($ref > 0 && $member['id'] === $ref) {
                            $name = trim($member['prenom'] . ' ' . $member['nom']);
                            break 2;
                        }
                    }
                }
                $rawScore = (string)($tireur?->attributes()['Score'] ?? '');
                $score = ctype_digit($rawScore) ? (int)$rawScore : null;
                $sides[] = ['ref' => $ref, 'nom' => $name !== '' ? $name : ($ref > 0 ? 'Tireur ' . $ref : ''),
                    'score' => $score,
                    'touches' => $score !== null && $previous[$side] !== null ? $score - $previous[$side] : null];
                $previous[$side] = $score;
            }
            $result[] = ['id' => (string)($assaut['ID'] ?? count($result) + 1), 'cotes' => $sides];
        }
        return $result;
    }

    private function bilanParcoursPE(int $id, array $matchs): array
    {
        $totaux = [];
        $nbMatchsDetailles = 0;
        foreach ($matchs as $match) {
            if (!$match['assauts']) continue;
            $nbMatchsDetailles++;
            foreach ($match['equipes'] as $participant) {
                if ($participant['ref'] !== $id) continue;
                foreach ($participant['equipe']['membres'] as $membre) {
                    $ref = $membre['id'];
                    $totaux[$ref] ??= ['scoreCumule' => 0, 'touchesContre' => 0];
                    foreach (['scoreCumule', 'touchesContre'] as $champ) {
                        $total = $totaux[$ref][$champ];
                        $score = $membre[$champ];
                        $totaux[$ref][$champ] = $total !== null && $score !== null ? $total + $score : null;
                    }
                }
                break;
            }
        }

        foreach ($totaux as &$bilan) {
            $pour = $bilan['scoreCumule'];
            $contre = $bilan['touchesContre'];
            $bilan['difference'] = $pour !== null && $contre !== null ? $pour - $contre : null;
        }
        unset($bilan);

        return ['nbMatchsDetailles' => $nbMatchsDetailles, 'membres' => $totaux];
    }

    private function parseParcoursPE(int $id): array
    {
        $equipe = $this->buildEquipesIndex()[$id] ?? null;
        if ($equipe === null) throw new InvalidArgumentException('Equipe introuvable.');
        $matchs = array_filter($this->collectMatchsPE(), static function ($match) use ($id) {
            return in_array($id, array_column($match['equipes'], 'ref'), true);
        });
        $index = $this->buildEquipesIndex();
        foreach ($index as &$team) { $team['prenom'] = ''; }
        unset($team);
        return ['equipe' => $equipe, 'tireur' => $index[$id], 'matchs' => array_values($matchs),
            'isTeam' => true,
            'bilanEquipe' => $this->bilanParcoursPE($id, $matchs),
            'phases' => $this->extractParcoursPhases($id, $index, 'F', 'Equipe', $matchs),
            'tableaux' => $this->extractParcoursTableaux($id, $index, 'F', 'Equipe', $matchs)];
    }

}
