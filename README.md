# Labo sécurité PHP : injection SQL et XSS

Un labo pédagogique autour d'une boutique fictive. Comparez les versions vulnérables et protégées, puis retenez les bons réflexes avec la fiche et le quiz de `defense.php`.

> Ce projet contient volontairement de vraies failles. Utilisez-le uniquement en local, avec des données fictives. Ne le déployez pas en ligne et ne l'utilisez pas sur des systèmes sans autorisation.

## Démarrage rapide avec Docker

Prérequis : Docker Desktop installé et démarré (avec Docker Compose), un navigateur et une connexion Internet pour le premier démarrage.

**1. Récupérer le projet.** Sur la page du dépôt, choisissez Code > Download ZIP et décompressez l'archive, ou clonez le dépôt avec Git. Ouvrez le dossier qui contient `docker-compose.yml`.

**2. Lancer les services.** Dans un terminal ouvert dans ce dossier, exécutez `docker compose up --build`. Le premier lancement télécharge et construit les images ; attendez que la base et le serveur démarrent.

**3. Initialiser.** Ouvrez http://localhost:8080/ et cliquez sur « Créer les tables ». Une fois la base prête, explorez les modules ou ouvrez directement http://localhost:8080/defense.php pour la fiche et le quiz.

**4. Arrêter.** Dans le terminal du lancement, faites Ctrl+C, puis `docker compose down` depuis le même dossier. Les données du labo peuvent être perdues à la recréation des conteneurs.

## Sans Docker : XAMPP, WAMP, MAMP ou Laragon

Il faut PHP 8.0 ou plus avec `mysqli`, `pdo_mysql` et `mbstring`, ainsi qu'Apache et MySQL/MariaDB. Copiez le dossier du projet dans `htdocs` ou `www`, puis démarrez Apache et MySQL.

Dans phpMyAdmin, connectez-vous avec un compte administrateur local et importez `sql/installation.sql` une seule fois. Ce script crée la base `demo_securite` et l'utilisateur de démonstration `demo` avec le mot de passe `demo`.

Vérifiez `config.php` : hôte `127.0.0.1`, port MySQL `3306` par défaut. Si votre port diffère (souvent `8889` avec MAMP), adaptez-le. Ces identifiants sont réservés au labo, pas à une base réelle.

Ouvrez `http://localhost/demo-securite-php/` (adaptez le nom du dossier et le port Apache si nécessaire), puis cliquez sur « Créer les tables ». La fiche est disponible à `defense.php` dans cette même adresse.

## Parcours et fichiers

Commencez par l'accueil (`index.php`), puis parcourez les modules SQL et XSS. Dans chaque module, comparez le résultat et le code vulnérable avec le code protégé. Terminez par la fiche et le quiz de `defense.php`.

Repères de lecture : `inc/requetes.php` contient les requêtes SQL ; `inc/affichage.php`, les affichages HTML ; `inc/connexions.php`, les connexions mysqli et PDO ; `assets/`, les ressources côté navigateur ; `sql/`, l'installation et les tables.

## Réinitialisation et dépannage

Si les données du labo ont été modifiées, utilisez « Remettre la base à zéro » dans le menu : les données de démonstration sont réinitialisées, donc vos changements seront perdus.

Si la page ne s'ouvre pas, vérifiez que Docker Desktop fonctionne et que la commande a été lancée dans le dossier du projet. Consultez les messages du terminal ou `docker compose logs`. Attendez la fin du démarrage de la base.

Si le port 8080 est occupé, libérez-le ou remplacez `127.0.0.1:8080:80` par `127.0.0.1:8081:80` dans `docker-compose.yml`, relancez Compose et ouvrez http://localhost:8081/. Gardez la liaison à `127.0.0.1`.

Sans Docker, en cas d'erreur de connexion, vérifiez MySQL, le port et l'import du script ainsi que les identifiants dans `config.php`. Si la page affiche le code PHP, passez par Apache et une URL localhost, pas par l'ouverture directe du fichier.
