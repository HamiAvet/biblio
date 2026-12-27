<?php
/* EMPRUNT - étape 2 : liste les livres disponibles (CdETAT = 1 dans la table ETAT) */
$SQL =  /* Sélectionne les livres dont l’état autorise un prêt. */ "SELECT LIVRE.IdLIVRE, LIVRE.TitreLivre, LIVRE.ImageLivre
        FROM LIVRE
        WHERE LIVRE.CdETAT = 1
        ORDER BY LIVRE.TitreLivre"; /* Classe les exemplaires par titre. */
$Req = $bdd->query($SQL); /* Lance la lecture du catalogue disponible. */

/* Création d'un tableau contenant, pour chaque livre, le lien vers l'enregistrement de l'emprunt */
$tableau = []; /* Prépare les cases de livres. */
while ($val = $Req->fetch()) { /* Parcourt les exemplaires. */
    $tableau[] = case_grille( /* Construit une case cliquable. */
        "?id=1&el=" . $el . "&li=" . $val['IdLIVRE'], /* Envoie les identifiants de l’élève et du livre pour enregistrer le prêt. */
        'livre', /* Choisit le dossier des couvertures. */
        $val['ImageLivre'], /* Transmet le nom de l’image. */
        $val['TitreLivre'] /* Fournit le titre affiché. */
    ); /* Termine la case du livre. */
} /* Termine le parcours du catalogue. */

/* Affichage des livres sur 7 colonnes */
afficher_grille($tableau, 7); /* Affiche jusqu’à sept livres par rangée. */
