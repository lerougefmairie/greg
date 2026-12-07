# GREG — version PHP

Les pages publiques sont à la racine du projet. Le répertoire `BD` a été supprimé.

| Fonction | Page |
|---|---|
| Accueil et derniers résultats | `index.php` → `competitions.php` |
| Recherche avancée | `accueil.php` |
| Rechercher une compétition | `ChercheEpreuve.php` |
| Rechercher un tireur ou un arbitre | `ChercheTireur.php`, `ChercheArbitre.php` |
| Fiches détaillées | `sportif.php`, `arbitre.php`, `listematchs.php` |
| Administration et modification | `administration.php`, `modifierEpreuve.php` |
| Ouvrir une compétition | `index.php?epreuve=ID` |
| Ouvrir une archive locale | `index.php?fichier=xml/nom.xml` |
| Télécharger un dossier PDF | `dossier.php?epreuve=ID` |
| Télécharger le FFF individuel | `index.php?epreuve=ID&mode=fff` |

## Organisation

- `templates/_navbar.php` : navigation commune aux compétitions, recherches, statistiques et administration.
- `templates/_site_head.php`, `css/greg5.css`, `css/site.css` : ressources et présentation communes, avec le même Bootstrap 3 que les vues de compétition.
- `templates/CompetitionIndividuelle` et `templates/CompetitionEquipe` : vues PHP des compétitions.
- `services/service.php` : API utilisée par les pages AngularJS et le composant de connexion.
- `includes/legacy` : fonctions d'import et connexion MySQLi utilisées par les services et l'envoi de résultats. Elles restent séparées du `Connection.php` PDO des compétitions.
- `assets/legacy` : ressources déplacées de l'ancien répertoire `BD`.
- `login.php` : fragment du composant de connexion, sans menu propre.

Les liens du site pointent directement vers les pages PHP à la racine. `.htaccess` redirige les anciennes adresses `BD/*.html`, `BD/admin/*.html` et les anciens liens `.html` vers les nouvelles pages. Les anciennes URL des services conservent la méthode HTTP grâce à une redirection 307. Ces redirections nécessitent Apache avec `mod_rewrite` et les fichiers `.htaccess` activés.

## Exécution et vérification

Copier config.example.php vers config.php et renseigner les identifiants de la base MySQL.
Définir GREG_JWT_SECRET avec une clé propre à l’installation. Une clé aléatoire peut être générée avec la commande suivante.

    php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"

Les archives de compétitions restent locales dans xml/. Les tests qui utilisent des archives réelles nécessitent ces fichiers sur la machine de test.

PHP 8.3 ou ultérieur recommandé, avec PDO MySQL, MySQLi, SimpleXML, DOM, mbstring et GD. Installer les dépendances Composer et autoriser PHP à écrire dans `temp/mpdf`.

```sh
php tests/competition.php
php -S 127.0.0.1:8765 -t .
# Dans un autre terminal :
node tests/navigation.mjs
```

Les tests vérifient les quatre vues sur les deux XML individuels disponibles, les vues équipes sur un exemple minimal, le rejet des XML invalides, les pages déplacées, leurs ressources locales, la syntaxe des scripts intégrés, les menus de comp?tition, les exports FFF et PDF. Ils n'exécutent pas les actions d'administration.

La base distante configurée est inaccessible depuis cet environnement (PDO 2002). Les recherches avec données réelles, l'authentification et les imports restent à vérifier sur le serveur cible. Le contrôle visuel par navigateur n'a pas pu être effectué : l'outil de contrôle du navigateur est indisponible.

## Sauvegardes locales

`temp/legacy-before-cleanup.zip` contient l'ancien `GREG2` et les XSL ; `temp/before-flattening.zip` contient les fichiers avant déplacement de `BD`. Ne pas déployer ces sauvegardes. Les répertoires `temp`, `includes` et `tests` sont interdits en HTTP par leurs `.htaccess` sous Apache.
