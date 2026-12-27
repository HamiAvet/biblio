<?php
if (!isset($_SESSION['maitresse'])) {
    header('Location: index.php');
    exit;
}

$catalogue = $bdd->query("
    SELECT l.IdLIVRE, l.TitreLivre, l.ImageLivre, COUNT(p.IdEMPRUNT) AS nbPrets
    FROM livre l LEFT JOIN emprunt p ON p.IdLIVRE = l.IdLIVRE
    GROUP BY l.IdLIVRE, l.TitreLivre, l.ImageLivre
    ORDER BY l.TitreLivre, l.IdLIVRE
")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

// À l'ouverture, présenter le livre le plus emprunté.
$selection = $catalogue[$li] ?? null;
if (!$selection) {
    foreach ($catalogue as $numero => $livre) {
        if (!$selection || $livre['nbPrets'] > $selection['nbPrets']) {
            $li = $numero;
            $selection = $livre;
        }
    }
}

$prets = [];
if ($selection) {
    $requete = $bdd->prepare("
        SELECT e.IdELEVE, e.PrenomEleve, e.NomEleve, e.ImageEleve,
               p.DateDebut, p.DatePrevue, p.DateRetour,
               CASE WHEN p.DateRetour IS NOT NULL THEN 'rendu'
                    WHEN p.DatePrevue < :jour THEN 'retard'
                    ELSE 'cours' END AS statut
        FROM emprunt p JOIN eleve e ON e.IdELEVE = p.IdELEVE
        WHERE p.IdLIVRE = :livre
        ORDER BY p.DateRetour IS NOT NULL, p.DateDebut DESC, p.IdEMPRUNT DESC
    ");
    $requete->execute(['livre' => $li, 'jour' => date('Y-m-d')]);
    $prets = $requete->fetchAll(PDO::FETCH_ASSOC);
}
$nbEleves = count(array_unique(array_column($prets, 'IdELEVE')));
$nbRetards = array_count_values(array_column($prets, 'statut'))['retard'] ?? 0;
$statuts = ['cours' => 'En cours', 'retard' => 'En retard', 'rendu' => 'Rendu'];
?>
<div class="bureau historique prets-livre">
    <main id="contenu">
        <h1><?= h($titre) ?></h1>
        <section class="panneau" aria-label="Historique du livre">
            <?php if (!$selection) { ?>
                <p class="aucun-emprunt">Aucun livre dans le catalogue.</p>
            <?php } else { ?>
                <form method="get" class="choix-livre">
                    <input type="hidden" name="id" value="3">
                    <label for="livre-consulte">Choisir un livre</label>
                    <div class="selecteur-livre">
                        <img src="<?= h(racine() . chemin_image('livre', $selection['ImageLivre'])) ?>" alt="">
                        <div>
                            <select id="livre-consulte" name="li">
                                <?php foreach ($catalogue as $numero => $livre) { ?>
                                    <option value="<?= (int) $numero ?>"<?= $numero == $li ? ' selected' : '' ?>><?= h($livre['TitreLivre']) ?></option>
                                <?php } ?>
                            </select>
                            <span><?= count($prets) ?> emprunt<?= count($prets) > 1 ? 's' : '' ?></span>
                        </div>
                    </div>
                    <noscript><button type="submit">Afficher</button></noscript>
                    <strong><?= $nbEleves ?> élève<?= $nbEleves > 1 ? 's' : '' ?></strong>
                    <strong><?= $nbRetards ?> en retard</strong>
                </form>
                <?php if (!$prets) { ?>
                    <p class="aucun-emprunt">Ce livre n’a pas encore été emprunté.</p>
                <?php } else { ?>
                    <div class="liste-prets" tabindex="0" role="region" aria-label="Emprunts de <?= h($selection['TitreLivre']) ?>">
                        <table>
                            <thead><tr>
                                <th scope="col">Élève</th>
                                <th scope="col">Emprunté le</th>
                                <th scope="col">Retour prévu</th>
                                <th scope="col">Rendu le</th>
                                <th scope="col">Statut</th>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($prets as $pret) {
                                    $etat = $pret['statut'];
                                ?>
                                    <tr>
                                        <td><div class="emprunteur">
                                            <img loading="lazy" src="<?= h(racine() . chemin_image('eleve', $pret['ImageEleve'])) ?>" alt="">
                                            <?= h($pret['PrenomEleve'] . ' ' . $pret['NomEleve']) ?>
                                        </div></td>
                                        <?php foreach (['DateDebut', 'DatePrevue', 'DateRetour'] as $colonne) { ?>
                                            <td><?= $pret[$colonne] ? h(implode('/', array_reverse(explode('-', $pret[$colonne])))) : '—' ?></td>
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
                <?php } ?>
            <?php } ?>
        </section>
    </main>
</div>
