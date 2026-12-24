<?php
// Les requêtes comparées dans le labo. Le code affiché à l'écran est lu
// directement dans ce fichier : ce que tu lis est ce qui s'exécute.

/* ---------- Module 1 : connexion ---------- */

function login_mysqli_vulnerable(
    mysqli $db, string $login, string $mdp
): array {
    // DANGER : la saisie est collée dans la requête
    $sql = "SELECT id, login, role FROM utilisateurs
            WHERE login = '$login' AND mdp_clair = '$mdp'";
    $ligne = $db->query($sql)->fetch_assoc();
    return $ligne ? [$ligne] : [];
}

function login_pdo_vulnerable(
    PDO $pdo, string $login, string $mdp
): array {
    // DANGER : utiliser PDO ne change rien si on concatène
    $sql = "SELECT id, login, role FROM utilisateurs
            WHERE login = '$login' AND mdp_clair = '$mdp'";
    $ligne = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC);
    return $ligne ? [$ligne] : [];
}

function login_mysqli_protege(
    mysqli $db, string $login, string $mdp
): array {
    // SÛR : la requête part avec un ? et la valeur voyage à part
    $req = $db->prepare('SELECT id, login, role, mdp_hash
                         FROM utilisateurs WHERE login = ?');
    $req->bind_param('s', $login);
    $req->execute();
    $ligne = $req->get_result()->fetch_assoc();

    // SÛR : on vérifie un hash, jamais un texte en clair
    if (!$ligne || !password_verify($mdp, $ligne['mdp_hash'])) {
        return [];
    }
    unset($ligne['mdp_hash']);
    return [$ligne];
}

function login_pdo_protege(
    PDO $pdo, string $login, string $mdp
): array {
    // SÛR : même principe, avec un paramètre nommé
    $req = $pdo->prepare('SELECT id, login, role, mdp_hash
                          FROM utilisateurs WHERE login = :login');
    $req->execute(['login' => $login]);
    $ligne = $req->fetch(PDO::FETCH_ASSOC);

    // SÛR : on vérifie un hash, jamais un texte en clair
    if (!$ligne || !password_verify($mdp, $ligne['mdp_hash'])) {
        return [];
    }
    unset($ligne['mdp_hash']);
    return [$ligne];
}

/* ---------- Module 2 : recherche ---------- */

function recherche_mysqli_vulnerable(mysqli $db, string $q): array
{
    // DANGER : $q peut fermer la chaîne et ajouter du SQL
    $sql = "SELECT id, nom, description, prix FROM produits
            WHERE nom LIKE '%$q%'";
    return $db->query($sql)->fetch_all(MYSQLI_ASSOC);
}

function recherche_pdo_vulnerable(PDO $pdo, string $q): array
{
    // DANGER : et PDO par défaut accepte PLUSIEURS requêtes
    $sql = "SELECT id, nom, description, prix FROM produits
            WHERE nom LIKE '%$q%'";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function recherche_mysqli_protegee(mysqli $db, string $q): array
{
    $req = $db->prepare('SELECT id, nom, description, prix
                         FROM produits WHERE nom LIKE ?');
    // SÛR : les % se mettent dans la valeur, pas dans la requête
    $motif = "%$q%";
    $req->bind_param('s', $motif);
    $req->execute();
    return $req->get_result()->fetch_all(MYSQLI_ASSOC);
}

function recherche_pdo_protegee(PDO $pdo, string $q): array
{
    $req = $pdo->prepare('SELECT id, nom, description, prix
                          FROM produits WHERE nom LIKE :motif');
    // SÛR : les % se mettent dans la valeur, pas dans la requête
    $req->execute(['motif' => "%$q%"]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

/* ---------- Module 3 : fausses protections ---------- */

function fiche_mysqli_echappee(mysqli $db, string $id): array
{
    // DANGER : sans guillemets autour, échapper ne sert à rien
    $id = $db->real_escape_string($id);
    $sql = "SELECT id, login, email
            FROM utilisateurs WHERE id = $id";
    return $db->query($sql)->fetch_all(MYSQLI_ASSOC);
}

function fiche_pdo_faux_prepare(PDO $pdo, string $id): array
{
    // DANGER : la valeur est déjà dans le texte préparé
    $req = $pdo->prepare("SELECT id, login, email
                          FROM utilisateurs WHERE id = $id");
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

function fiche_mysqli_protegee(mysqli $db, string $id): array
{
    $req = $db->prepare('SELECT id, login, email
                         FROM utilisateurs WHERE id = ?');
    // SÛR : 'i' force un entier
    $req->bind_param('i', $id);
    $req->execute();
    return $req->get_result()->fetch_all(MYSQLI_ASSOC);
}

function fiche_pdo_protegee(PDO $pdo, string $id): array
{
    $req = $pdo->prepare('SELECT id, login, email
                          FROM utilisateurs WHERE id = :id');
    // SÛR : valeur convertie en entier puis liée à part
    $req->bindValue('id', (int) $id, PDO::PARAM_INT);
    $req->execute();
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

function tri_concatene(PDO $pdo, string $tri): array
{
    // DANGER : n'importe quelle expression SQL peut servir de tri
    $sql = "SELECT id, nom, prix FROM produits ORDER BY $tri";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function tri_parametre(PDO $pdo, string $tri): array
{
    // Pas d'injection, mais pas de tri non plus :
    // un ? remplace une VALEUR, jamais un nom de colonne
    $req = $pdo->prepare('SELECT id, nom, prix FROM produits ORDER BY ?');
    $req->execute([$tri]);
    return $req->fetchAll(PDO::FETCH_ASSOC);
}

function tri_liste_blanche(PDO $pdo, string $tri): array
{
    // SÛR : seuls les tris prévus par le code sont possibles
    $tris = ['nom' => 'nom ASC', 'prix' => 'prix ASC'];
    $ordre = $tris[$tri] ?? $tris['nom'];
    $sql = "SELECT id, nom, prix FROM produits ORDER BY $ordre";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

/* ---------- Module 5 : livre d'or ---------- */

function enregistrer_commentaire(
    PDO $pdo, string $auteur, string $site, string $message
): void {
    // SÛR contre l'injection SQL… mais le JavaScript est stocké tel quel
    $req = $pdo->prepare('INSERT INTO commentaires (auteur, site, message)
                          VALUES (?, ?, ?)');
    $req->execute([$auteur, $site, $message]);
}
