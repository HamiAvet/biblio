<?php
/* EMPRUNT - étape 1 : liste les élèves qui peuvent encore emprunter un livre
 * Un emprunt est "en cours" tant que DateRetour est vide (NULL).
 * Un élève peut avoir jusqu'à MAX_EMPRUNTS livres en même temps (2, voir fonction.php).
 *
 * LEFT JOIN : on garde aussi les élèves qui n'ont aucun emprunt en cours.
 * COUNT(emprunt.IdLIVRE) compte ses livres en cours (0 s'il n'en a pas).
 * HAVING filtre APRÈS le regroupement (WHERE ne peut pas utiliser COUNT). */
$SQL =  /* Compte les prêts actifs de chaque élève, y compris ceux à zéro. */ "SELECT eleve.IdELEVE, eleve.NomEleve, eleve.PrenomEleve, eleve.ImageEleve,
               COUNT(emprunt.IdLIVRE) AS NbEnCours
        FROM eleve
             LEFT JOIN emprunt ON emprunt.IdELEVE = eleve.IdELEVE
                              AND emprunt.DateRetour IS NULL
        GROUP BY eleve.IdELEVE, eleve.NomEleve, eleve.PrenomEleve, eleve.ImageEleve
        HAVING COUNT(emprunt.IdLIVRE) < " . MAX_EMPRUNTS .  /* Écarte les élèves ayant atteint le plafond de prêts. */ "
        ORDER BY eleve.PrenomEleve, eleve.NomEleve"; /* Classe les élèves par prénom puis par nom. */
/* MAX_EMPRUNTS est une constante écrite dans le code (pas une saisie) : on peut la coller dans le SQL */
$Req = $bdd->query($SQL); /* Exécute la sélection des emprunteurs autorisés. */

/* Création des cartes avec le nombre de livres déjà empruntés. */
$tableau = []; /* Prépare la liste des cartes. */
while ($val = $Req->fetch()) { /* Lit les élèves un par un. */
    $tableau[] = case_eleve( /* Construit la carte de cet élève. */
        "?id=1&el=" . $val['IdELEVE'], /* Ouvre la sélection du livre en transmettant l’élève choisi. */
        $val['ImageEleve'], /* Fournit le fichier du portrait. */
        $val['PrenomEleve'], /* Fournit le prénom affiché en premier. */
        $val['NomEleve'], /* Ajoute le nom de famille. */
        (int) $val['NbEnCours'] /* Convertit le compteur de prêts en entier. */
    ); /* Termine l’ajout de la carte. */
} /* Termine le parcours des élèves. */

afficher_grille_eleves($tableau); /* Affiche les cartes ou le message de liste vide. */