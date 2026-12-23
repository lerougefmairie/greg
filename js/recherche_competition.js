(() => {
    const champ = document.getElementById('recherche-competition');
    if (!champ) return;

    const choix = document.getElementById('choix-competition');
    const arbitres = document.getElementById('activite-arbitres');
    const etat = document.getElementById('etat-recherche');
    const listes = [];
    const poules = [];
    const tableau = [];
    let colonne = 0;
    let sens = -1;
    let position = -1;
    let trouves = [];

    function normaliser(texte)
    {
        return texte.toLowerCase().normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/œ/g, 'oe').replace(/æ/g, 'ae')
            .replace(/[\s'’\u2010\u2011-]+/g, ' ').trim();
    }

    function correspond(texte, mots)
    {
        if (mots.length === 1 && texte.includes(mots[0])) return true;

        // Un terme peut couvrir plusieurs mots consécutifs (leroux pour Le Roux).
        const disponibles = texte.split(' ');
        for (const mot of mots)
        {
            let debut = disponibles.findIndex(valeur => valeur.startsWith(mot));
            let fin = debut;
            if (debut < 0)
            {
                for (debut = 0; debut < disponibles.length; debut++)
                {
                    let groupe = disponibles[debut];
                    if (!groupe || !mot.startsWith(groupe)) continue;
                    fin = debut;
                    while (groupe.length < mot.length && disponibles[fin + 1])
                        groupe += disponibles[++fin];
                    if (groupe.startsWith(mot)) break;
                }
                if (debut === disponibles.length) return false;
            }
            // Ne pas réutiliser ces mots pour un autre terme de la recherche.
            disponibles.fill('', debut, fin + 1);
        }
        return true;
    }

    // Rechercher les participants et leurs clubs, sans confondre rangs et scores.
    for (const table of document.querySelectorAll('main table.table'))
    {
        const entete = table.querySelector('tr.overheader');
        if (!entete) continue;
        const champs = [];
        for (const cellule of entete.cells)
        {
            if (['nom', 'prenom', 'club', 'equipe', 'membres'].includes(normaliser(cellule.textContent)))
                champs.push(cellule.cellIndex);
        }
        const lignes = [];
        for (const ligne of table.rows)
        {
            if (ligne === entete || !ligne.querySelector('td')) continue;
            const texte = champs.map(i => {
                const cellule = ligne.cells[i];
                return cellule ? cellule.textContent + ' ' + (cellule.dataset.membres || '') : '';
            }).join(' ');
            const entree = {ligne, texte: normaliser(texte)};
            if (table === arbitres)
            {
                entree.activite = JSON.parse(ligne.dataset.activite);
                entree.cumul = Array.from(ligne.cells).slice(6).map(td => td.textContent);
            }
            lignes.push(entree);
        }
        if (table.caption)
            poules.push({bloc: table.closest('.table-responsive'), lignes});
        else
            listes.push(...lignes);
    }

    for (const nom of document.querySelectorAll('main .bracket-continuous .tireur .intitule'))
        tableau.push({nom, texte: normaliser(nom.textContent + ' ' + (nom.dataset.membres || ''))});

    const detailsOuverts = new Map();
    const matchsParLigne = new Map();

    function fermerDetail(ligne)
    {
        detailsOuverts.get(ligne).remove();
        detailsOuverts.delete(ligne);
        ligne.querySelector('.ouvrir-matchs').setAttribute('aria-expanded', 'false');
    }

    function afficherDetail(ligne)
    {
        const matchs = matchsParLigne.get(ligne);
        if (!matchs.length) return;
        const detail = document.createElement('tr');
        detail.className = 'detail-arbitre';
        const cellule = detail.insertCell();
        cellule.colSpan = ligne.cells.length;
        for (const [id, rencontres] of matchs)
        {
            const option = choix && Array.from(choix.options).find(item => item.value === id);
            for (const match of rencontres)
            {
                const bloc = document.createElement('div');
                bloc.className = 'match-arbitre';
                const piste = match.piste ? 'Piste ' + match.piste : '–';
                for (const valeur of [match.heure || '–', match.tour, piste, match.gauche, match.score, match.droite])
                {
                    const champMatch = document.createElement('span');
                    champMatch.textContent = valeur;
                    bloc.append(champMatch);
                }
                if (option)
                {
                    const lien = document.createElement('a');
                    const mode = match.tour.startsWith('Poule') ? 'Poules' : 'Tableau';
                    lien.href = 'index.php?epreuve=' + encodeURIComponent(id) + '&mode=' + mode;
                    lien.textContent = option.textContent;
                    bloc.append(lien);
                }
                cellule.append(bloc);
            }
        }
        ligne.after(detail);
        detailsOuverts.set(ligne, detail);
        ligne.querySelector('.ouvrir-matchs').setAttribute('aria-expanded', 'true');
    }

    function trier()
    {
        const corps = arbitres.tBodies[0];
        const lignes = listes.map(entree => entree.ligne);
        const valeur = ligne => ligne.cells[colonne].dataset.nation || ligne.cells[colonne].textContent.trim();
        lignes.sort((a, b) => {
            const ordre = valeur(a).localeCompare(valeur(b), 'fr', {numeric:true, sensitivity:'base'});
            if (ordre === 0 && colonne === a.cells.length - 1)
            {
                // Après le total, remonter de la finale au premier tableau, sans les poules.
                for (let tour = colonne - 1; tour > 6; tour--)
                {
                    const ecart = Number(a.cells[tour].textContent) - Number(b.cells[tour].textContent);
                    if (ecart !== 0)
                        return sens * ecart;
                }
            }
            return sens * ordre || a.cells[0].textContent.localeCompare(b.cells[0].textContent, 'fr');
        });
        for (const ligne of lignes)
        {
            corps.appendChild(ligne);
            if (detailsOuverts.has(ligne))
                corps.appendChild(detailsOuverts.get(ligne));
        }
        for (const titre of arbitres.tHead.rows[0].cells)
        {
            titre.removeAttribute('aria-sort');
            if (titre.cellIndex === colonne)
                titre.setAttribute('aria-sort', sens === 1 ? 'ascending' : 'descending');
        }
    }

    function filtrer()
    {
        const recherche = normaliser(champ.value);
        // Réserver les mots les plus précis avant les préfixes courts.
        const mots = recherche.split(' ').sort((a, b) => b.length - a.length);
        let nombre = 0;
        for (const entree of listes)
        {
            let visible = correspond(entree.texte, mots);
            if (arbitres && choix)
            {
                const valeurs = choix.value === 'toutes' ? entree.cumul : entree.activite[choix.value];
                if (!valeurs)
                    visible = false;
                else
                    valeurs.forEach((v, i) => entree.ligne.cells[6 + i].textContent = v);
            }
            if (arbitres)
            {
                let rencontres = entree.rencontres;
                if (choix && choix.value !== 'toutes')
                    rencontres = rencontres.filter(([id]) => id === choix.value);
                matchsParLigne.set(entree.ligne, rencontres);
                entree.ligne.querySelector('.ouvrir-matchs').disabled = !rencontres.length;
                entree.ligne.classList.toggle('avec-matchs', rencontres.length > 0);
            }
            if (!visible && detailsOuverts.has(entree.ligne))
                fermerDetail(entree.ligne);
            entree.ligne.hidden = !visible;
            if (visible) nombre++;
        }

        // Garder les grilles entières afin de préserver les colonnes des adversaires.
        for (const poule of poules)
        {
            let afficher = !recherche;
            for (const entree of poule.lignes)
            {
                const trouve = !!recherche && correspond(entree.texte, mots);
                entree.ligne.classList.toggle('recherche-trouvee', trouve);
                if (trouve) afficher = true;
            }
            poule.bloc.hidden = !afficher;
            if (afficher) nombre++;
        }

        trouves = [];
        position = -1;
        for (const entree of tableau)
        {
            const trouve = !!recherche && correspond(entree.texte, mots);
            entree.nom.classList.toggle('recherche-trouvee', trouve);
            if (trouve) trouves.push(entree.nom);
        }
        if (arbitres)
            document.getElementById('nombre-arbitres').textContent = nombre + (nombre === 1 ? ' Arbitre' : ' Arbitres');
        etat.textContent = '';
        if (recherche && !nombre && !trouves.length)
            etat.textContent = 'Aucun résultat';
        if (trouves.length)
            etat.textContent = trouves.length + ' · Entrée pour parcourir';
    }

    if (arbitres)
    {
        for (const entree of listes)
        {
            const matchs = JSON.parse(entree.ligne.dataset.matchs);
            const ids = choix ? Array.from(choix.options).slice(1).map(option => option.value) : Object.keys(matchs);
            entree.rencontres = [];
            for (const id of ids)
                if (matchs[id]?.length)
                    entree.rencontres.push([id, matchs[id]]);
        }
        arbitres.tBodies[0].addEventListener('click', evenement => {
            const ligne = evenement.target.closest('tr[data-matchs]');
            if (!ligne || !matchsParLigne.get(ligne).length) return;
            if (detailsOuverts.has(ligne))
                fermerDetail(ligne);
            else
                afficherDetail(ligne);
        });
        colonne = arbitres.tHead.rows[0].cells.length - 1;
        for (const titre of arbitres.querySelectorAll('th[tabindex]'))
        {
            titre.addEventListener('click', () => {
                sens = colonne === titre.cellIndex ? -sens : 1;
                colonne = titre.cellIndex;
                trier();
            });
            titre.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ')
                {
                    e.preventDefault();
                    titre.click();
                }
            });
        }
        trier();
    }
    champ.addEventListener('input', filtrer);
    champ.addEventListener('keydown', e => {
        if (e.key !== 'Enter' || !trouves.length) return;
        position = (position + 1) % trouves.length;
        trouves[position].scrollIntoView({block:'center', inline:'center'});
        etat.textContent = (position + 1) + ' / ' + trouves.length;
    });
    if (choix)
        choix.addEventListener('change', () => {
            filtrer();
            for (const ligne of Array.from(detailsOuverts.keys()))
            {
                fermerDetail(ligne);
                afficherDetail(ligne);
            }
            trier();
        });
    filtrer();
})();
