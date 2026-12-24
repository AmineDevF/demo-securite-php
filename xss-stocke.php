<?php
require __DIR__ . '/inc/page.php';
exiger_base();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_jeton();
    $pdo = connexion_pdo();
    if (isset($_POST['vider'])) {
        $pdo->exec('DELETE FROM commentaires');
    } else {
        enregistrer_commentaire(
            $pdo,
            mb_substr(champ($_POST, 'auteur'), 0, 255),
            mb_substr(champ($_POST, 'site'), 0, 255),
            mb_substr(champ($_POST, 'message'), 0, 1000)
        );
    }
    header('Location: xss-stocke.php#comparer');
    exit;
}

page_debut('XSS stocké',
    'Un livre d’or. Le commentaire piégé est enregistré dans la base, puis s’exécute chez chaque visiteur, sans aucun lien à cliquer.');
?>
<h2>1. Attaquer</h2>
<?php exemples([
    ['Commentaire normal',  ['auteur' => 'Karim', 'site' => 'https://exemple.test', 'message' => 'Le miel est excellent.']],
    ['Script caché',        ['auteur' => 'Karim', 'site' => 'https://exemple.test', 'message' => 'Merci ! <img src=x onerror="alert(\'Cookie lu : \' + document.cookie)">']],
    ['Page défigurée',      ['auteur' => 'Karim', 'site' => 'https://exemple.test', 'message' => '<img src=x onerror="document.body.innerHTML = \'<h1>Site piraté</h1>\'">']],
    ['Lien piégé',          ['auteur' => 'Clique sur mon nom', 'site' => "javascript:alert('Lien piégé')", 'message' => 'Venez voir mon site.']],
]) ?>
<form method="post" class="saisie">
    <?= champ_jeton() ?>
    <label>Nom <input name="auteur" value="Karim" autocomplete="off" spellcheck="false" required></label>
    <label>Site web <input name="site" value="https://exemple.test" autocomplete="off" spellcheck="false"></label>
    <label class="large">Message <textarea name="message" rows="2" spellcheck="false" required>Le miel est excellent.</textarea></label>
    <button>Publier</button>
</form>
<form method="post"><?= champ_jeton() ?><button class="discret" name="vider" value="1">Effacer tous les commentaires</button></form>

<h2 id="comparer">2. Comparer</h2>
<p>Les trois pages lisent les mêmes lignes dans la base. Recharge : l’attaque recommence.</p>
<div class="cartes rangees">
    <section class="carte vulnerable">
        <header><h3>Affichage brut</h3><span class="verdict" data-verdict></span></header>
        <iframe title="Livre d’or vulnérable" src="cadres/livre.php?version=brut"></iframe>
        <?= code_de('commentaire_brut') ?>
    </section>
    <section class="carte vulnerable">
        <header><h3>htmlspecialchars() seul</h3><span class="verdict" data-verdict></span></header>
        <iframe title="Livre d’or échappé" src="cadres/livre.php?version=echappe"></iframe>
        <?= code_de('commentaire_echappe') ?>
    </section>
    <section class="carte protegee">
        <header><h3>Échappé, lien vérifié</h3><span class="verdict" data-verdict></span></header>
        <iframe title="Livre d’or protégé" src="cadres/livre.php?version=protege"></iframe>
        <?= code_de('commentaire_protege') ?>
    </section>
</div>

<h2>3. Comprendre</h2>
<ul class="points">
    <li>L’enregistrement utilise une requête préparée, et l’attaque passe quand même. <strong>Une requête préparée protège la base, pas la page.</strong> Il faut les deux défenses.</li>
    <li>Dans un <code>href</code>, échapper ne suffit pas : <code>javascript:alert(1)</code> ne contient rien à échapper. On vérifie que l’adresse commence par <code>http</code> ou <code>https</code>.</li>
</ul>
<?= code_de('enregistrer_commentaire') ?>
<?php page_fin();
