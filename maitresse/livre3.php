<?php
/* Liste des livres qui ont été empruntés au moins une fois
 * (EXISTS : il existe au moins une ligne dans EMPRUNT pour ce livre) */
$SQL = "SELECT IdLIVRE, TitreLivre, ImageLivre
        FROM LIVRE
        WHERE EXISTS (SELECT * FROM EMPRUNT WHERE EMPRUNT.IdLIVRE = LIVRE.IdLIVRE)
        ORDER BY TitreLivre";
$Req = $bdd->query($SQL);

/* Création d'un tableau contenant, pour chaque livre, le lien vers la page suivante */
$tableau = [];
while ($val = $Req->fetch()) {
    $tableau[] = case_grille(
        "?id=3&li=" . $val['IdLIVRE'],
        'livre',
        $val['ImageLivre'],
        $val['TitreLivre']
    );
}

/* Aucun livre emprunté : afficher_grille() montre l'image "vide" */
afficher_grille($tableau, 7);
