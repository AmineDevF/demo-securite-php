const prenom = decodeURIComponent(location.hash.slice(1));

// DANGER : le texte est interprété comme du HTML
document.querySelector('#bienvenue').innerHTML = 'Bonjour ' + prenom;
