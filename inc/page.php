<?php
// Gabarit commun des pages du labo.
require __DIR__ . '/init.php';

const MENU = [
    'Injection SQL' => [
        'sqli-connexion.php' => 'Entrer sans mot de passe',
        'sqli-recherche.php' => 'Voler une table',
        'sqli-pieges.php'    => 'Fausses protections',
    ],
    'XSS' => [
        'xss-reflechi.php' => 'XSS réfléchi',
        'xss-stocke.php'   => 'XSS stocké',
        'xss-dom.php'      => 'XSS dans le DOM',
    ],
    'Défense' => [
        'defense.php' => 'Fiche et quiz',
    ],
];

// Cookie de session réel du labo : HttpOnly, donc invisible pour JavaScript.
session_name('session_protegee');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
$_SESSION['jeton'] ??= bin2hex(random_bytes(32));

// Faux cookie SANS HttpOnly : c'est lui que les attaques XSS vont lire.
setcookie('session_demo', 'jeton-factice-123', ['samesite' => 'Lax', 'path' => '/']);

// Les pages du labo appliquent elles-mêmes la CSP qu'elles conseillent.
header("Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');

function champ_jeton(): string
{
    return '<input type="hidden" name="jeton" value="' . e($_SESSION['jeton']) . '">';
}

function verifier_jeton(): void
{
    if (!hash_equals($_SESSION['jeton'], champ($_POST, 'jeton'))) {
        http_response_code(403);
        exit('Formulaire expiré : recharge la page et recommence.');
    }
}

function page_debut(string $titre, string $intro = ''): void
{
    $courante = basename($_SERVER['SCRIPT_NAME']);
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> · Labo sécurité PHP</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/labo.js" defer></script>
</head>
<body>
<nav class="menu" aria-label="Modules">
    <a class="marque" href="index.php">Labo sécurité PHP</a>
    <?php foreach (MENU as $groupe => $pages): ?>
        <p><?= e($groupe) ?></p>
        <ul>
        <?php foreach ($pages as $url => $nom): ?>
            <li><a href="<?= e($url) ?>"<?= $url === $courante ? ' aria-current="page"' : '' ?>><?= e($nom) ?></a></li>
        <?php endforeach ?>
        </ul>
    <?php endforeach ?>
    <form method="post" action="reinitialiser.php">
        <?= champ_jeton() ?>
        <input type="hidden" name="retour" value="<?= e($courante) ?>">
        <button class="discret">Remettre la base à zéro</button>
    </form>
</nav>
<main>
    <h1><?= e($titre) ?></h1>
    <?php if ($intro !== ''): ?><p class="intro"><?= e($intro) ?></p><?php endif ?>
    <?php
}

function page_fin(): void
{
    echo "</main>\n</body>\n</html>\n";
}

/** Arrête la page avec une explication si la base n'est pas utilisable. */
function exiger_base(): void
{
    try {
        $db = connexion_mysqli();
    } catch (mysqli_sql_exception $ex) {
        page_debut('La base de données ne répond pas');
        echo '<div class="encart"><p>Vérifie que MySQL est démarré, que <code>sql/installation.sql</code> a été importé,'
           . ' et que les réglages de <code>config.php</code> sont bons.</p><p>Message reçu : <code>' . e($ex->getMessage()) . '</code></p></div>';
        page_fin();
        exit;
    }
    $presentes = array_column($db->query('SHOW TABLES')->fetch_all(), 0);
    if (array_diff(['utilisateurs', 'produits', 'commentaires'], $presentes)) {
        page_debut('Il manque des tables');
        echo '<div class="encart"><p>C’est normal au premier lancement. Sinon, une de tes injections vient de supprimer une table.</p>'
           . '<form method="post" action="reinitialiser.php">' . champ_jeton()
           . '<input type="hidden" name="retour" value="' . e(basename($_SERVER['SCRIPT_NAME'])) . '"><button>Créer les tables</button></form></div>';
        page_fin();
        exit;
    }
}

/** Lance une requête du labo et garde le message d'erreur au lieu de planter. */
function essayer(callable $requete): array
{
    try {
        $lignes = array_map(fn ($l) => array_map(fn ($v) => (string) $v, $l), $requete());
        return ['lignes' => $lignes, 'erreur' => null];
    } catch (mysqli_sql_exception | PDOException $ex) {
        return ['lignes' => [], 'erreur' => $ex->getMessage()];
    }
}

/** Affiche le vrai code source d'une fonction du labo. */
function code_de(string $fonction): string
{
    $f = new ReflectionFunction($fonction);
    $lignes = array_slice(file($f->getFileName()), $f->getStartLine() - 1, $f->getEndLine() - $f->getStartLine() + 1);
    $html = e(rtrim(implode('', $lignes)));
    $html = preg_replace('~^(\s*)(// DANGER.*)$~mu', '$1<span class="c-danger">$2</span>', $html);
    $html = preg_replace('~^(\s*)(// SÛR.*)$~mu', '$1<span class="c-sur">$2</span>', $html);
    return "<pre class=\"code\"><code>$html</code></pre>";
}

function tableau(array $lignes): string
{
    if (!$lignes) {
        return '<p class="vide">Aucune ligne.</p>';
    }
    $html = '<div class="defile"><table><thead><tr>';
    foreach (array_keys($lignes[0]) as $colonne) {
        $html .= '<th>' . e($colonne) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($lignes as $ligne) {
        $html .= '<tr><td>' . implode('</td><td>', array_map('e', $ligne)) . '</td></tr>';
    }
    return $html . '</tbody></table></div>';
}

/**
 * Une carte de comparaison : verdict, résultat, code exécuté.
 * $verdict = [classe CSS, texte] ; null tant que rien n'a été lancé.
 */
function carte(string $titre, bool $vulnerable, string $fonction, ?array $verdict, ?array $resultat): void
{
    ?>
    <section class="carte <?= $vulnerable ? 'vulnerable' : 'protegee' ?>">
        <header>
            <h3><?= e($titre) ?></h3>
            <?php if ($verdict): ?><span class="verdict <?= e($verdict[0]) ?>"><?= e($verdict[1]) ?></span><?php endif ?>
        </header>
        <?php if ($resultat): ?>
            <div class="resultat">
                <?= $resultat['erreur'] !== null
                    ? '<p class="erreur">' . e($resultat['erreur']) . '</p>'
                    : tableau($resultat['lignes']) ?>
            </div>
        <?php endif ?>
        <?= code_de($fonction) ?>
    </section>
    <?php
}

/** Boutons qui remplissent le formulaire. $exemples = [[libellé, [champ => valeur]], …] */
function exemples(array $exemples): void
{
    echo '<div class="exemples" role="group" aria-label="Exemples à essayer">';
    foreach ($exemples as [$libelle, $valeurs]) {
        echo '<button type="button" class="exemple" data-remplir="' . e(json_encode($valeurs, JSON_UNESCAPED_UNICODE)) . '">' . e($libelle) . '</button>';
    }
    echo '</div>';
}

/** Aperçu de la requête, recomposé par labo.js pendant la frappe. */
function apercu_sql(string $modele, string $prepare): void
{
    ?>
    <div class="apercu">
        <div>
            <h3>Requête concaténée</h3>
            <pre class="sql" data-modele="<?= e($modele) ?>"></pre>
            <p class="legende"><span class="saisie-texte">ta saisie, restée une valeur</span> <span class="saisie-code">ta saisie, devenue du SQL</span></p>
        </div>
        <div>
            <h3>Requête préparée</h3>
            <pre class="sql" data-prepare="<?= e($prepare) ?>"></pre>
        </div>
    </div>
    <?php
}
