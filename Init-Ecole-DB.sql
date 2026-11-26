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
   NomEleve VARCHAR(45)  NOT NULL, -- Nom de l'élève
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
   DateDebut DATE, -- Date de début de l'emprunt du livre (La date à laquelle l'élève emprunte le livre)
   DatePrevue DATE, -- Date prévue de retour du livre (La date à laquelle l'élève doit rendre le livre)
   DateRetour DATE, -- Date effective de retour du livre (La date à laquelle l'élève rend effectivement le livre)
   FOREIGN KEY(IdELEVE) REFERENCES ELEVE(IdELEVE), -- Clé étrangère vers la table ELEVE
   FOREIGN KEY(IdLIVRE) REFERENCES LIVRE(IdLIVRE) -- Clé étrangère vers la table LIVRE
);

-- Insertion de 3 états des livres
INSERT INTO ETAT(LibEtat) VALUES
   ('Disponible'),
   ('Emprunté'),
   ('Indisponible');

-- Insertion de 27 élèves
INSERT INTO ELEVE(PrenomEleve, NomEleve, ImageEleve) VALUES
   ('Emma', 'Martin', NULL),
   ('Lucas', 'Bernard', NULL),
   ('Chloé', 'Dubois', NULL),
   ('Hugo', 'Thomas', NULL),
   ('Léa', 'Robert', NULL),
   ('Nathan', 'Richard', NULL),
   ('Manon', 'Petit', NULL),
   ('Enzo', 'Durand', NULL),
   ('Camille', 'Leroy', NULL),
   ('Louis', 'Moreau', NULL),
   ('Jade', 'Simon', NULL),
   ('Gabriel', 'Laurent', NULL),
   ('Sarah', 'Lefebvre', NULL),
   ('Arthur', 'Michel', NULL),
   ('Inès', 'Garcia', NULL),
   ('Noah', 'David', NULL),
   ('Zoé', 'Bertrand', NULL),
   ('Raphaël', 'Roux', NULL),
   ('Clara', 'Vincent', NULL),
   ('Adam', 'Fournier', NULL),
   ('Eva', 'Morel', NULL),
   ('Tom', 'Girard', NULL),
   ('Louise', 'André', NULL),
   ('Maël', 'Lefèvre', NULL),
   ('Lina', 'Mercier', NULL),
   ('Paul', 'Dupont', NULL),
   ('Mila', 'Lambert', NULL);

-- Insertion de 54 livres
INSERT INTO LIVRE(TitreLivre, CdEtat, ImageLivre) VALUES
   ('Le Petit Prince', 1, NULL),
   ('L''Étranger', 1, NULL),
   ('Les Misérables', 1, NULL),
   ('Notre-Dame de Paris', 1, NULL),
   ('Le Comte de Monte-Cristo', 1, NULL),
   ('Vingt mille lieues sous les mers', 1, NULL),
   ('Voyage au centre de la Terre', 1, NULL),
   ('Le Tour du monde en quatre-vingts jours', 1, NULL),
   ('L''Île mystérieuse', 1, NULL),
   ('Les Trois Mousquetaires', 1, NULL),
   ('Madame Bovary', 1, NULL),
   ('Germinal', 1, NULL),
   ('Le Rouge et le Noir', 1, NULL),
   ('Candide', 1, NULL),
   ('Les Fleurs du mal', 1, NULL),
   ('Cyrano de Bergerac', 1, NULL),
   ('Le Horla', 1, NULL),
   ('La Parure', 1, NULL),
   ('Bel-Ami', 1, NULL),
   ('Le dernier jour d''un condamné', 1, NULL),
   ('Les Contemplations', 1, NULL),
   ('Poil de Carotte', 1, NULL),
   ('La Gloire de mon père', 1, NULL),
   ('Le Château de ma mère', 1, NULL),
   ('L''Avare', 1, NULL),
   ('Le Malade imaginaire', 1, NULL),
   ('Le Médecin malgré lui', 1, NULL),
   ('Roméo et Juliette', 1, NULL),
   ('Hamlet', 1, NULL),
   ('Le Songe d''une nuit d''été', 1, NULL),
   ('Alice au pays des merveilles', 1, NULL),
   ('Les Aventures de Tom Sawyer', 1, NULL),
   ('Les Aventures de Huckleberry Finn', 1, NULL),
   ('Robinson Crusoé', 1, NULL),
   ('L''Appel de la forêt', 1, NULL),
   ('Croc-Blanc', 1, NULL),
   ('Le Livre de la jungle', 1, NULL),
   ('Le Magicien d''Oz', 1, NULL),
   ('Peter Pan', 1, NULL),
   ('Les Quatre Filles du docteur March', 1, NULL),
   ('Heidi', 1, NULL),
   ('Le Jardin secret', 1, NULL),
   ('Le Vent dans les saules', 1, NULL),
   ('Le Merveilleux Voyage de Nils', 1, NULL),
   ('Le Petit Nicolas', 1, NULL),
   ('Les Vacances du Petit Nicolas', 1, NULL),
   ('Matilda', 1, NULL),
   ('Charlie et la chocolaterie', 1, NULL),
   ('Le BGG', 1, NULL),
   ('Le Hobbit', 1, NULL),
   ('Le Seigneur des anneaux', 1, NULL),
   ('Harry Potter à l''école des sorciers', 1, NULL),
   ('Le Lion, la Sorcière blanche', 1, NULL),
   ('Le Monde de Narnia', 1, NULL);