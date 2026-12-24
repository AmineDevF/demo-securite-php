// Observe ce qui se passe dans un cadre et le signale à la page du labo.
// Aucun rôle dans la protection : il sert seulement à afficher le verdict.
(() => {
    const ordre = ['texte', 'html', 'lien', 'csp', 'execute'];
    let etat = 'texte';
    const signaler = (nouveau) => {
        if (ordre.indexOf(nouveau) > ordre.indexOf(etat)) etat = nouveau;
        parent.postMessage({ verdict: etat }, location.origin);
    };

    const vraiAlert = window.alert.bind(window);
    window.alert = (message) => { signaler('execute'); vraiAlert(message); };
    document.addEventListener('securitypolicyviolation', () => signaler('csp'));

    // La page du labo peut redemander le verdict si elle était en retard.
    addEventListener('message', (e) => { if (e.source === parent && e.data === 'verdict ?') signaler(etat); });

    const inspecter = () => {
        const injecte = [...document.querySelectorAll('[data-zone]')]
            .some((zone) => zone.querySelector(':scope > :not(a, p), p > *'));
        const attribut = [...document.querySelectorAll('[data-attribut], [data-zone] a')]
            .some((el) => [...el.attributes].some((a) => a.name.startsWith('on')));
        const lien = document.querySelector('a[href^="javascript:" i]');
        signaler(lien ? 'lien' : injecte || attribut ? 'html' : 'texte');
    };
    addEventListener('load', () => {
        // La page a été remplacée par l'attaque : du code a forcément tourné.
        if (!document.querySelector('[data-zone]') && document.querySelector('h1')) signaler('execute');
        inspecter();
    });
})();
