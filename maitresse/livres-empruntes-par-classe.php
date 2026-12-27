<?php
if (!isset($_SESSION['maitresse'])) {
    header('Location: index.php');
    exit;
}

$requete = $bdd->prepare("
    SELECT e.ImageEleve, e.PrenomEleve, e.NomEleve, l.TitreLivre, l.ImageLivre,
           p.DateDebut, p.DatePrevue, p.DatePrevue < :aujourdhui AS enRetard
    FROM emprunt p
    JOIN eleve e ON e.IdELEVE = p.IdELEVE
    JOIN livre l ON l.IdLIVRE = p.IdLIVRE
    WHERE p.DateRetour IS NULL
    ORDER BY p.DatePrevue, e.NomEleve, e.PrenomEleve, p.IdEMPRUNT
");
$requete->execute(['aujourdhui' => date('Y-m-d')]);
$prets = $requete->fetchAll(PDO::FETCH_ASSOC);
$retards = array_sum(array_column($prets, 'enRetard'));
?>
<div class="bureau historique prets-classe">
    <main id="contenu">
        <h1><?= h($titre) ?></h1>
        <section class="panneau" aria-label="Emprunts de la classe">
            <div class="outils-emprunts">
                <label><?php icone_bureau('recherche'); ?>
                    <input type="search" placeholder="Rechercher un livre ou un élève" aria-label="Rechercher un livre ou un élève">
                </label>
                <div class="filtres-statut">
                    <button type="button" data-statut="" aria-pressed="true">Tous (<?= count($prets) ?>)</button>
                    <button type="button" data-statut="retard" aria-pressed="false">En retard (<?= $retards ?>)</button>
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
                        <?php foreach ($prets as $pret) {
                            $etat = $pret['enRetard'] ? 'retard' : 'cours';
                        ?>
                            <tr data-statut="<?= $etat ?>">
                                <td><div class="livre-pret">
                                    <img loading="lazy" src="<?= h(racine() . chemin_image('livre', $pret['ImageLivre'])) ?>" alt="">
                                    <cite><?= h($pret['TitreLivre']) ?></cite>
                                </div></td>
                                <td><div class="emprunteur">
                                    <img loading="lazy" src="<?= h(racine() . chemin_image('eleve', $pret['ImageEleve'])) ?>" alt="">
                                    <?= h($pret['PrenomEleve'] . ' ' . $pret['NomEleve']) ?>
                                </div></td>
                                <?php foreach (['DateDebut', 'DatePrevue'] as $colonne) { ?>
                                    <td data-date="<?= h($pret[$colonne]) ?>"><?= h(implode('/', array_reverse(explode('-', $pret[$colonne])))) ?></td>
                                <?php } ?>
                                <td><span class="statut-pret <?= $etat ?>">
                                    <?php icone_bureau('heure'); ?>
                                    <?= $pret['enRetard'] ? 'En retard' : 'En cours' ?>
                                </span></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <p class="aucun-emprunt" hidden><?= $prets ? 'Aucun livre ne correspond à ces critères.' : 'Aucun livre emprunté actuellement.' ?></p>
            <footer>
                <strong class="plage-prets" aria-live="polite"></strong>
                <nav aria-label="Pages des livres empruntés"></nav>
            </footer>
        </section>
    </main>
</div>
