<?php
/* RETOUR - étape 1 : liste les élèves qui ont un emprunt en cours (DateRetour vide)
 * GROUP BY garde une seule carte par élève et COUNT compte ses livres en cours. */
$SQL = "SELECT ELEVE.IdELEVE, ELEVE.NomEleve, ELEVE.PrenomEleve, ELEVE.ImageEleve,
               COUNT(EMPRUNT.IdLIVRE) AS NbEnCours
        FROM ELEVE
        INNER JOIN EMPRUNT ON ELEVE.IdELEVE = EMPRUNT.IdELEVE
        WHERE EMPRUNT.DateRetour IS NULL
        GROUP BY ELEVE.IdELEVE, ELEVE.NomEleve, ELEVE.PrenomEleve, ELEVE.ImageEleve
        ORDER BY ELEVE.PrenomEleve, ELEVE.NomEleve";
$Req = $bdd->query($SQL);

/* Création d'un tableau contenant, pour chaque élève, le lien vers l'étape suivante */
$tableau = [];
while ($val = $Req->fetch()) {
    $tableau[] = case_eleve(
        "?id=2&el=" . $val['IdELEVE'],
        $val['ImageEleve'],
        $val['PrenomEleve'],
        $val['NomEleve'],
        $val['NbEnCours'],
        modeRetour: true
    );
}

/* Affichage responsive des élèves */
afficher_grille_eleves($tableau);
