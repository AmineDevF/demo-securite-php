<?php
require __DIR__ . '/inc/page.php';
exiger_base();

$id  = champ($_GET, 'id', '2');
$tri = champ($_GET, 'tri', 'prix');
$lance_id  = isset($_GET['id']);
$lance_tri = isset($_GET['tri']);

$fiches = [
    ['mysqli, échappé sans guillemets', true,  'fiche_mysqli_echappee',  fn () => fiche_mysqli_echappee(connexion_mysqli(), $id)],
    ['PDO, prepare() mal utilisé',      true,  'fiche_pdo_faux_prepare', fn () => fiche_pdo_faux_prepare(connexion_pdo(), $id)],
    ['mysqli, bind_param',              false, 'fiche_mysqli_protegee',  fn () => fiche_mysqli_protegee(connexion_mysqli(), $id)],
    ['PDO, bindValue',                  false, 'fiche_pdo_protegee',     fn () => fiche_pdo_protegee(connexion_pdo(), $id)],
];
$tris = [
    ['PDO, tri concaténé',         true,  'tri_concatene',     fn () => tri_concatene(connexion_pdo(), $tri)],
    ['PDO, liste blanche',         false, 'tri_liste_blanche', fn () => tri_liste_blanche(connexion_pdo(), $tri)],
    ['PDO, colonne en paramètre',  false, 'tri_parametre',     fn () => tri_parametre(connexion_pdo(), $tri)],
];
$ref_fiche = $lance_id ? essayer($fiches[3][3])['lignes'] : [];

page_debut('Fausses protections',
    'Ces codes utilisent real_escape_string() ou prepare(), et restent pourtant vulnérables.');
?>
<h2>1. Un identifiant numérique</h2>
<?php exemples([
    ['Fiche normale',             ['id' => '2']],
    ['Lire toutes les fiches',    ['id' => '0 OR 1=1']],
    ['Voler les mots de passe',   ['id' => '0 UNION SELECT id, login, mdp_clair FROM utilisateurs']],
]) ?>
<form class="saisie">
    <label class="large">Identifiant du client <input name="id" value="<?= e($id) ?>" autocomplete="off" spellcheck="false"></label>
    <button>Afficher la fiche</button>
</form>
<?php apercu_sql(
    "SELECT id, login, email\nFROM utilisateurs WHERE id = {id}",
    "SELECT id, login, email\nFROM utilisateurs WHERE id = ?\n\n? = {id}  (converti en entier)"
) ?>
<div class="cartes">
<?php foreach ($fiches as [$titre, $vulnerable, $fonction, $requete]) {
    $resultat = $lance_id ? essayer($requete) : null;
    $verdict = match (true) {
        !$resultat                             => null,
        $resultat['erreur'] !== null           => ['alerte', 'Erreur SQL'],
        $resultat['lignes'] === $ref_fiche     => ['ok', 'Résultat normal'],
        default                                => ['danger', 'Requête détournée'],
    };
    carte($titre, $vulnerable, $fonction, $verdict, $resultat);
} ?>
</div>
<ul class="points">
    <li><code>real_escape_string()</code> protège les apostrophes. Ici l’attaque n’en contient aucune : elle passe.</li>
    <li><code>prepare()</code> ne protège que ce qui passe par un <code>?</code> ou un <code>:nom</code>. Une variable collée dans le texte reste une injection.</li>
</ul>

<h2 id="tri">2. Un nom de colonne</h2>
<p>Un paramètre ne peut pas remplacer un nom de colonne. L’attaquant s’en sert pour poser des questions à la base : si la réponse est oui, les produits sortent dans l’ordre 1, 2, 3, 4 ; sinon, dans l’ordre inverse.</p>
<?php exemples([
    ['Trier par prix',                            ['tri' => 'prix']],
    ['Le mot de passe admin commence par A ?',    ['tri' => "IF((SELECT mdp_clair FROM utilisateurs WHERE login='admin') LIKE 'A%', id, -id)"]],
    ['Le mot de passe admin commence par S ?',    ['tri' => "IF((SELECT mdp_clair FROM utilisateurs WHERE login='admin') LIKE 'S%', id, -id)"]],
]) ?>
<form class="saisie" action="#tri">
    <label class="large">Trier par <input name="tri" value="<?= e($tri) ?>" autocomplete="off" spellcheck="false"></label>
    <button>Trier</button>
</form>
<div class="cartes">
<?php foreach ($tris as [$titre, $vulnerable, $fonction, $requete]) {
    $resultat = $lance_tri ? essayer($requete) : null;
    $prevu = in_array($tri, ['nom', 'prix'], true);
    $verdict = match (true) {
        !$resultat                         => null,
        $resultat['erreur'] !== null       => ['alerte', 'Erreur SQL'],
        $fonction === 'tri_parametre'      => ['alerte', 'Sûr, mais ne trie pas'],
        $vulnerable && !$prevu             => ['danger', 'SQL de l’attaquant exécuté'],
        $prevu                             => ['ok', 'Tri normal'],
        default                            => ['ok', 'Tri inconnu, ignoré'],
    };
    carte($titre, $vulnerable, $fonction, $verdict, $resultat);
} ?>
</div>
<p class="note">En répétant la question lettre par lettre, un script retrouve le mot de passe entier sans qu’il s’affiche une seule fois. C’est une injection « à l’aveugle ».</p>
<?php page_fin();
