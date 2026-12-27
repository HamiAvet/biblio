<?php
if (!isset($_SESSION['maitresse'])) { /* Refuse l’accès sans session de maîtresse. */
    header('Location: index.php'); /* Renvoie vers l’entrée de l’espace maîtresse. */
    exit; /* Arrête le script avant tout accès aux données. */
} /* Termine le contrôle de session. */

$aujourdhui = date('Y-m-d'); /* Fixe le jour de référence des retards. */
$historique = $bdd->query( /* Réunit les emprunts, les élèves et les livres. */ "
    SELECT e.PrenomEleve, e.NomEleve, e.ImageEleve, l.TitreLivre, l.ImageLivre,
           p.DateDebut, p.DatePrevue, p.DateRetour
    FROM emprunt p
    JOIN eleve e ON e.IdELEVE = p.IdELEVE
    JOIN livre l ON l.IdLIVRE = p.IdLIVRE
    ORDER BY p.DateRetour IS NOT NULL, p.DatePrevue, p.IdEMPRUNT
")->fetchAll(PDO::FETCH_ASSOC); /* Récupère les prêts actifs puis les prêts rendus. */

$mois = []; /* Prépare les périodes proposées. */
foreach ($historique as $pret) { /* Examine la date de début de chaque emprunt. */
    $cle = substr($pret['DateDebut'], 0, 7); /* Extrait l’année et le mois au format AAAA-MM. */
    $mois[$cle] = ucfirst(mois_fr(substr($cle, 5))) . ' ' . substr($cle, 0, 4); /* Associe à chaque mois unique son libellé français. */
} /* Termine le recensement des mois. */
krsort($mois); /* Place les périodes récentes en premier. */
$statuts = ['cours' => 'En cours', 'retard' => 'En retard', 'rendu' => 'Rendu']; /* Définit les trois libellés de statut. */
?>
<div class="bureau historique">
    <main id="contenu">
        <h1>Tous les emprunts</h1>
        <section class="panneau" aria-label="Historique des emprunts">
            <div class="outils-emprunts">
                <label><?php icone_bureau('recherche'); /* Affiche la loupe du champ de recherche. */ ?>
                    <input type="search" placeholder="Rechercher un élève ou un livre" aria-label="Rechercher un élève ou un livre">
                </label>
                <label><?php icone_bureau('calendrier'); /* Illustre le sélecteur de période. */ ?>
                    <select class="periode" aria-label="Mois de l’emprunt">
                        <option value="">Toutes les périodes</option>
                        <?php foreach ($mois as $cle => $libelle) { /* Parcourt les mois proposés. */ ?>
                            <option value="<?= h($cle) ?>"><?= h($libelle) /* Relie la clé de filtrage au mois affiché. */ ?></option>
                        <?php } /* Termine la liste des périodes. */ ?>
                    </select>
                </label>
            </div>
            <div class="filtres-statut">
                <?php foreach (['' => 'Tous', 'cours' => 'En cours', 'retard' => 'En retard', 'rendu' => 'Rendus'] as $valeur => $libelle) { /* Définit les quatre filtres de statut. */ ?>
                    <button type="button" data-statut="<?= $valeur ?>" aria-pressed="<?= $valeur === '' ? 'true' : 'false' ?>"><?= $libelle /* Attribue la valeur du filtre et active Tous par défaut. */ ?></button>
                <?php } /* Termine les filtres. */ ?>
                <strong role="status"></strong>
            </div>
            <div class="liste-prets" tabindex="0" role="region" aria-label="Tableau des emprunts">
                <table>
                    <thead><tr>
                        <?php foreach (['Élève', 'Livre', 'Emprunté le', 'Retour prévu', 'Rendu le', 'Statut'] as $titreColonne) { /* Parcourt les colonnes triables. */ ?>
                            <th scope="col"><button type="button"><?= $titreColonne /* Affiche le titre du bouton de tri. */ ?><span aria-hidden="true"></span></button></th>
                        <?php } /* Termine la ligne des en-têtes. */ ?>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($historique as $pret) { /* Prépare une ligne par emprunt. */
                            $etat = $pret['DateRetour'] ? 'rendu' : ($pret['DatePrevue'] < $aujourdhui ? 'retard' : 'cours'); /* Privilégie le retour effectif puis vérifie la date limite. */
                        ?>
                            <tr data-statut="<?= $etat /* Transmet le statut au filtrage JavaScript. */ ?>">
                                <td><div class="emprunteur">
                                    <img loading="lazy" src="<?= h(racine() . chemin_image('eleve', $pret['ImageEleve'])) /* Affiche le portrait du lecteur. */ ?>" alt="">
                                    <?= h($pret['PrenomEleve'] . ' ' . $pret['NomEleve']) /* Affiche son nom complet. */ ?>
                                </div></td>
                                <td><div class="livre-pret">
                                    <img loading="lazy" src="<?= h(racine() . chemin_image('livre', $pret['ImageLivre'])) /* Affiche la couverture du livre. */ ?>" alt="">
                                    <cite><?= h($pret['TitreLivre']) /* Affiche le titre protégé. */ ?></cite>
                                </div></td>
                                <?php foreach (['DateDebut', 'DatePrevue', 'DateRetour'] as $colonne) { /* Parcourt les trois dates du prêt. */
                                    $date = $pret[$colonne]; /* Lit la date de la colonne courante. */ ?>
                                    <td data-date="<?= h($date) ?>"><?= $date ? h(implode('/', array_reverse(explode('-', $date)))) : '—' /* Conserve la date ISO pour le tri et affiche le format français. */ ?></td>
                                <?php } /* Termine les dates du prêt. */ ?>
                                <td><span class="statut-pret <?= $etat /* Applique la couleur du statut. */ ?>">
                                    <?php icone_bureau($etat === 'rendu' ? 'rendu' : 'heure'); /* Indique le retour par une coche ou le prêt par une horloge. */ ?>
                                    <?= $statuts[$etat] /* Affiche le statut en français. */ ?>
                                </span></td>
                            </tr>
                        <?php } /* Termine les lignes du tableau. */ ?>
                    </tbody>
                </table>
            </div>
            <p class="aucun-emprunt" hidden>Aucun emprunt ne correspond à ces critères.</p>
            <footer>
                <span class="plage-prets"></span>
                <select class="taille-page" aria-label="Emprunts par page">
                    <?php foreach ([6, 12, 24, 48] as $taille) { /* Propose les tailles de page disponibles. */ ?>
                        <option value="<?= $taille ?>"><?= $taille /* Associe chaque nombre à son libellé. */ ?> par page</option>
                    <?php } /* Termine le sélecteur de taille. */ ?>
                </select>
                <nav aria-label="Pages des emprunts"></nav>
            </footer>
        </section>
    </main>
</div>
