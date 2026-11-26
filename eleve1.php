<?php
/* EMPRUNT - étape 1 : liste les élèves qui n'ont pas d'emprunt en cours
 * Un emprunt est "en cours" tant que DateRetour est vide (NULL) */
$SQL = "SELECT ELEVE.IdELEVE, ELEVE.NomEleve, ELEVE.PrenomEleve, ELEVE.ImageEleve
        FROM ELEVE
        WHERE ELEVE.IdELEVE NOT IN (SELECT EMPRUNT.IdELEVE
                                    FROM EMPRUNT
                                    WHERE EMPRUNT.DateRetour IS NULL)
        ORDER BY ELEVE.PrenomEleve, ELEVE.NomEleve";
$Req = $bdd->query($SQL);

/* Création d'un tableau contenant, pour chaque élève, le lien vers l'étape suivante */
$tableau = [];
while ($val = $Req->fetch()) {
    $tableau[] = case_grille(
        "?id=1&el=" . $val['IdELEVE'],
        'eleve',
        $val['ImageEleve'],
        $val['PrenomEleve'] . " " . $val['NomEleve']
    );
}

/* Affichage des élèves sur 7 colonnes */
afficher_grille($tableau, 7);
