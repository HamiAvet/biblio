<?php
/* RETOUR - étape 3 : enregistre le retour du livre $li par l'élève $el */
$aujourdhui = date('Y-m-d'); /* Retient la date effective du retour. */

/* Les deux mises à jour sont faites ensemble dans une transaction */
try { /* Intercepte les échecs de restitution. */
    $bdd->beginTransaction(); /* Regroupe le retour et la disponibilité dans une transaction. */

    /* Met à jour la table des emprunts : le livre est rendu aujourd'hui
     * (seulement si l'emprunt est encore en cours) */
    $Req = $bdd->prepare( /* Prépare l’écriture de la date de retour. */ "UPDATE emprunt SET DateRetour = ?
                          WHERE IdELEVE = ? AND IdLIVRE = ? AND DateRetour IS NULL"); /* Ne cible que le prêt encore ouvert pour cette paire élève et livre. */
    $Req->execute([$aujourdhui, $el, $li]); /* Enregistre la restitution à la date du jour. */

    /* rowCount() donne le nombre de lignes modifiées : 0 = aucun emprunt en cours */
    if ($Req->rowCount() == 0) { /* Détecte une restitution sans prêt actif. */
        $bdd->rollBack(); /* Annule la transaction sans modifier le livre. */
        echo '<p class="message erreur">Aucun emprunt en cours pour ce livre.</p>'; /* Informe que ce prêt ne peut pas être rendu. */
        return; // arrête cette page, index.php continue normalement
    } /* Termine la vérification du prêt. */

    /* Met à jour la table des livres pour dire que le livre est de nouveau disponible (CdETAT = 1) */
    $Req = $bdd->prepare("UPDATE livre SET CdETAT = 1 WHERE IdLIVRE = ?"); /* Rend l’exemplaire disponible pour un autre élève. */
    $Req->execute([$li]); /* Applique le changement au livre rendu. */

    $bdd->commit(); /* Valide ensemble les deux écritures. */
} catch (PDOException $e) { /* Intercepte un échec SQL. */
    /* En cas d'erreur, on annule tout ce qui a été fait depuis beginTransaction() */
    $bdd->rollBack(); /* Annule les changements partiels. */
    echo '<p class="message erreur">Le retour n\'a pas pu être enregistré : ' . h($e->getMessage()) . '</p>'; /* Signale l’échec de la restitution. */
    return; /* Évite de confirmer un retour non enregistré. */
} /* Termine le traitement du retour. */

/* Récupère l'élève et le livre pour les afficher */
$Req = $bdd->prepare("SELECT NomEleve, PrenomEleve, ImageEleve FROM eleve WHERE IdELEVE = ?"); /* Recherche l’identité et le portrait de l’emprunteur. */
$Req->execute([$el]); /* Transmet le numéro de l’élève. */
$val_el = $Req->fetch(); /* Conserve la fiche de l’élève pour la confirmation. */

$Req = $bdd->prepare("SELECT TitreLivre, ImageLivre FROM livre WHERE IdLIVRE = ?"); /* Recherche le titre et la couverture de l’exemplaire. */
$Req->execute([$li]); /* Transmet le numéro du livre à la requête. */
$val_li = $Req->fetch(); /* Conserve les informations du livre. */

/* Affiche la confirmation : l'élève, puis le livre */
echo '<section class="confirmation retour">'; /* Ouvre le message de retour réussi. */
echo '  <figure class="vignette">'; /* Prépare la vignette de l’élève. */
echo '    <img src="' . h(chemin_image('eleve', $val_el['ImageEleve'])) . '" alt="">'; /* Affiche le portrait ou l’image par défaut. */
echo '    <figcaption>' . h($val_el['PrenomEleve'] . ' ' . $val_el['NomEleve']) . '</figcaption>'; /* Affiche le nom complet sous le portrait. */
echo '  </figure>'; /* Referme la vignette de l’élève. */
echo '  <p class="action">a rendu le livre</p>'; /* Indique la restitution entre les deux vignettes. */
echo '  <figure class="vignette">'; /* Prépare la vignette du livre. */
echo '    <img src="' . h(chemin_image('livre', $val_li['ImageLivre'])) . '" alt="">'; /* Affiche sa couverture. */
echo '    <figcaption>' . h($val_li['TitreLivre']) . '</figcaption>'; /* Inscrit le titre sous la couverture. */
echo '  </figure>'; /* Referme la vignette du livre. */
echo '</section>'; /* Termine la confirmation. */
