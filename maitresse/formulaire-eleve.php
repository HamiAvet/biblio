<?php
if (!isset($_SESSION['maitresse'])) {
    header('Location: index.php');
    exit;
}
?>
<div class="bureau gestion-fiches <?= $suppression ? 'suppression' : ($ajout ? 'ajout' : 'modification') ?>">
    <main id="contenu">
        <h1><?= h($titre) ?></h1>
        <?php afficher_message(); ?>
        <?php if (!$ajout && !$el) { ?>
            <section class="panneau choix-fiche">
                <div class="outils-emprunts">
                    <h2><?php icone_bureau('eleves'); ?>Choisir un élève</h2>
                    <label><?php icone_bureau('recherche'); ?>
                        <input type="search" aria-label="Rechercher un élève" placeholder="Rechercher un prénom, un nom ou un code">
                    </label>
                    <strong role="status"><?= count($eleves) ?> élèves</strong>
                </div>
                <div class="cartes-fiches">
                    <?php foreach ($eleves as $eleve) { ?>
                        <a href="?id=<?= $id ?>&amp;el=<?= (int) $eleve['IdELEVE'] ?>">
                            <img src="<?= h(racine() . chemin_image('eleve', $eleve['ImageEleve'])) ?>" alt="" loading="lazy">
                            <span>
                                <b><?= h($eleve['PrenomEleve'] . ' ' . $eleve['NomEleve']) ?></b>
                                <small><?= h($eleve['CodeEleve']) ?></small>
                            </span>
                            <?php if ($suppression && $eleve['historique']) { ?>
                                <img class="verrou-fiche" src="../images/lock.png" alt="Historique protégé" title="Historique protégé">
                            <?php } else { ?>
                                <span aria-hidden="true">→</span>
                            <?php } ?>
                        </a>
                    <?php } ?>
                </div>
                <p class="aucun-emprunt" <?= $eleves ? 'hidden' : '' ?>>Aucun élève trouvé.</p>
                <?php if ($suppression) { ?>
                    <p class="aide-fiche">Le cadenas indique que l’élève a déjà emprunté un livre. Sa fiche est protégée pour conserver son historique.</p>
                <?php } ?>
            </section>
        <?php } else {
            $photo = racine() . chemin_image('eleve', $fiche['ImageEleve']);
            $protege = $suppression && $fiche['nbPrets'] > 0;
        ?>
            <form class="panneau formulaire-fiche" method="post" enctype="multipart/form-data">
                <input type="hidden" name="jeton" value="<?= h($_SESSION['jetonEleves']) ?>">
                <input type="hidden" name="fiche" value="<?= $id ?>-<?= $el ?>">
                <div class="image-fiche">
                    <img id="portrait" src="<?= h($photo) ?>" alt="Photo de l’élève"
                         data-vide="<?= h(racine() . chemin_image('eleve', null)) ?>">
                    <?php if (!$suppression) { ?>
                        <label class="import-photo">
                            <?= $fiche['ImageEleve'] ? 'Changer la photo' : 'Choisir une photo' ?>
                            <input type="file" name="photo" accept="image/jpeg,image/png">
                        </label>
                        <small>Photo facultative<br>JPEG ou PNG · 2 Mo max.</small>
                        <label class="retirer-photo" <?= $fiche['ImageEleve'] ? '' : 'hidden' ?>>
                            <input type="checkbox" name="retirerPhoto" value="1"> Retirer la photo
                        </label>
                    <?php } ?>
                </div>
                <div class="infos-fiche">
                    <?php if ($erreurEleve) { ?>
                        <p role="alert" class="alerte-fiche" tabindex="-1" autofocus><?= h($erreurEleve) ?></p>
                    <?php } ?>
                    <?php if ($suppression) { ?>
                        <h2><?= h($fiche['PrenomEleve'] . ' ' . $fiche['NomEleve']) ?></h2>
                        <p>Code élève · <strong><?= h($fiche['CodeEleve']) ?></strong></p>
                        <?php if ($protege) { ?>
                            <p class="alerte-fiche"><strong>Suppression impossible</strong><br>Cet élève a déjà emprunté un livre. Sa fiche doit être conservée avec son historique.</p>
                        <?php } else { ?>
                            <p class="alerte-fiche">Cette action supprimera définitivement la fiche de cet élève.</p>
                            <label><input type="checkbox" name="confirmation" value="oui" required> Je confirme la suppression de cette fiche.</label>
                        <?php } ?>
                    <?php } else { ?>
                        <h2><?php icone_bureau('lecteur'); ?>Informations de l’élève</h2>
                        <?php foreach (['PrenomEleve' => 'Prénom', 'NomEleve' => 'Nom', 'CodeEleve' => 'Code élève'] as $champ => $libelle) { ?>
                            <label class="champ-fiche"><?= $libelle ?>
                                <input name="<?= $champ ?>" maxlength="45" required autocomplete="off"
                                       value="<?= h($fiche[$champ]) ?>" placeholder="<?= h($libelle) ?>">
                            </label>
                        <?php } ?>
                        <small>Chaque élève doit avoir un code unique.</small>
                    <?php } ?>
                </div>
                <div class="actions-fiche">
                    <a href="<?= $ajout ? './' : '?id=' . $id ?>"><?= $protege ? 'Retour à la liste' : 'Annuler' ?></a>
                    <?php if ($protege) { ?>
                        <a class="action-fiche" href="?id=5&amp;el=<?= $el ?>">Voir l’historique →</a>
                    <?php } else { ?>
                        <button type="submit" class="action-fiche"><?= $suppression ? 'Supprimer la fiche' : ($ajout ? 'Ajouter l’élève' : 'Enregistrer les modifications') ?></button>
                    <?php } ?>
                </div>
            </form>
        <?php } ?>
    </main>
</div>
