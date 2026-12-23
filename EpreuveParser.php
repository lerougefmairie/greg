<?php
declare(strict_types=1);
require_once __DIR__ . '/EpreuveParserEquipe.php';

require_once __DIR__ . '/activite_arbitres.php';

class EpreuveParser
{
    use EpreuveParserEquipeTrait;
    use ActiviteArbitres;
    private SimpleXMLElement $xml;
    public string $doctype;

    public function __construct(string $xmlString)
    {
        // Certains exports Engarde annoncent Latin-1 alors que leurs octets sont UTF-8.
        if (mb_check_encoding($xmlString, 'UTF-8')) {
            $xmlString = preg_replace(
                '/\A(\xEF\xBB\xBF)?(<\?xml\b[^?]*\bencoding\s*=\s*["\'])(?:iso-8859-1|windows-1252)(["\'])/i',
                '${1}${2}UTF-8${3}',
                $xmlString
            );
        }
        $previous = libxml_use_internal_errors(true);
        try {
            // Respecter l'encodage declare dans le XML stocke en base.
            $xml = simplexml_load_string($xmlString, SimpleXMLElement::class, LIBXML_NONET);
            if ($xml === false) {
                $errors = array_map(static fn($e) => trim($e->message), libxml_get_errors());
                throw new RuntimeException('XML invalide : ' . implode(' | ', $errors));
            }
            $this->xml = $xml;
            $this->doctype = $xml->getName();
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    // -------------------------------------------------------------------------
    // Point d'entrée public
    // -------------------------------------------------------------------------

    public function parse(string $mode = 'Classement', array $params = []): array
    {
        $data = match ($this->doctype) {
            'CompetitionIndividuelle' => match ($mode) {
                'Parcours'   => $this->parseCompetitionIndividuelleParcours((int)($params['tireur_id'] ?? 0)),
                'Poules'     => $this->parsePoules(),
                'Tableau'  => $this->parseTableau(),
                'Arbitres' => $this->activiteArbitres(),
                'Medailles' => array('podium' => $this->podium()),
                'Inscrits'   => $this->parseInscrits(),
                default      => $this->parseCompetitionIndividuelle(),
            },
            'CompetitionParEquipes' => match ($mode) {
                'fff' => $this->parseFffPE(),
                'Parcours' => $this->parseParcoursPE((int)($params['tireur_id'] ?? 0)),
                'Arbitres' => $this->activiteArbitres(),
                'Medailles' => array('podium' => $this->podium()),
                'Inscrits' => $this->parseInscritsPE(),
                'Poules'   => $this->parsePoulesPE(),
                'Tableau'  => $this->parseTableauPE(),
                default    => $this->parseClassementPE(),
            },
    default => throw new RuntimeException(
                'Doctype non géré : ' . htmlspecialchars($this->doctype)
            ),
        };

        $attr = $this->xml->attributes();
        $result = array_replace($data, [
            'availableModes' => $this->availableCompetitionModes(),
            'titreLong' => trim((string)($attr['TitreLong'] ?? '')) ?: (string)($attr['TitreCourt'] ?? ''),
            'date' => (string)($attr['Date'] ?? ''),
            'organisateur' => (string)($attr['Organisateur'] ?? ''),
            'arme' => (string)($attr['Arme'] ?? ''),
            'sexe' => (string)($attr['Sexe'] ?? ''),
            'categorie' => (string)($attr['Categorie'] ?? ''),
            'lieu' => trim((string)($attr['Lieu'] ?? '')) ?: (string)($attr['Ville'] ?? ''),
        ]);
        array_walk_recursive($result, static function (&$value): void {
            if (is_string($value) && preg_match('/^x{5,}$/i', trim($value))) $value = '';
        });
        return $result;
    }

    // -------------------------------------------------------------------------
    // Parsers principaux
    // -------------------------------------------------------------------------

    /** Ne proposer que les vues contenant des participants ou des resultats. */
    private function availableCompetitionModes(): array
    {
        $node = $this->doctype === 'CompetitionParEquipes' ? 'Equipe' : 'Tireur';
        $container = $node === 'Equipe' ? 'Equipes' : 'Tireurs';
        return [
            'Inscrits' => true,
            'Arbitres' => $this->aDesArbitres(),
            'Poules' => (bool)$this->xml->xpath('./Phases/TourDePoules/Poule/' . $node . '[@REF > 0]'),
            'Tableau' => (bool)$this->xml->xpath('./Phases/PhaseDeTableaux/SuiteDeTableaux/Tableau/Match/' . $node . '[@REF > 0]'),
            'Classement' => (bool)$this->xml->xpath('./' . $container . '/' . $node . '[@Classement > 0]'),
        ];
    }

    // Ne parcourir que les places médaillées, sans charger les matchs ni les membres des équipes.
    public function podium()
    {
        $equipes = $this->doctype === 'CompetitionParEquipes';
        $chemin = $equipes ? './Equipes/Equipe' : './Tireurs/Tireur';
        $podium = array();
        foreach ($this->xml->xpath($chemin . '[@Classement=1 or @Classement=2 or @Classement=3]') as $participant)
        {
            $statut = (string)$participant['Statut'];
            if (!$equipes && ($statut === 'E' || $statut === 'F' || (string)$participant['Rang'] === '0'))
                continue;

            $nom = trim((string)$participant['Nom'] . ' ' . (string)$participant['Prenom']);
            $club = trim((string)$participant['Club']);
            if ($equipes && $club === '')
                $club = $nom;

            $podium[] = array(
                'place' => (int)$participant['Classement'],
                'nom' => $nom,
                'club' => mb_strtoupper($club, 'UTF-8'),
                'nation' => strtoupper(trim((string)$participant['Nation']))
            );
        }
        return $podium;
    }

    private function parseFffPE(): array
    {
        $rows = [];
        foreach ($this->xml->Equipes->Equipe ?? [] as $team) {
            $a = $team->attributes();
            $rank = (int)($a['Classement'] ?? 0);
            if ($rank <= 0) continue;
            $rows[] = ['nom' => (string)($a['Nom'] ?? $a['Club'] ?? ''), 'prenom' => '', 'dateNaissance' => '',
                'sexe' => (string)($this->xml['Sexe'] ?? ''), 'nation' => (string)($a['Nation'] ?? ''),
                'licence' => (string)($a['Licence'] ?? ''), 'ligue' => (string)($a['Ligue'] ?? ''),
                'club' => (string)($a['Club'] ?? ''), 'classement' => $rank];
        }
        usort($rows, static fn($a, $b) => $a['classement'] <=> $b['classement']);
        return ['tireurs' => $rows, 'titreCourt' => (string)($this->xml['TitreCourt'] ?? ''), 'formatCompetition' => 'equipe'];
    }

    private function parseCompetitionIndividuelle(): array
    {
        $attr       = $this->xml->attributes();
        $dateCompet = (string)($attr['Date'] ?? '');
        $tireurs    = [];

        foreach ($this->xml->Tireurs->Tireur ?? [] as $t) {
            $ta         = $t->attributes();
            $classement = isset($ta['Classement']) ? (int)$ta['Classement'] : null;
            $statut     = (string)($ta['Statut'] ?? '');
            $rang       = isset($ta['Rang']) ? (int)$ta['Rang'] : null;

            $id = (int)($ta['ID'] ?? 0);
            $playedPools = false;
            foreach ($this->xml->xpath('//TourDePoules/Poule/Tireur[@REF="' . $id . '"]') ?: [] as $entry) {
                if ((int)($entry['NbMatches'] ?? 0) > 0) $playedPools = true;
            }
            if (!$playedPools) {
                foreach ($this->xml->xpath('//TourDePoules/Poule/Match/Tireur[@REF="' . $id . '"]') ?: [] as $entry) {
                    if ((string)($entry['Score'] ?? '') !== '') $playedPools = true;
                }
            }
            $withdrawnAfterPools = $playedPools && in_array($statut, ['A','AB','ABD','DNF','F','MED'], true);
            if (($classement === null || $classement === 0) && !$withdrawnAfterPools) continue;
            if (($statut === 'F' || $statut === 'E' || $rang === 0) && !$withdrawnAfterPools) continue;

            $tireurs[] = [
                'classement'    => $classement ?? 0,
                'statut' => $statut,
                'nom'           => (string)($ta['Nom'] ?? ''),
                'prenom'        => (string)($ta['Prenom'] ?? ''),
                'club'          => (string)($ta['Club'] ?? ''),
                'licence'       => (string)($ta['Licence'] ?? ''),
                'ligue'         => (string)($ta['Ligue'] ?? ''),
                'sexe'          => (string)($ta['Sexe'] ?? $attr['Sexe'] ?? ''),
                'nation'        => (string)($ta['Nation'] ?? ''),
                'id'            => (int)($ta['ID'] ?? 0),
                'dateNaissance' => (string)($ta['DateNaissance'] ?? ''),
                'categorie'     => self::calcCategorie(
                    (string)($ta['DateNaissance'] ?? ''),
                    $dateCompet
                ),
            ];
        }

        usort($tireurs, static fn(array $a, array $b): int => ($a['classement'] ?: PHP_INT_MAX) <=> ($b['classement'] ?: PHP_INT_MAX));

        return [
            'titreLong'       => (string)($attr['TitreLong'] ?? ''),
            'titreCourt'      => (string)($attr['TitreCourt'] ?? ''),
            'arme'            => (string)($attr['Arme'] ?? ''),
            'categorie'       => (string)($attr['Categorie'] ?? ''),
            'date'            => $dateCompet,
            'organisateur'    => (string)($attr['Organisateur'] ?? ''),
            'urlOrganisateur' => (string)($attr['URLorganisateur'] ?? ''),
            'sexe'            => (string)($attr['Sexe'] ?? 'M'),
            'tireurs'         => $tireurs,
        ];
    }

    private function isPoolInactive(string ...$statuses): bool
    {
        return (bool)array_intersect(array_map(static fn($s) => strtoupper(trim($s)), $statuses),
            ['A', 'AB', 'ABD', 'DNF', 'MED', 'F', 'DNS', 'ABS', 'E', 'EXC', 'EXCL', 'DSQ', 'X']);
    }

    private function isPoolAbsent(string $statut): bool
    {
        return in_array(strtoupper(trim($statut)), ['DNS', 'ABS'], true);
    }

    private function parsePoules(): array
{
    $attr       = $this->xml->attributes();
    $dateCompet = (string)($attr['Date'] ?? '');

    // Index des tireurs
    $tireursIndex = [];
    foreach ($this->xml->Tireurs->Tireur ?? [] as $t) {
        $ta  = $t->attributes();
        $id  = (int)($ta['ID'] ?? 0);
        $tireursIndex[$id] = [
            'id'     => $id,
            'nom'    => (string)($ta['Nom'] ?? ''),
            'prenom' => (string)($ta['Prenom'] ?? ''),
            'club'   => (string)($ta['Club'] ?? 'xxxxx'),
            'nation' => (string)($ta['Nation'] ?? ''),
            'statut' => (string)($ta['Statut'] ?? ''),
        ];
    }

    // Index des arbitres
    $arbitresIndex = [];
    foreach ($this->xml->Arbitres->Arbitre ?? [] as $a) {
        $aa  = $a->attributes();
        $id  = (int)($aa['ID'] ?? 0);
        $arbitresIndex[$id] = trim(
            (string)($aa['Nom'] ?? '') . ' ' .
            (string)($aa['Prenom'] ?? '') . ' ' .
            (string)($aa['Club'] ?? '')
        );
    }

    $rangInitialIndex = [];
    foreach ($this->xml->xpath('//PhaseDeTableaux') as $phase) {
    foreach ($phase->Tireur ?? [] as $t) {
        $ta  = $t->attributes();
        $ref = (int)($ta['REF'] ?? 0);
        $ri  = (int)($ta['RangInitial'] ?? 0);
        if ($ref > 0 && $ri > 0) {
            $rangInitialIndex[$ref] = $ri;
        }
    }
}

    $tours = [];
    foreach ($this->xml->Phases->TourDePoules ?? [] as $tour) {
        $ta     = $tour->attributes();
        $tourId = (string)($ta['ID'] ?? '');

        // Classement global du tour
        $classementTour = [];
        $absents = [];
        $ayantTire = [];
        foreach ($tour->Tireur ?? [] as $t) {
            $ta2 = $t->attributes();
            $ref = (int)($ta2['REF'] ?? 0);
            $statut = (string)($ta2['Statut'] ?? '');
            if ($this->isPoolAbsent($statut)) $absents[$ref] = true;
            $classementTour[$ref] = [
                'ref'       => $ref,
                'rangFinal' => (int)($ta2['RangFinal'] ?? 0),
                'statut'    => $statut,
            ];
        }

        // Poules
        $poules = [];
        foreach ($tour->Poule ?? [] as $poule) {
            $pa       = $poule->attributes();
            $pouleId  = (string)($pa['ID'] ?? '');
            $heure    = (string)($pa['Heure'] ?? '');
            $piste    = (string)($pa['Piste'] ?? '');
            $arbRef   = (int)(($poule->Arbitre[0] ?? null)?->attributes()['REF'] ?? 0);

            // Tireurs de la poule
            $tireursDansPoule = [];
            foreach ($poule->Tireur ?? [] as $t) {
                $ta2 = $t->attributes();
                $ref = (int)($ta2['REF'] ?? 0);
                $nbMatches = (int)($ta2['NbMatches'] ?? 0);
                if ($nbMatches > 0) $ayantTire[$ref] = true;
                if ($this->isPoolAbsent((string)($ta2['Statut'] ?? ''))) $absents[$ref] = true;
                $classementTour[$ref] ??= ['ref' => $ref, 'rangFinal' => (int)($ta2['RangFinal'] ?? 0), 'statut' => (string)($ta2['Statut'] ?? ($nbMatches > 0 ? '' : ($tireursIndex[$ref]['statut'] ?? '')))];
                $tireursDansPoule[] = [
                    'ref'          => $ref,
                    'inactive' => $this->isPoolInactive((string)($ta2['Statut'] ?? ''), $classementTour[$ref]['statut'] ?? '', (int)($ta2['NbMatches'] ?? 0) > 0 ? '' : ($tireursIndex[$ref]['statut'] ?? '')),
                    'noDansPoule'  => (int)($ta2['NoDansLaPoule'] ?? 0),
                    'nbVictoires'  => (int)($ta2['NbVictoires'] ?? 0),
                    'nbMatches'    => (int)($ta2['NbMatches'] ?? 0),
                    'td'           => (int)($ta2['TD'] ?? 0),
                    'tr'           => (int)($ta2['TR'] ?? 0),
                    'rangPoule'    => (int)($ta2['RangPoule'] ?? 0),
                    'tireur'       => $tireursIndex[$ref] ?? null,
                ];
            }
            usort($tireursDansPoule, fn($a, $b) => $a['noDansPoule'] <=> $b['noDansPoule']);

            // Matches : tableau [ref1][ref2] => 'V5' ou 'D3' etc.
            $scores = [];
            foreach ($poule->Match ?? [] as $match) {
                $t1 = $match->Tireur[0] ?? null;
                $t2 = $match->Tireur[1] ?? null;
                if ($t1 === null || $t2 === null) continue;
                $a1  = $t1->attributes();
                $a2  = $t2->attributes();
                $r1  = (int)($a1['REF'] ?? 0);
                $r2  = (int)($a2['REF'] ?? 0);
                $s1  = (string)($a1['Statut'] ?? '') . (string)($a1['Score'] ?? '');
                $s2  = (string)($a2['Statut'] ?? '') . (string)($a2['Score'] ?? '');
                $scores[$r1][$r2] = $s1;
                $scores[$r2][$r1] = $s2;
            }

            $poules[] = [
                'id'       => $pouleId,
                'heure'    => $heure,
                'piste'    => $piste,
                'arbitre'  => $arbitresIndex[$arbRef] ?? '',
                'tireurs'  => $tireursDansPoule,
                'scores'   => $scores,
                'avecResultats' => count($tireursDansPoule) > 0,
            ];
        }

        foreach (array_keys($classementTour) as $ref) {
            if (isset($absents[$ref]) || (!isset($ayantTire[$ref]) && $this->isPoolAbsent($tireursIndex[$ref]['statut'] ?? ''))) {
                unset($classementTour[$ref]);
            }
        }

        $tours[] = [
            'id'             => $tourId,
            'classement'     => $classementTour,
            'tireursIndex'   => $tireursIndex,
            'poules'         => $poules,
        ];
    }

    return [
        'titreLong'    => (string)($this->xml->attributes()['TitreLong'] ?? ''),
        'date'         => $dateCompet,
        'organisateur' => (string)($this->xml->attributes()['Organisateur'] ?? ''),
        'tours'        => $tours,
    ];
}


    private function parseTableau(): array
{
    $attr = $this->xml->attributes();

    // Index des tireurs
    $tireursIndex = [];
    foreach ($this->xml->Tireurs->Tireur ?? [] as $t) {
        $ta = $t->attributes();
        $id = (int)($ta['ID'] ?? 0);
        $tireursIndex[$id] = [
            'id'     => $id,
            'nom'    => (string)($ta['Nom'] ?? ''),
            'prenom' => (string)($ta['Prenom'] ?? ''),
            'club'   => (string)($ta['Club'] ?? ''),
            'nation' => (string)($ta['Nation'] ?? ''),
        ];
    }

    // Index des arbitres
    $arbitresIndex = [];
    foreach ($this->xml->Arbitres->Arbitre ?? [] as $a) {
        $aa = $a->attributes();
        $id = (int)($aa['ID'] ?? 0);
        $arbitresIndex[$id] = trim(
            (string)($aa['Prenom'] ?? '') . ' ' . (string)($aa['Nom'] ?? '')
        );
    }

    $rangInitialIndex = [];
    foreach ($this->xml->Phases->PhaseDeTableaux as $phase) {
        foreach ($phase->Tireur ?? [] as $t) {
            $ta  = $t->attributes();
            $ref = (int)($ta['REF'] ?? 0);
            $ri  = (int)($ta['RangInitial'] ?? 0);
            if ($ref > 0 && $ri > 0) {
                $rangInitialIndex[$ref] = $ri;
            }
        }
    }

    $suites = [];
    $suitesXml = $this->xml->xpath('//PhaseDeTableaux/SuiteDeTableaux');
    foreach ($suitesXml as $suite) {
            $sa    = $suite->attributes();
            $titre = (string)($sa['Titre'] ?? '');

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
    $heure   = (string)($ma['Heure'] ?? '');
    $piste   = (string)($ma['Piste'] ?? '');

    $arbRef = 0;
    foreach ($match->Arbitre ?? [] as $arb) {
        $arbRef = (int)($arb->attributes()['REF'] ?? 0);
        break;
    }

    $tireurs = [];
    $xmlSlot = 0;
    $xmlCount = count($match->Tireur);
    foreach ($match->Tireur ?? [] as $t) {
        $ta2 = $t->attributes();
        $ref = (int)($ta2['REF'] ?? 0);
        $slot = $xmlSlot++;
        if ($ref === 0) continue; // exempt individuel
        $tireurs[] = [
            'slot'        => $xmlCount > 1 ? $slot : null,
            'ref'         => $ref,
            'score'       => (string)($ta2['Score'] ?? ''),
            'statut'      => (string)($ta2['Statut'] ?? ''),
            'rangInitial' => $rangInitialIndex[$ref]
                     ?? ((int)($ta2['RangInitial'] ?? 0)
                     ?: (int)($ta2['Place'] ?? 0)),
        ];
    }

    // ← Toujours stocker le match, même si 0 tireurs (match non joué / double exempt)
    $tableaux[$taille][$matchId] = [
        'tireurs' => $tireurs,
        'arbitre' => $arbitresIndex[$arbRef] ?? '',
        'heure'   => $heure,
        'piste'   => $piste,
    ];
}
            }

            $suites[] = [
                'titre'            => $titre,
                'taillePrincipale' => $taillePrincipale,
                'tableaux'         => $tableaux,
            ];
        }

    return [
        'titreLong'    => (string)($attr['TitreLong'] ?? ''),
        'date'         => (string)($attr['Date'] ?? ''),
        'organisateur' => (string)($attr['Organisateur'] ?? ''),
        'tireursIndex' => $tireursIndex,
        'suites'       => $suites,
    ];
}

    public function parseInscrits(): array
    {
    $attr       = $this->xml->attributes();
    $dateCompet = (string)($attr['Date'] ?? '');

    // --- Récupération du RangInitial depuis la première phase ---
    $rangInitialIndex = [];

    // Cas 1 : il y a des TourDePoules
    $premierTour = $this->xml->Phases->TourDePoules[0] ?? null;

    // Cas 2 : pas de poules → on prend la PhaseDeTableaux
    if ($premierTour === null) {
        $premierTour = $this->xml->Phases->PhaseDeTableaux[0] ?? null;
    }

    if ($premierTour !== null) {
        foreach ($premierTour->Tireur ?? [] as $t) {
            $ta  = $t->attributes();
            $ref = (int)($ta['REF'] ?? 0);
            if ($ref > 0) {
                $rangInitialIndex[$ref] = (int)($ta['RangInitial'] ?? 0);
            }
        }
    }    

    // --- Tireurs ---
    $tireurs = [];
    foreach ($this->xml->Tireurs->Tireur ?? [] as $t) {
        $ta   = $t->attributes();
        $id   = (int)($ta['ID'] ?? 0);
        $club = trim((string)($ta['Club'] ?? ''));

        $statut = strtoupper(trim((string)($ta['Statut'] ?? '')));

        $tireurs[] = [
            'id'             => $id,
            'nom'            => (string)($ta['Nom'] ?? ''),
            'prenom'         => (string)($ta['Prenom'] ?? ''),
            'club'           => $club !== '' ? mb_convert_case(mb_strtolower($club, 'UTF-8'), MB_CASE_TITLE, 'UTF-8') : 'xxxxx',
            'nation'         => (string)($ta['Nation'] ?? ''),
            'ranking'        => $rangInitialIndex[$id] ?? 999,
            'statut'         => $statut,
            'statut_libelle' => $this->libelleStatut($statut),  // ← $statut maintenant défini
            'dateNaissance'  => (string)($ta['DateNaissance'] ?? ''),
            'categorie'      => self::calcCategorie((string)($ta['DateNaissance'] ?? ''), $dateCompet),
        ];
    }
        
        $ordreStatut = ['' => 0, 'N' => 0, 'Q' => 0,
            'A' => 0, 'AB' => 0, 'ABD' => 0, 'DNF' => 0, 'MED' => 0,
            'DNS' => 1, 'ABS' => 1, 'F' => 2, 'E' => 3];
        usort($tireurs, function($a, $b) use ($ordreStatut) {
            $oa = $ordreStatut[$a['statut']] ?? 99;
            $ob = $ordreStatut[$b['statut']] ?? 99;
            return $oa <=> $ob ?: $a['ranking'] <=> $b['ranking'];
        });
        
         // --- Arbitres ---
        $arbitres = [];
        foreach ($this->xml->Arbitres->Arbitre ?? [] as $a) {
            $aa      = $a->attributes();
            $clubArb = trim((string)($aa['Club'] ?? ''));

            $arbitres[] = [
                'nom'      => (string)($aa['Nom'] ?? ''),
                'prenom'   => (string)($aa['Prenom'] ?? ''),
                'club'     => $clubArb !== '' ? mb_convert_case(mb_strtolower($clubArb, 'UTF-8'), MB_CASE_TITLE, 'UTF-8') : 'xxxxx',
                'nation'   => (string)($aa['Nation'] ?? ''),
                'diplome'  => $this->libelleDiplome((string)($aa['Categorie'] ?? '')),
                'categorie'=> self::calcCategorie((string)($aa['DateNaissance'] ?? ''), $dateCompet),
            ];
        }

        usort($arbitres, fn($a, $b) => $a['nom'] <=> $b['nom']);

        return [
            'titreLong'    => (string)($attr['TitreLong'] ?? ''),
            'date'         => $dateCompet,
            'organisateur' => (string)($attr['Organisateur'] ?? ''),
            'tireurs'      => $tireurs,
            'arbitres'     => $arbitres,
        ];
    }

    private function normalizeParcoursSex(string $sex): string
    {
        return match (mb_strtoupper(trim($sex), 'UTF-8')) {
            'M', 'H', 'HOMME', 'HOMMES', 'MASCULIN', 'MALE' => 'M',
            'F', 'FEMME', 'FEMMES', 'FEMININ', 'FEMALE', 'D', 'DAMES' => 'F',
            default => 'X',
        };
    }

    private function parseCompetitionIndividuelleParcours(int $tireurId): array
    {
        if ($tireurId <= 0) {
            throw new RuntimeException('Paramètre tireur_id manquant ou invalide.');
        }

        $attr = $this->xml->attributes();
        $sexeCompetition = $this->normalizeParcoursSex((string)($attr['Sexe'] ?? ''));

        $tireursIndex = [];
        foreach ($this->xml->Tireurs->Tireur ?? [] as $t) {
            $ta = $t->attributes();
            $id = (int)($ta['ID'] ?? 0);
            if ($id <= 0) continue;

            $tireursIndex[$id] = [
                'id'         => $id,
                'nom'        => (string)($ta['Nom'] ?? ''),
                'prenom'     => (string)($ta['Prenom'] ?? ''),
                'club'       => (string)($ta['Club'] ?? ''),
                'nation'     => (string)($ta['Nation'] ?? ''),
                'classement' => (int)($ta['Classement'] ?? 0),
                'rangFinal'  => (int)($ta['RangFinal'] ?? 0),
                'statut'     => (string)($ta['Statut'] ?? ''),
                'sexe' => $this->normalizeParcoursSex((string)($ta['Sexe'] ?? $ta['Genre'] ?? '')),
            ];
        }

        $tireur = $tireursIndex[$tireurId] ?? null;
        if ($tireur === null) {
            throw new RuntimeException('Tireur introuvable dans le XML.');
        }

        $sexe = $sexeCompetition !== 'X' ? $sexeCompetition : $tireur['sexe'];

        return [
            'titreLong'       => (string)($attr['TitreLong'] ?? ''),
            'titreCourt'      => (string)($attr['TitreCourt'] ?? ''),
            'arme'            => (string)($attr['Arme'] ?? ''),
            'categorie'       => (string)($attr['Categorie'] ?? ''),
            'date'            => (string)($attr['Date'] ?? ''),
            'organisateur'    => (string)($attr['Organisateur'] ?? ''),
            'urlOrganisateur' => (string)($attr['URLorganisateur'] ?? ''),
            'sexe'            => $sexe,
            'sexeTireur' => $sexe,
            'tireur'          => $tireur,
            'phases'          => $this->extractParcoursPhases($tireurId, $tireursIndex, $sexe),
            'tableaux'        => $this->extractParcoursTableaux($tireurId, $tireursIndex, $sexe),
        ];
    }

    // -------------------------------------------------------------------------
    // Extraction phases / tableaux / matches
    // -------------------------------------------------------------------------

    private function extractParcoursPhases(int $tireurId, array $tireursIndex, string $sexe, string $node = 'Tireur', array $detailsMatchs = []): array
    {
        $result = [];

        foreach ($this->xml->Phases->TourDePoules ?? [] as $tourDePoules) {
            $tourAttr = $tourDePoules->attributes();
            $tourId   = trim((string)($tourAttr['ID'] ?? ''));

            // RangFinal global du tireur dans ce tour
            $rangFinalGlobal = 0;
            $statutTour = ''; 
            foreach ($tourDePoules->{$node} ?? [] as $globalTireur) {
                $gta = $globalTireur->attributes();
                if ((int)($gta['REF'] ?? 0) === $tireurId) {
                    $rangFinalGlobal = (int)($gta['RangFinal'] ?? 0);
                    $statutTour      = (string)($gta['Statut'] ?? '');
                    break;
                }
            }

            // Poule du tireur
            foreach ($tourDePoules->Poule ?? [] as $poule) {
                $found = false;

                foreach ($poule->{$node} ?? [] as $pouleTireur) {
                    $pta = $pouleTireur->attributes();
                    if ((int)($pta['REF'] ?? 0) !== $tireurId) continue;

                    $found       = true;
                    $rangPoule   = (int)($pta['RangPoule'] ?? 0);
                    $nbVictoires = (int)($pta['NbVictoires'] ?? 0);
                    $nbMatches   = (int)($pta['NbMatches'] ?? 0);
                    $td          = (int)($pta['TD'] ?? 0);
                    $tr          = (int)($pta['TR'] ?? 0);

                    $matches = [];
                    foreach ($poule->Match ?? [] as $match) {
                        $matchData = $this->extractMatchForTireur($match, $tireurId, $tireursIndex, $sexe, $node, $detailsMatchs);
                        if ($matchData !== null) {
                            $matches[] = $matchData;
                        }
                    }

                    $result[] = [
                        'tour'        => $this->tourLabel($tourId),
                        'statut'      => $statutTour,
                        'rangPoule'   => $rangPoule,
                        'nbVictoires' => $nbVictoires,
                        'nbMatches'   => $nbMatches,
                        'td'          => $td,
                        'tr'          => $tr,
                        'rangFinal'   => $rangFinalGlobal,
                        'matches'     => $matches,
                    ];

                    break;
                }

                if ($found) break;
            }
        }

        return $result;
    }

    private function extractParcoursTableaux(int $tireurId, array $tireursIndex, string $sexe, string $node = 'Tireur', array $detailsMatchs = []): array
    {
        $result = [];

        foreach ($this->xml->Phases->PhaseDeTableaux ?? [] as $phase) {
            foreach ($phase->SuiteDeTableaux ?? [] as $suite) {
                foreach ($suite->Tableau ?? [] as $tableau) {
                    $tableauAttr = $tableau->attributes();
                    $titre       = (string)($tableauAttr['Titre'] ?? '') ?: $this->teamRoundLabel((int)($tableauAttr['Taille'] ?? 0));

                    $matches = [];
                    foreach ($tableau->Match ?? [] as $match) {
                        $matchData = $this->extractMatchForTireur($match, $tireurId, $tireursIndex, $sexe, $node, $detailsMatchs);
                        if ($matchData !== null) {
                            $matches[] = $matchData;
                        }
                    }

                    if (!empty($matches)) {
                        $result[] = [
                            'titre'   => $this->lowercaseFirst($titre),
                            'matches' => $matches,
                        ];
                    }
                }
            }
        }

        return $result;
    }

    /** Distinguer un resultat joue d'une programmation, exemption ou victoire administrative. */
    private function parcoursMatchPlayed(SimpleXMLElement $match, string $node): bool
    {
        $participants = [];
        foreach ($match->{$node} ?? [] as $entry) {
            if ((int)($entry['REF'] ?? 0) > 0) $participants[] = $entry;
        }
        if (count($participants) !== 2) return false;
        $scores = array_map(static fn($p) => (string)($p['Score'] ?? ''), $participants);
        if (!is_numeric($scores[0]) || !is_numeric($scores[1])) return false;
        if (max((float)$scores[0], (float)$scores[1]) <= 0) return false;
        foreach ($participants as $i => $entry) {
            $status = strtoupper(trim((string)($entry['Statut'] ?? '')));
            if ((float)$scores[$i] === 0.0 && in_array($status, ['F','MED','DNS','ABS','E','X','DSQ'], true)) return false;
        }
        return true;
    }

    private function extractMatchForTireur(
        SimpleXMLElement $match,
        int $tireurId,
        array $tireursIndex,
        string $sexe,
        string $node = 'Tireur',
        array $detailsMatchs = []
    ): ?array {
        $self     = null;
        $opponent = null;

        foreach ($match->{$node} ?? [] as $t) {
            $ta  = $t->attributes();
            $ref = (int)($ta['REF'] ?? 0);

            if ($ref === $tireurId) {
                $self = [
                    'ref'    => $ref,
                    'score'  => (string)($ta['Score'] ?? ''),
                    'statut' => (string)($ta['Statut'] ?? ''),
                ];
            } else {
                $opponent = [
                    'ref'   => $ref,
                    'score' => (string)($ta['Score'] ?? ''),
                ];
            }
        }

        if ($self === null || !$this->parcoursMatchPlayed($match, $node)) return null;

        $scoreSelf = ($self['score'] !== '') ? $self['score'] : '?';
        $scoreOpp  = (($opponent['score'] ?? '') !== '') ? $opponent['score'] : '?';

        $nomAdversaire = null;
        $nation        = '';

        if ($opponent !== null && isset($tireursIndex[$opponent['ref']])) {
            $adv    = $tireursIndex[$opponent['ref']];
            $nomAdversaire = trim(($adv['prenom'] ?? '') . ' ' . ($adv['nom'] ?? ''));
            $club          = trim((string)($adv['club'] ?? ''));
            if ($club !== '') {
                $club          = mb_convert_case(mb_strtolower($club, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
                $nomAdversaire .= ' de ' . $club;
            }
            $nation = (string)($adv['nation'] ?? '');
        }

        if ($opponent !== null && $opponent['ref'] > 0 && $nomAdversaire === null) $nomAdversaire = ($node === 'Equipe' ? 'Equipe ' : 'Tireur ') . $opponent['ref'];

        $detailEquipe = $detailsMatchs
            ? ($detailsMatchs[dom_import_simplexml($match)->getNodePath()] ?? null)
            : null;

        return [
            'resultat'       => $this->matchResultText($self['statut']),
            'resultat_class' => $this->matchResultClass($self['statut']),
            'opponent'       => $nomAdversaire,
            'nation'         => $nation,
            'score_self'     => $scoreSelf,
            'score_opp'      => $scoreOpp,
            'detailEquipe'   => !empty($detailEquipe['assauts']) ? $detailEquipe : null,
            'phrase'         => null,
        ];
    }

    // -------------------------------------------------------------------------
    // Méthodes utilitaires
    // -------------------------------------------------------------------------

    private function matchResultText(string $statut): string
    {
        return match ($statut) {
            'D'     => 'perdu',
            'A'     => 'abandonné',
            default => 'gagné',
        };
    }

    private function matchResultClass(string $statut): string
    {
        return match ($statut) {
            'D'     => 'danger',
            'A'     => 'danger',
            default => 'success',
        };
    }

    private function isFeminin(string $sexe): bool
    {
        return strtoupper(trim($sexe)) === 'F';
    }

    private function titreTireurMaj(string $sexe): string
    {
        return $this->isFeminin($sexe) ? 'Elle' : 'Il';
    }

    private function titreTireurMin(string $sexe): string
    {
        return $this->isFeminin($sexe) ? 'elle' : 'il';
    }

    private function titreTireuse(string $sexe): string
    {
        return $this->isFeminin($sexe) ? 'tireuse' : 'tireur';
    }

    private function placeTireur(int $place, string $sexe): string
    {
        if ($place <= 0) return 'non classé';
        if ($place > 1)  return $place . 'ème';
        return $sexe === 'F' ? '1ère' : '1er';
    }

    private function tourLabel(string $tourId): string
    {
        $num = (int)preg_replace('/\D+/', '', $tourId);
        if ($num <= 0) $num = 1;
        return $num === 1 ? '1er' : $num . 'ème';
    }

    private function lowercaseFirst(string $text): string
    {
        if ($text === '') return '';
        return mb_strtolower(mb_substr($text, 0, 1, 'UTF-8'), 'UTF-8')
             . mb_substr($text, 1, null, 'UTF-8');
    }

    private function libelleDiplome(string $code): string
    {
        return match ($code) {
            'FD'    => 'Formation Départemental',
            'D'     => 'Départemental',
            'FID'   => 'Régional',
            'ID'    => 'Formation Interdépartemental',
            'FR'    => 'Formation Régional',
            'R'     => 'Régional',
            'FN'    => 'Formation National',
            'N'     => 'National',
            'C'     => 'International C',
            'IC'    => 'International C',
            'FI'    => 'Formation International',
            'I'     => 'International',
            'B'     => 'International B',
            'IB'    => 'International B',
            'IA'    => 'International A',
            ''      => 'xxxxx',
            default => $code,
        };
    }

    private function libelleStatut(string $code): string
{
    return match ($code) {
        ''      => 'Présent',
        'N'     => 'Présent',
        'Q'     => 'Présent',
        'DNS', 'ABS' => 'Absent',
        'A', 'AB', 'ABD', 'DNF', 'MED' => 'Abandon',
        'E'     => 'Exclusion',
        'F'     => 'Forfait',
        default => $code,
    };
}

    public static function calcCategorie(string $dateNaissance, string $dateCompet): string
    {
        // Format attendu : DD.MM.YYYY
        $anneeNaissance = (int)substr($dateNaissance, 6, 4);
        $anneeCompet    = (int)substr($dateCompet, 6, 4);
        $moisCompet     = (int)substr($dateCompet, 3, 2);

        if ($anneeNaissance === 0 || $anneeCompet === 0) {
            return 'xxxxx';
        }

        $diff           = $anneeCompet - $anneeNaissance;
        $apresSeptembre = $moisCompet >= 9;

        $categories = [
            // Avant septembre (mois <= 8)
            [0,  5,  'M5',         false],
            [6,  7,  'M7',         false],
            [8,  9,  'M9',         false],
            [10, 11, 'M11',        false],
            [12, 13, 'M13',        false],
            [14, 15, 'M15',        false],
            [16, 17, 'M17',        false],
            [18, 20, 'M20',        false],
            [21, 39, 'Séniors',    false],
            [40, 49, 'Vétérans 1', false],
            [50, 59, 'Vétérans 2', false],
            [60, 69, 'Vétérans 3', false],
            [70, PHP_INT_MAX, 'Vétérans 4', false],
            // Après septembre (mois >= 9)
            [0,  4,  'M5',         true],
            [5,  6,  'M7',         true],
            [7,  8,  'M9',         true],
            [9,  10, 'M11',        true],
            [11, 12, 'M13',        true],
            [13, 14, 'M15',        true],
            [15, 16, 'M17',        true],
            [17, 19, 'M20',        true],
            [20, 38, 'Séniors',    true],
            [39, 48, 'Vétérans 1', true],
            [49, 58, 'Vétérans 2', true],
            [59, 68, 'Vétérans 3', true],
            [69, PHP_INT_MAX, 'Vétérans 4', true],
        ];

        foreach ($categories as [$min, $max, $label, $isAfterSeptember]) {
            if ($isAfterSeptember === $apresSeptembre && $diff >= $min && $diff <= $max) {
                return $label;
            }
        }

        return 'xxxxx';
    }
}
