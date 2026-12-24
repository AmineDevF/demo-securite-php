const prenom = decodeURIComponent(location.hash.slice(1));

// SÛR : le texte reste du texte
document.querySelector('#bienvenue').textContent = 'Bonjour ' + prenom;
