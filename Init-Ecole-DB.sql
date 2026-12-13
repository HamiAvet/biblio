-- Script SQL pour la gestion des emprunts de livres --

-- Suppression de la base de données existante pour éviter les conflits lors de la création
DROP DATABASE IF EXISTS ECOLE;

-- Création de la base de données si elle n'existe pas
CREATE DATABASE IF NOT EXISTS ECOLE
   CHARACTER SET utf8;
USE ECOLE;


-- Suppression des tables existantes pour éviter les conflits lors de la création
DROP TABLE IF EXISTS EMPRUNT;
DROP TABLE IF EXISTS LIVRE;
DROP TABLE IF EXISTS ELEVE;
DROP TABLE IF EXISTS ETAT;

-- Création de la table des états des livres
CREATE TABLE IF NOT EXISTS ETAT(
   CdETAT INT PRIMARY KEY AUTO_INCREMENT, -- Code de l'état du livre
   LibEtat VARCHAR(45) NOT NULL -- Libellé de l'état du livre
);

-- Création des tables pour la gestion des emprunts de livres
CREATE TABLE IF NOT EXISTS ELEVE(
   IdELEVE INT PRIMARY KEY AUTO_INCREMENT, -- Identifiant unique de l'élève
   PrenomEleve VARCHAR(45)  NOT NULL, -- Prénom de l'élève
   NomEleve VARCHAR(45)  NOT NULL, -- Nom de l'élève,
   CodeEleve VARCHAR(45) NOT NULL, -- Code de l'élève
   ImageEleve VARCHAR(45) -- Image de l'élève
);

-- Création de la table des livres
CREATE TABLE IF NOT EXISTS LIVRE(
   IdLIVRE INT PRIMARY KEY AUTO_INCREMENT, -- Identifiant unique du livre
   TitreLivre VARCHAR(45)  NOT NULL, -- Titre du livre
   CdEtat INT NOT NULL, -- Code de l'état du livre
   ImageLivre VARCHAR(150), -- Image du livre
   FOREIGN KEY(CdEtat) REFERENCES ETAT(CdETAT) -- Clé étrangère vers la table ETAT
);

-- Création de la table des emprunts
CREATE TABLE IF NOT EXISTS EMPRUNT(
   IdELEVE INT NOT NULL, -- Identifiant de l'élève emprunteur
   IdLIVRE INT NOT NULL, -- Identifiant du livre emprunté
   DateDebut DATE NOT NULL, -- Date de début de l'emprunt du livre (La date à laquelle l'élève emprunte le livre)
   DatePrevue DATE, -- Date prévue de retour du livre (La date à laquelle l'élève doit rendre le livre)
   DateRetour DATE, -- Date effective de retour du livre (La date à laquelle l'élève rend effectivement le livre)
   PRIMARY KEY(IdELEVE, IdLIVRE, DateDebut),
   FOREIGN KEY(IdELEVE) REFERENCES ELEVE(IdELEVE), -- Clé étrangère vers la table ELEVE
   FOREIGN KEY(IdLIVRE) REFERENCES LIVRE(IdLIVRE) -- Clé étrangère vers la table LIVRE
);

-- Insertion de 3 états des livres
INSERT INTO ETAT(LibEtat) VALUES
   ('Disponible'),
   ('Emprunté'),
   ('Indisponible');

-- Insertion de 27 élèves
INSERT INTO ELEVE(PrenomEleve, NomEleve, CodeEleve, ImageEleve) VALUES
   ('Emma', 'Martin', 'E001', 'E001-emma-martin.jpg'),
   ('Lucas', 'Bernard', 'E002', 'E002-lucas-bernard.jpg'),
   ('Chloé', 'Dubois', 'E003', 'E003-chloe-dubois.jpg'),
   ('Hugo', 'Thomas', 'E004', 'E004-hugo-thomas.jpg'),
   ('Léa', 'Robert', 'E005', 'E005-lea-robert.jpg'),
   ('Nathan', 'Richard', 'E006', 'E006-nathan-richard.jpg'),
   ('Manon', 'Petit', 'E007', 'E007-manon-petit.jpg'),
   ('Enzo', 'Durand', 'E008', 'E008-enzo-durand.jpg'),
   ('Camille', 'Leroy', 'E009', 'E009-camille-leroy.jpg'),
   ('Louis', 'Moreau', 'E010', 'E010-louis-moreau.jpg'),
   ('Jade', 'Simon', 'E011', 'E011-jade-simon.jpg'),
   ('Gabriel', 'Laurent', 'E012', 'E012-gabriel-laurent.jpg'),
   ('Sarah', 'Lefebvre', 'E013', 'E013-sarah-lefebvre.jpg'),
   ('Arthur', 'Michel', 'E014', 'E014-arthur-michel.jpg'),
   ('Inès', 'Garcia', 'E015', 'E015-ines-garcia.jpg'),
   ('Noah', 'David', 'E016', 'E016-noah-david.jpg'),
   ('Zoé', 'Bertrand', 'E017', 'E017-zoe-bertrand.jpg'),
   ('Raphaël', 'Roux', 'E018', 'E018-raphael-roux.jpg'),
   ('Clara', 'Vincent', 'E019', 'E019-clara-vincent.jpg'),
   ('Adam', 'Fournier', 'E020', 'E020-adam-fournier.jpg'),
   ('Eva', 'Morel', 'E021', 'E021-eva-morel.jpg'),
   ('Tom', 'Girard', 'E022', 'E022-tom-girard.jpg'),
   ('Louise', 'André', 'E023', 'E023-louise-andre.jpg'),
   ('Maël', 'Lefèvre', 'E024', 'E024-mael-lefevre.jpg'),
   ('Lina', 'Mercier', 'E025', 'E025-lina-mercier.jpg'),
   ('Paul', 'Dupont', 'E026', 'E026-paul-dupont.jpg'),
   ('Mila', 'Lambert', 'E027', 'E027-mila-lambert.jpg');

-- Insertion de 54 livres
INSERT INTO LIVRE(TitreLivre, CdEtat, ImageLivre) VALUES
   ('La Chenille qui fait des trous', 1, '01_La_Chenille_qui_fait_des_trous.jpg'),
   ('Ours brun, dis-moi ce que tu vois', 1, '02_Ours_brun_dis-moi_ce_que_tu_vois.jpg'),
   ('De la tête aux pieds', 1, '03_De_la_tête_aux_pieds.jpg'),
   ('Toutes les couleurs', 1, '04_Toutes_les_couleurs.jpg'),
   ('Petit-Bleu et Petit-Jaune', 1, '05_Petit-Bleu_et_Petit-Jaune.jpg'),
   ('Elmer', 1, '06_Elmer.jpg'),
   ('Elmer et l''arc-en-ciel', 1, '07_Elmer_et_l''arc-en-ciel.jpg'),
   ('Pop mange de toutes les couleurs', 1, '08_Pop_mange_de_toutes_les_couleurs.jpg'),
   ('Un livre', 1, '09_Un_livre.jpg'),
   ('Couleurs', 1, '10_Couleurs.jpg'),
   ('La Couleur des émotions', 1, '11_La_Couleur_des_émotions.jpg'),
   ('Grosse colère', 1, '12_Grosse_colère.jpg'),
   ('Aujourd''hui je suis', 1, '13_Aujourd''hui_je_suis.jpg'),
   ('Parfois je me sens', 1, '14_Parfois_je_me_sens.jpg'),
   ('Le Loup qui apprivoisait ses émotions', 1, '15_Le_Loup_qui_apprivoisait_ses_émotions.jpg'),
   ('Le Loup qui voulait changer de couleur', 1, '16_Le_Loup_qui_voulait_changer_de_couleur.jpg'),
   ('Le Loup qui découvrait le pays des contes', 1, '17_Le_Loup_qui_découvrait_le_pays_des_contes.jpg'),
   ('La Moufle', 1, '18_La_Moufle.jpg'),
   ('Roule galette', 1, '19_Roule_galette.jpg'),
   ('Le Bonhomme de pain d''épice', 1, '20_Le_Bonhomme_de_pain_d''épice.jpg'),
   ('La Petite Poule rousse', 1, '21_La_Petite_Poule_rousse.jpg'),
   ('Les Trois Petits Cochons', 1, '22_Les_Trois_Petits_Cochons.jpg'),
   ('Boucle d''or et les Trois Ours', 1, '23_Boucle_d''or_et_les_Trois_Ours.jpg'),
   ('Le Petit Chaperon rouge', 1, '24_Le_Petit_Chaperon_rouge.jpg'),
   ('La Chèvre biscornue', 1, '25_La_Chèvre_biscornue.jpg'),
   ('La Chasse à l''ours', 1, '26_La_Chasse_à_l''ours.jpg'),
   ('Une soupe au caillou', 1, '27_Une_soupe_au_caillou.jpg'),
   ('C''est moi le plus fort', 1, '28_C''est_moi_le_plus_fort.jpg'),
   ('C''est moi le plus beau', 1, '29_C''est_moi_le_plus_beau.jpg'),
   ('Le Loup est revenu !', 1, '30_Le_Loup_est_revenu.jpg'),
   ('Je suis revenu !', 1, '31_Je_suis_revenu.jpg'),
   ('Le Loup qui voulait être un mouton', 1, '32_Le_Loup_qui_voulait_être_un_mouton.jpg'),
   ('Le Gruffalo', 1, '33_Le_Gruffalo.jpg'),
   ('Petit Gruffalo', 1, '34_Petit_Gruffalo.jpg'),
   ('La Sorcière dans les airs', 1, '35_La_Sorcière_dans_les_airs.jpg'),
   ('Petit-Bond est amoureux', 1, '36_Petit-Bond_est_amoureux.jpg'),
   ('Petit-Bond a peur', 1, '37_Petit-Bond_a_peur.jpg'),
   ('La Brouille', 1, '38_La_Brouille.jpg'),
   ('Bon appétit ! Monsieur Lapin', 1, '39_Bon_appétit_!_Monsieur_Lapin.jpg'),
   ('Non, non et non !', 1, '40_Non_non_et_non.jpg'),
   ('Caca boudin', 1, '41_Caca_boudin.jpg'),
   ('Je veux pas aller à l''école', 1, '42_Je_veux_pas_aller_à_l''école.jpg'),
   ('Cornebidouille', 1, '43_Cornebidouille.jpg'),
   ('La Coccinelle mal lunée', 1, '44_La_Coccinelle_mal_lunée.jpg'),
   ('La Grenouille à grande bouche', 1, '45_La_Grenouille_à_grande_bouche.jpg'),
   ('Toujours rien ?', 1, '46_Toujours_rien.jpg'),
   ('Le Machin', 1, '47_Le_Machin.jpg'),
   ('Bébés chouettes', 1, '48_Bébés_chouettes.jpg'),
   ('Devine combien je t''aime', 1, '49_Devine_combien_je_t''aime.jpg'),
   ('Va-t''en, Grand Monstre Vert !', 1, '50_Va-t''en_Grand_Monstre_Vert.jpg'),
   ('J''ai perdu mon chapeau', 1, '51_J''ai_perdu_mon_chapeau.jpg'),
   ('Le Voleur de poule', 1, '52_Le_Voleur_de_poule.jpg'),
   ('La Promenade de Monsieur Gumpy', 1, '53_La_Promenade_de_Monsieur_Gumpy.jpg'),
   ('Max et les Maximonstres', 1, '54_Max_et_les_Maximonstres.jpg');