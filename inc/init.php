<?php
// Chargé par toutes les pages : accès local, session, en-têtes, base de données.

// Ce labo contient de vraies failles : il ne répond qu'à ta propre machine.
$locale = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
if (!$locale && getenv('DEMO_DOCKER') !== '1') {
    http_response_code(403);
    exit('Labo volontairement vulnérable : accès réservé à localhost.');
}

require __DIR__ . '/connexions.php';
require __DIR__ . '/requetes.php';
require __DIR__ . '/affichage.php';

function e(?string $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Lit un champ texte de $_GET ou $_POST ; ignore les tableaux (?q[]=…). */
function champ(array $source, string $nom, string $defaut = ''): string
{
    return is_string($source[$nom] ?? null) ? $source[$nom] : $defaut;
}
