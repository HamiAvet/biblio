<?php
/* EMPRUNT - étape 1 : liste les élèves qui peuvent encore emprunter un livre
 * Un emprunt est "en cours" tant que DateRetour est vide (NULL).
 * Un élève peut avoir jusqu'à MAX_EMPRUNTS livres en même temps (2, voir fonction.php).
 *
 * LEFT JOIN : on garde aussi les élèves qui n'ont aucun emprunt en cours.
 * COUNT(EMPRUNT.IdLIVRE) compte ses livres en cours (0 s'il n'en a pas).
 * HAVING filtre APRÈS le regroupement (WHERE ne peut pas utiliser COUNT). */
$SQL = "SELECT ELEVE.IdELEVE, ELEVE.NomEleve, ELEVE.PrenomEleve, ELEVE.ImageEleve,
               COUNT(EMPRUNT.IdLIVRE) AS NbEnCours
        FROM ELEVE
             LEFT JOIN EMPRUNT ON EMPRUNT.IdELEVE = ELEVE.IdELEVE
                              AND EMPRUNT.DateRetour IS NULL
        GROUP BY ELEVE.IdELEVE, ELEVE.NomEleve, ELEVE.PrenomEleve, ELEVE.ImageEleve
        HAVING COUNT(EMPRUNT.IdLIVRE) < " . MAX_EMPRUNTS . "
        ORDER BY ELEVE.PrenomEleve, ELEVE.NomEleve";
/* MAX_EMPRUNTS est une constante écrite dans le code (pas une saisie) : on peut la coller dans le SQL */
$Req = $bdd->query($SQL);

/* Création des cartes avec le nombre de livres déjà empruntés. */
$tableau = [];
while ($val = $Req->fetch()) {
    $tableau[] = case_eleve(
        "?id=1&el=" . $val['IdELEVE'],
        $val['ImageEleve'],
        $val['PrenomEleve'],
        $val['NomEleve'],
        (int) $val['NbEnCours']
    );
}

afficher_grille_eleves($tableau);