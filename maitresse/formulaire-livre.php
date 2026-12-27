<?php
if (!isset($_SESSION['maitresse'])) {
    header('Location: index.php');
    exit;
}
?>
<div class="bureau gestion-fiches gestion-livres <?= $retrait ? 'suppression' : ($ajout ? 'ajout' : 'modification') ?>">
    <main id="contenu">
        <h1><?= h($titre) ?></h1>
        <?php afficher_message(); ?>
        <?php if (!$ajout && !$li) { ?>
            <section class="panneau choix-fiche" data-unite="livre">
                <div class="outils-emprunts">
                    <h2><?php icone_bureau('livre'); ?>Choisir un livre</h2>
                    <label><?php icone_bureau('recherche'); ?>
                        <input type="search" aria-label="Rechercher un livre" placeholder="Rechercher un titre ou un numéro">
                    </label>
                    <strong role="status"><?= count($livres) ?> livres</strong>
                </div>
                <div class="cartes-fiches">
                    <?php foreach ($livres as $livre) {
                        $enPret = $livre['pret'] || $livre['CdEtat'] == 2;
                        $etat = $enPret ? 'cours' : ($livre['CdEtat'] == 3 ? 'indisponible' : 'disponible');
                    ?>
                        <a href="?id=<?= $id ?>&amp;li=<?= (int) $livre['IdLIVRE'] ?>">
                            <img src="<?= h(racine() . chemin_image('livre', $livre['ImageLivre'])) ?>" alt="" loading="lazy">
                            <span>
                                <b><?= h($livre['TitreLivre']) ?></b>
                                <small>N° <?= (int) $livre['IdLIVRE'] ?></small>
                                <span class="statut-pret <?= $etat ?>"><?= $enPret ? 'Emprunté' : ucfirst($etat) ?></span>
                            </span>
                            <?php if ($retrait && $etat !== 'disponible') { ?>
                                <img class="verrou-fiche" src="../images/lock.png" alt="Retrait impossible">
                            <?php } else { ?>
                                <span aria-hidden="true">→</span>
                            <?php } ?>
                        </a>
                    <?php } ?>
                </div>
                <p class="aucun-emprunt" <?= $livres ? 'hidden' : '' ?>>Aucun livre trouvé.</p>
            </section>
        <?php } else {
            $bloque = $retrait && ($emprunte || $indisponible);
        ?>
            <form class="panneau formulaire-fiche" method="post" enctype="multipart/form-data">
                <input type="hidden" name="jeton" value="<?= h($_SESSION['jetonLivres']) ?>">
                <input type="hidden" name="fiche" value="<?= $id ?>-<?= $li ?>">
                <div class="image-fiche">
                    <img id="portrait" src="<?= h(racine() . chemin_image('livre', $fiche['ImageLivre'])) ?>"
                         data-vide="<?= h(racine() . chemin_image('livre', null)) ?>" alt="Couverture du livre">
                    <?php if (!$retrait) { ?>
                        <label class="import-photo">
                            <?= $fiche['ImageLivre'] ? 'Changer la couverture' : 'Choisir une couverture' ?>
                            <input type="file" name="photo" accept="image/jpeg,image/png">
                        </label>
                        <small>Couverture facultative<br>JPEG ou PNG · 2 Mo max.</small>
                        <label class="retirer-photo" <?= $fiche['ImageLivre'] ? '' : 'hidden' ?>>
                            <input type="checkbox" name="retirerPhoto" value="1"> Retirer la couverture
                        </label>
                    <?php } ?>
                </div>
                <div class="infos-fiche">
                    <?php if ($erreurLivre) { ?>
                        <p role="alert" class="alerte-fiche" tabindex="-1" autofocus><?= h($erreurLivre) ?></p>
                    <?php } ?>
                    <?php if ($retrait) { ?>
                        <h2><?= h($fiche['TitreLivre']) ?></h2>
                        <p>Exemplaire n° <?= $li ?></p>
                        <?php if ($emprunte) { ?>
                            <p class="alerte-fiche"><strong>Livre emprunté</strong><br>Il faut enregistrer son retour avant de le retirer.</p>
                        <?php } elseif ($indisponible) { ?>
                            <p class="alerte-fiche">Ce livre est déjà indisponible. Vous pouvez le remettre en circulation depuis sa fiche.</p>
                        <?php } else { ?>
                            <p class="alerte-fiche">Les élèves ne pourront plus emprunter ce livre. Sa fiche et son historique resteront accessibles.</p>
                            <label><input type="checkbox" name="confirmation" value="oui" required> Je confirme le retrait de cet exemplaire.</label>
                        <?php } ?>
                    <?php } else { ?>
                        <h2><?php icone_bureau('livre'); ?>Informations du livre</h2>
                        <label class="champ-fiche">Titre du livre
                            <input name="titre" maxlength="150" required value="<?= h($fiche['TitreLivre']) ?>" placeholder="Saisir le titre">
                        </label>
                        <?php if ($ajout) { ?>
                            <p class="aide-fiche">Le nouvel exemplaire sera disponible dès son enregistrement.</p>
                        <?php } else { ?>
                            <p>Exemplaire n° <?= $li ?> · <strong><?= $emprunte ? 'Emprunté' : ($indisponible ? 'Indisponible' : 'Disponible') ?></strong></p>
                            <?php if ($indisponible && !$emprunte) { ?>
                                <label><input type="checkbox" name="reactiver" value="1"> Remettre ce livre en circulation</label>
                            <?php } ?>
                        <?php } ?>
                    <?php } ?>
                </div>
                <div class="actions-fiche">
                    <a href="<?= $ajout ? './' : '?id=' . $id ?>"><?= $bloque ? 'Retour à la liste' : 'Annuler' ?></a>
                    <?php if ($bloque) { ?>
                        <a class="action-fiche" href="?id=<?= $emprunte ? 3 : 15 ?>&amp;li=<?= $li ?>"><?= $emprunte ? 'Voir les emprunts' : 'Modifier la fiche' ?> →</a>
                    <?php } else { ?>
                        <button type="submit" class="action-fiche"><?= $retrait ? 'Retirer le livre' : ($ajout ? 'Ajouter le livre' : 'Enregistrer les modifications') ?></button>
                    <?php } ?>
                </div>
            </form>
        <?php } ?>
    </main>
</div>
