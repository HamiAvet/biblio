<?php
if (!isset($_SESSION['maitresse'])) { /* Refuse l’accès sans session de maîtresse. */
    header('Location: index.php'); /* Renvoie vers l’entrée de l’espace maîtresse. */
    exit; /* Arrête le script avant tout accès aux données. */
} /* Termine le contrôle de session. */
?>
<div class="bureau gestion-fiches <?= $suppression ? 'suppression' : ($ajout ? 'ajout' : 'modification') /* Adapte la couleur à l’action sur la fiche. */ ?>">
    <main id="contenu">
        <h1><?= h($titre) /* Affiche le titre de l’action. */ ?></h1>
        <?php afficher_message(); /* Affiche une seule fois le message de la requête précédente. */ ?>
        <?php if (!$ajout && !$el) { /* Demande un élève avant de modifier ou supprimer. */ ?>
            <section class="panneau choix-fiche">
                <div class="outils-emprunts">
                    <h2><?php icone_bureau('eleves'); /* Illustre le choix des élèves. */ ?>Choisir un élève</h2>
                    <label><?php icone_bureau('recherche'); /* Place la loupe dans la recherche. */ ?>
                        <input type="search" aria-label="Rechercher un élève" placeholder="Rechercher un prénom, un nom ou un code">
                    </label>
                    <strong role="status"><?= count($eleves) /* Initialise le nombre de fiches. */ ?> élèves</strong>
                </div>
                <div class="cartes-fiches">
                    <?php foreach ($eleves as $eleve) { /* Crée une carte par élève. */ ?>
                        <a href="?id=<?= $id ?>&amp;el=<?= (int) $eleve['IdELEVE'] /* Conserve l’action et transmet le numéro de l’élève choisi. */ ?>">
                            <img src="<?= h(racine() . chemin_image('eleve', $eleve['ImageEleve'])) /* Affiche le portrait de la carte. */ ?>" alt="" loading="lazy">
                            <span>
                                <b><?= h($eleve['PrenomEleve'] . ' ' . $eleve['NomEleve']) /* Affiche le prénom et le nom. */ ?></b>
                                <small><?= h($eleve['CodeEleve']) /* Distingue les homonymes par leur code. */ ?></small>
                            </span>
                            <?php if ($suppression && $eleve['historique']) { /* Signale les fiches protégées par un historique. */ ?>
                                <img class="verrou-fiche" src="../images/lock.png" alt="Historique protégé" title="Historique protégé">
                            <?php } else { /* Propose l’ouverture de la fiche. */ ?>
                                <span aria-hidden="true">→</span>
                            <?php } /* Termine le choix entre cadenas et flèche. */ ?>
                        </a>
                    <?php } /* Termine la liste des élèves. */ ?>
                </div>
                <p class="aucun-emprunt" <?= $eleves ? 'hidden' : '' /* Cache le message si des élèves existent. */ ?>>Aucun élève trouvé.</p>
                <?php if ($suppression) { /* Explique le cadenas sur la page de suppression. */ ?>
                    <p class="aide-fiche">Le cadenas indique que l’élève a déjà emprunté un livre. Sa fiche est protégée pour conserver son historique.</p>
                <?php } /* Termine cette explication. */ ?>
            </section>
        <?php } else { /* Affiche une fiche individuelle. */
            $photo = racine() . chemin_image('eleve', $fiche['ImageEleve']); /* Calcule le chemin du portrait. */
            $protege = $suppression && $fiche['nbPrets'] > 0; /* Interdit la suppression si un prêt existe dans l’historique. */
        ?>
            <form class="panneau formulaire-fiche" method="post" enctype="multipart/form-data">
                <input type="hidden" name="jeton" value="<?= h($_SESSION['jetonEleves']) /* Transmet le jeton de session au traitement du formulaire. */ ?>">
                <input type="hidden" name="fiche" value="<?= $id ?>-<?= $el /* Associe l’action à l’élève pour vérifier la soumission. */ ?>">
                <div class="image-fiche">
                    <img id="portrait" src="<?= h($photo) /* Affiche le portrait de la fiche. */ ?>" alt="Photo de l’élève"
                         data-vide="<?= h(racine() . chemin_image('eleve', null)) /* Fournit l’image à afficher en cas de retrait. */ ?>">
                    <?php if (!$suppression) { /* Réserve l’import à l’ajout et à la modification. */ ?>
                        <label class="import-photo">
                            <?= $fiche['ImageEleve'] ? 'Changer la photo' : 'Choisir une photo' /* Adapte le texte à la présence d’une photo. */ ?>
                            <input type="file" name="photo" accept="image/jpeg,image/png">
                        </label>
                        <small>Photo facultative<br>JPEG ou PNG · 2 Mo max.</small>
                        <label class="retirer-photo" <?= $fiche['ImageEleve'] ? '' : 'hidden' /* Cache le retrait quand aucune photo n’existe. */ ?>>
                            <input type="checkbox" name="retirerPhoto" value="1"> Retirer la photo
                        </label>
                    <?php } /* Termine les commandes du portrait. */ ?>
                </div>
                <div class="infos-fiche">
                    <?php if ($erreurEleve) { /* Vérifie si le traitement a signalé une erreur. */ ?>
                        <p role="alert" class="alerte-fiche" tabindex="-1" autofocus><?= h($erreurEleve) /* Affiche son explication dans l’alerte. */ ?></p>
                    <?php } /* Termine le message conditionnel. */ ?>
                    <?php if ($suppression) { /* Prépare la confirmation de suppression. */ ?>
                        <h2><?= h($fiche['PrenomEleve'] . ' ' . $fiche['NomEleve']) /* Rappelle l’identité avant suppression. */ ?></h2>
                        <p>Code élève · <strong><?= h($fiche['CodeEleve']) /* Rappelle le code unique. */ ?></strong></p>
                        <?php if ($protege) { /* Explique le blocage lié à l’historique. */ ?>
                            <p class="alerte-fiche"><strong>Suppression impossible</strong><br>Cet élève a déjà emprunté un livre. Sa fiche doit être conservée avec son historique.</p>
                        <?php } else { /* Propose la confirmation uniquement pour une fiche supprimable. */ ?>
                            <p class="alerte-fiche">Cette action supprimera définitivement la fiche de cet élève.</p>
                            <label><input type="checkbox" name="confirmation" value="oui" required> Je confirme la suppression de cette fiche.</label>
                        <?php } /* Termine la vérification de protection. */ ?>
                    <?php } else { /* Prépare les champs de saisie. */ ?>
                        <h2><?php icone_bureau('lecteur'); /* Identifie visuellement la section personnelle. */ ?>Informations de l’élève</h2>
                        <?php foreach (['PrenomEleve' => 'Prénom', 'NomEleve' => 'Nom', 'CodeEleve' => 'Code élève'] as $champ => $libelle) { /* Associe les trois colonnes aux libellés français. */ ?>
                            <label class="champ-fiche"><?= $libelle /* Affiche le libellé du champ courant. */ ?>
                                <input name="<?= $champ /* Utilise le nom attendu lors du traitement POST. */ ?>" maxlength="45" required autocomplete="off"
                                       value="<?= h($fiche[$champ]) ?>" placeholder="<?= h($libelle) /* Conserve la valeur saisie et indique le texte attendu. */ ?>">
                            </label>
                        <?php } /* Termine la création des champs. */ ?>
                        <small>Chaque élève doit avoir un code unique.</small>
                    <?php } /* Termine le choix du formulaire. */ ?>
                </div>
                <div class="actions-fiche">
                    <a href="<?= $ajout ? './' : '?id=' . $id ?>"><?= $protege ? 'Retour à la liste' : 'Annuler' /* Revient au tableau de bord ou à la liste sans enregistrer. */ ?></a>
                    <?php if ($protege) { /* Propose une consultation si la suppression est bloquée. */ ?>
                        <a class="action-fiche" href="?id=5&amp;el=<?= $el /* Ouvre l’historique de cet élève. */ ?>">Voir l’historique →</a>
                    <?php } else { /* Autorise la validation de la fiche. */ ?>
                        <button type="submit" class="action-fiche"><?= $suppression ? 'Supprimer la fiche' : ($ajout ? 'Ajouter l’élève' : 'Enregistrer les modifications') /* Adapte le bouton à l’action demandée. */ ?></button>
                    <?php } /* Termine les commandes de la fiche. */ ?>
                </div>
            </form>
        <?php } /* Termine le choix entre liste et formulaire. */ ?>
    </main>
</div>
