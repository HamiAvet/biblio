<?php
/* RETOUR - étape 2 : liste les livres que l'élève $el n'a pas encore rendus */
$SQL = "SELECT LIVRE.IdLIVRE, LIVRE.TitreLivre, LIVRE.ImageLivre
        FROM LIVRE
        INNER JOIN EMPRUNT ON LIVRE.IdLIVRE = EMPRUNT.IdLIVRE
        WHERE EMPRUNT.IdELEVE = ?
          AND EMPRUNT.DateRetour IS NULL
        ORDER BY LIVRE.TitreLivre";
/* Requête préparée : la valeur de $el remplace le ? au moment de l'exécution */
$Req = $bdd->prepare($SQL);
$Req->execute([$el]);

/* Création d'un tableau contenant, pour chaque livre, le lien vers l'enregistrement du retour */
$tableau = [];
while ($val = $Req->fetch()) {
    $tableau[] = case_grille(
        "?id=2&el=" . $el . "&li=" . $val['IdLIVRE'],
        'livre',
        $val['ImageLivre'],
        $val['TitreLivre']
    );
}

/* Affichage des livres sur 7 colonnes */
afficher_grille($tableau, 7);
