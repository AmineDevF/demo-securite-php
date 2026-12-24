<?php
require __DIR__ . '/inc/page.php';
exiger_base();

$login = champ($_POST, 'login', 'alice');
$mdp   = champ($_POST, 'mdp', 'chocolat');
$lance = $_SERVER['REQUEST_METHOD'] === 'POST';

$versions = [
    ['mysqli, concaténation',     true,  'login_mysqli_vulnerable', fn () => login_mysqli_vulnerable(connexion_mysqli(), $login, $mdp)],
    ['PDO, concaténation',        true,  'login_pdo_vulnerable',    fn () => login_pdo_vulnerable(connexion_pdo_par_defaut(), $login, $mdp)],
    ['mysqli, requête préparée',  false, 'login_mysqli_protege',    fn () => login_mysqli_protege(connexion_mysqli(), $login, $mdp)],
    ['PDO, requête préparée',     false, 'login_pdo_protege',       fn () => login_pdo_protege(connexion_pdo(), $login, $mdp)],
];
$reference = $lance ? essayer($versions[3][3])['lignes'] : [];

page_debut('Entrer sans mot de passe',
    'Un formulaire de connexion classique. Choisis une attaque, regarde la requête se déformer, puis lance-la sur les quatre versions.');
?>
<h2>1. Attaquer</h2>
<?php exemples([
    ['Connexion normale',            ['login' => 'alice', 'mdp' => 'chocolat']],
    ['Tester avec une apostrophe',   ['login' => "'", 'mdp' => 'x']],
    ['Devenir admin',                ['login' => "admin' -- -", 'mdp' => 'peu importe']],
    ['Condition toujours vraie',     ['login' => "' OR 1=1 -- -", 'mdp' => 'x']],
    ['Inventer un compte',           ['login' => "' UNION SELECT 99, 'pirate', 'admin' -- -", 'mdp' => 'x']],
]) ?>
<form method="post" class="saisie">
    <label>Login <input name="login" value="<?= e($login) ?>" autocomplete="off" spellcheck="false"></label>
    <label>Mot de passe <input name="mdp" value="<?= e($mdp) ?>" autocomplete="off" spellcheck="false"></label>
    <button>Se connecter</button>
</form>
<?php apercu_sql(
    "SELECT id, login, role FROM utilisateurs\nWHERE login = '{login}' AND mdp_clair = '{mdp}'",
    "SELECT id, login, role, mdp_hash\nFROM utilisateurs WHERE login = ?\n\n? = {login}"
) ?>

<h2>2. Comparer</h2>
<div class="cartes">
<?php foreach ($versions as [$titre, $vulnerable, $fonction, $requete]) {
    $resultat = $lance ? essayer($requete) : null;
    $verdict = match (true) {
        !$resultat                             => null,
        $resultat['erreur'] !== null           => ['alerte', 'Erreur SQL'],
        !$resultat['lignes']                   => ['ok', 'Accès refusé'],
        $resultat['lignes'] === $reference     => ['ok', 'Connexion normale'],
        default                                => ['danger', 'Intrusion : ' . $resultat['lignes'][0]['login']],
    };
    carte($titre, $vulnerable, $fonction, $verdict, $resultat);
} ?>
</div>

<h2>3. Comprendre</h2>
<ul class="points">
    <li>L’apostrophe ferme la chaîne prévue par le développeur. Tout ce qui suit est lu comme du SQL.</li>
    <li><code>-- -</code> met le reste en commentaire : la vérification du mot de passe disparaît.</li>
    <li>PDO n’est pas plus sûr que mysqli en soi. Ce qui protège, c’est la <strong>requête préparée</strong> : MySQL analyse la requête d’abord, la valeur arrive ensuite et ne peut plus en changer le sens.</li>
    <li>Le message d’erreur SQL aide l’attaquant à corriger son tir. En production, on le journalise et on affiche un message neutre.</li>
</ul>
<?php page_fin();
