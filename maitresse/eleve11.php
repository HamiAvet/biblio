<?php
/* Liste des élèves que l'on peut supprimer */
$SQL = "SELECT IdELEVE, NomEleve, PrenomEleve, ImageEleve
        FROM ELEVE
        ORDER BY PrenomEleve, NomEleve";
$Req = $bdd->query($SQL);

$tableau = [];
while ($val = $Req->fetch()) {
    $tableau[] = case_grille(
        "?id=11&el=" . $val['IdELEVE'],
        'eleve',
        $val['ImageEleve'],
        $val['PrenomEleve'] . " " . $val['NomEleve']
    );
}

echo '<p class="consigne">Cliquez sur l\'élève à supprimer. Une confirmation vous sera demandée.</p>';

/* Le 3e paramètre demande à script.js une confirmation avant la suppression */
afficher_grille($tableau, 7, 'Supprimer définitivement cet élève et son historique d\'emprunts ?');
