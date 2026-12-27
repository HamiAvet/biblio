<?php
if (!isset($_SESSION['maitresse'])) { /* Refuse l’accès sans session de maîtresse. */
    header('Location: index.php'); /* Renvoie vers l’entrée de l’espace maîtresse. */
    exit; /* Arrête le script avant tout accès aux données. */
} /* Termine le contrôle de session. */

// Une carte par exemplaire, même si plusieurs prêts ouverts ont été saisis par erreur.
$requete = $bdd->prepare( /* Recherche chaque exemplaire et son dernier prêt encore ouvert. */ "
    SELECT l.TitreLivre, l.ImageLivre, e.PrenomEleve, e.NomEleve, p.DatePrevue,
           CASE WHEN p.DatePrevue < :jour THEN 'retard'
                WHEN p.IdEMPRUNT IS NOT NULL THEN 'cours'
                WHEN l.CdEtat = 1 THEN 'disponible'
                ELSE 'indisponible' END AS statut
    FROM livre l
    LEFT JOIN emprunt p ON p.IdEMPRUNT = (
        SELECT a.IdEMPRUNT FROM emprunt a
        WHERE a.IdLIVRE = l.IdLIVRE AND a.DateRetour IS NULL
        ORDER BY a.DateDebut DESC, a.IdEMPRUNT DESC LIMIT 1
    )
    LEFT JOIN eleve e ON e.IdELEVE = p.IdELEVE
    ORDER BY l.TitreLivre, l.IdLIVRE
"); /* Termine la sélection classée par titre et numéro. */
$requete->execute(['jour' => date('Y-m-d')]); /* Transmet la date de référence des échéances. */
$livres = $requete->fetchAll(PDO::FETCH_ASSOC); /* Charge les fiches du catalogue. */
$totaux = array_count_values(array_column($livres, 'statut')); /* Compte les exemplaires par statut. */
$totaux[''] = count($livres); /* Ajoute le total de tous les livres. */
$filtres = ['' => 'Tous', 'disponible' => 'Disponibles', 'cours' => 'En cours', 'retard' => 'En retard']; /* Définit les quatre boutons de filtrage. */
$libelles = ['disponible' => 'Disponible', 'cours' => 'En cours', 'retard' => 'En retard', 'indisponible' => 'Indisponible']; /* Associe à chaque état son libellé individuel. */
?>
<div class="bureau historique catalogue">
    <main id="contenu">
        <h1>Tous les livres</h1>
        <section class="panneau" aria-label="Catalogue de la bibliothèque">
            <div class="outils-emprunts">
                <label><?php icone_bureau('recherche'); /* Illustre la recherche par titre ou lecteur. */ ?>
                    <input type="search" placeholder="Rechercher un livre ou un élève" aria-label="Rechercher un livre ou un élève">
                </label>
                <div class="filtres-statut">
                    <?php foreach ($filtres as $statut => $libelle) { /* Prépare un bouton pour chaque filtre. */ ?>
                        <button type="button" data-statut="<?= $statut ?>" aria-pressed="<?= $statut === '' ? 'true' : 'false' /* Définit son code et sélectionne Tous à l’ouverture. */ ?>">
                            <?= $libelle ?> (<?= $totaux[$statut] ?? 0 /* Affiche le nom du filtre et son total, zéro par défaut. */ ?>)
                        </button>
                    <?php } /* Termine les boutons du catalogue. */ ?>
                </div>
            </div>
            <div class="grille-catalogue">
                <?php foreach ($livres as $livre) { /* Crée une carte pour chaque exemplaire. */
                    $statut = $livre['statut']; /* Récupère son état calculé. */
                    $lecteur = trim($livre['PrenomEleve'] . ' ' . $livre['NomEleve']); /* Compose le nom du lecteur ou une chaîne vide. */
                ?>
                    <article class="fiche-catalogue" data-statut="<?= $statut /* Associe le statut de la carte au filtre. */ ?>">
                        <img loading="lazy" src="<?= h(racine() . chemin_image('livre', $livre['ImageLivre'])) /* Charge la couverture lorsque la carte devient visible. */ ?>" alt="">
                        <div>
                            <h2><?= h($livre['TitreLivre']) /* Affiche le titre du livre. */ ?></h2>
                            <?php if ($livre['DatePrevue']) { /* Réserve les informations de prêt aux livres ayant une échéance. */ ?>
                                <p class="lecteur"><?php icone_bureau('lecteur'); ?><?= h($lecteur) /* Identifie le lecteur par son nom et son pictogramme. */ ?></p>
                                <p><?php icone_bureau('calendrier'); /* Affiche l’icône du calendrier. */ ?>
                                    <time datetime="<?= h($livre['DatePrevue']) ?>" title="<?= h(date_fr($livre['DatePrevue'])) /* Conserve la date ISO et sa version complète en infobulle. */ ?>">
                                        Retour prévu le <?= h(date('d/m', strtotime($livre['DatePrevue']))) /* Affiche le jour et le mois de retour prévu. */ ?>
                                    </time>
                                </p>
                            <?php } /* Termine les détails du prêt. */ ?>
                            <span class="statut-pret <?= $statut /* Applique la couleur de disponibilité. */ ?>">
                                <?php if ($statut !== 'indisponible') icone_bureau($statut === 'disponible' ? 'disponible' : 'heure'); /* Affiche une coche ou une horloge sauf pour un livre indisponible. */ ?>
                                <?= $libelles[$statut] /* Inscrit le statut sur la carte. */ ?>
                            </span>
                        </div>
                    </article>
                <?php } /* Termine les cartes du catalogue. */ ?>
            </div>
            <p class="aucun-emprunt" hidden>Aucun livre ne correspond à ces critères.</p>
            <footer>
                <strong class="plage-prets" aria-live="polite"></strong>
                <nav aria-label="Pages du catalogue"></nav>
            </footer>
        </section>
    </main>
</div>
