<?php
/* Liste des livres disponibles (CdETAT = 1) : un livre emprunté
 * doit d'abord être rendu avant d'être retiré */
$SQL = "SELECT IdLIVRE, TitreLivre, ImageLivre
        FROM LIVRE
        WHERE CdETAT = 1
        ORDER BY TitreLivre";
$Req = $bdd->query($SQL);

$tableau = [];
while ($val = $Req->fetch()) {
    $tableau[] = case_grille(
        "?id=13&li=" . $val['IdLIVRE'],
        'livre',
        $val['ImageLivre'],
        $val['TitreLivre']
    );
}

echo '<p class="consigne">Cliquez sur le livre à retirer. Il passera à l\'état « Indisponible » : son historique d\'emprunts est conservé.</p>';
afficher_grille($tableau, 7, 'Retirer ce livre de la bibliothèque ?');
