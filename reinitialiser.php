<?php
require __DIR__ . '/inc/page.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
verifier_jeton();

try {
    $db = connexion_mysqli();
    // multi_query() sert ici à exécuter notre propre fichier, sans aucune saisie.
    $db->multi_query(file_get_contents(__DIR__ . '/sql/tables.sql'));
    while ($db->more_results()) {
        $db->next_result();
    }
} catch (mysqli_sql_exception) {
    exiger_base(); // affiche l'explication si la connexion échoue
    throw new RuntimeException('Impossible de recréer les tables : vérifie les droits du compte « demo ».');
}

// SÛR : on ne redirige que vers une page connue du menu.
$pages = array_merge(['index.php'], ...array_map('array_keys', array_values(MENU)));
$retour = champ($_POST, 'retour');
header('Location: ' . (in_array($retour, $pages, true) ? $retour : 'index.php'));
