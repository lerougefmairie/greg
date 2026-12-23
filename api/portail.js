'use strict';
const element = id => document.getElementById(id);
const statuts = {
    attente: 'En attente de validation', accepte: 'Demande acceptée', refuse: 'Demande refusée',
    actif: 'Accès actif', suspendu: 'Accès suspendu', revoque: 'Accès révoqué'
};

async function appeler(action, valeurs, succes)
{
    const message = element('message');
    message.hidden = true;
    try
    {
        const reponse = await fetch('portail.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-Greg-Portail': '1'},
            body: JSON.stringify({...valeurs, action})
        });
        const resultat = await reponse.json();
        if (reponse.status === 401 && element('gestion'))
            deconnecter();
        if (!reponse.ok)
            throw new Error(resultat.erreur || 'Action impossible.');
        succes(resultat);
    }
    catch (erreur)
    {
        message.textContent = erreur.message;
        message.hidden = false;
        message.scrollIntoView({block: 'nearest'});
    }
}

if (element('demande'))
{
    const demande = element('demande');
    demande.onsubmit = async evenement => {
        evenement.preventDefault();
        demande.querySelector('button').disabled = true;
        await appeler('demander', Object.fromEntries(new FormData(demande)), resultat => {
            demande.reset();
            location.hash = resultat.suivi;
        });
        demande.querySelector('button').disabled = false;
    };

    function actualiser()
    {
        const suivi = location.hash.slice(1);
        element('inscription').hidden = !!suivi;
        element('suivi').hidden = !suivi;
        element('cle').hidden = true;
        element('cle').textContent = '';
        element('prive').hidden = true;
        element('retirer').hidden = true;
        element('statut').textContent = '';
        if (!suivi) return;
        element('lien').textContent = location.href;
        element('prive').hidden = false;
        appeler('suivi', {suivi}, resultat => {
            if (location.hash.slice(1) !== suivi) return;
            element('statut').textContent = resultat.application + ' — ' + statuts[resultat.statut];
            element('retirer').hidden = resultat.statut !== 'accepte';
        });
    }
    window.onhashchange = actualiser;
    element('actualiser').onclick = actualiser;
    element('retirer').onclick = async () => {
        element('retirer').disabled = true;
        await appeler('retirer', {suivi: location.hash.slice(1)}, resultat => {
            history.replaceState(null, '', location.pathname);
            element('statut').textContent = 'Copie cette clé maintenant et conserve-la en lieu sûr. Elle ne sera plus affichée.';
            element('prive').hidden = true;
            element('retirer').hidden = true;
            element('cle').textContent = resultat.cle;
            element('cle').hidden = false;
        });
        element('retirer').disabled = false;
    };
    actualiser();
}

let page = 1;
function deconnecter()
{
    page = 1;
    element('clients').replaceChildren();
    element('gestion').hidden = true;
    element('identification').hidden = false;
}

function afficher(resultat)
{
    element('gestion').hidden = false;
    element('identification').hidden = true;
    element('avant').disabled = page === 1;
    element('apres').disabled = !resultat.suite;
    const liste = element('clients');
    liste.textContent = resultat.clients.length ? '' : 'Aucune demande.';
    for (const client of resultat.clients)
    {
        const fiche = element('client').content.cloneNode(true);
        fiche.querySelector('h2').textContent = client.application + ' · n° ' + client.id;
        fiche.querySelector('.contact').textContent = client.email + ' · ' + client.creation + ' UTC';
        fiche.querySelector('.usage').textContent = client.usage_prevu;
        fiche.querySelector('.etat').textContent = statuts[client.statut] + ' · ' + client.aujourd_hui + ' / ' + client.limite_jour + ' aujourd’hui';
        const formulaire = fiche.querySelector('form');
        for (const periode of ['minute','heure','jour'])
            formulaire.elements[periode].value = client['limite_' + periode];

        function bouton(texte, statut, dangereux = false)
        {
            const action = document.createElement('button');
            action.textContent = texte;
            action.type = 'button';
            action.className = dangereux ? 'btn btn-danger' : 'btn btn-primary';
            action.onclick = async () => {
                if (dangereux && !confirm(texte + ' pour ' + client.application + ' ?')) return;
                const valeurs = Object.fromEntries(new FormData(formulaire));
                action.disabled = true;
                await appeler('modifier', {...valeurs, id:client.id, ancien:client.statut, statut, page}, afficher);
                action.disabled = false;
            };
            formulaire.querySelector('.actions').append(action);
        }
        formulaire.onsubmit = e => e.preventDefault();
        if (client.statut === 'attente')
        {
            bouton('Accepter', 'accepte');
            bouton('Refuser', 'refuse', true);
        }
        else if (['actif','suspendu','accepte'].includes(client.statut))
        {
            bouton('Enregistrer', client.statut);
            if (client.statut === 'actif') bouton('Suspendre', 'suspendu');
            if (client.statut === 'suspendu') bouton('Réactiver', 'actif');
            bouton('Révoquer définitivement', 'revoque', true);
        }
        else formulaire.hidden = true;
        liste.append(fiche);
    }
}

if (element('connexion'))
{
    const charger = () => appeler('liste', {page}, afficher);
    element('connexion').onsubmit = evenement => {
        evenement.preventDefault();
        const formulaire = evenement.target;
        appeler('connexion', Object.fromEntries(new FormData(formulaire)), afficher);
        formulaire.reset();
    };
    element('charger').onclick = charger;
    element('sortir').onclick = () => appeler('deconnexion', {}, deconnecter);
    element('avant').onclick = () => { page--; charger(); };
    element('apres').onclick = () => { page++; charger(); };
}
