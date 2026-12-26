-- Exécuter le fichier entier dans une même session MySQL.
-- 10 prêts de 15 jours, dont 2 en retard au moment de l'import.
USE ecole;
START TRANSACTION;
SET @jour = CURRENT_DATE;

-- Verrouiller les élèves et les livres concernés jusqu'à la fin du lot.
SELECT IdELEVE FROM eleve WHERE IdELEVE BETWEEN 1 AND 8 FOR UPDATE;
SELECT IdLIVRE FROM livre WHERE IdLIVRE BETWEEN 1 AND 10 FOR UPDATE;

-- Ignorer tout le lot si les disponibilités ont changé ou en cas de réexécution.
SELECT (SELECT COUNT(*) FROM eleve WHERE IdELEVE BETWEEN 1 AND 8) = 8
   AND (SELECT COUNT(*) FROM livre WHERE IdLIVRE BETWEEN 1 AND 10 AND CdEtat = 1) = 10
   AND NOT EXISTS (
       SELECT 1 FROM emprunt
       WHERE (IdELEVE BETWEEN 1 AND 8 AND DateRetour IS NULL)
          OR (IdLIVRE BETWEEN 1 AND 10
              AND (DateRetour IS NULL OR DateRetour >= @jour - INTERVAL 19 DAY))
   )
INTO @lot_disponible;

-- 1. La Chenille qui fait des trous
INSERT INTO emprunt (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
SELECT 1, 1, @jour - INTERVAL 19 DAY, @jour - INTERVAL 4 DAY, NULL
WHERE @lot_disponible;

-- 2. Ours brun, dis-moi ce que tu vois
INSERT INTO emprunt (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
SELECT 2, 2, @jour - INTERVAL 17 DAY, @jour - INTERVAL 2 DAY, NULL
WHERE @lot_disponible;

-- 3. De la tête aux pieds
INSERT INTO emprunt (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
SELECT 3, 3, @jour - INTERVAL 14 DAY, @jour + INTERVAL 1 DAY, NULL
WHERE @lot_disponible;

-- 4. Toutes les couleurs
INSERT INTO emprunt (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
SELECT 4, 4, @jour - INTERVAL 12 DAY, @jour + INTERVAL 3 DAY, NULL
WHERE @lot_disponible;

-- 5. Petit-Bleu et Petit-Jaune
INSERT INTO emprunt (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
SELECT 5, 5, @jour - INTERVAL 10 DAY, @jour + INTERVAL 5 DAY, NULL
WHERE @lot_disponible;

-- 6. Elmer
INSERT INTO emprunt (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
SELECT 6, 6, @jour - INTERVAL 8 DAY, @jour + INTERVAL 7 DAY, NULL
WHERE @lot_disponible;

-- 7. Elmer et l'arc-en-ciel
INSERT INTO emprunt (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
SELECT 7, 7, @jour - INTERVAL 6 DAY, @jour + INTERVAL 9 DAY, NULL
WHERE @lot_disponible;

-- 8. Pop mange de toutes les couleurs
INSERT INTO emprunt (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
SELECT 8, 8, @jour - INTERVAL 4 DAY, @jour + INTERVAL 11 DAY, NULL
WHERE @lot_disponible;

-- 9. Un livre
INSERT INTO emprunt (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
SELECT 1, 9, @jour - INTERVAL 2 DAY, @jour + INTERVAL 13 DAY, NULL
WHERE @lot_disponible;

-- 10. Couleurs
INSERT INTO emprunt (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
SELECT 2, 10, @jour, @jour + INTERVAL 15 DAY, NULL
WHERE @lot_disponible;

-- Même état que lors d'un emprunt depuis l'application.
UPDATE livre SET CdEtat = 2
WHERE @lot_disponible AND IdLIVRE BETWEEN 1 AND 10;

COMMIT;
SELECT IF(@lot_disponible, '10 emprunts ajoutés', 'Lot ignoré : vérifier les disponibilités') AS resultat;
