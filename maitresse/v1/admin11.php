<?php
/* Suppression de l'élève $el */

/* L'élève existe-t-il ? */
$Req = $bdd->prepare("SELECT NomEleve, PrenomEleve FROM ELEVE WHERE IdELEVE = ?");
$Req->execute([$el]);
$val = $Req->fetch();
if (!$val) {
    echo '<p class="message erreur">Cet élève n\'existe pas (ou a déjà été supprimé).</p>';
    echo '<p><a class="bouton" href="?id=11">‹ Revenir à la liste</a></p>';
    return;
}
$eleve = $val['PrenomEleve'] . ' ' . $val['NomEleve'];

/* Un élève qui a un livre chez lui ne peut pas être supprimé :
 * le livre doit d'abord être rendu (sinon il resterait "Emprunté" pour toujours) */
$Req = $bdd->prepare("SELECT COUNT(*) FROM EMPRUNT WHERE IdELEVE = ? AND DateRetour IS NULL");
$Req->execute([$el]);
if ($Req->fetchColumn() > 0) {
    echo '<p class="message erreur">' . h($eleve) . ' a encore un livre à rendre : il ne peut pas être supprimé.</p>';
    echo '<p><a class="bouton" href="?id=11">‹ Revenir à la liste</a></p>';
    return;
}

/* La clé étrangère EMPRUNT.IdELEVE (ON DELETE RESTRICT) interdit de supprimer
 * un élève qui a des emprunts : on supprime d'abord son historique, puis l'élève.
 * Les deux suppressions sont faites ensemble dans une transaction. */
try {
    $bdd->beginTransaction();

    $Req = $bdd->prepare("DELETE FROM EMPRUNT WHERE IdELEVE = ?");
    $Req->execute([$el]);

    $Req = $bdd->prepare("DELETE FROM ELEVE WHERE IdELEVE = ?");
    $Req->execute([$el]);

    $bdd->commit();
} catch (PDOException $e) {
    $bdd->rollBack();
    echo '<p class="message erreur">La suppression a échoué : ' . h($e->getMessage()) . '</p>';
    return;
}

echo '<p class="message succes">L\'élève <b>' . h($eleve) . '</b> a été supprimé.</p>';
echo '<p><a class="bouton" href="?id=11">Supprimer un autre élève</a></p>';
