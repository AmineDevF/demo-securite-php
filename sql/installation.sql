-- À importer une seule fois avec un compte administrateur (phpMyAdmin, onglet « Importer »).
-- Le compte « demo » n'a de droits QUE sur la base demo_securite :
-- même une injection réussie ne peut pas toucher tes autres bases.

CREATE DATABASE IF NOT EXISTS demo_securite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'demo'@'localhost' IDENTIFIED BY 'demo';
CREATE USER IF NOT EXISTS 'demo'@'127.0.0.1' IDENTIFIED BY 'demo';

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP ON demo_securite.* TO 'demo'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP ON demo_securite.* TO 'demo'@'127.0.0.1';
