'use strict';

/* Exemples : remplissent le formulaire qui suit. */
document.querySelectorAll('.exemple').forEach((bouton) => {
    bouton.addEventListener('click', () => {
        const formulaire = bouton.closest('.exemples').nextElementSibling;
        const valeurs = JSON.parse(bouton.dataset.remplir);
        for (const [nom, valeur] of Object.entries(valeurs)) {
            formulaire.elements[nom].value = valeur;
        }
        formulaire.dispatchEvent(new Event('input', { bubbles: true }));
        formulaire.querySelector('button').focus();
    });
});

/* Aperçu SQL : découpe la requête comme le ferait MySQL, pour montrer
   quelle partie de la saisie est une valeur et laquelle devient du code. */
function decouper(caracteres) {
    const texte = caracteres.map((c) => c.c).join('');
    let i = 0;
    const marquer = (fin, type) => { while (i < fin) caracteres[i++].type = type; };
    while (i < texte.length) {
        const reste = texte.slice(i);
        let m;
        if (texte[i] === "'") {
            marquer(i + 1, 'code');
            while (i < texte.length) {
                if (texte[i] === '\\' || texte.startsWith("''", i)) marquer(Math.min(i + 2, texte.length), 'valeur');
                else if (texte[i] === "'") { marquer(i + 1, 'code'); break; }
                else marquer(i + 1, 'valeur');
            }
        } else if ((m = reste.match(/^(--(?=\s|$)|#)[^\n]*/) || reste.match(/^\/\*[\s\S]*?(\*\/|$)/))) {
            marquer(i + m[0].length, 'commentaire');
        } else if ((m = reste.match(/^\d+(\.\d+)?\b/))) {
            marquer(i + m[0].length, 'valeur');
        } else {
            m = reste.match(/^\w+/) || [texte[i]];
            marquer(i + m[0].length, 'code');
        }
    }
}

function composer(zone, formulaire) {
    const modele = zone.dataset.modele ?? zone.dataset.prepare;
    const caracteres = [];
    for (const morceau of modele.split(/(\{\w+\})/)) {
        const champ = morceau.match(/^\{(\w+)\}$/);
        const valeur = champ ? formulaire.elements[champ[1]].value : morceau;
        for (const c of valeur.split('')) caracteres.push({ c, saisie: champ?.[1], type: 'valeur' });
    }
    if (zone.dataset.modele !== undefined) decouper(caracteres);

    zone.replaceChildren();
    let span = null;
    const evades = new Set(); // champs dont la saisie est sortie de sa valeur
    for (const { c, saisie, type } of caracteres) {
        if (saisie && type === 'code') evades.add(saisie);
        const origine = !saisie ? '' : evades.has(saisie) ? 'saisie-code' : type === 'valeur' ? 'saisie-texte' : '';
        const classe = `${origine} ${type === 'commentaire' ? 'commentaire' : ''}`.trim();
        if (!span || span.className !== classe) {
            span = document.createElement('span');
            span.className = classe;
            zone.append(span);
        }
        span.textContent += c;
    }
}

document.querySelectorAll('.apercu').forEach((apercu) => {
    const formulaire = apercu.previousElementSibling;
    const actualiser = () => apercu.querySelectorAll('.sql').forEach((zone) => composer(zone, formulaire));
    formulaire.addEventListener('input', actualiser);
    actualiser();
});

/* Verdict envoyé par les cadres XSS. */
const VERDICTS = {
    texte:   ['ok', 'Affiché comme du texte'],
    html:    ['danger', 'HTML injecté'],
    lien:    ['danger', 'Lien piégé actif'],
    csp:     ['alerte', 'HTML injecté, script bloqué'],
    execute: ['danger', 'JavaScript exécuté'],
};
const cadres = [...document.querySelectorAll('iframe')];
addEventListener('message', (evenement) => {
    if (evenement.origin !== location.origin) return;
    const cadre = cadres.find((c) => c.contentWindow === evenement.source);
    const verdict = VERDICTS[evenement.data?.verdict];
    if (!cadre || !verdict) return;
    const etiquette = cadre.closest('.carte').querySelector('[data-verdict]');
    etiquette.className = 'verdict ' + verdict[0];
    etiquette.textContent = verdict[1];
});
cadres.forEach((cadre) => cadre.contentWindow.postMessage('verdict ?', location.origin));

/* Module DOM : la saisie part après le #, sans passer par le serveur. */
const formulaireDom = document.querySelector('[data-dom]');
formulaireDom?.addEventListener('submit', (evenement) => {
    evenement.preventDefault();
    const ancre = '#' + encodeURIComponent(formulaireDom.elements.prenom.value);
    document.querySelectorAll('[data-dom-cadre]').forEach((cadre) => {
        // « essai » change à chaque envoi pour forcer le rechargement du cadre.
        cadre.src = `cadres/dom.php?version=${cadre.dataset.domCadre}&essai=${Date.now()}${ancre}`;
    });
    const lien = document.querySelector('[data-lien-dom]');
    lien.href = lien.textContent = 'cadres/dom.php?version=vulnerable' + ancre;
});

/* Quiz */
const questions = [...document.querySelectorAll('.quiz > li')];
questions.forEach((question) => {
    question.querySelectorAll('[data-choix]').forEach((bouton) => {
        bouton.addEventListener('click', () => {
            const juste = bouton.dataset.choix === question.dataset.reponse;
            question.dataset.resultat = juste ? 'juste' : 'faux';
            question.querySelectorAll('[data-choix]').forEach((b) => { b.disabled = true; });
            bouton.classList.add('choisi');
            const explication = question.querySelector('.explication');
            const bonne = question.dataset.reponse === 'vulnerable' ? 'vulnérable' : 'protégé';
            explication.querySelector('strong').textContent = `${juste ? 'Exact' : 'Raté'}, c’est ${bonne}.`;
            explication.hidden = false;
            const repondues = questions.filter((q) => q.dataset.resultat).length;
            const justes = questions.filter((q) => q.dataset.resultat === 'juste').length;
            document.querySelector('[data-score]').textContent =
                `Réponses : ${repondues} sur ${questions.length}. Justes : ${justes}.`;
        });
    });
});
