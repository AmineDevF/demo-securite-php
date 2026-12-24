<?php
require __DIR__ . '/inc/page.php';

$q = champ($_GET, 'q', 'café');
$lien = fn (string $version) => 'cadres/recherche.php?' . http_build_query(['version' => $version, 'q' => $q]);

page_debut('XSS réfléchi',
    'La page réaffiche ce que tu as cherché. Si elle ne l’échappe pas, un lien suffit pour exécuter du JavaScript chez la personne qui clique.');
?>
<h2>1. Attaquer</h2>
<?php exemples([
    ['Recherche normale',            ['q' => 'café']],
    ['Balise script',                ['q' => "<script>alert('XSS')</script>"]],
    ['Lire le cookie de session',    ['q' => '<img src=x onerror="alert(document.cookie)">']],
    ['Sortir d’un attribut',         ['q' => '" autofocus onfocus="alert(\'attribut piégé\')']],
    ['Faux formulaire, sans script', ['q' => '<h3>Session expirée</h3><form><input type=password placeholder=Mot-de-passe> <button type=button>Se reconnecter</button></form>']],
]) ?>
<form class="saisie">
    <label class="large">Rechercher <input name="q" value="<?= e($q) ?>" autocomplete="off" spellcheck="false"></label>
    <button>Rechercher</button>
</form>
<p class="lien-piege">Le lien que l’attaquant envoie : <a href="<?= e($lien('vulnerable')) ?>" target="_blank" rel="noopener"><?= e($lien('vulnerable')) ?></a></p>

<h2>2. Comparer</h2>
<div class="cartes rangees">
    <section class="carte vulnerable">
        <header><h3>Sans protection</h3><span class="verdict" data-verdict></span></header>
        <iframe title="Page vulnérable" src="<?= e($lien('vulnerable')) ?>"></iframe>
        <?= code_de('resultat_vulnerable') ?>
    </section>
    <section class="carte protegee">
        <header><h3>htmlspecialchars()</h3><span class="verdict" data-verdict></span></header>
        <iframe title="Page protégée" src="<?= e($lien('protege')) ?>"></iframe>
        <?= code_de('resultat_protege') ?>
    </section>
    <section class="carte filet">
        <header><h3>Vulnérable, avec CSP</h3><span class="verdict" data-verdict></span></header>
        <iframe title="Page vulnérable avec CSP" src="<?= e($lien('csp')) ?>"></iframe>
        <?= code_de('entete_csp') ?>
    </section>
</div>

<h2>3. Comprendre</h2>
<ul class="points">
    <li><code>htmlspecialchars()</code> transforme <code>&lt;</code> en <code>&amp;lt;</code> : le navigateur affiche la balise au lieu de l’exécuter. On l’applique <strong>au moment d’afficher</strong>, pas au moment d’enregistrer.</li>
    <li>La CSP bloque le JavaScript injecté, mais pas le HTML : essaie le faux formulaire. C’est un filet de sécurité, pas un remplacement.</li>
    <li>Le labo pose deux cookies. L’attaque ne lit que <code>session_demo</code> : l’autre, <code>session_protegee</code>, est marqué <code>HttpOnly</code> et reste invisible pour JavaScript.</li>
</ul>
<?php page_fin();
