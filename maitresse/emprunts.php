<?php
if (!isset($_SESSION['maitresse'])) {
    header('Location: index.php');
    exit;
}

$aujourdhui = date('Y-m-d');
$historique = $bdd->query("
    SELECT e.PrenomEleve, e.NomEleve, e.ImageEleve, l.TitreLivre, l.ImageLivre,
           p.DateDebut, p.DatePrevue, p.DateRetour
    FROM emprunt p
    JOIN eleve e ON e.IdELEVE = p.IdELEVE
    JOIN livre l ON l.IdLIVRE = p.IdLIVRE
    ORDER BY p.DateRetour IS NOT NULL, p.DatePrevue, p.IdEMPRUNT
")->fetchAll(PDO::FETCH_ASSOC);

$mois = [];
foreach ($historique as $pret) {
    $cle = substr($pret['DateDebut'], 0, 7);
    $mois[$cle] = ucfirst(mois_fr(substr($cle, 5))) . ' ' . substr($cle, 0, 4);
}
krsort($mois);
$statuts = ['cours' => 'En cours', 'retard' => 'En retard', 'rendu' => 'Rendu'];
?>
<div class="bureau historique">
    <main id="contenu">
        <h1>Tous les emprunts</h1>
        <section class="panneau" aria-label="Historique des emprunts">
            <div class="outils-emprunts">
                <label><?php icone_bureau('recherche'); ?>
                    <input type="search" placeholder="Rechercher un élève ou un livre" aria-label="Rechercher un élève ou un livre">
                </label>
                <label><?php icone_bureau('calendrier'); ?>
                    <select class="periode" aria-label="Mois de l’emprunt">
                        <option value="">Toutes les périodes</option>
                        <?php foreach ($mois as $cle => $libelle) { ?>
                            <option value="<?= h($cle) ?>"><?= h($libelle) ?></option>
                        <?php } ?>
                    </select>
                </label>
            </div>
            <div class="filtres-statut">
                <?php foreach (['' => 'Tous', 'cours' => 'En cours', 'retard' => 'En retard', 'rendu' => 'Rendus'] as $valeur => $libelle) { ?>
                    <button type="button" data-statut="<?= $valeur ?>" aria-pressed="<?= $valeur === '' ? 'true' : 'false' ?>"><?= $libelle ?></button>
                <?php } ?>
                <strong role="status"></strong>
            </div>
            <div class="liste-prets" tabindex="0" role="region" aria-label="Tableau des emprunts">
                <table>
                    <thead><tr>
                        <?php foreach (['Élève', 'Livre', 'Emprunté le', 'Retour prévu', 'Rendu le', 'Statut'] as $titreColonne) { ?>
                            <th scope="col"><button type="button"><?= $titreColonne ?><span aria-hidden="true"></span></button></th>
                        <?php } ?>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($historique as $pret) {
                            $etat = $pret['DateRetour'] ? 'rendu' : ($pret['DatePrevue'] < $aujourdhui ? 'retard' : 'cours');
                        ?>
                            <tr data-statut="<?= $etat ?>">
                                <td><div class="emprunteur">
                                    <img loading="lazy" src="<?= h(racine() . chemin_image('eleve', $pret['ImageEleve'])) ?>" alt="">
                                    <?= h($pret['PrenomEleve'] . ' ' . $pret['NomEleve']) ?>
                                </div></td>
                                <td><div class="livre-pret">
                                    <img loading="lazy" src="<?= h(racine() . chemin_image('livre', $pret['ImageLivre'])) ?>" alt="">
                                    <cite><?= h($pret['TitreLivre']) ?></cite>
                                </div></td>
                                <?php foreach (['DateDebut', 'DatePrevue', 'DateRetour'] as $colonne) {
                                    $date = $pret[$colonne]; ?>
                                    <td data-date="<?= h($date) ?>"><?= $date ? h(implode('/', array_reverse(explode('-', $date)))) : '—' ?></td>
                                <?php } ?>
                                <td><span class="statut-pret <?= $etat ?>">
                                    <?php icone_bureau($etat === 'rendu' ? 'rendu' : 'heure'); ?>
                                    <?= $statuts[$etat] ?>
                                </span></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <p class="aucun-emprunt" hidden>Aucun emprunt ne correspond à ces critères.</p>
            <footer>
                <span class="plage-prets"></span>
                <select class="taille-page" aria-label="Emprunts par page">
                    <?php foreach ([6, 12, 24, 48] as $taille) { ?>
                        <option value="<?= $taille ?>"><?= $taille ?> par page</option>
                    <?php } ?>
                </select>
                <nav aria-label="Pages des emprunts"></nav>
            </footer>
        </section>
    </main>
</div>
