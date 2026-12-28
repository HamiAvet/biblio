<?php
/* RETOUR - étape 1 : liste les élèves qui ont un emprunt en cours (DateRetour vide)
 * GROUP BY garde une seule carte par élève et COUNT compte ses livres en cours. */
$SQL =  /* Sélectionne les élèves ayant encore des livres à rendre. */ "SELECT eleve.IdELEVE, eleve.NomEleve, eleve.PrenomEleve, eleve.ImageEleve,
               COUNT(emprunt.IdLIVRE) AS NbEnCours
        FROM eleve
        INNER JOIN emprunt ON eleve.IdELEVE = emprunt.IdELEVE
        WHERE emprunt.DateRetour IS NULL
        GROUP BY eleve.IdELEVE, eleve.NomEleve, eleve.PrenomEleve, eleve.ImageEleve
        ORDER BY eleve.PrenomEleve, eleve.NomEleve"; /* Classe les élèves par prénom puis par nom. */
$Req = $bdd->query($SQL); /* Exécute le recensement des emprunteurs. */

/* Création d'un tableau contenant, pour chaque élève, le lien vers l'étape suivante */
$tableau = []; /* Prépare la liste des cartes. */
while ($val = $Req->fetch()) { /* Lit chaque emprunteur. */
    $tableau[] = case_eleve( /* Construit sa carte de retour. */
        "?id=2&el=" . $val['IdELEVE'], /* Ouvre la liste des livres à rendre pour cet élève. */
        $val['ImageEleve'], /* Indique le fichier du portrait. */
        $val['PrenomEleve'], /* Fournit le prénom. */
        $val['NomEleve'], /* Ajoute le nom de famille. */
        $val['NbEnCours'], /* Indique le nombre de livres à rendre. */
        modeRetour: true /* Choisit le badge du parcours de retour. */
    ); /* Termine la carte. */
} /* Termine le parcours des emprunteurs. */

/* Affichage responsive des élèves */
afficher_grille_eleves($tableau); /* Affiche les élèves concernés. */
