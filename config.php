<?php
// Réglages de connexion. MAMP utilise souvent le port 8889 au lieu de 3306.
return [
    'hote'         => getenv('DB_HOTE') ?: '127.0.0.1',
    'port'         => (int) (getenv('DB_PORT') ?: 3306),
    'base'         => 'demo_securite',
    'utilisateur'  => 'demo',
    'mot_de_passe' => 'demo',
];
