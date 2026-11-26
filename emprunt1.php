<?php
/* EMPRUNT - étape 3 : enregistre l'emprunt du livre $li par l'élève $el
 * La date de retour prévue est fixée à 15 jours. */
$aujourdhui = date('Y-m-d');
$prevue     = date('Y-m-d', strtotime('+15 days'));

/* Vérifie que le livre est toujours disponible (CdETAT = 1)
 * Requête préparée : les valeurs sont envoyées à part avec ?, jamais collées dans le SQL */
$Req = $bdd->prepare("SELECT CdETAT FROM LIVRE WHERE IdLIVRE = ?");
$Req->execute([$li]);
$livre = $Req->fetch();

if (!$livre || $livre['CdETAT'] != 1) {
    echo '<p class="message erreur">Ce livre n\'est pas disponible.</p>';
    return; // arrête cette page, index.php continue normalement
}

/* La clé primaire de EMPRUNT est (IdELEVE, IdLIVRE) : un élève a au plus UNE ligne par livre.
 * - s'il n'a jamais emprunté ce livre : on crée la ligne (INSERT) ;
 * - s'il l'a déjà emprunté et rendu : on réutilise sa ligne (UPDATE),
 *   sinon MySQL refuserait l'INSERT (doublon de clé primaire). */
$Req = $bdd->prepare("SELECT COUNT(*) FROM EMPRUNT WHERE IdELEVE = ? AND IdLIVRE = ?");
$Req->execute([$el, $li]);
$dejaEmprunte = $Req->fetchColumn() > 0;

/* Les deux mises à jour sont faites ensemble dans une transaction :
 * soit tout est enregistré, soit rien (pas de livre "emprunté" sans emprunt) */
try {
    $bdd->beginTransaction();

    if ($dejaEmprunte) {
        $Req = $bdd->prepare("UPDATE EMPRUNT
                              SET DateDebut = ?, DatePrevue = ?, DateRetour = NULL
                              WHERE IdELEVE = ? AND IdLIVRE = ?");
        $Req->execute([$aujourdhui, $prevue, $el, $li]);
    } else {
        $Req = $bdd->prepare("INSERT INTO EMPRUNT (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
                              VALUES (?, ?, ?, ?, NULL)");
        $Req->execute([$el, $li, $aujourdhui, $prevue]);
    }

    /* Met à jour la table des livres pour dire que le livre est emprunté (CdETAT = 2) */
    $Req = $bdd->prepare("UPDATE LIVRE SET CdETAT = 2 WHERE IdLIVRE = ?");
    $Req->execute([$li]);

    $bdd->commit();
} catch (PDOException $e) {
    /* En cas d'erreur, on annule tout ce qui a été fait depuis beginTransaction() */
    $bdd->rollBack();
    echo '<p class="message erreur">L\'emprunt n\'a pas pu être enregistré : ' . h($e->getMessage()) . '</p>';
    return;
}

/* Récupère l'élève et le livre pour les afficher */
$Req = $bdd->prepare("SELECT NomEleve, PrenomEleve, ImageEleve FROM ELEVE WHERE IdELEVE = ?");
$Req->execute([$el]);
$val_el = $Req->fetch();

$Req = $bdd->prepare("SELECT TitreLivre, ImageLivre FROM LIVRE WHERE IdLIVRE = ?");
$Req->execute([$li]);
$val_li = $Req->fetch();

/* Affiche la confirmation : l'élève, puis le livre */
echo '<section class="confirmation emprunt">';
echo '  <figure class="vignette">';
echo '    <img src="' . h(chemin_image('eleve', $val_el['ImageEleve'])) . '" alt="">';
echo '    <figcaption>' . h($val_el['PrenomEleve'] . ' ' . $val_el['NomEleve']) . '</figcaption>';
echo '  </figure>';
echo '  <p class="action">a emprunté le livre</p>';
echo '  <figure class="vignette">';
echo '    <img src="' . h(chemin_image('livre', $val_li['ImageLivre'])) . '" alt="">';
echo '    <figcaption>' . h($val_li['TitreLivre']) . '</figcaption>';
echo '  </figure>';
echo '  <p class="date-retour">À rendre le ' . date_fr($prevue) . '</p>';
echo '</section>';
