'use strict';
const champ = id => document.getElementById(id);
const formulaire = champ('essai');
function preparer()
{
    const route = champ('route').value;
    const parametres = new URLSearchParams();
    champ('epreuve').disabled = !route.includes('ID');
    for (const nom of ['annee', 'lieu', 'page', 'limite'])
    {
        const filtre = nom === 'annee' || nom === 'lieu';
        const entree = champ(nom);
        entree.disabled = filtre ? !['competitions', 'resultats'].includes(route) : route === 'competitions/ID';
        if (!entree.disabled && entree.value.trim())
            parametres.set(nom, entree.value.trim());
    }
    const url = new URL('/api/v1/' + route.replace('ID', champ('epreuve').value), location.origin);
    url.search = parametres.toString();
    champ('adresse').textContent = 'GET ' + url.pathname + url.search;
    return url;
}
function lireCle()
{
    const valeur = champ('jeton').value.trim();
    const cle = valeur.replace(/^authorization\s*:\s*/i, '')
        .replace(/^bearer\s+/i, '').replace(/[\s\u200b]/g, '');
    if (/^greg_[a-f0-9]{64}$/.test(cle)) return cle;

    if (valeur.includes('#') || /^[a-f0-9]{64}$/i.test(cle))
        champ('bilan').textContent = 'Vérifie que tu as copié la clé complète commençant par greg_. Le lien de suivi et son identifiant ne permettent pas d’interroger l’API.';
    else if (cle.startsWith('greg_'))
        champ('bilan').textContent = 'Clé mal copiée. Après greg_, il faut 64 caractères de 0 à 9 ou de a à f. Longueur reçue après le préfixe : ' + (cle.length - 5) + '.';
    else
        champ('bilan').textContent = 'La clé API commence par greg_. Utilise la clé affichée au retrait, sans guillemets.';
    champ('jeton').focus();
    return null;
}

formulaire.oninput = preparer;
formulaire.onreset = () => {
    champ('reponse').hidden = true;
    champ('reponse').textContent = '';
    champ('bilan').textContent = '';
    setTimeout(preparer, 0);
};
window.addEventListener('pagehide', () => formulaire.reset());
formulaire.onsubmit = async evenement => {
    evenement.preventDefault();
    champ('reponse').hidden = true;
    const cle = lireCle();
    if (!cle) return;
    champ('executer').disabled = true;
    champ('bilan').textContent = 'Chargement…';
    const debut = performance.now();
    try
    {
        const reponse = await fetch(preparer(), {
            mode:'same-origin', redirect:'error', cache:'no-store', credentials:'omit',
            headers:{Authorization:'Bearer ' + cle}
        });
        const donnees = await reponse.json();
        if (reponse.status === 401 && donnees.erreur === 'Clé requise.')
            donnees.erreur = 'Le format est correct, mais Greg n’a pas reçu l’en-tête Authorization attendu.';
        const reste = reponse.headers.get('X-Quota-Jour-Restant');
        let bilan = 'HTTP ' + reponse.status + ' · ' + Math.round(performance.now() - debut) + ' ms';
        if (reste !== null) bilan += ' · Quota journalier restant : ' + reste;
        champ('bilan').textContent = bilan;
        champ('reponse').textContent = JSON.stringify(donnees, null, 2);
        champ('reponse').hidden = false;
    }
    catch
    {
        champ('bilan').textContent = 'Impossible de lire la réponse de Greg.';
    }
    finally
    {
        champ('executer').disabled = false;
    }
};
preparer();
