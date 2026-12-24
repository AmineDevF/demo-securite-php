<?php
// Ouverture des connexions à la base.

function connexion_mysqli(): mysqli
{
    $c = require __DIR__ . '/../config.php';
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli(
        $c['hote'], $c['utilisateur'], $c['mot_de_passe'],
        $c['base'], $c['port']
    );
    $db->set_charset('utf8mb4');
    return $db;
}

function connexion_pdo(): PDO
{
    $c = require __DIR__ . '/../config.php';
    $dsn = "mysql:host={$c['hote']};port={$c['port']};"
         . "dbname={$c['base']};charset=utf8mb4";
    return new PDO($dsn, $c['utilisateur'], $c['mot_de_passe'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // SÛR : vraies requêtes préparées, faites par MySQL
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

// La connexion que l'on trouve dans beaucoup de tutoriels : aucune option.
function connexion_pdo_par_defaut(): PDO
{
    $c = require __DIR__ . '/../config.php';
    $dsn = "mysql:host={$c['hote']};port={$c['port']};"
         . "dbname={$c['base']};charset=utf8mb4";
    return new PDO($dsn, $c['utilisateur'], $c['mot_de_passe']);
}
