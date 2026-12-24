<?php
// Petite page affichée dans les cadres du module « XSS réfléchi ».
require __DIR__ . '/../inc/init.php';

$q = champ($_GET, 'q');
$version = champ($_GET, 'version');
if ($version === 'csp') {
    entete_csp();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Boutique</title>
    <link rel="stylesheet" href="../assets/cadre.css">
    <script src="../assets/cadre.js"></script>
</head>
<body>
<?= $version === 'protege' ? resultat_protege($q) : resultat_vulnerable($q) ?>

</body>
</html>
