<?php
require __DIR__ . '/inc/page.php';
exiger_base();
page_debut('Attaquer pour savoir se défendre',
    'Une boutique fictive, six modules d’attaque et une fiche de défense. À chaque fois, la même saisie passe dans un code vulnérable et dans un code protégé.');
?>
<div class="idee">
    <p>Les deux failles ont la même cause : <strong>une donnée tapée par l’utilisateur est traitée comme du code</strong>.</p>
    <dl>
        <div><dt>Injection SQL</dt><dd>La saisie devient du SQL. C’est la <strong>base de données</strong> qui est attaquée.</dd></div>
        <div><dt>XSS</dt><dd>La saisie devient du HTML ou du JavaScript. C’est le <strong>navigateur des visiteurs</strong> qui est attaqué.</dd></div>
    </dl>
</div>

<h2>Parcours conseillé</h2>
<ol class="parcours">
    <li><a href="sqli-connexion.php">Entrer sans mot de passe</a> <span>Se connecter en admin avec une apostrophe.</span></li>
    <li><a href="sqli-recherche.php">Voler une table</a> <span>Lire les mots de passe depuis la recherche de produits, puis changer les prix.</span></li>
    <li><a href="sqli-pieges.php">Fausses protections</a> <span>Du code qui a l’air sûr et ne l’est pas.</span></li>
    <li><a href="xss-reflechi.php">XSS réfléchi</a> <span>Un lien piégé exécute du JavaScript chez la victime.</span></li>
    <li><a href="xss-stocke.php">XSS stocké</a> <span>Un commentaire piégé touche tous les visiteurs.</span></li>
    <li><a href="xss-dom.php">XSS dans le DOM</a> <span>PHP ne voit rien passer.</span></li>
    <li><a href="defense.php">Fiche et quiz</a> <span>Les réflexes à garder, puis six extraits de code à juger.</span></li>
</ol>

<h2>Comptes de la boutique</h2>
<div class="defile"><table>
    <thead><tr><th>login</th><th>mot de passe</th><th>rôle</th></tr></thead>
    <tbody>
        <tr><td>admin</td><td>Soleil2024!</td><td>admin</td></tr>
        <tr><td>alice</td><td>chocolat</td><td>client</td></tr>
        <tr><td>karim</td><td>azerty123</td><td>client</td></tr>
    </tbody>
</table></div>
<p class="note">N’attaque que ce labo ou des systèmes pour lesquels tu as une autorisation écrite. Ailleurs, c’est un délit. Et ne mets jamais ce dossier en ligne : ses failles sont réelles.</p>
<?php page_fin();
