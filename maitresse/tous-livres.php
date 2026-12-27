<?php
if (!isset($_SESSION['maitresse'])) {
    header('Location: index.php');
    exit;
}

// Une carte par exemplaire, même si plusieurs prêts ouverts ont été saisis par erreur.
$requete = $bdd->prepare("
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
");
$requete->execute(['jour' => date('Y-m-d')]);
$livres = $requete->fetchAll(PDO::FETCH_ASSOC);
$totaux = array_count_values(array_column($livres, 'statut'));
$totaux[''] = count($livres);
$filtres = ['' => 'Tous', 'disponible' => 'Disponibles', 'cours' => 'En cours', 'retard' => 'En retard'];
$libelles = ['disponible' => 'Disponible', 'cours' => 'En cours', 'retard' => 'En retard', 'indisponible' => 'Indisponible'];
?>
<div class="bureau historique catalogue">
    <main id="contenu">
        <h1>Tous les livres</h1>
        <section class="panneau" aria-label="Catalogue de la bibliothèque">
            <div class="outils-emprunts">
                <label><?php icone_bureau('recherche'); ?>
                    <input type="search" placeholder="Rechercher un livre ou un élève" aria-label="Rechercher un livre ou un élève">
                </label>
                <div class="filtres-statut">
                    <?php foreach ($filtres as $statut => $libelle) { ?>
                        <button type="button" data-statut="<?= $statut ?>" aria-pressed="<?= $statut === '' ? 'true' : 'false' ?>">
                            <?= $libelle ?> (<?= $totaux[$statut] ?? 0 ?>)
                        </button>
                    <?php } ?>
                </div>
            </div>
            <div class="grille-catalogue">
                <?php foreach ($livres as $livre) {
                    $statut = $livre['statut'];
                    $lecteur = trim($livre['PrenomEleve'] . ' ' . $livre['NomEleve']);
                ?>
                    <article class="fiche-catalogue" data-statut="<?= $statut ?>">
                        <img loading="lazy" src="<?= h(racine() . chemin_image('livre', $livre['ImageLivre'])) ?>" alt="">
                        <div>
                            <h2><?= h($livre['TitreLivre']) ?></h2>
                            <?php if ($livre['DatePrevue']) { ?>
                                <p class="lecteur"><?php icone_bureau('lecteur'); ?><?= h($lecteur) ?></p>
                                <p><?php icone_bureau('calendrier'); ?>
                                    <time datetime="<?= h($livre['DatePrevue']) ?>" title="<?= h(date_fr($livre['DatePrevue'])) ?>">
                                        Retour prévu le <?= h(date('d/m', strtotime($livre['DatePrevue']))) ?>
                                    </time>
                                </p>
                            <?php } ?>
                            <span class="statut-pret <?= $statut ?>">
                                <?php if ($statut !== 'indisponible') icone_bureau($statut === 'disponible' ? 'disponible' : 'heure'); ?>
                                <?= $libelles[$statut] ?>
                            </span>
                        </div>
                    </article>
                <?php } ?>
            </div>
            <p class="aucun-emprunt" hidden>Aucun livre ne correspond à ces critères.</p>
            <footer>
                <strong class="plage-prets" aria-live="polite"></strong>
                <nav aria-label="Pages du catalogue"></nav>
            </footer>
        </section>
    </main>
</div>
