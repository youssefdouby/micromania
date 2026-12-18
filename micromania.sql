-- =====================================================================
--  micromania.sql
--  Script de création de la base de données "micromania"
--  Application Web : prêt de jeux vidéo (atelier « Bibliothèque », BTS SIO SLAM)
--  8 objets : 7 tables (ETAT, GENRE, PLATEFORME, ELEVE, LIVRE, EMPRUNT,
--  MAITRESSE) et 1 vue (V_EMPRUNTS_EN_RETARD)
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

-- Tu te places dans la base "micromania" : toutes les tables seront créées dedans.
USE micromania;


-- ---------------------------------------------------------------------
-- 2. Tu supprimes les anciennes tables (si elles existent)
-- ---------------------------------------------------------------------
-- D'abord celles qui dépendent des autres, sinon les clés étrangères refusent.
-- Attention : tu perds toutes les données de ces tables !
DROP VIEW  IF EXISTS V_EMPRUNTS_EN_RETARD;
DROP TABLE IF EXISTS MAITRESSE;
DROP TABLE IF EXISTS EMPRUNT;
DROP TABLE IF EXISTS LIVRE;
DROP TABLE IF EXISTS ELEVE;
DROP TABLE IF EXISTS PLATEFORME;
DROP TABLE IF EXISTS GENRE;
DROP TABLE IF EXISTS ETAT;


-- ---------------------------------------------------------------------
-- 3. Tu crées les tables
-- ---------------------------------------------------------------------
-- D'abord les tables de référence (ETAT, GENRE, PLATEFORME, ELEVE),
-- puis LIVRE, puis EMPRUNT. Moteur InnoDB : le seul qui vérifie
-- les clés étrangères et gère les transactions.

-- États possibles d'un jeu (disponible, emprunté, indisponible)
CREATE TABLE ETAT (
   CdETAT   INT          NOT NULL AUTO_INCREMENT,
   LibEtat  VARCHAR(45)  NOT NULL,
   PRIMARY KEY (CdETAT),
   UNIQUE (LibEtat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Genres de jeux (table de référence : évite d'écrire « Action » de 3 façons)
CREATE TABLE GENRE (
   CdGENRE   INT          NOT NULL AUTO_INCREMENT,
   LibGenre  VARCHAR(30)  NOT NULL,
   PRIMARY KEY (CdGENRE),
   UNIQUE (LibGenre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Plateformes (consoles, PC) sur lesquelles tournent les exemplaires
CREATE TABLE PLATEFORME (
   CdPLATEFORME   INT          NOT NULL AUTO_INCREMENT,
   LibPlateforme  VARCHAR(30)  NOT NULL,
   PRIMARY KEY (CdPLATEFORME),
   UNIQUE (LibPlateforme)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Clients du magasin (table ELEVE dans le sujet d'origine)
CREATE TABLE ELEVE (
   IdELEVE          INT           NOT NULL AUTO_INCREMENT,
   NomEleve         VARCHAR(45)   NOT NULL,
   PrenomEleve      VARCHAR(45)   NOT NULL,
   ImageEleve       VARCHAR(255)  NULL,
   Email            VARCHAR(100)  NULL,                        -- facultatif
   DateInscription  DATE          NOT NULL DEFAULT (CURRENT_DATE),  -- remplie toute seule à l'ajout
   PRIMARY KEY (IdELEVE),
   UNIQUE (Email)                                              -- deux clients ne partagent pas un e-mail (NULL autorisé)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jeux du magasin (table LIVRE dans le sujet d'origine)
CREATE TABLE LIVRE (
   IdLIVRE        INT           NOT NULL AUTO_INCREMENT,
   TitreLivre     VARCHAR(100)  NOT NULL,
   CdETAT         INT           NOT NULL,
   ImageLivre     VARCHAR(255)  NULL,
   CdGENRE        INT           NULL,          -- facultatif : un jeu peut ne pas avoir de genre
   CdPLATEFORME   INT           NULL,
   AnneeSortie    SMALLINT      NULL,
   Pegi           TINYINT       NULL,          -- âge minimum conseillé
   Description    VARCHAR(255)  NULL,
   PRIMARY KEY (IdLIVRE),
   CONSTRAINT fk_livre_etat
      FOREIGN KEY (CdETAT) REFERENCES ETAT(CdETAT)
      ON UPDATE CASCADE ON DELETE RESTRICT,
   -- ON DELETE SET NULL : supprimer un genre ne supprime pas ses jeux,
   -- ils deviennent simplement « sans genre ».
   CONSTRAINT fk_livre_genre
      FOREIGN KEY (CdGENRE) REFERENCES GENRE(CdGENRE)
      ON UPDATE CASCADE ON DELETE SET NULL,
   CONSTRAINT fk_livre_plateforme
      FOREIGN KEY (CdPLATEFORME) REFERENCES PLATEFORME(CdPLATEFORME)
      ON UPDATE CASCADE ON DELETE SET NULL,
   -- Les seules valeurs PEGI officielles
   CONSTRAINT chk_pegi  CHECK (Pegi IS NULL OR Pegi IN (3, 7, 12, 16, 18)),
   CONSTRAINT chk_annee CHECK (AnneeSortie IS NULL OR AnneeSortie BETWEEN 1970 AND 2100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Emprunts : association EMPRUNTER du MCD (0,n - 0,n entre ELEVE et LIVRE).
-- Clé primaire (IdELEVE, IdLIVRE, DateDebut) : on garde tout l'historique.
CREATE TABLE EMPRUNT (
   IdELEVE     INT   NOT NULL,
   IdLIVRE     INT   NOT NULL,
   DateDebut   DATE  NOT NULL,
   DatePrevue  DATE  NOT NULL,
   DateRetour  DATE  NULL,       -- NULL tant que le jeu n'est pas rendu
   PRIMARY KEY (IdELEVE, IdLIVRE, DateDebut),
   CONSTRAINT fk_emprunt_eleve
      FOREIGN KEY (IdELEVE) REFERENCES ELEVE(IdELEVE)
      ON UPDATE CASCADE ON DELETE RESTRICT,
   CONSTRAINT fk_emprunt_livre
      FOREIGN KEY (IdLIVRE) REFERENCES LIVRE(IdLIVRE)
      ON UPDATE CASCADE ON DELETE RESTRICT,
   CONSTRAINT chk_dates_prevue CHECK (DatePrevue >= DateDebut),
   CONSTRAINT chk_dates_retour CHECK (DateRetour IS NULL OR DateRetour >= DateDebut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Comptes de l'espace vendeur (« maîtresse » dans le sujet).
-- MotDePasse = empreinte password_hash(), jamais le mot de passe en clair.
-- NbEchecs / BloqueJusqua : blocage 5 minutes après 5 erreurs de connexion.
CREATE TABLE MAITRESSE (
   IdMAITRESSE        INT           NOT NULL AUTO_INCREMENT,
   Login              VARCHAR(45)   NOT NULL,
   MotDePasse         VARCHAR(255)  NOT NULL,
   NbEchecs           TINYINT       NOT NULL DEFAULT 0,
   BloqueJusqua       DATETIME      NULL,
   DerniereConnexion  DATETIME      NULL,
   PRIMARY KEY (IdMAITRESSE),
   UNIQUE (Login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vue : les emprunts en retard (non rendus, date prévue dépassée).
-- Une vue est une requête enregistrée qu'on interroge comme une table :
-- SELECT * FROM V_EMPRUNTS_EN_RETARD;
CREATE VIEW V_EMPRUNTS_EN_RETARD AS
   SELECT ELEVE.IdELEVE, ELEVE.PrenomEleve, ELEVE.NomEleve,
          LIVRE.IdLIVRE, LIVRE.TitreLivre,
          EMPRUNT.DateDebut, EMPRUNT.DatePrevue,
          DATEDIFF(CURRENT_DATE, EMPRUNT.DatePrevue) AS JoursDeRetard
   FROM EMPRUNT
   INNER JOIN ELEVE ON EMPRUNT.IdELEVE = ELEVE.IdELEVE
   INNER JOIN LIVRE ON EMPRUNT.IdLIVRE = LIVRE.IdLIVRE
   WHERE EMPRUNT.DateRetour IS NULL
     AND EMPRUNT.DatePrevue < CURRENT_DATE;


-- ---------------------------------------------------------------------
-- 4. Tu insères le jeu d'essai
-- ---------------------------------------------------------------------
-- Les tables de référence d'abord, sinon les clés étrangères refusent.
INSERT INTO `ETAT` (`CdETAT`, `LibEtat`) VALUES
(1, 'Disponible'),
(2, 'Emprunté'),
(3, 'Indisponible');

INSERT INTO `GENRE` (`CdGENRE`, `LibGenre`) VALUES
(1, 'Action-aventure'),
(2, 'Sport'),
(3, 'Course'),
(4, 'Tir'),
(5, 'Combat'),
(6, 'Jeu de rôle'),
(7, 'Bac à sable'),
(8, 'Party game'),
(9, 'Réflexion'),
(10, 'Stratégie'),
(11, 'Simulation');

INSERT INTO `PLATEFORME` (`CdPLATEFORME`, `LibPlateforme`) VALUES
(1, 'PlayStation 5'),
(2, 'PlayStation 4'),
(3, 'Xbox Series X|S'),
(4, 'Nintendo Switch'),
(5, 'PC');

-- 10 clients
INSERT INTO `ELEVE` (`IdELEVE`, `NomEleve`, `PrenomEleve`, `ImageEleve`, `Email`, `DateInscription`) VALUES
(1, 'A', 'Amjad', 'AMJAD GLUCIDE', 'amjad@example.com', '2026-09-08'),
(2, 'A', 'Ahmed', 'CYPHER', 'ahmed@example.com', '2026-09-08'),
(3, 'B', 'Bilal', 'CHAMBER', 'bilal@example.com', '2026-09-10'),
(4, 'M', 'Mimoun', 'MIMOUN', 'mimoun@example.com', '2026-09-15'),
(5, 'A', 'Anas', 'ANAS', 'anas@example.com', '2026-09-15'),
(6, 'O', 'Ogur', 'IMAGE6', 'ogur@example.com', '2026-09-22'),
(7, 'A', 'Abdou', 'IMAGE7', 'abdou@example.com', '2026-09-29'),
(8, 'Y', 'Yassir', 'IMAGE8', 'yassir@example.com', '2026-10-06'),
(9, 'D', 'Deyan', 'IMAGE9', 'deyan@example.com', '2026-10-13'),
(10, 'H', 'Hamlet', 'IMAGE10', 'hamlet@example.com', '2026-10-20');

-- 25 jeux. L'état suit les emprunts en cours (2 = emprunté).
-- AnneeSortie ou Pegi à NULL : information non renseignée.
INSERT INTO `LIVRE` (`IdLIVRE`, `TitreLivre`, `CdETAT`, `ImageLivre`, `CdGENRE`, `CdPLATEFORME`, `AnneeSortie`, `Pegi`, `Description`) VALUES
(1, 'MINECRAFT', 1, 'LIV1', 7, 4, 2011, 7, 'Construire, explorer et survivre dans un monde fait de cubes.'),
(2, 'GTA V', 2, 'LIV2', 1, 1, 2013, 18, 'Trois braqueurs dans la ville de Los Santos.'),
(3, 'FORTNITE', 1, 'LIV3', 4, 1, 2017, 12, 'Battle royale à 100 joueurs avec construction.'),
(4, 'EA SPORTS FC 27', 1, 'LIV4', 2, 1, 2026, NULL, 'Football : clubs, sélections et mode Ultimate Team.'),
(5, 'CALL OF DUTY', 1, 'LIV5', 4, 1, NULL, 18, 'Tir à la première personne, campagne et multijoueur.'),
(6, 'MARIO KART 8', 1, 'LIV6', 3, 4, 2014, 3, 'Courses de karts avec les personnages de Mario.'),
(7, 'ZELDA BREATH OF THE WILD', 1, 'LIV7', 1, 4, 2017, 12, 'Link explore librement le royaume d''Hyrule.'),
(8, 'RED DEAD REDEMPTION 2', 1, 'LIV8', 1, 2, 2018, 18, 'Western en monde ouvert dans l''Amérique de 1899.'),
(9, 'THE WITCHER 3', 1, 'LIV9', 6, 2, 2015, 18, 'Geralt de Riv part à la recherche de Ciri.'),
(10, 'ELDEN RING', 2, 'LIV10', 6, 1, 2022, 16, 'Jeu de rôle et d''action exigeant en monde ouvert.'),
(11, 'POKÉMON ÉCARLATE', 1, 'LIV11', 6, 4, 2022, 7, 'Attraper et entraîner des Pokémon dans la région de Paldea.'),
(12, 'SUPER SMASH BROS', 1, 'LIV12', 5, 4, 2018, 12, 'Combats entre les personnages de Nintendo, jusqu''à 8 joueurs.'),
(13, 'TETRIS', 1, 'LIV13', 9, 4, 1984, 3, 'Empiler les pièces pour compléter des lignes.'),
(14, 'AMONG US', 2, 'LIV14', 8, 5, 2018, 7, 'Démasquer l''imposteur caché parmi l''équipage.'),
(15, 'LEAGUE OF LEGENDS', 1, 'LIV15', 10, 5, 2009, 12, 'Arène de combat en ligne : deux équipes de cinq.'),
(16, 'VALORANT', 1, 'LIV16', 4, 5, 2020, 16, 'Tir tactique en équipes de cinq avec des agents.'),
(17, 'ROCKET LEAGUE', 1, 'LIV17', 2, 2, 2015, 3, 'Football avec des voitures.'),
(18, 'GOD OF WAR', 1, 'LIV18', 1, 2, 2018, 18, 'Kratos et son fils Atreus dans la mythologie nordique.'),
(19, 'THE LAST OF US', 1, 'LIV19', 1, 2, 2013, 18, 'Joel et Ellie traversent des États-Unis dévastés.'),
(20, 'SPIDER-MAN 2', 1, 'LIV20', 1, 1, 2023, 16, 'Peter Parker et Miles Morales protègent New York.'),
(21, 'ANIMAL CROSSING', 1, 'LIV21', 11, 4, 2020, 3, 'Aménager son île et vivre avec ses voisins.'),
(22, 'ASSASSIN''S CREED', 1, 'LIV22', 1, 1, NULL, 18, 'Infiltration et parkour à travers l''histoire.'),
(23, 'OVERWATCH 2', 1, 'LIV23', 4, 1, 2022, 12, 'Tir en équipe avec des héros aux pouvoirs différents.'),
(24, 'HALO INFINITE', 1, 'LIV24', 4, 3, 2021, 16, 'Le Major Master Chief sur l''anneau Zeta Halo.'),
(25, 'GTA VI', 1, NULL, 1, 1, 2026, 18, 'Lucia et Jason dans l''État de Leonida, inspiré de la Floride.');

-- Historique : 14 emprunts rendus (dont 2 rendus en retard),
-- 3 emprunts en cours (dont 1 en retard).
INSERT INTO `EMPRUNT` (`IdELEVE`, `IdLIVRE`, `DateDebut`, `DatePrevue`, `DateRetour`) VALUES
(1, 1, '2026-10-05', '2026-10-20', '2026-10-18'),
(7, 6, '2026-10-08', '2026-10-23', '2026-10-22'),
(2, 4, '2026-10-01', '2026-10-16', '2026-10-20'),
(4, 7, '2026-10-12', '2026-10-27', '2026-10-25'),
(5, 16, '2026-10-15', '2026-10-30', '2026-10-29'),
(8, 8, '2026-10-20', '2026-11-04', '2026-11-10'),
(1, 6, '2026-11-02', '2026-11-17', '2026-11-16'),
(3, 4, '2026-11-01', '2026-11-16', '2026-11-15'),
(9, 12, '2026-11-01', '2026-11-16', '2026-11-14'),
(10, 13, '2026-11-05', '2026-11-20', '2026-11-19'),
(5, 1, '2026-11-18', '2026-12-03', '2026-12-01'),
(6, 6, '2026-11-20', '2026-12-05', '2026-12-04'),
(1, 25, '2026-11-25', '2026-12-10', '2026-12-09'),
(4, 1, '2026-12-02', '2026-12-17', '2026-12-16'),
(3, 2, '2026-11-20', '2026-12-05', NULL),
(7, 14, '2026-12-11', '2026-12-26', NULL),
(2, 10, '2026-12-18', '2027-01-02', NULL);

-- Compte du vendeur. La valeur est une EMPREINTE (password_hash), pas le mot de passe.
INSERT INTO `MAITRESSE` (`Login`, `MotDePasse`) VALUES
('micromania', '$2y$10$TU1RK0SneJr6AoLOGkMdZOm4L0n2.aT//QOLn2gHOUcSmBGxo7laK');


-- ---------------------------------------------------------------------
-- 5. Tu vérifies ton travail
-- ---------------------------------------------------------------------
-- Attendu : 3 états, 11 genres, 5 plateformes, 10 clients, 25 jeux,
-- 17 emprunts, 1 compte vendeur.
SELECT 'ETAT' AS table_verifiee, COUNT(*) AS nb_lignes FROM ETAT
UNION ALL SELECT 'GENRE',      COUNT(*) FROM GENRE
UNION ALL SELECT 'PLATEFORME', COUNT(*) FROM PLATEFORME
UNION ALL SELECT 'ELEVE',      COUNT(*) FROM ELEVE
UNION ALL SELECT 'LIVRE',      COUNT(*) FROM LIVRE
UNION ALL SELECT 'EMPRUNT',    COUNT(*) FROM EMPRUNT
UNION ALL SELECT 'MAITRESSE',  COUNT(*) FROM MAITRESSE;
