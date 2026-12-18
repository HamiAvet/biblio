-- ============================================================
--          GESTION D'UNE BIBLIOTHÈQUE SCOLAIRE
-- ============================================================
-- Base de données : ECOLE
-- SGBD            : MySQL 8.0.16 ou supérieur
-- Encodage        : UTF8MB4
-- Moteur          : InnoDB
-- ============================================================


-- ============================================================
-- 1. CRÉATION DE LA BASE DE DONNÉES
-- ============================================================

-- Suppression de la base de données existante
DROP DATABASE IF EXISTS ECOLE;

-- Création de la base de données
CREATE DATABASE ECOLE
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- Sélection de la base de données
USE ECOLE;

-- Définition de l'encodage de la connexion
SET NAMES utf8mb4;


-- ============================================================
-- 2. CRÉATION DES TABLES
-- ============================================================


-- ------------------------------------------------------------
-- 2.1. TABLE ELEVE
-- ------------------------------------------------------------
-- Contient les informations relatives aux élèves.
-- ------------------------------------------------------------

CREATE TABLE eleve (
    IdELEVE       INT AUTO_INCREMENT,
    PrenomEleve   VARCHAR(45)  NOT NULL,
    NomEleve      VARCHAR(45)  NOT NULL,
    CodeEleve     VARCHAR(45)  NOT NULL,
    ImageEleve    VARCHAR(255) DEFAULT NULL,

    -- Clé primaire
    PRIMARY KEY (IdELEVE),

    -- Unicité du code élève
    CONSTRAINT UQ_ELEVE_CODE
        UNIQUE (CodeEleve)

) ENGINE = InnoDB;


-- ------------------------------------------------------------
-- 2.2. TABLE ETAT
-- ------------------------------------------------------------
-- Contient les différents états possibles d'un livre.
-- ------------------------------------------------------------

CREATE TABLE etat (
    CdETAT    INT AUTO_INCREMENT,
    LibEtat   VARCHAR(45) NOT NULL,

    -- Clé primaire
    PRIMARY KEY (CdETAT),

    -- Unicité du libellé de l'état
    CONSTRAINT UQ_ETAT_LIBELLE
        UNIQUE (LibEtat)

) ENGINE = InnoDB;


-- ------------------------------------------------------------
-- 2.3. TABLE LIVRE
-- ------------------------------------------------------------
-- Contient les informations relatives aux livres.
-- ------------------------------------------------------------

CREATE TABLE livre (
    IdLIVRE      INT AUTO_INCREMENT,
    TitreLivre   VARCHAR(150) NOT NULL,
    CdEtat       INT          NOT NULL DEFAULT 1,
    ImageLivre   VARCHAR(255) DEFAULT NULL,

    -- Clé primaire
    PRIMARY KEY (IdLIVRE),

    -- Clé étrangère vers la table ETAT
    CONSTRAINT FK_LIVRE_ETAT
        FOREIGN KEY (CdEtat)
        REFERENCES etat (CdETAT)
        ON UPDATE CASCADE
        ON DELETE RESTRICT

) ENGINE = InnoDB;


-- ------------------------------------------------------------
-- 2.4. TABLE EMPRUNT
-- ------------------------------------------------------------
-- Contient l'historique des emprunts effectués par les élèves.
-- Une date de retour NULL indique un emprunt en cours.
-- ------------------------------------------------------------

CREATE TABLE emprunt (
    IdEMPRUNT   INT AUTO_INCREMENT,
    IdELEVE     INT  NOT NULL,
    IdLIVRE     INT  NOT NULL,
    DateDebut   DATE NOT NULL,
    DatePrevue  DATE NOT NULL,
    DateRetour  DATE DEFAULT NULL,

    -- Clé primaire
    PRIMARY KEY (IdEMPRUNT),

    -- Clé étrangère vers la table ELEVE
    CONSTRAINT FK_EMPRUNT_ELEVE
        FOREIGN KEY (IdELEVE)
        REFERENCES eleve (IdELEVE)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    -- Clé étrangère vers la table LIVRE
    CONSTRAINT FK_EMPRUNT_LIVRE
        FOREIGN KEY (IdLIVRE)
        REFERENCES livre (IdLIVRE)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    -- Vérification de la date de retour prévue
    CONSTRAINT CK_EMPRUNT_DATE_PREVUE
        CHECK (DatePrevue >= DateDebut),

    -- Vérification de la date de retour effective
    CONSTRAINT CK_EMPRUNT_DATE_RETOUR
        CHECK (DateRetour IS NULL OR DateRetour >= DateDebut)

) ENGINE = InnoDB;

DROP TABLE IF EXISTS MAITRESSE;

-- Une ligne par compte qui peut ouvrir l'espace de la maîtresse.
CREATE TABLE MAITRESSE (
   IdMAITRESSE     INT           NOT NULL AUTO_INCREMENT,
   LoginMaitresse  VARCHAR(45)   NOT NULL,      -- l'identifiant tapé à la connexion
   MdpMaitresse    VARCHAR(255)  NOT NULL,      -- le HASH du mot de passe, jamais le mot de passe
   PRIMARY KEY (IdMAITRESSE),
   UNIQUE (LoginMaitresse)                      -- deux comptes ne peuvent pas avoir le même identifiant
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Le hash ci-dessous a été fabriqué avec :
--    password_hash('Biblio-CP-2026', PASSWORD_DEFAULT)
-- VARCHAR(255) : la longueur conseillée par la documentation PHP,
-- car l'algorithme par défaut peut changer et produire des hash plus longs.


-- ============================================================
-- 3. INSERTION DES DONNÉES
-- ============================================================

-- Début de la transaction
START TRANSACTION;


-- ------------------------------------------------------------
-- 3.1. INSERTION DES ÉTATS
-- ------------------------------------------------------------

INSERT INTO etat (CdETAT, LibEtat)
VALUES
    (1, 'Disponible'),
    (2, 'Emprunté'),
    (3, 'Indisponible');


-- ------------------------------------------------------------
-- 3.2. INSERTION DES ÉLÈVES
-- ------------------------------------------------------------

INSERT INTO eleve (
    IdELEVE,
    PrenomEleve,
    NomEleve,
    CodeEleve,
    ImageEleve
)
VALUES
    (1,  'Emma',    'Martin',    'E001', 'E001-emma-martin.jpg'),
    (2,  'Lucas',   'Bernard',   'E002', 'E002-lucas-bernard.jpg'),
    (3,  'Chloé',   'Dubois',    'E003', 'E003-chloe-dubois.jpg'),
    (4,  'Hugo',    'Thomas',    'E004', 'E004-hugo-thomas.jpg'),
    (5,  'Léa',     'Robert',    'E005', 'E005-lea-robert.jpg'),
    (6,  'Nathan',  'Richard',   'E006', 'E006-nathan-richard.jpg'),
    (7,  'Manon',   'Petit',     'E007', 'E007-manon-petit.jpg'),
    (8,  'Enzo',    'Durand',    'E008', 'E008-enzo-durand.jpg'),
    (9,  'Camille', 'Leroy',     'E009', 'E009-camille-leroy.jpg'),
    (10, 'Louis',   'Moreau',    'E010', 'E010-louis-moreau.jpg'),
    (11, 'Jade',    'Simon',     'E011', 'E011-jade-simon.jpg'),
    (12, 'Gabriel', 'Laurent',   'E012', 'E012-gabriel-laurent.jpg'),
    (13, 'Sarah',   'Lefebvre',  'E013', 'E013-sarah-lefebvre.jpg'),
    (14, 'Arthur',  'Michel',    'E014', 'E014-arthur-michel.jpg'),
    (15, 'Inès',    'Garcia',    'E015', 'E015-ines-garcia.jpg'),
    (16, 'Noah',    'David',     'E016', 'E016-noah-david.jpg'),
    (17, 'Zoé',     'Bertrand',  'E017', 'E017-zoe-bertrand.jpg'),
    (18, 'Raphaël', 'Roux',      'E018', 'E018-raphael-roux.jpg'),
    (19, 'Clara',   'Vincent',   'E019', 'E019-clara-vincent.jpg'),
    (20, 'Adam',    'Fournier',  'E020', 'E020-adam-fournier.jpg'),
    (21, 'Eva',     'Morel',     'E021', 'E021-eva-morel.jpg'),
    (22, 'Tom',     'Girard',    'E022', 'E022-tom-girard.jpg'),
    (23, 'Louise',  'André',     'E023', 'E023-louise-andre.jpg'),
    (24, 'Maël',    'Lefèvre',   'E024', 'E024-mael-lefevre.jpg'),
    (25, 'Lina',    'Mercier',   'E025', 'E025-lina-mercier.jpg'),
    (26, 'Paul',    'Dupont',    'E026', 'E026-paul-dupont.jpg'),
    (27, 'Mila',    'Lambert',   'E027', 'E027-mila-lambert.jpg');


-- ------------------------------------------------------------
-- 3.3. INSERTION DES LIVRES
-- ------------------------------------------------------------

INSERT INTO livre (
    IdLIVRE,
    TitreLivre,
    CdEtat,
    ImageLivre
)
VALUES
    (1, 'La Chenille qui fait des trous', 1,
        '01_La_Chenille_qui_fait_des_trous.jpg'),

    (2, 'Ours brun, dis-moi ce que tu vois', 1,
        '02_Ours_brun_dis-moi_ce_que_tu_vois.jpg'),

    (3, 'De la tête aux pieds', 1,
        '03_De_la_tête_aux_pieds.jpg'),

    (4, 'Toutes les couleurs', 1,
        '04_Toutes_les_couleurs.jpg'),

    (5, 'Petit-Bleu et Petit-Jaune', 1,
        '05_Petit-Bleu_et_Petit-Jaune.jpg'),

    (6, 'Elmer', 1,
        '06_Elmer.jpg'),

    (7, 'Elmer et l''arc-en-ciel', 1,
        '07_Elmer_et_l''arc-en-ciel.jpg'),

    (8, 'Pop mange de toutes les couleurs', 1,
        '08_Pop_mange_de_toutes_les_couleurs.jpg'),

    (9, 'Un livre', 1,
        '09_Un_livre.jpg'),

    (10, 'Couleurs', 1,
        '10_Couleurs.jpg'),

    (11, 'La Couleur des émotions', 1,
        '11_La_Couleur_des_émotions.jpg'),

    (12, 'Grosse colère', 1,
        '12_Grosse_colère.jpg'),

    (13, 'Aujourd''hui je suis', 1,
        '13_Aujourd''hui_je_suis.jpg'),

    (14, 'Parfois je me sens', 1,
        '14_Parfois_je_me_sens.jpg'),

    (15, 'Le Loup qui apprivoisait ses émotions', 1,
        '15_Le_Loup_qui_apprivoisait_ses_émotions.jpg'),

    (16, 'Le Loup qui voulait changer de couleur', 1,
        '16_Le_Loup_qui_voulait_changer_de_couleur.jpg'),

    (17, 'Le Loup qui découvrait le pays des contes', 1,
        '17_Le_Loup_qui_découvrait_le_pays_des_contes.jpg'),

    (18, 'La Moufle', 1,
        '18_La_Moufle.jpg'),

    (19, 'Roule galette', 1,
        '19_Roule_galette.jpg'),

    (20, 'Le Bonhomme de pain d''épice', 1,
        '20_Le_Bonhomme_de_pain_d''épice.jpg'),

    (21, 'La Petite Poule rousse', 1,
        '21_La_Petite_Poule_rousse.jpg'),

    (22, 'Les Trois Petits Cochons', 1,
        '22_Les_Trois_Petits_Cochons.jpg'),

    (23, 'Boucle d''or et les Trois Ours', 1,
        '23_Boucle_d''or_et_les_Trois_Ours.jpg'),

    (24, 'Le Petit Chaperon rouge', 1,
        '24_Le_Petit_Chaperon_rouge.jpg'),

    (25, 'La Chèvre biscornue', 1,
        '25_La_Chèvre_biscornue.jpg'),

    (26, 'La Chasse à l''ours', 1,
        '26_La_Chasse_à_l''ours.jpg'),

    (27, 'Une soupe au caillou', 1,
        '27_Une_soupe_au_caillou.jpg'),

    (28, 'C''est moi le plus fort', 1,
        '28_C''est_moi_le_plus_fort.jpg'),

    (29, 'C''est moi le plus beau', 1,
        '29_C''est_moi_le_plus_beau.jpg'),

    (30, 'Le Loup est revenu !', 1,
        '30_Le_Loup_est_revenu.jpg'),

    (31, 'Je suis revenu !', 1,
        '31_Je_suis_revenu.jpg'),

    (32, 'Le Loup qui voulait être un mouton', 1,
        '32_Le_Loup_qui_voulait_être_un_mouton.jpg'),

    (33, 'Le Gruffalo', 1,
        '33_Le_Gruffalo.jpg'),

    (34, 'Petit Gruffalo', 1,
        '34_Petit_Gruffalo.jpg'),

    (35, 'La Sorcière dans les airs', 1,
        '35_La_Sorcière_dans_les_airs.jpg'),

    (36, 'Petit-Bond est amoureux', 1,
        '36_Petit_Bond_est_amoureux.jpg'),

    (37, 'Petit-Bond a peur', 1,
        '37_Petit_Bond_a_peur.jpg'),

    (38, 'La Brouille', 1,
        '38_La_Brouille.jpg'),

    (39, 'Bon appétit ! Monsieur Lapin', 1,
        '39_Bon_appétit_Monsieur_Lapin.jpg'),

    (40, 'Non, non et non !', 1,
        '40_Non_non_et_non.jpg'),

    (41, 'Caca boudin', 1,
        '41_Caca_boudin.jpg'),

    (42, 'Je veux pas aller à l''école', 1,
        '42_Je_veux_pas_aller_à_l''école.jpg'),

    (43, 'Cornebidouille', 1,
        '43_Cornebidouille.jpg'),

    (44, 'La Coccinelle mal lunée', 1,
        '44_La_Coccinelle_mal_lunée.jpg'),

    (45, 'La Grenouille à grande bouche', 1,
        '45_La_Grenouille_à_grande_bouche.jpg'),

    (46, 'Toujours rien ?', 1,
        '46_Toujours_rien.jpg'),

    (47, 'Le Machin', 1,
        '47_Le_Machin.jpg'),

    (48, 'Bébés chouettes', 1,
        '48_Bébés_chouettes.jpg'),

    (49, 'Devine combien je t''aime', 1,
        '49_Devine_combien_je_t''aime.jpg'),

    (50, 'Va-t''en, Grand Monstre Vert !', 1,
        '50_Va_t_en_Grand_Monstre_Vert.jpg'),

    (51, 'J''ai perdu mon chapeau', 1,
        '51_J''ai_perdu_mon_chapeau.jpg'),

    (52, 'Le Voleur de poule', 1,
        '52_Le_Voleur_de_poule.jpg'),

    (53, 'La Promenade de Monsieur Gumpy', 1,
        '53_La_Promenade_de_Monsieur_Gumpy.jpg'),

    (54, 'Max et les Maximonstres', 1,
        '54_Max_et_les_Maximonstres.jpg');


-- ------------------------------------------------------------
-- 3.4. INSERTION DES EMPRUNTS
-- ------------------------------------------------------------

INSERT INTO emprunt (
    IdELEVE,
    IdLIVRE,
    DateDebut,
    DatePrevue,
    DateRetour
)
VALUES
    (5,  29, '2026-12-03', '2026-12-18', '2026-12-03'),
    (19, 39, '2026-12-03', '2026-12-18', '2026-12-03'),
    (20, 39, '2026-12-14', '2026-12-29', '2026-12-14');



-- ------------------------------------------------------------
-- 3.5. INSERTION DES COMPTES MAÎTRESSE
-- ------------------------------------------------------------
INSERT INTO MAITRESSE (LoginMaitresse, MdpMaitresse) VALUES
('maitresse', '$2y$10$yWDZWcN2EP3PpBVM./oll.YNRdj.OhvCoam7P9JdZUAm.4FG/qCY2');

-- ============================================================
-- 4. VALIDATION DES INSERTIONS
-- ============================================================

COMMIT;


-- ============================================================
-- 5. VÉRIFICATION DES DONNÉES
-- ============================================================

SELECT
    (SELECT COUNT(*) FROM eleve)   AS NombreEleves,
    (SELECT COUNT(*) FROM livre)   AS NombreLivres,
    (SELECT COUNT(*) FROM etat)    AS NombreEtats,
    (SELECT COUNT(*) FROM emprunt) AS NombreEmprunts;


-- ============================================================
--                    FIN DU SCRIPT SQL
-- ============================================================