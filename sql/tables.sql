-- Exécuté par le bouton « Remettre la base à zéro ». Toutes les données sont fictives.
SET NAMES utf8mb4;

DROP TABLE IF EXISTS utilisateurs;
DROP TABLE IF EXISTS produits;
DROP TABLE IF EXISTS commentaires;

-- mdp_clair existe seulement pour montrer ce qu'une fuite révèle.
-- Dans un vrai projet, on ne garde que mdp_hash.
CREATE TABLE utilisateurs (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    login     VARCHAR(60)  NOT NULL UNIQUE,
    email     VARCHAR(120) NOT NULL,
    role      VARCHAR(20)  NOT NULL,
    mdp_clair VARCHAR(60)  NOT NULL,
    mdp_hash  VARCHAR(255) NOT NULL
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

INSERT INTO utilisateurs (login, email, role, mdp_clair, mdp_hash) VALUES
('admin', 'admin@exemple.test', 'admin',  'Soleil2024!', '$2y$10$bGClZFgT3iEWZT81IHmqqug/N5on.lmK8MwWvqsgsRIGJoB876jji'),
('alice', 'alice@exemple.test', 'client', 'chocolat',    '$2y$10$vwO16bw9wUM9UcPS2BfQ9.0cLwzKDBFh7dOAicvlgGBmt4PsWhHuq'),
('karim', 'karim@exemple.test', 'client', 'azerty123',   '$2y$10$yB1rCFvxunQkv3hbaBrSY.7b4qTcB1jKL1YjG6qrmPyeXalg3x2Qy');

CREATE TABLE produits (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nom         VARCHAR(80)   NOT NULL,
    description VARCHAR(200)  NOT NULL,
    prix        DECIMAL(8, 2) NOT NULL
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

INSERT INTO produits (nom, description, prix) VALUES
('Café moulu',     'Paquet de 250 g',      4.90),
('Huile d''olive', 'Bouteille de 75 cl',  11.50),
('Miel de thym',   'Pot de 500 g',         9.80),
('Thé à la menthe','Boîte de 20 sachets',  3.60);

CREATE TABLE commentaires (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    auteur  VARCHAR(255)  NOT NULL,
    site    VARCHAR(255)  NOT NULL,
    message VARCHAR(1000) NOT NULL
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

INSERT INTO commentaires (auteur, site, message) VALUES
('Alice', 'https://exemple.test', 'Très bon café, livré en deux jours.');
