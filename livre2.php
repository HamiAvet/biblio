<?php
/* RETOUR - étape 2 : liste les livres que l'élève $el n'a pas encore rendus */
$SQL =  /* Sélectionne les prêts non rendus de l’élève. */ "SELECT LIVRE.IdLIVRE, LIVRE.TitreLivre, LIVRE.ImageLivre, EMPRUNT.DatePrevue
        FROM LIVRE
        INNER JOIN EMPRUNT ON LIVRE.IdLIVRE = EMPRUNT.IdLIVRE
        WHERE EMPRUNT.IdELEVE = ?
          AND EMPRUNT.DateRetour IS NULL
        ORDER BY EMPRUNT.DatePrevue, LIVRE.TitreLivre"; /* Classe par échéance puis par titre. */
/* Requête préparée : la valeur de $el remplace le ? au moment de l'exécution */
$Req = $bdd->prepare($SQL); /* Prépare la requête avec un paramètre pour l’élève. */
$Req->execute([$el]); /* Fournit l’identifiant du lecteur. */

/* Création d'un tableau contenant, pour chaque livre, le lien vers l'enregistrement du retour
 * Sous chaque livre : la date de retour prévue, en rouge si elle est dépassée */
$aujourdhui = date('Y-m-d'); /* Fixe le jour de référence pour les retards. */
$tableau = []; /* Prépare les cartes à afficher. */
while ($val = $Req->fetch()) { /* Lit chaque prêt encore ouvert. */
    /* Les dates aaaa-mm-jj se comparent directement comme du texte */
    $enRetard = $val['DatePrevue'] < $aujourdhui; /* Vérifie si l’échéance est antérieure à aujourd’hui. */
    $tableau[] = case_grille( /* Prépare le lien de restitution. */
        "?id=2&el=" . $el . "&li=" . $val['IdLIVRE'], /* Transmet au retour le livre et son emprunteur. */
        'livre', /* Indique le dossier des couvertures. */
        $val['ImageLivre'], /* Fournit le nom du fichier image. */
        $val['TitreLivre'], /* Fournit le titre du livre. */
        ($enRetard ? 'En retard ! ' : '') . 'À rendre le ' . date_fr($val['DatePrevue']), /* Ajoute la date prévue et l’éventuel avertissement. */
        $enRetard ? 'en-retard' : '' /* Applique le style rouge uniquement en cas de retard. */
    ); /* Termine la carte du prêt. */
} /* Termine le parcours des prêts. */

/* Affichage des livres sur 7 colonnes */
afficher_grille($tableau, 7); /* Affiche les livres à rendre sur sept colonnes. */
