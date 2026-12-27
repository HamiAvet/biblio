<?php
if (!isset($_SESSION['maitresse'])) { /* Refuse l’accès sans session de maîtresse. */
    header('Location: index.php'); /* Renvoie vers l’entrée de l’espace maîtresse. */
    exit; /* Arrête le script avant tout accès aux données. */
} /* Termine le contrôle de session. */

$catalogue = $bdd->query( /* Recense les livres et leur nombre de prêts, même nul. */ "
    SELECT l.IdLIVRE, l.TitreLivre, l.ImageLivre, COUNT(p.IdEMPRUNT) AS nbPrets
    FROM livre l LEFT JOIN emprunt p ON p.IdLIVRE = l.IdLIVRE
    GROUP BY l.IdLIVRE, l.TitreLivre, l.ImageLivre
    ORDER BY l.TitreLivre, l.IdLIVRE
")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC); /* Indexe le catalogue par identifiant de livre. */

// À l'ouverture, présenter le livre le plus emprunté.
$selection = $catalogue[$li] ?? null; /* Retrouve la fiche demandée dans l’adresse. */
if (!$selection) { /* Prépare un choix par défaut si elle manque. */
    foreach ($catalogue as $numero => $livre) { /* Compare les livres du catalogue. */
        if (!$selection || $livre['nbPrets'] > $selection['nbPrets']) { /* Retient le premier ou celui qui dépasse le maximum actuel. */
            $li = $numero; /* Mémorise son identifiant. */
            $selection = $livre; /* Conserve sa fiche comme sélection. */
        } /* Termine le remplacement du choix courant. */
    } /* Termine la comparaison des livres. */
} /* Termine le choix par défaut. */

$prets = []; /* Prévoit un historique vide. */
if ($selection) { /* Interroge les prêts seulement pour un livre connu. */
    $requete = $bdd->prepare( /* Recherche ses emprunteurs, dates et statuts. */ "
        SELECT e.IdELEVE, e.PrenomEleve, e.NomEleve, e.ImageEleve,
               p.DateDebut, p.DatePrevue, p.DateRetour,
               CASE WHEN p.DateRetour IS NOT NULL THEN 'rendu'
                    WHEN p.DatePrevue < :jour THEN 'retard'
                    ELSE 'cours' END AS statut
        FROM emprunt p JOIN eleve e ON e.IdELEVE = p.IdELEVE
        WHERE p.IdLIVRE = :livre
        ORDER BY p.DateRetour IS NOT NULL, p.DateDebut DESC, p.IdEMPRUNT DESC
    "); /* Termine la requête qui place les prêts ouverts en premier. */
    $requete->execute(['livre' => $li, 'jour' => date('Y-m-d')]); /* Fournit le livre et la date de référence. */
    $prets = $requete->fetchAll(PDO::FETCH_ASSOC); /* Récupère les lignes de son historique. */
} /* Termine le chargement du livre. */
$nbEleves = count(array_unique(array_column($prets, 'IdELEVE'))); /* Compte chaque élève une seule fois malgré les emprunts répétés. */
$nbRetards = array_count_values(array_column($prets, 'statut'))['retard'] ?? 0; /* Compte les prêts en retard, zéro si aucun. */
$statuts = ['cours' => 'En cours', 'retard' => 'En retard', 'rendu' => 'Rendu']; /* Associe chaque statut à son libellé français. */
?>
<div class="bureau historique prets-livre">
    <main id="contenu">
        <h1><?= h($titre) /* Affiche le titre de la consultation. */ ?></h1>
        <section class="panneau" aria-label="Historique du livre">
            <?php if (!$selection) { /* Détecte un catalogue vide. */ ?>
                <p class="aucun-emprunt">Aucun livre dans le catalogue.</p>
            <?php } else { /* Affiche le choix de livre et ses statistiques. */ ?>
                <form method="get" class="choix-livre">
                    <input type="hidden" name="id" value="3">
                    <label for="livre-consulte">Choisir un livre</label>
                    <div class="selecteur-livre">
                        <img src="<?= h(racine() . chemin_image('livre', $selection['ImageLivre'])) /* Affiche la couverture sélectionnée. */ ?>" alt="">
                        <div>
                            <select id="livre-consulte" name="li">
                                <?php foreach ($catalogue as $numero => $livre) { /* Propose tous les exemplaires. */ ?>
                                    <option value="<?= (int) $numero ?>"<?= $numero == $li ? ' selected' : '' ?>><?= h($livre['TitreLivre']) /* Associe le titre à son numéro et marque le livre actif. */ ?></option>
                                <?php } /* Termine les choix de livres. */ ?>
                            </select>
                            <span><?= count($prets) ?> emprunt<?= count($prets) > 1 ? 's' : '' /* Accorde le nombre d’emprunts. */ ?></span>
                        </div>
                    </div>
                    <noscript><button type="submit">Afficher</button></noscript>
                    <strong><?= $nbEleves ?> élève<?= $nbEleves > 1 ? 's' : '' /* Affiche le nombre de lecteurs distincts. */ ?></strong>
                    <strong><?= $nbRetards /* Affiche le nombre de retards. */ ?> en retard</strong>
                </form>
                <?php if (!$prets) { /* Détecte un livre jamais emprunté. */ ?>
                    <p class="aucun-emprunt">Ce livre n’a pas encore été emprunté.</p>
                <?php } else { /* Présente les prêts trouvés. */ ?>
                    <div class="liste-prets" tabindex="0" role="region" aria-label="Emprunts de <?= h($selection['TitreLivre']) /* Nomme le tableau avec le titre du livre. */ ?>">
                        <table>
                            <thead><tr>
                                <th scope="col">Élève</th>
                                <th scope="col">Emprunté le</th>
                                <th scope="col">Retour prévu</th>
                                <th scope="col">Rendu le</th>
                                <th scope="col">Statut</th>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($prets as $pret) { /* Prépare une ligne par emprunt. */
                                    $etat = $pret['statut']; /* Récupère le statut calculé en base. */
                                ?>
                                    <tr>
                                        <td><div class="emprunteur">
                                            <img loading="lazy" src="<?= h(racine() . chemin_image('eleve', $pret['ImageEleve'])) /* Affiche le portrait du lecteur. */ ?>" alt="">
                                            <?= h($pret['PrenomEleve'] . ' ' . $pret['NomEleve']) /* Présente son identité. */ ?>
                                        </div></td>
                                        <?php foreach (['DateDebut', 'DatePrevue', 'DateRetour'] as $colonne) { /* Parcourt les trois dates du prêt. */ ?>
                                            <td><?= $pret[$colonne] ? h(implode('/', array_reverse(explode('-', $pret[$colonne])))) : '—' /* Affiche la date française ou un tiret si le retour manque. */ ?></td>
                                        <?php } /* Termine les dates de cette ligne. */ ?>
                                        <td><span class="statut-pret <?= $etat /* Applique la couleur du statut. */ ?>">
                                            <?php icone_bureau($etat === 'rendu' ? 'rendu' : 'heure'); /* Choisit la coche de retour ou l’horloge. */ ?>
                                            <?= $statuts[$etat] /* Affiche le statut en français. */ ?>
                                        </span></td>
                                    </tr>
                                <?php } /* Termine les lignes d’historique. */ ?>
                            </tbody>
                        </table>
                    </div>
                <?php } /* Termine le choix entre tableau et message vide. */ ?>
            <?php } /* Termine le rendu du catalogue. */ ?>
        </section>
    </main>
</div>
