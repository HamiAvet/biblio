<?php
/* EMPRUNT - étape 3 : enregistre l'emprunt du livre $li par l'élève $el
 * La date de retour prévue est fixée à 15 jours. */
$aujourdhui = date('Y-m-d'); /* Date le début du prêt au jour courant. */
$prevue     = date('Y-m-d', strtotime('+15 days')); /* Fixe l’échéance quinze jours plus tard. */

/* Vérifie que le livre est toujours disponible (CdETAT = 1)
 * Requête préparée : les valeurs sont envoyées à part avec ?, jamais collées dans le SQL */
$Req = $bdd->prepare("SELECT CdETAT FROM livre WHERE IdLIVRE = ?"); /* Prépare le contrôle de disponibilité du livre. */
$Req->execute([$li]); /* Transmet le numéro du livre à la requête. */
$livre = $Req->fetch(); /* Lit son état actuel. */

if (!$livre || $livre['CdETAT'] != 1) { /* Refuse les livres absents ou indisponibles. */
    echo '<p class="message erreur">Ce livre n\'est pas disponible.</p>'; /* Explique pourquoi le livre ne peut pas être emprunté. */
    return; // arrête cette page, index.php continue normalement
} /* Termine le contrôle du livre. */

/* Vérifie que l'élève n'a pas déjà MAX_EMPRUNTS livres en cours
 * (la liste eleve1.php le cache déjà, mais quelqu'un peut taper l'adresse à la main) */
$Req = $bdd->prepare("SELECT COUNT(*) FROM emprunt WHERE IdELEVE = ? AND DateRetour IS NULL"); /* Compte les prêts non rendus de cet élève. */
$Req->execute([$el]); /* Transmet le numéro de l’élève. */
if ($Req->fetchColumn() >= MAX_EMPRUNTS) { /* Vérifie la limite d’emprunts simultanés. */
    echo '<p class="message erreur">Cet élève a déjà ' . MAX_EMPRUNTS . ' livres : il doit en rendre un avant d\'en emprunter un autre.</p>'; /* Rappelle le maximum autorisé. */
    return; /* Interrompt le prêt avant toute écriture. */
} /* Termine le contrôle du plafond. */

/* La clé primaire de emprunt est (IdELEVE, IdLIVRE, DateDebut) :
 * chaque emprunt est une NOUVELLE ligne, l'historique des emprunts précédents est conservé.
 * Seul cas particulier : le même élève reprend le même livre le même jour
 * (emprunté, rendu, puis repris). La clé existe déjà : on rouvre cette ligne
 * au lieu d'en créer une autre, sinon MySQL refuserait l'INSERT (doublon de clé primaire). */
$Req = $bdd->prepare("SELECT COUNT(*) FROM emprunt WHERE IdELEVE = ? AND IdLIVRE = ? AND DateDebut = ?"); /* Recherche un prêt identique commencé aujourd’hui. */
$Req->execute([$el, $li, $aujourdhui]); /* Identifie le prêt par élève, livre et date. */
$dejaAujourdhui = $Req->fetchColumn() > 0; /* Mémorise si une ligne existe déjà. */

/* Les deux mises à jour sont faites ensemble dans une transaction :
 * soit tout est enregistré, soit rien (pas de livre "emprunté" sans emprunt) */
try { /* Regroupe les écritures susceptibles d’échouer. */
    $bdd->beginTransaction(); /* Démarre une transaction pour synchroniser prêt et livre. */

    if ($dejaAujourdhui) { /* Distingue une reprise du même jour d’un nouveau prêt. */
        /* Même jour : on remet la ligne "en cours" */
        $Req = $bdd->prepare( /* Réactive le prêt en effaçant la date de retour. */ "UPDATE emprunt
                              SET DatePrevue = ?, DateRetour = NULL
                              WHERE IdELEVE = ? AND IdLIVRE = ? AND DateDebut = ?"); /* Cible la combinaison élève, livre et date du jour. */
        $Req->execute([$prevue, $el, $li, $aujourdhui]); /* Applique la nouvelle échéance au prêt retrouvé. */
    } else { /* Traite un premier emprunt du jour. */
        /* Cas normal : un nouvel emprunt = une nouvelle ligne */
        $Req = $bdd->prepare( /* Prépare une nouvelle ligne dans l’historique. */ "INSERT INTO emprunt (IdELEVE, IdLIVRE, DateDebut, DatePrevue, DateRetour)
                              VALUES (?, ?, ?, ?, NULL)"); /* Laisse la date de retour vide jusqu’à la restitution. */
        $Req->execute([$el, $li, $aujourdhui, $prevue]); /* Enregistre les identifiants et les deux dates. */
    } /* Termine le choix entre reprise et création. */

    /* Met à jour la table des livres pour dire que le livre est emprunté (CdETAT = 2) */
    $Req = $bdd->prepare("UPDATE livre SET CdETAT = 2 WHERE IdLIVRE = ?"); /* Marque l’exemplaire comme emprunté. */
    $Req->execute([$li]); /* Transmet le numéro du livre à la requête. */

    $bdd->commit(); /* Valide ensemble le prêt et le changement d’état. */
} catch (PDOException $e) { /* Intercepte une erreur de base de données. */
    /* En cas d'erreur, on annule tout ce qui a été fait depuis beginTransaction() */
    $bdd->rollBack(); /* Annule les deux opérations en cas d’échec. */
    echo '<p class="message erreur">L\'emprunt n\'a pas pu être enregistré : ' . h($e->getMessage()) . '</p>'; /* Signale que le prêt n’a pas été enregistré. */
    return; /* Évite une confirmation erronée. */
} /* Termine le traitement de la transaction. */

/* Récupère l'élève et le livre pour les afficher */
$Req = $bdd->prepare("SELECT NomEleve, PrenomEleve, ImageEleve FROM eleve WHERE IdELEVE = ?"); /* Recherche l’identité et le portrait de l’emprunteur. */
$Req->execute([$el]); /* Transmet le numéro de l’élève. */
$val_el = $Req->fetch(); /* Conserve la fiche de l’élève pour la confirmation. */

$Req = $bdd->prepare("SELECT TitreLivre, ImageLivre FROM livre WHERE IdLIVRE = ?"); /* Recherche le titre et la couverture de l’exemplaire. */
$Req->execute([$li]); /* Transmet le numéro du livre à la requête. */
$val_li = $Req->fetch(); /* Conserve les informations du livre. */

/* Affiche la confirmation : l'élève, puis le livre */
echo '<section class="confirmation emprunt">'; /* Ouvre le bloc de confirmation du prêt. */
echo '  <figure class="vignette">'; /* Prépare la vignette de l’élève. */
echo '    <img src="' . h(chemin_image('eleve', $val_el['ImageEleve'])) . '" alt="">'; /* Affiche le portrait ou l’image par défaut. */
echo '    <figcaption>' . h($val_el['PrenomEleve'] . ' ' . $val_el['NomEleve']) . '</figcaption>'; /* Affiche le nom complet sous le portrait. */
echo '  </figure>'; /* Referme la vignette de l’élève. */
echo '  <p class="action">a emprunté le livre</p>'; /* Relie le lecteur au livre par le verbe emprunter. */
echo '  <figure class="vignette">'; /* Prépare la vignette du livre. */
echo '    <img src="' . h(chemin_image('livre', $val_li['ImageLivre'])) . '" alt="">'; /* Affiche sa couverture. */
echo '    <figcaption>' . h($val_li['TitreLivre']) . '</figcaption>'; /* Inscrit le titre sous la couverture. */
echo '  </figure>'; /* Referme la vignette du livre. */
echo '  <p class="date-retour">À rendre le ' . date_fr($prevue) . '</p>'; /* Présente la date limite en français. */
echo '</section>'; /* Termine la confirmation. */
