<?php
if (!isset($_SESSION['maitresse'])) { /* Refuse l’accès sans session de maîtresse. */
    header('Location: index.php'); /* Renvoie vers l’entrée de l’espace maîtresse. */
    exit; /* Arrête le script avant tout accès aux données. */
} /* Termine le contrôle de session. */

$ajout = $id === 12; /* Identifie la création d’un livre. */
$retrait = $id === 13; /* Identifie la demande de retrait. */
$erreurLivre = ''; /* Initialise le message d’erreur du livre. */
$_SESSION['jetonLivres'] ??= bin2hex(random_bytes(32)); /* Conserve un jeton aléatoire pour les formulaires de livres. */

if ($ajout) { /* Prépare l’ajout au catalogue. */
    $li = 0; /* Écarte tout numéro d’exemplaire transmis à la création. */
    $fiche = ['TitreLivre' => '', 'ImageLivre' => null, 'CdEtat' => 1, 'pret' => 0]; /* Préremplit une fiche disponible sans couverture ni prêt. */
} else { /* Prépare une consultation du catalogue existant. */
    $sql =  /* Sélectionne les informations du livre et la présence d’un prêt actif. */ "SELECT l.IdLIVRE, l.TitreLivre, l.ImageLivre, l.CdEtat,
                   EXISTS (SELECT 1 FROM emprunt p WHERE p.IdLIVRE = l.IdLIVRE AND p.DateRetour IS NULL) AS pret
            FROM livre l"; /* Termine la partie commune de la requête. */
    if (!$li) { /* Détecte une demande de liste sans numéro de livre. */
        $livres = $bdd->query($sql . ' ORDER BY l.TitreLivre, l.IdLIVRE')->fetchAll(PDO::FETCH_ASSOC); /* Charge les exemplaires triés par titre puis par identifiant. */
        return; /* Affiche la liste sans exécuter d’action. */
    } /* Termine le cas sans sélection. */
    $requete = $bdd->prepare($sql . ' WHERE l.IdLIVRE = ?'); /* Restreint la recherche à un exemplaire. */
    $requete->execute([$li]); /* Transmet le numéro de livre. */
    $fiche = $requete->fetch(PDO::FETCH_ASSOC); /* Lit les valeurs de la fiche. */
    if (!$fiche) rediriger('?id=' . $id, 'erreur', 'Ce livre ne figure plus dans le catalogue.'); /* Renvoie à la liste si l’exemplaire n’existe plus. */
} /* Termine la lecture du catalogue. */

$emprunte = $fiche['pret'] || $fiche['CdEtat'] == 2; /* Considère aussi bien le prêt actif que l’état emprunté. */
$indisponible = $fiche['CdEtat'] == 3; /* Détecte un exemplaire retiré des prêts. */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') return; /* Réserve les écritures aux soumissions POST. */

if (!is_string($_POST['jeton'] ?? null) || !hash_equals($_SESSION['jetonLivres'], $_POST['jeton']) /* Vérifie le jeton envoyé avec le formulaire. */
    || ($_POST['fiche'] ?? '') !== "$id-$li") { /* Contrôle que l’action et le numéro correspondent à la fiche. */
    $erreurLivre = 'Le formulaire a expiré. Vérifiez la fiche avant de réessayer.'; /* Explique pourquoi il faut vérifier le formulaire. */
    return; /* Interrompt l’écriture non validée. */
} /* Termine la vérification du formulaire. */

if ($retrait) { /* Traite le retrait sans supprimer l’historique. */
    if ($emprunte || $indisponible) return; /* Protège les livres empruntés ou déjà retirés. */
    if (($_POST['confirmation'] ?? '') !== 'oui') { /* Exige que la confirmation soit cochée. */
        $erreurLivre = 'Confirmez le retrait du livre en cochant la case.'; /* Demande de confirmer avant le retrait. */
        return; /* Laisse l’état du livre inchangé. */
    } /* Termine la confirmation. */
    $requete = $bdd->prepare( /* Rend indisponible un livre encore disponible. */ 'UPDATE livre SET CdEtat = 3 WHERE IdLIVRE = ? AND CdEtat = 1
        AND NOT EXISTS (SELECT 1 FROM emprunt WHERE IdLIVRE = ? AND DateRetour IS NULL)'); /* Vérifie de nouveau l’absence de prêt au moment de l’écriture. */
    $requete->execute([$li, $li]); /* Fournit le numéro aux deux vérifications. */
    if (!$requete->rowCount()) { /* Détecte un changement d’état intervenu entre-temps. */
        rediriger('?id=13', 'erreur', 'Le livre n’est plus disponible. Aucun retrait effectué.'); /* Renvoie à la liste sans annoncer un retrait fictif. */
    } /* Termine le contrôle du résultat. */
    rediriger('index.php', 'succes', '« ' . $fiche['TitreLivre'] . ' » a été retiré des prêts.'); /* Confirme le retrait sur le tableau de bord. */
} /* Termine le traitement du retrait. */

$fiche['TitreLivre'] = is_string($_POST['titre'] ?? null) ? trim($_POST['titre']) : ''; /* Conserve un titre textuel sans espaces extérieurs. */
if ($fiche['TitreLivre'] === '' || mb_strlen($fiche['TitreLivre']) > 150) { /* Refuse un titre vide ou trop long pour la colonne. */
    $erreurLivre = 'Saisissez un titre de 1 à 150 caractères.'; /* Indique les limites de longueur. */
    return; /* Renvoie au formulaire sans écriture. */
} /* Termine la validation du titre. */

require_once __DIR__ . '/image-fiche.php'; /* Charge le traitement commun des images. */
try { /* Prépare la gestion d’un échec d’import. */
    $import = importer_image_fiche($_FILES['photo'] ?? null, 'livre'); /* Importe la couverture sans la recadrer. */
} catch (RuntimeException $e) { /* Intercepte un problème de fichier. */
    $erreurLivre = $e->getMessage(); /* Affiche la raison du refus dans la fiche. */
    return; /* Interrompt l’enregistrement en cas d’erreur. */
} /* Termine l’import de la couverture. */
$couverture = $import ?? (isset($_POST['retirerPhoto']) ? null : $fiche['ImageLivre']); /* Choisit entre nouvelle couverture, retrait et conservation. */
$reactiver = !$ajout && $indisponible && !$emprunte && isset($_POST['reactiver']); /* Exige un livre retiré sans prêt actif pour le remettre en circulation. */
try { /* Encadre les écritures susceptibles d’échouer. */
    if ($ajout) { /* Reconnaît la création d’un exemplaire. */
        $requete = $bdd->prepare('INSERT INTO livre (TitreLivre, ImageLivre, CdEtat) VALUES (?, ?, 1)'); /* Prépare une insertion avec l’état disponible. */
        $requete->execute([$fiche['TitreLivre'], $couverture]); /* Enregistre le titre et la couverture facultative. */
    } else { /* Prépare la modification d’un exemplaire. */
        // Une correction du titre ou de la couverture ne modifie pas un prêt.
        $sql = $reactiver /* Choisit la requête selon la remise en circulation demandée. */
            ?  /* Rétablit la disponibilité uniquement si le livre est encore retiré. */ 'UPDATE livre SET TitreLivre = ?, ImageLivre = ?, CdEtat = 1 WHERE IdLIVRE = ? AND CdEtat = 3
               AND NOT EXISTS (SELECT 1 FROM emprunt WHERE IdLIVRE = ? AND DateRetour IS NULL)' /* Vérifie qu’aucun prêt ouvert ne s’y oppose. */
            : 'UPDATE livre SET TitreLivre = ?, ImageLivre = ? WHERE IdLIVRE = ?'; /* Sinon conserve l’état et ne modifie que le titre et l’image. */
        $requete = $bdd->prepare($sql); /* Prépare la requête choisie. */
        $valeurs = [$fiche['TitreLivre'], $couverture, $li]; /* Ordonne le titre, la couverture et le numéro de fiche. */
        if ($reactiver) $valeurs[] = $li; /* Ajoute le numéro à vérifier dans les prêts actifs. */
        $requete->execute($valeurs); /* Exécute la mise à jour paramétrée. */
        if ($reactiver && !$requete->rowCount()) { /* Détecte une remise en circulation restée sans effet. */
            if ($import) unlink(__DIR__ . '/../livre/' . $import); /* Enlève la nouvelle couverture non associée au livre. */
            rediriger('?id=15', 'erreur', 'La disponibilité a changé. Vérifiez la fiche du livre.'); /* Invite à vérifier la disponibilité avant de réessayer. */
        } /* Termine le contrôle de la remise en circulation. */
    } /* Termine le choix entre ajout et modification. */
} catch (PDOException $e) { /* Intercepte un échec SQL. */
    if ($import) unlink(__DIR__ . '/../livre/' . $import); /* Supprime uniquement le nouveau fichier resté sans fiche. */
    $erreurLivre = 'La fiche du livre n’a pas pu être enregistrée.'; /* Prépare l’alerte d’échec. */
    return; /* Réaffiche la fiche sans confirmer l’enregistrement. */
} /* Termine la gestion des erreurs SQL. */
$message = $ajout ? 'ajouté au catalogue' : ($reactiver ? 'remis en circulation' : 'modifié'); /* Adapte la confirmation à l’opération réalisée. */
rediriger('index.php', 'succes', '« ' . $fiche['TitreLivre'] . ' » a été ' . $message . '.'); /* Revient au tableau de bord avec le titre et le résultat. */
