-- =====================================================================
--  Ecole.sql
--  Script de création de la base de données "ecole"
--  Application Web : gestion de la bibliothèque de la classe (BTS SIO SLAM)
--  SGBD : MySQL 8 / MariaDB 10.2 ou plus (via phpMyAdmin)
--
--  Ce script te permet de tout reconstruire en une seule fois :
--  la base, les tables, les clés et le jeu d'essai.
--  Tu peux le relancer autant de fois que tu veux : il repart de zéro.
-- =====================================================================


-- ---------------------------------------------------------------------
-- 1. Tu crées la base de données
-- ---------------------------------------------------------------------
-- Tu utilises IF NOT EXISTS pour ne pas avoir d'erreur si la base existe déjà.
-- Tu choisis l'encodage utf8mb4 : il gère tous les caractères
-- (accents, emojis...), alors que l'ancien "utf8" de MySQL est limité.
CREATE DATABASE IF NOT EXISTS micromania
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

-- Tu te places dans la base "ecole" : toutes les tables seront créées dedans.
USE micromania;


-- ---------------------------------------------------------------------
-- 2. Tu supprimes les anciennes tables (si elles existent)
-- ---------------------------------------------------------------------
-- Tu supprimes d'abord les tables qui dépendent des autres (EMPRUNT
-- dépend de ELEVE et LIVRE, LIVRE dépend de ETAT). Sinon, MySQL refuse
-- à cause des clés étrangères.
-- Attention : tu perds toutes les données de ces tables !
DROP TABLE IF EXISTS MAITRESSE;
DROP TABLE IF EXISTS EMPRUNT;
DROP TABLE IF EXISTS LIVRE;
DROP TABLE IF EXISTS ELEVE;
DROP TABLE IF EXISTS ETAT;


-- ---------------------------------------------------------------------
-- 3. Tu crées les tables
-- ---------------------------------------------------------------------
-- Tu crées les tables dans l'ordre inverse : d'abord celles qui ne
-- dépendent de personne (ETAT, ELEVE), puis LIVRE, puis EMPRUNT.
-- Tu utilises le moteur InnoDB car c'est le seul qui vérifie vraiment
-- les clés étrangères (MyISAM les ignore).

-- Tu crées la table ETAT : elle contient les états possibles d'un livre
-- (disponible, emprunté, indisponible).
CREATE TABLE ETAT (
   CdETAT   INT          NOT NULL AUTO_INCREMENT,  -- tu numérotes automatiquement chaque état
   LibEtat  VARCHAR(45)  NOT NULL,                 -- tu donnes obligatoirement un libellé
   PRIMARY KEY (CdETAT),                           -- CdETAT identifie chaque état de façon unique
   UNIQUE (LibEtat)                                -- tu interdis deux états avec le même libellé
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tu crées la table ELEVE : une ligne par élève de la classe.
CREATE TABLE ELEVE (
   IdELEVE      INT           NOT NULL AUTO_INCREMENT,  -- tu numérotes automatiquement chaque élève
   NomEleve     VARCHAR(45)   NOT NULL,                 -- le nom est obligatoire
   PrenomEleve  VARCHAR(45)   NOT NULL,                 -- le prénom est obligatoire
   ImageEleve   VARCHAR(255)  NULL,                     -- tu stockes le chemin de la photo (facultatif)
   PRIMARY KEY (IdELEVE)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tu crées la table LIVRE : une ligne par livre de la bibliothèque.
CREATE TABLE LIVRE (
   IdLIVRE     INT           NOT NULL AUTO_INCREMENT,  -- tu numérotes automatiquement chaque livre
   TitreLivre  VARCHAR(100)  NOT NULL,                 -- le titre est obligatoire
   CdETAT      INT           NOT NULL,                 -- tu relies chaque livre à un état
   ImageLivre  VARCHAR(255)  NULL,                     -- tu stockes le chemin de l'image (facultatif)
   PRIMARY KEY (IdLIVRE),
   -- Tu déclares la clé étrangère : CdETAT doit exister dans la table ETAT.
   -- ON DELETE RESTRICT : tu ne peux pas supprimer un état encore utilisé par un livre.
   -- ON UPDATE CASCADE  : si tu changes le numéro d'un état, les livres suivent.
   CONSTRAINT fk_livre_etat
      FOREIGN KEY (CdETAT) REFERENCES ETAT(CdETAT)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tu crées la table EMPRUNT : elle vient de l'association EMPRUNTER du MCD
-- (cardinalités 0,n - 0,n entre ELEVE et LIVRE).
CREATE TABLE EMPRUNT (
   IdELEVE     INT   NOT NULL,   -- tu reprends l'identifiant de l'élève
   IdLIVRE     INT   NOT NULL,   -- tu reprends l'identifiant du livre
   DateDebut   DATE  NOT NULL,   -- tu notes obligatoirement le jour de l'emprunt
   DatePrevue  DATE  NOT NULL,   -- tu notes obligatoirement la date de retour prévue
   DateRetour  DATE  NULL,       -- tu laisses NULL tant que le livre n'est pas rendu
   -- Ta clé primaire est composée de IdELEVE + IdLIVRE + DateDebut.
   -- Avec DateDebut dans la clé, un élève peut emprunter le même livre
   -- plusieurs fois (à des dates différentes) : chaque emprunt a sa propre
   -- ligne et tu gardes tout l'historique.
   PRIMARY KEY (IdELEVE, IdLIVRE, DateDebut),
   -- Tu vérifies que l'élève et le livre existent bien avant d'enregistrer l'emprunt.
   -- Tu ne peux pas supprimer un élève ou un livre qui a un emprunt.
   CONSTRAINT fk_emprunt_eleve
      FOREIGN KEY (IdELEVE) REFERENCES ELEVE(IdELEVE)
      ON UPDATE CASCADE ON DELETE RESTRICT,
   CONSTRAINT fk_emprunt_livre
      FOREIGN KEY (IdLIVRE) REFERENCES LIVRE(IdLIVRE)
      ON UPDATE CASCADE ON DELETE RESTRICT,
   -- Tu contrôles la cohérence des dates : tu ne peux pas prévoir
   -- ou rendre un livre avant de l'avoir emprunté.
   -- (Contrôle actif à partir de MySQL 8.0.16 / MariaDB 10.2.)
   CONSTRAINT chk_dates_prevue CHECK (DatePrevue >= DateDebut),
   CONSTRAINT chk_dates_retour CHECK (DateRetour IS NULL OR DateRetour >= DateDebut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Table des comptes de l'espace vendeur (« maîtresse » dans le sujet).
-- Le mot de passe n'est JAMAIS stocké en clair : MotDePasse contient
-- l'empreinte calculée par password_hash() en PHP (60 caractères avec bcrypt,
-- VARCHAR(255) pour les algorithmes futurs). PHP la vérifie avec password_verify().
CREATE TABLE MAITRESSE (
   IdMAITRESSE  INT           NOT NULL AUTO_INCREMENT,
   Login        VARCHAR(45)   NOT NULL,
   MotDePasse   VARCHAR(255)  NOT NULL,
   PRIMARY KEY (IdMAITRESSE),
   UNIQUE (Login)                         -- deux comptes ne peuvent pas avoir le même identifiant
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- 4. Tu insères le jeu d'essai
-- ---------------------------------------------------------------------
-- Tu insères d'abord les états, car les livres en ont besoin
-- (sinon la clé étrangère refuse les livres).
-- Tu reprends les trois états demandés dans l'énoncé.
INSERT INTO `ETAT` (`CdETAT`, `LibEtat`) VALUES
(1, 'Disponible'),
(2, 'Emprunté'),
(3, 'Indisponible');

-- Tu insères les 27 élèves. Tu donnes toi-même les identifiants
-- pour pouvoir les réutiliser dans les emprunts.
INSERT INTO `ELEVE` (`IdELEVE`, `NomEleve`, `PrenomEleve`, `ImageEleve`) VALUES
(1, 'A', 'Amjad', 'IMAGE1'),
(2, 'A', 'Ahmed', 'IMAGE2'),
(3, 'B', 'Bilal', 'IMAGE3'),
(4, 'M', 'Mimoun', 'IMAGE4'),
(5, 'A', 'Anas', 'IMAGE5'),
(6, 'O', 'Ogur', 'IMAGE6'),
(7, 'A', 'Abdou', 'IMAGE7'),
(8, 'Y', 'Yassir', 'IMAGE8'),
(9, 'D', 'Deyan', 'IMAGE9'),
(10, 'H', 'Hamlet', 'IMAGE10');

-- Tu insères les 36 livres. Pour l'instant, tu les mets tous à l'état 1
-- (Disponible), puisque la table EMPRUNT est encore vide.
INSERT INTO `LIVRE` (`IdLIVRE`, `TitreLivre`, `CdETAT`, `ImageLivre`) VALUES
(1, 'MINECRAFT', 1, 'LIV1'),
(2, 'GTA V', 1, 'LIV2'),
(3, 'FORTNITE', 1, 'LIV3'),
(4, 'EA SPORTS FC 25', 1, 'LIV4'),
(5, 'CALL OF DUTY', 1, 'LIV5'),
(6, 'MARIO KART 8', 1, 'LIV6'),
(7, 'ZELDA BREATH OF THE WILD', 1, 'LIV7'),
(8, 'RED DEAD REDEMPTION 2', 1, 'LIV8'),
(9, 'THE WITCHER 3', 1, 'LIV9'),
(10, 'ELDEN RING', 1, 'LIV10'),
(11, 'POKÉMON ÉCARLATE', 1, 'LIV11'),
(12, 'SUPER SMASH BROS', 1, 'LIV12'),
(13, 'TETRIS', 1, 'LIV13'),
(14, 'AMONG US', 1, 'LIV14'),
(15, 'LEAGUE OF LEGENDS', 1, 'LIV15'),
(16, 'VALORANT', 1, 'LIV16'),
(17, 'ROCKET LEAGUE', 1, 'LIV17'),
(18, 'GOD OF WAR', 1, 'LIV18'),
(19, 'THE LAST OF US', 1, 'LIV19'),
(20, 'SPIDER-MAN 2', 1, 'LIV20'),
(21, 'ANIMAL CROSSING', 1, 'LIV21'),
(22, 'ASSASSIN''S CREED', 1, 'LIV22'),
(23, 'OVERWATCH 2', 1, 'LIV23'),
(24, 'HALO INFINITE', 1, 'LIV24');

-- Tu n'insères aucun emprunt pour l'instant : la table EMPRUNT reste vide.
-- Tu l'alimenteras plus tard depuis l'application PHP.


-- Compte du vendeur. La valeur est une EMPREINTE (password_hash), pas le mot de passe.
-- Pour changer de mot de passe : php -r "echo password_hash('nouveau', PASSWORD_DEFAULT);"
-- puis UPDATE MAITRESSE SET MotDePasse = '...' WHERE Login = 'micromania';
INSERT INTO `MAITRESSE` (`Login`, `MotDePasse`) VALUES
('micromania', '$2y$10$TU1RK0SneJr6AoLOGkMdZOm4L0n2.aT//QOLn2gHOUcSmBGxo7laK');


-- ---------------------------------------------------------------------
-- 5. Tu vérifies ton travail
-- ---------------------------------------------------------------------
-- Tu comptes les lignes de chaque table.
-- Tu dois obtenir : 3 états, 10 clients, 24 jeux, 0 emprunt et 1 compte vendeur.
SELECT 'ETAT' AS table_verifiee, COUNT(*) AS nb_lignes FROM ETAT
UNION ALL SELECT 'ELEVE',   COUNT(*) FROM ELEVE
UNION ALL SELECT 'LIVRE',   COUNT(*) FROM LIVRE
UNION ALL SELECT 'EMPRUNT', COUNT(*) FROM EMPRUNT
UNION ALL SELECT 'MAITRESSE', COUNT(*) FROM MAITRESSE;

