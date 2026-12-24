<?php
// Petite page affichée dans les cadres du module « XSS stocké ».
require __DIR__ . '/../inc/init.php';

$afficher = match (champ($_GET, 'version')) {
    'protege' => 'commentaire_protege',
    'echappe' => 'commentaire_echappe',
    default   => 'commentaire_brut',
};
$commentaires = connexion_pdo()->query('SELECT auteur, site, message FROM commentaires ORDER BY id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Livre d’or</title>
    <link rel="stylesheet" href="../assets/cadre.css">
    <script src="../assets/cadre.js"></script>
</head>
<body>
<?php foreach ($commentaires as $c) echo $afficher($c), "\n" ?>
<?php if (!$commentaires) echo '<p>Aucun commentaire.</p>' ?>
</body>
</html>
