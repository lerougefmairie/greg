<?php
/**
 * ============================================================
 * INTÉGRATION dans EpreuveParser.php existant
 * ============================================================
 *
 * 1. Ajouter le trait en haut de EpreuveParser.php :
 *
 *    require_once 'EpreuveParserEquipe.php';
 *
 *    class EpreuveParser {
 *        use EpreuveParserEquipeTrait;
 *        // ... reste du code existant ...
 *    }
 *
 * 2. Dans la méthode parse(), ajouter le cas CompetitionParEquipes :
 *
 *    public function parse(string $mode = 'Classement', array $params = []): array
 *    {
 *        return match ($this->doctype) {
 *            'CompetitionIndividuelle' => match ($mode) {
 *                'Parcours' => $this->parseCompetitionIndividuelleParcours(...),
 *                'Poules'   => $this->parsePoules(),
 *                'Tableau'  => $this->parseTableau(),
 *                'Inscrits' => $this->parseInscrits(),
 *                default    => $this->parseCompetitionIndividuelle(),
 *            },
 *            // ← NOUVEAU BLOC :
 *            'CompetitionParEquipes' => match ($mode) {
 *                'Inscrits' => $this->parseInscritsPE(),
 *                'Poules'   => $this->parsePoulesPE(),
 *                'Tableau'  => $this->parseTableauPE(),
 *                default    => $this->parseClassementPE(),
 *            },
 *            default => throw new RuntimeException(
 *                'Doctype non géré : ' . htmlspecialchars($this->doctype)
 *            ),
 *        };
 *    }
 *
 * 3. Dans afficher.php, ajouter la sélection du template de vue :
 *
 *    // Après $data = $parser->parse($mode) :
 *    if ($parser->doctype === 'CompetitionParEquipes') {
 *        $templateFile = match ($mode) {
 *            'Inscrits' => 'inscrits_equipe.php',
 *            'Poules'   => 'poules_equipe.php',     // à venir
 *            'Tableau'  => 'tableau_equipe.php',     // à venir
 *            default    => 'classement_equipe.php',  // à venir
 *        };
 *    } else {
 *        $templateFile = match ($mode) { ... }; // logique individuelle existante
 *    }
 *    include $templateFile;
 *
 * ============================================================
 * STRUCTURE des données retournées par parseInscritsPE()
 * ============================================================
 *
 * [
 *   'titreLong'    => string,
 *   'date'         => string  (DD.MM.YYYY),
 *   'lieu'         => string,
 *   'organisateur' => string,
 *   'equipes'      => [
 *     [
 *       'id'          => int,
 *       'nation'      => string  (ex: 'FRA'),
 *       'nom'         => string  (ex: 'France Team'),
 *       'classement'  => int,    // classement final (attribut @Classement)
 *       'rangInitial' => int,    // rang de départ dans les tableaux
 *       'membres'     => [
 *         [
 *           'id'            => int,
 *           'nom'           => string,
 *           'prenom'        => string,
 *           'nation'        => string,
 *           'dateNaissance' => string,
 *           'lateralite'    => string,
 *           'licence'       => string,
 *         ], ...
 *       ],
 *     ], ...
 *   ],
 *   'arbitres' => [
 *     [
 *       'nom'       => string,
 *       'prenom'    => string,
 *       'nation'    => string,
 *       'club'      => string,
 *       'diplome'   => string,
 *       'categorie' => string,
 *     ], ...
 *   ],
 * ]
 */
