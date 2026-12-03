<?php
/* Retrait du livre $li
 * On ne fait pas de DELETE : le livre passe à l'état « Indisponible » (CdETAT = 3).
 * Ainsi l'historique des emprunts (table EMPRUNT) est conservé.
 * La condition CdETAT = 1 empêche de retirer un livre qui est chez un élève. */
$Req = $bdd->prepare("UPDATE LIVRE SET CdETAT = 3 WHERE IdLIVRE = ? AND CdETAT = 1");
$Req->execute([$li]);

/* rowCount() = 0 : le livre n'existe pas ou n'était pas disponible */
if ($Req->rowCount() == 0) {
    echo '<p class="message erreur">Ce livre ne peut pas être retiré : il n\'existe pas ou il n\'est pas disponible (emprunté ou déjà retiré).</p>';
    echo '<p><a class="bouton" href="?id=13">‹ Revenir à la liste</a></p>';
    return;
}

$Req = $bdd->prepare("SELECT TitreLivre FROM LIVRE WHERE IdLIVRE = ?");
$Req->execute([$li]);
$titre = $Req->fetchColumn();

echo '<p class="message succes">Le livre <b>' . h($titre) . '</b> a été retiré de la bibliothèque (état « Indisponible »).</p>';
echo '<p><a class="bouton" href="?id=13">Retirer un autre livre</a> <a class="bouton secondaire" href="?id=4">Voir les livres absents</a></p>';
