# Fred — gestion des compétitions

Accès public uniquement par `fred.php`. Aucun lien ajouté au menu de Greg. La page de connexion reste limitée au logo et au formulaire, avec une inscription sur une vue séparée.

## Installation et mise à jour

- Installation initiale : exécuter `sql/001_fred.sql`, puis `sql/002_tournaments.sql` dans la base de Greg.
- Installation déjà existante : exécuter uniquement `sql/002_tournaments.sql`, une seule fois. Ne pas réexécuter cette migration après son succès.
- Sauvegarder la base avant migration. Le script 002 crée `fred_tournaments` et ajoute les colonnes `tournament_id`, `competition_type` et `organizer` dans `fred_competitions`. Les données existantes sont conservées ; les anciennes compétitions sont individuelles et hors tournoi par défaut.
- Déployer `fred.php` et le répertoire `fred/`. Les comptes et la connexion PDO de Fred restent inchangés. Aucun SQL de migration n’est exécuté automatiquement par la page.

## Tournois

Un tournoi appartient à son créateur et comporte un nom, un lieu, une date de début et une date de fin. Sa page regroupe ses compétitions et permet de modifier ses informations.

Une compétition peut rester hors tournoi. Le menu Tournoi dans son onglet Configuration permet de la rattacher, de la déplacer ou de la détacher plus tard. Seuls les tournois du même propriétaire sont proposés et acceptés côté serveur. La date de la compétition doit être dans la période du tournoi ; une réduction de cette période qui exclurait des compétitions est refusée.

## Création d’une compétition

Choisir d’abord Individuelle, Par équipe ou À partir d’un XML. Renseigner ensuite le nom, le lieu et l’organisateur en texte libre ; l’arme, la catégorie et le sexe par listes déroulantes ; la date par le calendrier natif du navigateur. Le tournoi est facultatif. La date de début et le lieu du tournoi sont proposés quand on crée depuis celui-ci.

Le type sportif est conservé après création. Pour les épreuves par équipes, l’onglet des inscrits devient Équipes, avec le nom, le club, la liste libre des tireurs et le classement initial. La gestion détaillée des compositions et relais reste à développer.

## Import XML

## Accès et saisie des poules

### Affectation des arbitres

Le bouton turquoise Attribuer les arbitres ouvre la sélection des arbitres présents du tournoi (ou de la compétition hors tournoi), avec leur disponibilité et le nombre d’arbitres souhaité par poule. Une sélection manuelle permet d’ajouter les arbitres absents ou occupés. Le tirage est aléatoire et utilise un appariement maximal : un arbitre sélectionné ne sert qu’une fois dans ce tirage ; les places impossibles à pourvoir restent vides et sont signalées en rouge avec un accès au choix manuel. Seules les poules non commencées sont réattribuées. Les affectations des poules commencées ou terminées restent conservées.

Les contraintes reprennent Nation/Ligue/Club dans l’ordre enregistré, avec toutes les affiliations des arbitres. Nation est ignorée seulement si tous les participants actifs ont une seule nation qui est aussi celle de l’arbitre. La Ligue et le Club continuent à s’appliquer. Les réservations dans les autres poules du tournoi du même jour sont vérifiées : même horaire, chevauchement, ou poule encore en cours. Une poule terminée libère l’arbitre pour un horaire différent. Les inscriptions du même arbitre sont regroupées par nom et prénom normalisés.

Les arbitres apparaissent auprès de la piste et de l’horaire. Modifier permet de changer le groupe d’arbitres ou d’échanger les groupes de deux poules. Une case de dérogation confirme explicitement un choix manuel malgré les indisponibilités ou affiliations. Les affectations sont enregistrées dans le JSON des poules, sans migration SQL, sous contrôle de propriétaire, CSRF et révision du tirage. Test dédié : `php fred/tests/pool-referees.php`.

Dans Poules, le champ Numéro de poule ouvre directement sa grille de résultats (Entrée ou Saisir cette poule). Les cases affichent V suivi du score pour les victoires, D suivi du score pour les défaites ; le focus affiche seulement le nombre. V utilise la limite du tour, W suivi du score reste un raccourci de saisie pour une victoire avant la limite et s’affiche ensuite comme V. Les explications sous la grille et la surbrillance de ligne au survol sont retirées.

Une affiliation commune à toute la poule est ignorée pour la numérotation et les priorités de rencontres : une nation unique laisse la priorité à Ligue puis Club, dans l’ordre configuré. Les avertissements associés au critère constant ne sont plus affichés, y compris sur les poules déjà enregistrées. Les autres avertissements restent applicables. Les tirages existants ne sont pas renumérotés automatiquement.

Chaque participant de la grille dispose du bouton Statut : MED (abandon médical), DNF (abandon technique), DNS (non présent), E (exclusion disciplinaire), ou Actif. Confirmer un de ces statuts annule toutes ses rencontres enregistrées dans cette poule et les exclut du calcul et de l’attente de fin de poule. Les autres rencontres sont conservées ; la position du participant reste visible et les cases de ses rencontres affichent son statut. Le retour à Actif ne restaure pas les anciens scores. DNS met également sa présence à Non ; quitter DNS remet sa présence à Oui. Cette saisie est distincte du retrait DNS avant matchs proposé dans la liste des participants. Les compositions ne peuvent plus être modifiées tant qu’un statut de grille reste posé. Les contrôles de propriétaire, CSRF et révision du tour restent appliqués. Les statuts sont enregistrés dans le JSON existant, sans migration SQL.

Tests : `php fred/tests/pool-status.php`, `php fred/tests/pool-score-tokens.php`, `node fred/tests/pool-score-grid.cjs`, `node fred/tests/pool-scores.cjs`, et les contrôles existants de poules, planning, DNS et rééquilibrage.

## Règles d’import XML

Le choix de classement comporte désormais au maximum deux options : **Classement**, qui lit `Classement` puis `Ranking` si la valeur n’est pas exploitable pour ce participant, et **Rang initial (première phase)**. Cette seconde option lit les `RangInitial` des participants de la toute première phase de `Phases`, reliés par leur `REF` aux `ID` des inscrits ; elle n’est proposée que si au moins un inscrit dispose d’un rang positif dans cette phase. Les phases suivantes et les attributs RangInitial des fiches générales ne sont pas utilisés. Sans seconde option, aucun choix n’est demandé. Un participant sans rang dans la première phase reste sans classement si cette option est choisie. Ces règles remplacent les anciennes descriptions de sélection des champs ci-dessous.

Le niveau des arbitres est repris de `Categorie` lorsque `Niveau` est vide : IA/I/IB → Inter B, IC/C → Inter C, N → National, FN → Formation National, R → Régional, FR → Formation Régional, D → Départemental, FD → Formation Départemental. Les libellés correspondent aux choix existants de Fred. Test : `php fred/tests/xml-referee-level.php`.

La prévisualisation propose le choix du champ à utiliser lorsque plusieurs champs de classement existent (`Classement`, `RangInitial`, ou `Ranking`). `Classement` seul est désormais accepté même dans un XML de résultats ; `RangInitial` correspond au premier tour. Le choix est appliqué sans substitution par un autre champ si une valeur est vide ou nulle. Les lignes ignorées sont affichées avec leur ID et leurs affiliations ; cocher « Compléter et importer » permet de saisir leur nom, prénom et sexe avant création, en conservant les autres données XML. Les lignes non cochées restent ignorées. Ces règles remplacent les anciennes règles de classement décrites ci-dessous. Tests : `php fred/tests/xml-review.php` et `php fred/tests/xml-ranking.php`.

Le classement initial est lu dans `RangInitial`, puis `Ranking` si le premier est vide ou absent. Pour les bases de participants uniquement, `Classement` reste le dernier recours. Dans un XML de résultats, `Classement` seul ne sert pas de classement initial. Les valeurs nulles, négatives ou non numériques restent sans classement. Test : `php fred/tests/xml-ranking.php` (chemin du XML fourni facultatif).

Les séquences d’accents UTF-8 mal relues comme du Latin-1/Windows-1252 (par exemple Mã©dã©ric) sont corrigées dans les fiches tireurs et arbitres avant mise en casse, à l’import et à la lecture des fiches existantes. Les données déjà enregistrées ne sont pas réécrites automatiquement ; une sauvegarde de fiche conserve la correction. Test : `php fred/tests/accents.php` (chemin du XML fourni facultatif).

Les fiches individuelles dont le nom et le prénom sont tous deux vides (ou composés d’espaces) sont ignorées. Le nombre de fiches ignorées est signalé avant validation. Une fiche ne contenant qu’un nom ou qu’un prénom reste refusée. Test : `php fred/tests/xml-empty.php`, avec le chemin d’un XML facultatif pour vérifier le fichier fourni (82 tireurs conservés, 2 fiches vides ignorées).

Formats reconnus : `CompetitionIndividuelle`, `CompetitionParEquipes`, `BaseCompetitionIndividuelle` et `BaseCompetitionParEquipes`. Les exports de bases de participants sont pris en charge, notamment le format du fichier Cabries transmis. Le fichier est limité à 5 Mo et 5 000 inscrits/arbitres ; les entités XML et les déclarations externes sont refusées. Ajuster les limites PHP `upload_max_filesize` et `post_max_size` si nécessaire pour accepter un fichier de 5 Mo.

L’import prépare un brouillon privé en session (expiration après une heure). Les informations détectées sont affichées pour correction avant création : seuls les champs obligatoires manquants doivent être complétés. À validation, la compétition, ses inscrits/équipes et ses arbitres sont créés dans une seule transaction. Les fichiers ne sont pas conservés dans un répertoire public. Les poules, tableaux, résultats, paramètres de formule et affectations du XML ne sont pas importés à ce stade.

## Autres fonctions

Connexion/déconnexion, comptes privés ; configuration des épreuves ; ajout/suppression des inscrits, équipes, arbitres, pistes et horaires ; sauvegarde des premiers paramètres de formule. La génération du premier tour de poules individuel est disponible. Les tours suivants, les tableaux, la saisie des résultats et la publication dans Greg restent à développer.

## Vérification

`php fred/tests/smoke.php` exécute des tests avec une base SQLite temporaire et des sessions de test isolées : inscription, création de tournois/compétitions, rattachement/détachement, regroupement, périodes de dates, propriété, CSRF, équipes, prévisualisation et validation d’import, XML invalide/externe/volumineux et deux fichiers XML existants. Les fichiers temporaires sont supprimés en fin de test.

La migration MySQL, l’envoi multipart d’un fichier depuis le navigateur, la connexion MySQL et le rendu visuel restent à vérifier sur le serveur cible.

## Sécurité

Requêtes préparées, mots de passe hachés, jetons CSRF, contrôles de propriété côté serveur et échappement HTML. Utiliser HTTPS. Les fichiers PHP internes et les répertoires SQL/tests sont protégés par `.htaccess` sous Apache ; reproduire les protections avec un autre serveur.

### Bases de participants
Pour les racines BaseCompetition*, Classement est repris comme classement initial si RangInitial est absent. Dans un XML Competition* de résultats, Classement reste un résultat final et ne sert pas de classement initial. Les licences sont conservées sous forme de texte avec leurs zéros initiaux. Les identifiants source, nations, dates de naissance, latéralités, points et sexes des inscrits sont conservés dans les données JSON, sans affichage de nouvelles colonnes à cette étape. Les entraîneurs ne sont pas importés ; leur nombre est signalé avant validation. Aucun téléchargement des images référencées dans le XML.
Aucune nouvelle migration SQL requise pour cette adaptation.

## Fiche tireur

Champs affichés et modifiables dans l’onglet Inscrits : Nom *, Prénom *, Présence (Oui par défaut / Non), Classement initial, Club, Ligue, Nation, Date de naissance, Licence FFE, Licence FIE et Sexe *. Seuls Nom, Prénom et Sexe sont obligatoires. Les dates sont validées et enregistrées au format ISO ; les licences restent des chaînes de texte pour conserver les zéros initiaux. Le bouton Modifier permet aussi de changer la présence des tireurs déjà inscrits. Les contrôles du propriétaire et du rattachement à la compétition sont appliqués avant toute modification.

Pour les compétitions, Lieu et Organisateur sont facultatifs à la création et dans la configuration. Le lieu du tournoi reste obligatoire.

À l’import XML, Ligue est reprise ; Sexe peut être complété depuis le sexe de l’épreuve quand celui-ci est M ou F ; la présence vaut Oui. LicenceNat/LicenceFFE alimentent la licence FFE, LicenceFIE la licence FIE. Le champ générique Licence des fichiers internationaux (Domaine I ou Championnat FIE/EFC), dont Cabriès, alimente la licence FIE conformément au choix confirmé par l’utilisateur ; dans les fichiers nationaux, il alimente la licence FFE. Les champs obligatoires sont contrôlés pour les tireurs importés également.

Les anciennes fiches restent lisibles, avec présence Oui par défaut. Une ancienne licence générique déjà enregistrée est conservée sans attribution arbitraire à FFE/FIE ; la fiche de modification affiche sa valeur pour permettre de la reporter dans la bonne rubrique. Cette évolution utilise les données JSON existantes : aucune migration SQL supplémentaire.
## Liste des inscrits et imports Fred

La liste individuelle dispose du tri par colonne (dont dates et nombres), de la recherche, du choix du nombre de lignes et de la pagination en JavaScript local sans dépendance distante. Les colonnes entièrement vides sont masquées sur la totalité des inscrits, indépendamment du filtre et de la page affichée. Les lignes sont surlignées au survol et au focus clavier.

Le bouton principal ouvre une fenêtre modale native avec fermeture par Échap et gestion du focus du navigateur. Son libellé est « Ajouter une tireuse » pour une compétition Dames. La modification ouvre également la fiche en modale.

Trois imports sont disponibles : un inscrit du même tournoi, tous les inscrits d’une autre compétition individuelle du tournoi et un tireur recherché dans la base générale Fred. Cette dernière correspond aux inscriptions de toutes les compétitions Fred du compte connecté, y compris hors tournoi. Aucune lecture de la base des tireurs de Greg. Les imports copient les fiches sans modifier la source, réinitialisent la présence à Oui et ignorent les doublons, les fiches incomplètes et les sexes incompatibles. Aucun SQL de migration supplémentaire.

Tests métier isolés validés ; comportement visuel des fenêtres et interactions de tri à confirmer dans le navigateur cible.

## Pointage, tri et navigation

Les noms de famille sont affichés et enregistrés en majuscules, les prénoms avec initiales en majuscules (accents et prénoms composés conservés). La compatibilité en lecture applique aussi cette présentation aux anciens inscrits.

La liste des inscrits démarre sur le classement initial croissant ; les classements vides restent à la fin, dans les deux sens du tri. Les classements existants ne sont pas renumérotés. Le bouton Tous absents passe toutes les inscriptions de l’épreuve à Non. Chaque bouton Oui/Non bascule la présence avec un POST protégé par CSRF et contrôle du propriétaire.

Le tableau de bord possède les onglets Tournois et Compétitions. La liste des compétitions est triable et filtrable. Le module de création des compétitions reste toujours dessous. La création de tournoi est accessible uniquement par le bouton supérieur qui ouvre sa fenêtre modale.

## Arbitres, points, notifications et suppressions

Les tireurs disposent du champ Points, facultatif, numérique positif ou nul (décimales acceptées). Il est importé depuis le XML et trié numériquement dans la liste.

Les arbitres ont une liste triable avec recherche, pagination, colonnes vides masquées, survol des lignes, ajout/modification en fenêtre modale et présence cliquable. Nom et Prénom sont obligatoires ; les autres champs sont facultatifs : Présence (Oui par défaut), Sexe, Niveau (Inter B, Inter C, National, Formation National, Régional, Formation Régional, Départemental, Formation Départemental), Date de naissance, Licence FIE, Licence FFE, Club 1 et 2, Ligue 1 et 2, Nation 1, 2 et 3. Les anciennes fiches restent conservées et peuvent être complétées. Les XML d’arbitres sont repris avec leurs champs structurés disponibles.

Les anciennes alertes sont rendues en notifications modales. Le pointage individuel et les commandes Tous présents / Tous absents utilisent des requêtes AJAX protégées par CSRF et contrôle du propriétaire : le tableau, ses filtres, sa page et la position de défilement sont conservés.

Les compétitions féminines individuelles utilisent les libellés Inscrites, Importer toutes les inscrites et Enregistrer la tireuse. La barre d’onglets garde une hauteur compacte et autorise uniquement le défilement horizontal sur petit écran.

Un bouton de suppression avec confirmation modale est disponible dans chaque compétition et tournoi. La suppression d’une compétition retire ses inscriptions, arbitres, pistes, horaires et paramètres. La suppression d’un tournoi conserve ses compétitions en les détachant (hors tournoi). Les suppressions sont transactionnelles et réservées au propriétaire.

Aucune nouvelle migration SQL pour ces changements. Tests métier isolés exécutés ; vérification visuelle et interactions navigateur à confirmer sur le serveur cible.

### Correction du pointage AJAX

La requête utilise getAttribute('action') : le champ caché name=action masque la propriété DOM form.action. Le script vérifie le type de réponse avant de lire le JSON et affiche un message compréhensible si le serveur renvoie une page HTML. Régression vérifiée avec `node fred/tests/presence-js.cjs` (URL du formulaire, pointage individuel/collectif, réponse HTML inattendue). Version de ressource actualisée pour renouveler le cache navigateur.

## Imports des arbitres et récapitulatifs

Trois boutons sont disponibles dans Arbitres : importer un arbitre d’une autre compétition du tournoi, importer tous les arbitres d’une compétition du tournoi et rechercher un arbitre dans la base générale Fred du compte. Les compétitions sources peuvent être individuelles ou par équipes. Aucun filtre n’est appliqué sur le sexe de l’arbitre ou de l’épreuve ; un sexe non renseigné reste accepté. Les droits du propriétaire, le tournoi source, les doublons et les champs obligatoires restent contrôlés. La présence des copies est mise à Oui.

Sous le tableau des arbitres figurent les effectifs de tireurs par club et par nation pour l’épreuve individuelle courante, présents et absents inclus. Quand plusieurs épreuves individuelles du tournoi ont lieu à la même date, un second récapitulatif les regroupe. Pour une épreuve par équipes, ce second récapitulatif est également proposé si des épreuves individuelles ont lieu à cette date ; les compositions libres des équipes ne sont pas interprétées comme des fiches de tireurs.

Le récapitulatif journalier compte les tireurs distincts à partir des licences FFE/FIE et de l’identité (nom, prénom, naissance, sexe), sans multiplier les personnes inscrites dans plusieurs épreuves. Le nombre d’inscriptions et les épreuves incluses sont précisés. La première affiliation renseignée est retenue en cas de différence entre deux inscriptions du même tireur. Les valeurs vides sont groupées sous « Non renseigné ». Les données sont limitées aux compétitions du compte connecté.

Tests métier : imports d’arbitres des deux sexes et sans sexe, source par équipes, import collectif sans doublons, périmètre du tournoi, recherche Fred, effectifs par club/nation, dédoublonnage et filtre date/type d’épreuve. Aucun SQL de migration supplémentaire.

## Séries, effectifs et formule (version 2)

### Effectifs avec arbitres
Les tableaux Club et Nation affichent désormais deux colonnes d’effectifs, Tireurs et Arbitres, et incluent aussi les affiliations qui n’ont que des arbitres. Seuls Club 1 et Nation 1 des arbitres sont utilisés. Les totaux de la journée dédupliquent les arbitres sur toutes les épreuves du tournoi du même jour, y compris les épreuves par équipes, tandis que les tireurs restent limités aux épreuves individuelles. Présents et absents sont inclus.

### Série du tireur
Le champ facultatif Série propose : Serie 1 à 6, Club 1 à 4, FIE 64 et FIE. Il est disponible dans l’ajout, la modification, la liste et les imports/copies. Les attributs XML Serie/Series sont repris si leur valeur correspond à un choix proposé. Une fiche sans série reste autorisée et apparaît dans le groupe Sans série des règles d’entrée.

### Configuration de la formule
L’onglet Formule propose quatre modèles construits d’après les instructions du projet :
- Coupe du Monde M20 : un tour de poules, élimination configurable entre 20 et 30 %, tableau direct sans match pour la 3e place.
- Coupe du Monde Seniors : 16 exemptions du classement initial aux places 1–16 du tableau de 64 ; poules pour les autres avec 20–30 % d’élimination ; 16 meilleurs des poules aux places 17–32 avec départage par classement initial ; tableau préliminaire pour qualifier 32 autres tireurs aux places 33–64, puis tableau final sans petite finale.
- Circuit national Senior : un ou plusieurs tours préliminaires, entrée des séries à un tour choisi, tableau de réduction si nécessaire pour atteindre un objectif de 54, 84 ou une autre valeur, puis dernier tour intégrant FIE 64 et Serie 1. Pour ce modèle, ces deux séries sont toujours exemptées jusqu’au dernier tour. Le dernier tour a son propre taux d’élimination et est suivi du tableau sans petite finale. L’objectif concerne le groupe qualifié avant ajout des exemptions.
- Autre / formule libre : de 1 à 12 tours de poules, avec sélection des participants (tous les inscrits présents, qualifiés précédents, séries, ou qualifiés et séries entrantes), poules de qualification ou de classement, pourcentage d’élimination, touches et taille des poules. Le cumul des classements exige les mêmes participants (aucune élimination précédente ni entrée supplémentaire) ; les poules de classement utilisent le classement du tour précédent pour leur composition prévue. Le tableau final peut tirer la 3e place ou toutes les places, avec classement de tous les tours ou du dernier tour.

Tous les modèles privilégient par défaut des poules de 7 ou 6, avec taille personnalisée possible. Les critères de décalage Club, Ligue et Nation sont configurables dans un ordre de priorité sans doublon. Le nombre de touches et le classement de référence du tableau sont configurables. Les cibles habituelles 54 et 84 ont des boutons dédiés.

Le chargement d’un modèle remplace seulement le formulaire affiché : cliquer sur Enregistrer la formule pour écrire en base. Les anciens paramètres de formule sont convertis à l’affichage sans écriture automatique. Les nouvelles configurations sont stockées en JSON version 2 dans fred_competitions.settings ; aucune migration SQL supplémentaire.

**L’onglet Formule configure le parcours ; l’onglet Poules permet maintenant de générer et sauvegarder le premier tour individuel avec son ordre de matchs. Les résultats, tours suivants et tableaux ne sont pas encore calculés.** Les modèles reflètent les règles décrites dans la conversation ; ils ne constituent pas une validation réglementaire externe. Les arrondis d’élimination, les effectifs trop faibles, les détails des tableaux de qualification et le traitement des égalités restantes devront être finalisés avec le moteur sportif.

Vérifications : `php fred/tests/formula.php`, `php fred/tests/smoke.php`, `node fred/tests/presence-js.cjs` et contrôle de syntaxe JavaScript/PHP. Les tests couvrent les quatre modèles, les limites des éliminations, les exemptions et positions du tableau Seniors, les objectifs nationaux, les entrées de séries, les règles de cumul, les poules de classement, les décalages ordonnés, la conservation de la saisie en erreur, l’enregistrement/relecture et le contrôle du propriétaire. Le rendu et les interactions visuelles restent à confirmer dans le navigateur cible.

## Ajustements de formule : numéros, estimations et Circuit national

Les tours portent automatiquement le nom Tour de poules 1, 2, etc. : le champ de nom libre est supprimé. Le pourcentage d’éliminés est libre de 0 à 100 %, décimales comprises, dans tous les modèles. Le choix du classement après le tour est masqué pour les Coupes du monde (tour courant uniquement).

Un aperçu local indique à chaque modification le nombre de présents prévu dans le tour, les éliminés et les qualifiés. La base correspond aux tireurs présents lors du chargement de la page. Les éliminés sont arrondis à l’entier inférieur. Les tours suivants sont des projections d’effectifs, sans choix des identités des qualifiés ; elles tiennent compte des entrées progressives et du tableau de réduction avant le dernier tour national. Cet aperçu ne génère ni poules ni matchs. En Seniors, il déduit les 16 exemptions estimées du premier tour. Recharger la page pour reprendre un pointage modifié ailleurs.

Décalage par défaut : Nation seule pour M20/Seniors ; Nation puis Club pour Circuit national et Autre. Les choix enregistrés existants sont préservés ; recharger le modèle puis enregistrer pour appliquer ses nouvelles valeurs par défaut.

Le Circuit national propose uniquement FIE dans les 64, FIE hors 64 et Séries 1 à 8. Les valeurs internes FIE 64 et FIE sont conservées pour la compatibilité. Sans série et Club 1 à 4 restent disponibles dans les fiches tireurs et la formule libre, mais restent hors des tours dans la formule nationale. Chaque série nationale peut aussi être placée En dehors des tours (valeur 0), y compris les exemptions. Si FIE dans les 64 ou Série 1 participent, leur entrée reste au dernier tour.

Nouveau modèle national par défaut :
- Tour 1 : FIE hors 64 et Séries 6, 5 et 4.
- Tour 2 : qualifiés et Série 3.
- Tour 3 : qualifiés et Série 2.
- Tour 4 : qualifiés après réduction éventuelle, puis FIE dans les 64 et Série 1.
Les Séries 7 et 8 sont hors des tours par défaut, modifiables. Les cibles rapides proposées sont 54, 84 et 96, avec une saisie libre toujours possible.

Vérifications ajoutées : `node fred/tests/formula-counts.cjs` pour l’estimation (0/100 %, décimales, arrondis, exemptions, séries, exclusions et cible 96), contrôles PHP des nouvelles valeurs et vérification des formulaires. Aucune migration SQL supplémentaire.

## Formule libre sans poules et affichage de la répartition

Le bandeau Parcours prévu est supprimé. Dans Autre, Organisation de la formule propose Tours de poules puis tableau ou Sans poules — tableau direct. Le second choix enregistre zéro tour et propose un placement selon le classement initial ou un tirage au sort dans chaque paire successive de rangs (1/2, 3/4, etc.). Un dernier rang impair reste à sa place. Ce choix prépare la configuration du placement ; le moteur de génération et de tirage des tableaux n’est pas encore exécuté.

Le dernier tour de la formule libre peut aussi être retiré pour passer au mode sans poules. Revenir au mode avec poules recrée un premier tour si nécessaire. Les champs de poules et le classement après poules sont masqués et désactivés en mode direct afin de ne pas imposer de données inutiles.

Le titre du décalage affiche désormais les critères courants dans leur ordre (ex. Nation → Club, ou Aucun) et se met à jour immédiatement.

Le réglage Nombre de tireurs par poule propose Poules de 7 ou 6 ou Personnalisé. Le champ numérique adjacent apparaît uniquement pour Personnalisé. La répartition estimée est recalculée en fonction des présents du tour, du choix et de la taille. Elle équilibre les poules sans dépasser la taille cible : si le nombre de présents ne permet pas des poules exclusivement de 6/7 ou toutes à la taille demandée, les tailles voisines nécessaires sont affichées. Aucun match n’est créé par cette estimation.

Tests : formules sans poules, enregistrement/relecture des deux politiques de placement, refus des choix invalides, suppression du bandeau, affichage du décalage courant et répartitions 7/6, personnalisées et petits effectifs. Aucun SQL supplémentaire.

## Formule : interface allégée et poules seules

Les paragraphes de préférence/règles de cumul, le total global des présents et le paragraphe d’estimation ainsi que l’introduction de choix de modèle ont été retirés de l’écran. Les estimations propres à chaque tour et les répartitions sont conservées.

Autre propose maintenant trois organisations : poules puis tableau, poules uniquement sans tableau, ou tableau direct sans poules. Le mode poules uniquement conserve au moins un tour et enregistre final.enabled=false. L’interface masque et désactive les options du tableau dans ce mode ; les anciennes formules gardent un tableau actif.

La case Organisation du tour devient Classement des poules. Au premier tour, elle est masquée et fixée à Poule classique. À partir du deuxième tour, elle propose Poule classique (valeur par défaut) ou Poule de niveau. Une suppression de tour renumérote les cartes et rétablit automatiquement le premier tour en classique.

La prochaine génération du premier tour utilisera les articles o.68 à o.70 du document FIE d’août 2026 fourni par l’utilisateur, avec adaptation au décalage ordonné Nation/Ligue/Club enregistré dans Fred. Voir docs/poules-reference.md pour les références vérifiées et les points à conserver. Le premier tour individuel est désormais générable depuis l’onglet Poules. Aucun SQL supplémentaire.

## Génération du premier tour de poules

Dans une compétition individuelle, enregistrer la formule puis ouvrir Poules et cliquer sur Générer le premier tour. Les fiches de tireurs doivent être complètes et le pointage à jour. Le tirage contient les poules, leur numérotation et la liste ordonnée de leurs rencontres ; il ne saisit pas de scores et ne génère pas les tours suivants ni les tableaux.

Participants : présents uniquement, selon les entrées du premier tour. En Seniors, les 16 premiers du classement initial sont exemptés. En Circuit national, seules les séries entrant au tour 1 sont retenues. La formule libre respecte sa sélection de séries ; les formules sans poules sont refusées. Au moins deux participants sont nécessaires ; cette version accepte jusqu’à 2 000 participants effectifs par tour.

Répartition : classement initial et tirage des égalités/non-classés, puis serpentin A B C C B A… Le décalage descendant privilégie, pour chaque affiliation et suivant les priorités configurées, les poules qui en contiennent le moins. Une correction finale par échanges ciblés réduit les écarts restants : 4/2 devient 3/3 lorsque les capacités et les priorités le permettent. Les effectifs de chaque poule restent fixes. Les tireurs les moins bien classés sont examinés d’abord pour ces échanges. Les affiliations vides ne sont pas regroupées. Un critère secondaire ne peut pas augmenter les conflits d’un critère prioritaire ; les incompatibilités restantes sont signalées.

Ordre des rencontres : grilles FIE o.69 pour 6 et 7 ; placements et grilles spéciales o.70 pour les cas de trois affiliés en poule de 6/7 et de quatre en poule de 6. Le critère prioritaire guide ces placements. Les rencontres internes des groupes non majoritaires précèdent leurs rencontres externes quand cela est compatible avec les critères prioritaires. Les contraintes incompatibles, les majorités et les enchaînements nécessitant du repos sont signalés. Pour les autres tailles, un ordre circulaire complet est utilisé et explicitement distingué des grilles FIE 6/7. Les listes contiennent exactement une rencontre par paire de tireurs. Référence : docs/poules-reference.md.

Persistance : les tables existantes suffisent. Un enregistrement fred_records de type pool_round conserve les paramètres et l’empreinte du tirage ; chaque poule est stockée séparément avec le type pool pour rester sous la limite TEXT. Les noms et affiliations affichés sont ceux du tirage sauvegardé. Une modification ultérieure des inscriptions, du pointage ou de la formule déclenche un avertissement de péremption ; elle ne redessine pas silencieusement les poules.

Régénérer demande une confirmation et le jeton du tirage à remplacer. La transaction verrouille la compétition sous MySQL, contrôle le propriétaire et remplace les seuls enregistrements de poules. Un double clic ou un ancien jeton ne remplace pas un tirage déjà créé ; une erreur conserve l’ancien tirage. Les suppressions de compétition retirent aussi ses poules.

Vérifications : `php fred/tests/pools.php` (moteur), avec chemin XML facultatif pour un fichier utilisateur ; `php fred/tests/smoke.php` (génération, propriété, CSRF, sauvegarde/relecture, doubles soumissions, régénération, péremption et conservation en cas d’échec), ainsi que les tests de formule et du pointage. Le XML de Cabriès fourni a été testé : 47 tireurs, cinq poules de 7 et deux poules de 6, sans perte ni duplication, toutes les paires de matchs présentes. La base réelle et le rendu navigateur restent à vérifier sur le serveur cible. Aucun SQL de migration supplémentaire.

## Recherche de poules et allègement de l’écran

La ligne de contexte Tournoi / type d’épreuve est retirée. Le bouton de suppression d’une compétition et sa confirmation apparaissent uniquement dans Configuration ; la suppression d’un tournoi reste disponible dans sa page. Le champ visible Précisions sur la formule est retiré, avec conservation des notes déjà enregistrées lors d’une sauvegarde de formule.

Dans Poules, après génération, le module de recherche filtre les cartes par nom/prénom ou numéro exact de poule (2, Poule 2, n°2). Les accents et la casse sont ignorés. Les mots du nom et du prénom peuvent être saisis dans n’importe quel ordre ; ils doivent correspondre au même tireur. Les tireurs correspondants sont surlignés dans leur poule, sans masquer leurs adversaires. Un compteur indique les correspondances et le bouton Tout afficher réinitialise le filtre. Aucun rechargement ni requête réseau n’est nécessaire.

Tests : `node fred/tests/pool-search.cjs` et scénarios de présence des éléments dans `php fred/tests/smoke.php`. Aucun SQL supplémentaire.

## Pistes, horaires et déplacements manuels

Pistes : ajout d’un numéro ou nom libre, ou d’une plage numérique inclusive de 200 pistes maximum. Les numéros équivalents (1, 01, Piste 1) sont dédoublonnés. Le champ Salle est retiré. Les pistes enregistrées dans les compétitions du même tournoi sont proposées ensemble pour la planification ; une compétition hors tournoi garde ses propres pistes.

Horaires : le tour généré apparaît avec un premier horaire, les pistes à utiliser et un intervalle prévisionnel de 90 minutes par défaut. La répartition crée autant de vagues que nécessaire, dans l’ordre des poules et des pistes sélectionnées. Les affectations sont affichées dans Horaires et Poules, avec une fenêtre de modification individuelle dans Poules. Les anciens enregistrements horaires libres restent en base mais ne sont plus utilisés.

L’intervalle ne constitue pas une durée de réservation et ne libère jamais une piste. Des horaires rapprochés ou avancés sont autorisés ; deux poules ne peuvent toutefois pas avoir exactement le même départ prévu sur la même piste dans le même tournoi. Les affectations sont vérifiées et enregistrées en transaction ; sous MySQL, le verrou du tournoi sérialise ces affectations entre compétitions. Les tableaux ne sont pas encore générés : leur futur moteur devra réutiliser ce registre de pistes et ces contrôles.

La disponibilité affiche les poules précédentes de la même piste dont les résultats ne sont pas complets, quelle que soit la durée écoulée. Aucune libération par minuterie. Le contrat de stockage prévu pour les résultats est pool.results["a-b"]={score_a:int,score_b:int}, avec une entrée pour chaque rencontre et sans égalité. fredPoolFinished ne renvoie vrai que si toutes les rencontres ont leurs deux scores. La saisie des résultats n’est pas encore implémentée ; les poules actuelles restent donc en attente jusqu’à cette prochaine étape.

Le déplacement manuel propose une destination et un échange facultatif pour conserver les effectifs. Les deux poules sont renumérotées et leurs ordres de matchs et avertissements recalculés. Les affectations restent conservées. Une poule contenant des résultats ne peut plus être modifiée ; sans échange, l’effectif doit rester entre 2 et 12. Le jeton et la révision du tour empêchent un ancien formulaire d’écraser une modification récente. Régénérer le tirage efface aussi ses affectations, après confirmation.

Le bouton de masquage des Points à vérifier conserve le choix localement par compétition. La ligne descriptive « Grille FIE… » est retirée sans changer la liste des matchs.

Aucune migration SQL supplémentaire. Fichiers ajoutés : planning.php, pistes-view.php, horaires-view.php, pool-edit-view.php, assets/pool-ui.js et tests associés. Vérifications : php fred/tests/planning.php, php fred/tests/smoke.php, node fred/tests/pool-ui.cjs, contrôles existants des poules/formules/pointages et syntaxe PHP.

## Affichage des dates et sélection des pistes

Les dates affichées dans les listes, les fiches, les récapitulatifs et les affectations utilisent JJ-MM-AAAA (exemple : 05-12-2026). Les horaires affichés utilisent JJ-MM-AAAA HH:mm. Les champs calendrier, les données enregistrées et les clés de tri conservent le format ISO nécessaire à leur fonctionnement.

Dans Horaires, le bouton Sélectionner toutes les pistes coche toutes les pistes proposées et actualise l’estimation des vagues. Les messages d’attente identifient désormais les compétitions par Arme · Catégorie · Sexe · poule N. Le même libellé est utilisé dans les messages de conflit de piste. Aucune migration SQL.

## DNS et séparation des journées

Les conflits d’affectation et les attentes de résultats ne prennent en compte que les compétitions du même jour dans le même tournoi. Des compétitions de dates différentes ne se bloquent jamais mutuellement, même si leurs anciens horaires ont été saisis sur la même date. Le catalogue de pistes reste partagé dans le tournoi.

Dans Poules, le bouton DNS sur chaque ligne ouvre une confirmation. L’inscription passe en présence Non ; le participant est retiré des membres actifs, conservé dans dns_members avec sa position et la date de déclaration, et les matchs sont recalculés. Les effectifs du tour sont actualisés. Cette déclaration est autorisée avant toute saisie de résultats dans la poule. Le pointage global Non et le DNS du tour restent distincts : re-pointer Oui ne réintègre pas automatiquement une personne déclarée DNS dans le tirage courant.

Si une poule compte au moins deux participants de moins que la plus grande, une proposition de transfert depuis les plus grandes poules apparaît. Après un DNS, cette proposition s’ouvre automatiquement si des candidats sont disponibles. Les propositions favorisent les critères de décalage dans leur ordre enregistré ; la validation reste manuelle. Les poules contenant des résultats sont exclues. Le transfert conserve les pistes et horaires et recalcule les matchs de la poule de départ.

La feuille précédant le dernier DNS est sauvegardée dans dns_layout. Si un transfert restitue son effectif et si ses autres participants sont inchangés, l’entrant reprend exactement la position laissée par le DNS et la liste précédente des matchs est restaurée. Si les nouvelles affiliations imposent un autre ordre, les rencontres sont réordonnées selon les décalages configurés. Si la composition a changé entre-temps, la restauration est refusée et un nouvel ordre est calculé, sans réintroduire d’ancien participant.

Les contrôles du propriétaire, du CSRF et de la révision du tour s’appliquent aux deux opérations. Aucune migration SQL supplémentaire : les champs sont conservés dans les JSON de fred_records. Tests : php fred/tests/dns.php, php fred/tests/planning.php et parcours intégré php fred/tests/smoke.php.


## Correction du placement et annulation d’un DNS

Le placement ne réoptimise plus les poules par échanges successifs, ce qui pouvait déplacer des tireurs mieux classés. La composition suit désormais le serpentin et le décalage descendant séquentiel décrit ci-dessus. La numérotation sur la feuille et l’ordre des rencontres restent traités séparément. Les nouveaux tirages portent composition_method=serpentine_descending_v2. Les tirages enregistrés ne sont pas modifiés automatiquement ; un message invite à les régénérer. Cette régénération remplace les compositions, modifications manuelles et affectations du tour, après confirmation, en conservant le pointage courant.

Le libellé visible est DNS — Absent. Chaque DNS dispose d’un bouton Réintégrer avec confirmation. La présence revient à Oui, les compteurs sont corrigés et le DNS est retiré de la liste. Si la composition permet de restaurer la feuille précédente, les places et matchs sont rétablis ; sinon les matchs sont recalculés. Les transferts déjà validés restent conservés. Une poule contenant des résultats ne peut pas être modifiée par cette action ; une réintégration ne peut pas dépasser 12 participants. Les protections de propriétaire, CSRF et révision restent actives.

Aucune migration SQL. Tests du serpentin exact, du premier décalage compatible, des priorités et du maintien en place si impossible dans tests/pools.php. Tests de réintégration dans tests/dns.php et tests/smoke.php.


## Toutes les tailles et décalage au rééquilibrage

La composition par serpentin et décalage descendant est commune à toutes les tailles acceptées. Les tests couvrent des poules de 2 à 12, pour Nation, Ligue et Club, avec vérification des effectifs et de l’absence de doublons. Les grilles spécifiques de matchs pour 6 et 7 restent indépendantes de cette composition.

Le rééquilibrage examine d’abord les conflits ajoutés par le tireur entrant dans la poule d’arrivée. Les candidats sont filtrés sur le meilleur vecteur de conflits possible, dans l’ordre des critères configurés. Si un candidat ne crée aucun conflit sur tous ces critères, les candidats qui en créent sont écartés. Si aucune solution sans conflit n’existe parmi les transferts disponibles, la fenêtre affiche les compromis et les affiliations concernées. Le total des conflits dans les deux poules et le classement initial servent ensuite à ordonner les candidats équivalents. Le serveur recalcule cette sélection lors de la confirmation.

Lors du remplacement à la place d’un DNS, la numérotation précédente reste conservée si la composition le permet. L’ancienne liste de matchs est conservée seulement si elle respecte encore les priorités de rencontres entre affiliés ; sinon elle est recalculée. Aucun SQL supplémentaire. Tests dédiés : php fred/tests/balance.php, php fred/tests/pools.php, php fred/tests/dns.php et php fred/tests/smoke.php.


## Équité des affiliations

Cette évolution complète et remplace les règles de maintien strict des affectations décrites dans les versions précédentes. Les nouveaux tirages sont identifiés par composition_method=serpentine_balanced_v3. Le serpentin et le classement initial restent le point de départ, puis des échanges ciblés corrigent les écarts d’affiliation. Chaque échange diminue strictement le vecteur du nombre de paires d’affiliés réunis, dans l’ordre des critères, ce qui exclut les cycles. Pour des poules de tailles voisines et un seul critère, une répartition 4/2 ne reste pas en place si 3/3 est réalisable. Plusieurs critères peuvent imposer un compromis selon leur priorité. Les poules existantes restent conservées jusqu’à régénération volontaire, qui réinitialise leurs modifications manuelles et affectations.

Le rééquilibrage après DNS compare désormais la variation des regroupements dans les deux poules avant/après transfert. Cette variation, comparée dans l’ordre des critères, rend les propositions comparables même entre plusieurs poules de départ. L’équité finale prime sur l’absence de nouveau voisin de même affiliation dans la poule d’arrivée : ajouter un troisième affilié pour obtenir 3/3 est préférable à garder 4/2. Le nombre de voisins à l’arrivée départage les solutions d’équité identique, puis le classement initial. Les nombres après transfert sont affichés pour les deux poules concernées.

Tests : cas 4/2 → 3/3 pour Nation/Ligue/Club ; équité sur les tailles 2 à 12 ; choix entre plusieurs poules de départ ; respect des priorités ; conservation des effectifs. Vérification supplémentaire sur 47, 300 et 2 000 tireurs : aucun doublon, capacités respectées et écart au plus un sur la Nation dans ces jeux de données. Aucune nouvelle migration SQL.


## Saisie des r?sultats de poules

Chaque poule propose Saisir les r?sultats dans une fen?tre modale. Les scores sont enregistr?s par poule, dans l?ordre des matchs, et restent modifiables. Deux cases vides effacent le r?sultat ; une seule case vide, une ?galit? ou un score d?passant les touches du tour sont refus?s. Une victoire avant la limite est accept?e. Une poule compl?te lib?re sa piste pour les poules suivantes. Les r?sultats partiels bloquent les changements de composition et les DNS. Propri?t?, CSRF et r?vision du tour sont contr?l?s. R?g?n?rer le tour efface les r?sultats apr?s confirmation. Aucun SQL suppl?mentaire. Tests : php fred/tests/results.php. Cette section remplace les mentions ant?rieures indiquant que la saisie reste ? d?velopper.


## Attribution des arbitres : recapitulatif et ajustements
La selection des arbitres disponibles propose Tout selectionner / Tout deselectionner. L'ajout des indisponibles est mis en evidence. Dans chaque vague, le tirage traite une premiere place par poule avant les places supplementaires.
Apres attribution, le recapitulatif affiche toutes les poules et leurs arbitres. Glisser vers une poule deplace un arbitre ; glisser sur un autre arbitre les echange ; glisser vers la reserve retire l'affectation. Des formulaires permettent aussi les deplacements au clavier. La reserve presente le catalogue complet pour permettre la reutilisation sur des creneaux distincts ; le serveur verifie disponibilite et affiliations, et demande confirmation en cas de conflit.
Desattribuer tous les arbitres retire les affectations du tour entier apres confirmation, y compris les poules commencees ou terminees, sans modifier scores, pistes et horaires. Les changements sont transactionnels et controles par proprietaire, CSRF et revision du tour. Aucune migration SQL. Verification : php fred/tests/pool-referees.php et node fred/tests/pool-ui.cjs.


### Rubrique Arbitres / Attribution
L'attribution est accessible dans Arbitres, avec deux sous-onglets Inscrits et Attribution. Les anciennes adresses de recapitulatif redirigent vers Attribution. Les formulaires et confirmations restent dans cette rubrique.
La reserve affiche uniquement Arbitre, Destination et Ajouter. Les arbitres proposes sont presents et disponibles pour au moins une poule, sans conflit d'affiliation ni reservation simultanee ; les destinations sont filtrees selon l'arbitre choisi. Un arbitre deja affecte peut etre propose pour un autre creneau compatible. L'ajout manuel d'un indisponible conserve son titre gras et sa couleur, sans cadre jaune.
Les conflits d'affiliation affichent le critere (nation, ligue, club), la valeur commune, l'arbitre, le tireur et la poule. Les conflits des affectations enregistrees sont visibles sous les arbitres concernes, y compris apres derogation. Tests : pool-referees.php (reserve, motifs, rendu des sous-onglets) et pool-ui.cjs (destinations compatibles).


### Impression des poules disponibles
Le PDF Poules a venir exclut les poules dont la piste attend les resultats d'une poule precedente, selon la meme regle que l'affichage (meme jour, perimetre du tournoi et du proprietaire, piste normalisee). Les exports Toutes les poules et individuel restent complets. Les resultats partiels ne liberent pas la piste.
La feuille A4 comprend des cases Poule/Piste/Heure/Arbitres, une grille avec diagonale grisee et numeros des matchs, les signatures des tireurs, puis l'ordre des matchs avec noms, score et cartons et la signature de l'arbitre. Couleurs Fred conservees, aucun QR code. Les grandes poules passent sur deux colonnes de matchs avec initiales des prenoms ; les noms complets restent dans la grille.
Tests : php fred/tests/pool-pdf.php et php fred/tests/planning.php. Rendu visuel verifie pour 6, 7 et 12 tireurs, une page par poule.


### Listes compactes et rapports PDF
Les listes des inscrits et arbitres impriment toutes les colonnes renseignees du formulaire, separement (licences, affiliations secondaires, points, serie, sexe, naissance, etc.). Les champs entierement vides sont omis dans la selection imprimee. La presentation compacte utilise une ligne par personne quand les valeurs le permettent, un entete court, des lignes alternees et des entetes de colonnes repetes. Le format devient paysage au-dela de huit colonnes.
Inscrits contient les sous-onglets Inscrits puis Stats, y compris pour les equipes. Les repartitions precedemment affichees sous Arbitres sont deplacees dans Stats. Imprimer les stats exporte les memes totaux et perimetres (competition, puis tournoi du jour si applicable).
Arbitres / Attribution propose Imprimer les affectations, meme sans tour genere. Le rapport liste les arbitres du perimetre avec leurs pistes, heures et poules du jour, ou Libre lorsqu'ils n'ont aucune affectation enregistree. Les absents sans affectation sont indiques comme tels. Les horaires non definis restent signales.
Tests : people-pdf.php, reports-pdf.php, smoke.php. Rendus PDF verifies visuellement. Aucun changement dans vendor/mpdf ni migration SQL.


### Classement Poules
Onglet place apres Poules : classement calcule sur les resultats enregistres, actualisation toutes les 20 secondes, export PDF. Tri V/M (compare par produits croises), indice TD-TR, TD ; rangs ex aequo conserves. Les participants avec statut sont exclus des matchs et de la qualification. Quota arrondi au superieur selon l'elimination de la formule ; quota pool64+preliminary_slots pour Seniors ; tous conserves pour poules seules ou classement.
Les probabilites provisoires proviennent de 200 simulations reproductibles des matchs manquants, avec une force liss?e (V+1)/(M+2). Elles ne sont pas des garanties. Les ex aequo simules partagent la probabilite au seuil. Plus de pourcentages apres le dernier resultat ; les ex aequo reels au seuil signalent un departage requis, sans qualification arbitraire.
Tour suivant affiche les qualifies issus des poules. La generation des rencontres et l'ajout des entrants differes/exemptes ne sont pas implementes. Aucun resultat ni tirage n'est modifie par l'ouverture du classement. Tests : php fred/tests/pool-ranking.php.


### Generation des tours et departages
Les lignes du classement et du PDF masquent les tireurs sans match saisi dans le tour courant ; ils restent dans les calculs de quota et probabilites. Les rangs affiches ne comportent pas de trou du fait de ce masquage.
Une fois les poules completes, les ex aequo au seuil proposent une selection des gagnants du barrage/departage. Le serveur exige exactement le nombre de places restantes, controle le proprietaire et la revision. Une correction des performances invalide la decision correspondante.
Creer le tour suivant est une action POST avec CSRF et verrou transactionnel : le moteur lit la formule enregistree avec le tirage. Il genere le prochain tour de poules (qualifies, series ou entrees programmees), avec cumul si prevu. Les poules de niveau groupent les rangs consecutifs. Les resultats precedents sont archives dans fred_records (pool_archive, round_archive). Les entrants sont places suivant le classement initial avant les qualifies classes aux poules. Les effectifs, pistes et scores du nouveau tour sont ensuite geres par les ecrans existants.
Apres le dernier tour, un tableau de puissance de deux est cree avec exemptions et placement symetrique des tetes de serie. Les scores font avancer les gagnants. Les tableaux de classement des perdants et la rencontre de bronze sont crees selon les options. Classement de tableau depuis le dernier tour ou les resultats bruts de tous les tours selon la formule. Les exemptes Seniors presents rejoignent le tableau. La creation verrouille les poules sources ; les pages perimees et corrections de rencontres dont les descendants ont commence sont refusees.
Pas de migration SQL. Les grands tableaux sont compresses pour rester dans le champ TEXT existant. Tests : progression.php (enchainement complet, entrants, departages, toutes places, stockage), pool-ranking.php (filtrage et calculs), smoke.php.
Cette section remplace la limitation precedente indiquant que les rencontres ne sont pas generees.
