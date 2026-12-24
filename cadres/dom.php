<?php
// Petite page affichée dans les cadres du module « XSS dans le DOM ».
require __DIR__ . '/../inc/init.php';
$script = champ($_GET, 'version') === 'protege' ? 'dom-protege.js' : 'dom-vulnerable.js';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Accueil</title>
    <link rel="stylesheet" href="../assets/cadre.css">
    <script src="../assets/cadre.js"></script>
</head>
<body>
<p id="bienvenue" data-zone></p>
<p class="serveur">Adresse reçue par PHP : <code><?= e($_SERVER['REQUEST_URI']) ?></code></p>
<script src="../assets/<?= $script ?>"></script>
</body>
</html>
