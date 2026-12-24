<?php
require __DIR__ . '/inc/page.php';
page_debut('XSS dans le DOM',
    'Ici, la faille est dans le JavaScript du site. La partie de l’adresse après le # n’est jamais envoyée au serveur : PHP ne peut ni la voir, ni la filtrer.');
?>
<h2>1. Attaquer</h2>
<?php exemples([
    ['Prénom normal',               ['prenom' => 'Karim']],
    ['Image piégée',                ['prenom' => '<img src=x onerror="alert(document.cookie)">']],
    ['Balise script (sans effet)',  ['prenom' => "<script>alert('XSS')</script>"]],
]) ?>
<form class="saisie" data-dom>
    <label class="large">Prénom placé après le # <input name="prenom" value="Karim" autocomplete="off" spellcheck="false"></label>
    <button>Ouvrir la page</button>
</form>
<p class="lien-piege">Le lien que l’attaquant envoie : <a data-lien-dom href="cadres/dom.php?version=vulnerable#Karim" target="_blank" rel="noopener">cadres/dom.php?version=vulnerable#Karim</a></p>

<h2>2. Comparer</h2>
<div class="cartes">
    <section class="carte vulnerable">
        <header><h3>innerHTML</h3><span class="verdict" data-verdict></span></header>
        <iframe data-dom-cadre="vulnerable" title="Page vulnérable" src="cadres/dom.php?version=vulnerable#Karim"></iframe>
        <pre class="code"><code><?= e(file_get_contents(__DIR__ . '/assets/dom-vulnerable.js')) ?></code></pre>
    </section>
    <section class="carte protegee">
        <header><h3>textContent</h3><span class="verdict" data-verdict></span></header>
        <iframe data-dom-cadre="protege" title="Page protégée" src="cadres/dom.php?version=protege#Karim"></iframe>
        <pre class="code"><code><?= e(file_get_contents(__DIR__ . '/assets/dom-protege.js')) ?></code></pre>
    </section>
</div>

<h2>3. Comprendre</h2>
<ul class="points">
    <li><code>innerHTML</code> interprète le texte comme du HTML. <code>textContent</code> l’affiche tel quel. C’est l’équivalent de <code>htmlspecialchars()</code> côté navigateur.</li>
    <li>Une balise <code>&lt;script&gt;</code> ajoutée par <code>innerHTML</code> ne s’exécute pas, mais une image avec <code>onerror</code>, si. Filtrer le mot « script » ne protège donc de rien.</li>
    <li>Même prudence avec <code>outerHTML</code>, <code>insertAdjacentHTML()</code>, <code>document.write()</code>, <code>eval()</code> et <code>.html()</code> de jQuery.</li>
</ul>
<?php page_fin();
