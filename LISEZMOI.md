# Site d'emprunt de livres

## Technologies

HTML, CSS, JavaScript, PHP, Apache et MySQL.

## Installation

1. Placez le projet dans le dossier `wamp64\www\`.
2. Créez la base de données `Ecole`.
3. Importez dans WampServer le script `Init-Ecole-DB.sql`, qui contient le schéma et les enregistrements initiaux.

## Structure de la base de données

Le site utilise les tables suivantes :

```sql
ELEVE(
   IdELEVE INT PRIMARY KEY AUTO_INCREMENT, -- Identifiant unique de l'élève
   PrenomEleve VARCHAR(45) NOT NULL, -- Prénom de l'élève
   NomEleve VARCHAR(45) NOT NULL, -- Nom de l'élève
   ImageEleve VARCHAR(45) -- Image de l'élève
);

ETAT(
   CdETAT INT PRIMARY KEY AUTO_INCREMENT, -- Code de l'état du livre
   LibEtat VARCHAR(45) NOT NULL -- Libellé de l'état du livre
);

LIVRE(
   IdLIVRE INT PRIMARY KEY AUTO_INCREMENT, -- Identifiant unique du livre
   TitreLivre VARCHAR(45) NOT NULL, -- Titre du livre
   CdEtat INT NOT NULL, -- Code de l'état du livre
   ImageLivre VARCHAR(150), -- Image du livre
   FOREIGN KEY(CdEtat) REFERENCES ETAT(CdETAT) -- Clé étrangère vers la table ETAT
);

EMPRUNT(
   IdELEVE INT NOT NULL, -- Identifiant de l'élève emprunteur
   IdLIVRE INT NOT NULL, -- Identifiant du livre emprunté
   DateDebut DATE, -- Date de début de l'emprunt du livre
   DatePrevue DATE, -- Date prévue de retour du livre
   DateRetour DATE, -- Date effective de retour du livre
   FOREIGN KEY(IdELEVE) REFERENCES ELEVE(IdELEVE), -- Clé étrangère vers la table ELEVE
   FOREIGN KEY(IdLIVRE) REFERENCES LIVRE(IdLIVRE) -- Clé étrangère vers la table LIVRE
);
```
