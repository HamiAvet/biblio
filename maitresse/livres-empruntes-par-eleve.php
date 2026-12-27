<?php
if (!isset($_SESSION['maitresse'])) {
    header('Location: index.php');
    exit;
}

$eleves = $bdd->query("
    SELECT e.IdELEVE, e.PrenomEleve, e.NomEleve, e.ImageEleve,
           EXISTS (SELECT 1 FROM emprunt p WHERE p.IdELEVE = e.IdELEVE AND p.DateRetour IS NULL) AS aDesPrets
    FROM eleve e
    ORDER BY e.PrenomEleve, e.NomEleve, e.IdELEVE
")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

// À l'ouverture, privilégier le premier élève ayant un emprunt en cours.
if (!$el && $eleves) {
    $el = array_key_first(array_filter($eleves, fn($eleve) => $eleve['aDesPrets'])) ?? array_key_first($eleves);
}
$selection = $eleves[$el] ?? null;
$prets = [];
if ($selection) {
    $requete = $bdd->prepare("
        SELECT l.TitreLivre, l.ImageLivre, p.DateDebut, p.DatePrevue,
               p.DatePrevue < :jour AS enRetard
        FROM emprunt p JOIN livre l ON l.IdLIVRE = p.IdLIVRE
        WHERE p.IdELEVE = :eleve AND p.DateRetour IS NULL
        ORDER BY p.DatePrevue, p.IdEMPRUNT
    ");
    $requete->execute(['jour' => date('Y-m-d'), 'eleve' => $el]);
    $prets = $requete->fetchAll(PDO::FETCH_ASSOC);
}
$nombre = count($prets);
$retards = array_sum(array_column($prets, 'enRetard'));
?>
<div class="bureau historique prets-eleve">
    <main id="contenu">
        <h1><?= h($titre) ?></h1>
        <section class="panneau" aria-label="Emprunts de l’élève">
            <?php if (!$selection) { ?>
                <p class="aucun-emprunt"><?= $eleves ? 'Élève introuvable.' : 'Aucun élève inscrit.' ?></p>
            <?php } else { ?>
                <form method="get" class="choix-livre">
                    <input type="hidden" name="id" value="2">
                    <label for="eleve-consulte">Choisir un élève</label>
                    <div class="selecteur-livre">
                        <img src="<?= h(racine() . chemin_image('eleve', $selection['ImageEleve'])) ?>" alt="">
                        <select id="eleve-consulte" name="el">
                            <?php foreach ($eleves as $numero => $eleve) { ?>
                                <option value="<?= (int) $numero ?>"<?= $numero == $el ? ' selected' : '' ?>>
                                    <?= h($eleve['PrenomEleve'] . ' ' . $eleve['NomEleve']) ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <noscript><button type="submit">Afficher</button></noscript>
                    <strong><?= $nombre ?> <?= $nombre > 1 ? 'livres empruntés' : 'livre emprunté' ?></strong>
                    <strong><?= $retards ?> en retard</strong>
                </form>
                <?php if ($prets) { ?>
                    <div class="liste-prets" tabindex="0" role="region" aria-label="Livres à rendre">
                        <table>
                            <thead><tr>
                                <th scope="col">Livre</th>
                                <th scope="col">Emprunté le</th>
                                <th scope="col">Retour prévu</th>
                                <th scope="col">Statut</th>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($prets as $pret) { ?>
                                    <tr>
                                        <td><div class="livre-pret">
                                            <img src="<?= h(racine() . chemin_image('livre', $pret['ImageLivre'])) ?>" alt="">
                                            <cite><?= h($pret['TitreLivre']) ?></cite>
                                        </div></td>
                                        <?php foreach (['DateDebut', 'DatePrevue'] as $colonne) { ?>
                                            <td><time datetime="<?= h($pret[$colonne]) ?>"><?= h(implode('/', array_reverse(explode('-', $pret[$colonne])))) ?></time></td>
                                        <?php } ?>
                                        <td><span class="statut-pret <?= $pret['enRetard'] ? 'retard' : 'cours' ?>">
                                            <?php icone_bureau('heure'); ?>
                                            <?= $pret['enRetard'] ? 'En retard' : 'En cours' ?>
                                        </span></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } else { ?>
                    <p class="aucun-emprunt">Cet élève n’a aucun livre à rendre.</p>
                <?php } ?>
                <a class="voir-emprunts" href="?id=5&amp;el=<?= (int) $el ?>">
                    <?php icone_bureau('historique'); ?> Voir l’historique de cet élève <span aria-hidden="true">→</span>
                </a>
            <?php } ?>
        </section>
    </main>
</div>
