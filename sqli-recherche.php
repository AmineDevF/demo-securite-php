<?php
require __DIR__ . '/inc/page.php';
exiger_base();

$lance = isset($_GET['q']);
$q = champ($_GET, 'q', 'thé');

$lire_prix = fn () => connexion_mysqli()->query('SELECT nom, prix FROM produits ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$versions = [
    ['mysqli, concaténation',    true,  'recherche_mysqli_vulnerable', fn () => recherche_mysqli_vulnerable(connexion_mysqli(), $q)],
    ['PDO, concaténation',       true,  'recherche_pdo_vulnerable',    fn () => recherche_pdo_vulnerable(connexion_pdo_par_defaut(), $q)],
    ['mysqli, requête préparée', false, 'recherche_mysqli_protegee',   fn () => recherche_mysqli_protegee(connexion_mysqli(), $q)],
    ['PDO, requête préparée',    false, 'recherche_pdo_protegee',      fn () => recherche_pdo_protegee(connexion_pdo(), $q)],
];

// Les deux versions protégées passent d'abord : elles servent de référence.
$avant = $lance ? essayer($lire_prix) : null;
$resultats = [];
foreach ($lance ? [3, 2, 0, 1] : [] as $i) {
    $resultats[$i] = essayer($versions[$i][3]);
}
$apres = $lance ? essayer($lire_prix) : null;

page_debut('Voler une table',
    'La recherche de produits n’affiche que des produits. En théorie : avec UNION, elle peut afficher n’importe quelle table.');
?>
<h2>1. Attaquer</h2>
<?php exemples([
    ['Recherche normale',             ['q' => 'thé']],
    ['Recherche innocente qui casse', ['q' => "d'olive"]],
    ['Compter les colonnes',          ['q' => "' ORDER BY 5 -- -"]],
    ['Lister les tables',             ['q' => "zzz' UNION SELECT 1, table_name, table_schema, 0 FROM information_schema.tables WHERE table_schema = DATABASE() -- -"]],
    ['Voler les mots de passe',       ['q' => "zzz' UNION SELECT id, login, mdp_clair, role FROM utilisateurs -- -"]],
    ['Modifier les prix',             ['q' => "'; UPDATE produits SET prix = 0.01 -- -"]],
]) ?>
<form class="saisie">
    <label class="large">Rechercher un produit <input name="q" value="<?= e($q) ?>" autocomplete="off" spellcheck="false"></label>
    <button>Rechercher</button>
</form>
<?php apercu_sql(
    "SELECT id, nom, description, prix FROM produits\nWHERE nom LIKE '%{q}%'",
    "SELECT id, nom, description, prix\nFROM produits WHERE nom LIKE ?\n\n? = %{q}%"
) ?>

<h2>2. Comparer</h2>
<?php if ($lance && $avant !== $apres): ?>
<div class="encart grave">
    <p><strong>La table produits vient d’être modifiée</strong> par la version PDO vulnérable. Une simple recherche a suffi. « Remettre la base à zéro », dans le menu, annule les dégâts.</p>
    <?= $apres['erreur'] !== null ? '<p class="erreur">' . e($apres['erreur']) . '</p>' : tableau($apres['lignes']) ?>
</div>
<?php endif ?>
<div class="cartes">
<?php foreach ($versions as $i => [$titre, $vulnerable, $fonction]) {
    $resultat = $resultats[$i] ?? null;
    $verdict = match (true) {
        !$resultat                                          => null,
        $resultat['erreur'] !== null                        => ['alerte', 'Erreur SQL'],
        $resultat['lignes'] === $resultats[3]['lignes']     => ['ok', 'Résultat normal'],
        default                                             => ['danger', 'Requête détournée'],
    };
    carte($titre, $vulnerable, $fonction, $verdict, $resultat);
} ?>
</div>

<h2>3. Comprendre</h2>
<ul class="points">
    <li><code>UNION</code> ajoute une deuxième requête à la première. Il faut le même nombre de colonnes : c’est pour cela que l’attaquant teste <code>ORDER BY 5</code>, qui échoue parce qu’il n’y en a que quatre.</li>
    <li>Les mots de passe volés sont lisibles parce qu’ils sont stockés en clair. Avec <code>password_hash()</code>, la fuite serait bien moins grave.</li>
    <li><strong>Différence entre mysqli et PDO :</strong> <code>mysqli::query()</code> refuse deux requêtes à la suite, alors que PDO les accepte dans sa configuration par défaut. D’où les prix modifiés. Mysqli reste vulnérable à tout le reste.</li>
    <li>Un client qui cherche « d’olive » avec une apostrophe droite plante la version vulnérable. Une injection est d’abord un bug.</li>
</ul>
<h3>La bonne ouverture de connexion</h3>
<div class="cartes"><?= code_de('connexion_mysqli') ?><?= code_de('connexion_pdo') ?></div>
<?php page_fin();
