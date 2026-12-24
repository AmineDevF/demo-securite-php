<?php
require __DIR__ . '/inc/page.php';

// [code, vulnérable ?, explication]
$quiz = [
    [<<<'CODE'
$req = $pdo->prepare("SELECT * FROM clients
                      WHERE email = '$email'");
$req->execute();
CODE, true, 'prepare() est utilisé, mais $email est déjà collé dans la requête. Il faut WHERE email = ? puis execute([$email]).'],
    [<<<'CODE'
$req = $pdo->prepare('SELECT * FROM produits
                      WHERE nom LIKE ?');
$req->execute(["%$q%"]);
CODE, false, 'La concaténation se fait dans la valeur, pas dans la requête. MySQL reçoit le tout comme une donnée.'],
    [<<<'CODE'
$url = htmlspecialchars($_POST['site'], ENT_QUOTES);
echo "<a href=\"$url\">Mon site</a>";
CODE, true, 'javascript:alert(1) traverse htmlspecialchars() sans changement. Il faut aussi vérifier que l’adresse est en http ou https.'],
    [<<<'CODE'
$id = (int) $_GET['id'];
$r = $db->query("SELECT * FROM clients
                 WHERE id = $id");
CODE, false, 'Après (int), il ne reste qu’un nombre : rien à injecter. La requête préparée reste préférable, car on oublie vite un (int).'],
    [<<<'CODE'
<input name="q"
       value="<?= strip_tags($_GET['q']) ?>">
CODE, true, 'strip_tags() laisse passer les guillemets : " autofocus onfocus="alert(1) sort de l’attribut sans utiliser de balise. Il faut htmlspecialchars().'],
    [<<<'CODE'
const nom = new URLSearchParams(location.search)
    .get('nom');
document.querySelector('#nom').textContent = nom;
CODE, false, 'textContent n’interprète jamais le HTML, quelle que soit la valeur.'],
];

page_debut('Fiche et quiz', 'Les réflexes à garder, puis six extraits de code à juger.');
?>
<h2>Contre l’injection SQL</h2>
<div class="defile"><table class="fiche">
    <thead><tr><th>Ce que tu insères</th><th>mysqli</th><th>PDO</th></tr></thead>
    <tbody>
        <tr><td>Une valeur texte</td><td><code>bind_param('s', $v)</code></td><td><code>execute(['nom' =&gt; $v])</code></td></tr>
        <tr><td>Un nombre</td><td><code>bind_param('i', $v)</code></td><td><code>bindValue('id', (int) $v, PDO::PARAM_INT)</code></td></tr>
        <tr><td>Un LIKE</td><td colspan="2">Les <code>%</code> vont dans la valeur : <code>$motif = "%$q%";</code></td></tr>
        <tr><td>Un <code>IN (…)</code></td><td colspan="2">Un <code>?</code> par valeur : <code>implode(',', array_fill(0, count($ids), '?'))</code></td></tr>
        <tr><td>Une colonne, un sens de tri</td><td colspan="2">Liste blanche écrite dans le code, jamais de paramètre</td></tr>
    </tbody>
</table></div>

<h2>Contre le XSS</h2>
<div class="defile"><table class="fiche">
    <thead><tr><th>Où la donnée s’affiche</th><th>Protection</th></tr></thead>
    <tbody>
        <tr><td>Dans du HTML ou un attribut entre guillemets</td><td><code>htmlspecialchars($v, ENT_QUOTES, 'UTF-8')</code></td></tr>
        <tr><td>Dans un <code>href</code> ou un <code>src</code></td><td>Vérifier http ou https, puis <code>htmlspecialchars()</code></td></tr>
        <tr><td>Dans un paramètre d’adresse</td><td><code>rawurlencode($v)</code></td></tr>
        <tr><td>Dans un bloc <code>&lt;script&gt;</code></td><td><code>json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</code></td></tr>
        <tr><td>Depuis JavaScript</td><td><code>textContent</code>, pas <code>innerHTML</code></td></tr>
        <tr><td>Du HTML que l’utilisateur a le droit d’écrire</td><td>Une bibliothèque comme HTML Purifier, pas une regex</td></tr>
    </tbody>
</table></div>

<h2>Pour limiter les dégâts</h2>
<ul class="points">
    <li>Mots de passe avec <code>password_hash()</code> et <code>password_verify()</code>.</li>
    <li>Un compte MySQL limité à la base du site, jamais <code>root</code>.</li>
    <li>Cookies de session en <code>HttpOnly</code>, <code>Secure</code> et <code>SameSite</code>.</li>
    <li>Un en-tête <code>Content-Security-Policy</code> qui interdit le JavaScript écrit dans la page.</li>
    <li><code>display_errors</code> désactivé en production, erreurs écrites dans un journal.</li>
</ul>

<h2>Quiz : vulnérable ou protégé ?</h2>
<p class="score" data-score aria-live="polite">Réponses : 0 sur <?= count($quiz) ?>. Justes : 0.</p>
<ol class="quiz">
<?php foreach ($quiz as [$code, $vulnerable, $explication]): ?>
    <li data-reponse="<?= $vulnerable ? 'vulnerable' : 'protege' ?>">
        <pre class="code"><code><?= e($code) ?></code></pre>
        <div class="choix">
            <button type="button" data-choix="vulnerable">Vulnérable</button>
            <button type="button" data-choix="protege">Protégé</button>
        </div>
        <p class="explication" hidden><strong></strong> <?= e($explication) ?></p>
    </li>
<?php endforeach ?>
</ol>
<?php page_fin();
