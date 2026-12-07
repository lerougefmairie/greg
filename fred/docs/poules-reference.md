# Référence de génération du premier tour

Source : [FIE — Règles d’organisation, août 2026](https://static.fie.org/uploads/40/204284-Organisation%20aout%202026%20fra.pdf).
Consultation du PDF original le 18 novembre 2026, pages 21 à 23, articles o.68 à o.70 ; tableaux vérifiés visuellement.
SHA-256 : `179D4891D51912459C127482F42F05E81F72FB1A3EEF54330751C126ECA3D6D0`.

Principes utilisés par le moteur du premier tour (fred/pools.php) :

- o.68 : composer à partir du classement initial, traiter les non-classés par tirage, répartir en serpentin et appliquer les déplacements d’affiliation lorsque possibles. Distinguer la composition de la poule de la numérotation sur la feuille, qui comporte un tirage.
- o.69 : reprendre les séquences précises des matchs des poules de 6 et 7. Lire les tableaux colonne par colonne, et non ligne par ligne.
- o.70 : tenir compte des rencontres entre membres d’une même affiliation, des cas majoritaires et des ordres spéciaux illustrés pour 6 et 7 tireurs.

Adaptation Fred demandée : l’affiliation peut être Nation, Ligue ou Club, avec les priorités enregistrées dans la formule. Le moteur devra respecter cet ordre et signaler les séparations ou ordres incompatibles plutôt que promettre une satisfaction impossible. Cette généralisation multicritère est propre à Fred.

Ne pas appliquer silencieusement les grilles de 6/7 à d’autres tailles personnalisées. Le moteur utilise un ordre circulaire complet pour les tailles personnalisées et le signale dans le tirage. Les poules et leur ordre de matchs sont créés uniquement par le bouton de génération.


Correction du moteur : les places du serpentin sont parcourues suivant le classement initial. Un conflit d’affiliation décale le tireur courant à la première place disponible plus basse compatible, sans déplacer les tireurs déjà affectés. Les places laissées libres accueillent les tireurs suivants. Une impossibilité conserve la place initiale ; pour plusieurs critères, les priorités déjà satisfaites restent acquises. Cette adaptation multicritère est propre à Fred et ne prétend pas produire une séparation globalement optimale. Les échanges itératifs de l’ancienne implémentation ont été retirés. La numérotation de la feuille et les grilles de matchs sont indépendantes de cette composition.


Évolution demandée pour l’équité : après le serpentin et le décalage descendant, corriger les regroupements déséquilibrés par des échanges ciblés (exemple : 4/2 → 3/3), à effectifs constants et suivant les priorités. Les tireurs les moins bien classés sont examinés d’abord. Cette règle d’équilibrage complète la demande précédente de placement descendant et constitue une adaptation Fred ; elle ne doit pas être présentée comme une citation de la FIE. Les affectations sauvegardées ne sont pas modifiées automatiquement.
