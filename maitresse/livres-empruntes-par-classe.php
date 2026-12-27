<?php
if (!isset($_SESSION['maitresse'])) { /* Refuse l’accès sans session de maîtresse. */
    header('Location: index.php'); /* Renvoie vers l’entrée de l’espace maîtresse. */
    exit; /* Arrête le script avant tout accès aux données. */
} /* Termine le contrôle de session. */

$requete = $bdd->prepare( /* Recherche les prêts actifs de la classe avec leur échéance. */ "
    SELECT e.ImageEleve, e.PrenomEleve, e.NomEleve, l.TitreLivre, l.ImageLivre,
           p.DateDebut, p.DatePrevue, p.DatePrevue < :aujourdhui AS enRetard
    FROM emprunt p
    JOIN eleve e ON e.IdELEVE = p.IdELEVE
    JOIN livre l ON l.IdLIVRE = p.IdLIVRE
    WHERE p.DateRetour IS NULL
    ORDER BY p.DatePrevue, e.NomEleve, e.PrenomEleve, p.IdEMPRUNT
"); /* Termine la requête classée par date de retour prévue. */
$requete->execute(['aujourdhui' => date('Y-m-d')]); /* Fournit le jour de référence des retards. */
$prets = $requete->fetchAll(PDO::FETCH_ASSOC); /* Récupère les livres et leurs emprunteurs. */
$retards = array_sum(array_column($prets, 'enRetard')); /* Additionne les indicateurs de retard. */
?>
<div class="bureau historique prets-classe">
    <main id="contenu">
        <h1><?= h($titre) /* Affiche le titre de la liste. */ ?></h1>
        <section class="panneau" aria-label="Emprunts de la classe">
            <div class="outils-emprunts">
                <label><?php icone_bureau('recherche'); /* Affiche la loupe du filtre. */ ?>
                    <input type="search" placeholder="Rechercher un livre ou un élève" aria-label="Rechercher un livre ou un élève">
                </label>
                <div class="filtres-statut">
                    <button type="button" data-statut="" aria-pressed="true">Tous (<?= count($prets) /* Compte tous les prêts ouverts. */ ?>)</button>
                    <button type="button" data-statut="retard" aria-pressed="false">En retard (<?= $retards /* Affiche le nombre de retards. */ ?>)</button>
                </div>
            </div>
            <div class="liste-prets" tabindex="0" role="region" aria-label="Livres empruntés par la classe">
                <table>
                    <thead><tr>
                        <th scope="col">Livre</th>
                        <th scope="col">Emprunté par</th>
                        <th scope="col">Emprunté le</th>
                        <th scope="col">Retour prévu</th>
                        <th scope="col">Statut</th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($prets as $pret) { /* Crée une ligne par prêt actif. */
                            $etat = $pret['enRetard'] ? 'retard' : 'cours'; /* Distingue un retard d’un prêt encore dans les délais. */
                        ?>
                            <tr data-statut="<?= $etat /* Transmet le statut au filtre. */ ?>">
                                <td><div class="livre-pret">
                                    <img loading="lazy" src="<?= h(racine() . chemin_image('livre', $pret['ImageLivre'])) /* Affiche la couverture du livre. */ ?>" alt="">
                                    <cite><?= h($pret['TitreLivre']) /* Affiche le titre protégé. */ ?></cite>
                                </div></td>
                                <td><div class="emprunteur">
                                    <img loading="lazy" src="<?= h(racine() . chemin_image('eleve', $pret['ImageEleve'])) /* Affiche la photo du lecteur. */ ?>" alt="">
                                    <?= h($pret['PrenomEleve'] . ' ' . $pret['NomEleve']) /* Assemble son prénom et son nom. */ ?>
                                </div></td>
                                <?php foreach (['DateDebut', 'DatePrevue'] as $colonne) { /* Parcourt la date initiale et l’échéance. */ ?>
                                    <td data-date="<?= h($pret[$colonne]) ?>"><?= h(implode('/', array_reverse(explode('-', $pret[$colonne])))) /* Associe la date ISO à la valeur visible en français. */ ?></td>
                                <?php } /* Termine les deux colonnes de dates. */ ?>
                                <td><span class="statut-pret <?= $etat /* Applique la couleur du statut. */ ?>">
                                    <?php icone_bureau('heure'); /* Affiche l’horloge du prêt. */ ?>
                                    <?= $pret['enRetard'] ? 'En retard' : 'En cours' /* Indique si le délai est dépassé. */ ?>
                                </span></td>
                            </tr>
                        <?php } /* Termine les lignes de la classe. */ ?>
                    </tbody>
                </table>
            </div>
            <p class="aucun-emprunt" hidden><?= $prets ? 'Aucun livre ne correspond à ces critères.' : 'Aucun livre emprunté actuellement.' /* Distingue une recherche infructueuse d’une classe sans prêt. */ ?></p>
            <footer>
                <strong class="plage-prets" aria-live="polite"></strong>
                <nav aria-label="Pages des livres empruntés"></nav>
            </footer>
        </section>
    </main>
</div>
