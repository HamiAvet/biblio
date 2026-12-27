<?php
if (!isset($_SESSION['maitresse'])) { /* Refuse l’accès sans session de maîtresse. */
    header('Location: index.php'); /* Renvoie vers l’entrée de l’espace maîtresse. */
    exit; /* Arrête le script avant tout accès aux données. */
} /* Termine le contrôle de session. */
?>
<div class="bureau gestion-fiches gestion-livres <?= $retrait ? 'suppression' : ($ajout ? 'ajout' : 'modification') /* Choisit la couleur de la fiche selon l’action. */ ?>">
    <main id="contenu">
        <h1><?= h($titre) /* Affiche le titre de la page. */ ?></h1>
        <?php afficher_message(); /* Affiche le message conservé après redirection. */ ?>
        <?php if (!$ajout && !$li) { /* Demande un exemplaire avant modification ou retrait. */ ?>
            <section class="panneau choix-fiche" data-unite="livre">
                <div class="outils-emprunts">
                    <h2><?php icone_bureau('livre'); /* Identifie la liste de livres. */ ?>Choisir un livre</h2>
                    <label><?php icone_bureau('recherche'); /* Affiche la loupe du filtre. */ ?>
                        <input type="search" aria-label="Rechercher un livre" placeholder="Rechercher un titre ou un numéro">
                    </label>
                    <strong role="status"><?= count($livres) /* Initialise le compteur de livres. */ ?> livres</strong>
                </div>
                <div class="cartes-fiches">
                    <?php foreach ($livres as $livre) { /* Parcourt les exemplaires du catalogue. */
                        $enPret = $livre['pret'] || $livre['CdEtat'] == 2; /* Vérifie le prêt actif et le code d’état. */
                        $etat = $enPret ? 'cours' : ($livre['CdEtat'] == 3 ? 'indisponible' : 'disponible'); /* Distingue un prêt, un retrait et un livre disponible. */
                    ?>
                        <a href="?id=<?= $id ?>&amp;li=<?= (int) $livre['IdLIVRE'] /* Conserve l’action et ouvre l’exemplaire choisi. */ ?>">
                            <img src="<?= h(racine() . chemin_image('livre', $livre['ImageLivre'])) /* Charge sa couverture à la demande. */ ?>" alt="" loading="lazy">
                            <span>
                                <b><?= h($livre['TitreLivre']) /* Affiche le titre protégé. */ ?></b>
                                <small>N° <?= (int) $livre['IdLIVRE'] /* Distingue les exemplaires portant le même titre. */ ?></small>
                                <span class="statut-pret <?= $etat ?>"><?= $enPret ? 'Emprunté' : ucfirst($etat) /* Applique le style et le texte du statut. */ ?></span>
                            </span>
                            <?php if ($retrait && $etat !== 'disponible') { /* Signale les livres qui ne peuvent pas être retirés. */ ?>
                                <img class="verrou-fiche" src="../images/lock.png" alt="Retrait impossible">
                            <?php } else { /* Affiche la flèche d’accès à la fiche. */ ?>
                                <span aria-hidden="true">→</span>
                            <?php } /* Termine le choix de l’indicateur. */ ?>
                        </a>
                    <?php } /* Termine les cartes du catalogue. */ ?>
                </div>
                <p class="aucun-emprunt" <?= $livres ? 'hidden' : '' /* Cache le message si des livres existent. */ ?>>Aucun livre trouvé.</p>
            </section>
        <?php } else { /* Prépare une fiche individuelle. */
            $bloque = $retrait && ($emprunte || $indisponible); /* Bloque un retrait si le livre est emprunté ou indisponible. */
        ?>
            <form class="panneau formulaire-fiche" method="post" enctype="multipart/form-data">
                <input type="hidden" name="jeton" value="<?= h($_SESSION['jetonLivres']) /* Fournit le jeton de contrôle de la session. */ ?>">
                <input type="hidden" name="fiche" value="<?= $id ?>-<?= $li /* Lie la soumission à l’action et au livre. */ ?>">
                <div class="image-fiche">
                    <img id="portrait" src="<?= h(racine() . chemin_image('livre', $fiche['ImageLivre'])) /* Affiche la couverture ou son image de remplacement. */ ?>"
                         data-vide="<?= h(racine() . chemin_image('livre', null)) /* Fournit l’image de remplacement à l’aperçu. */ ?>" alt="Couverture du livre">
                    <?php if (!$retrait) { /* Réserve l’import à l’ajout et la modification. */ ?>
                        <label class="import-photo">
                            <?= $fiche['ImageLivre'] ? 'Changer la couverture' : 'Choisir une couverture' /* Adapte le bouton à la couverture existante. */ ?>
                            <input type="file" name="photo" accept="image/jpeg,image/png">
                        </label>
                        <small>Couverture facultative<br>JPEG ou PNG · 2 Mo max.</small>
                        <label class="retirer-photo" <?= $fiche['ImageLivre'] ? '' : 'hidden' /* Propose le retrait uniquement si une image existe. */ ?>>
                            <input type="checkbox" name="retirerPhoto" value="1"> Retirer la couverture
                        </label>
                    <?php } /* Termine les commandes de couverture. */ ?>
                </div>
                <div class="infos-fiche">
                    <?php if ($erreurLivre) { /* Détecte une erreur de validation. */ ?>
                        <p role="alert" class="alerte-fiche" tabindex="-1" autofocus><?= h($erreurLivre) /* Explique l’erreur en protégeant le texte. */ ?></p>
                    <?php } /* Termine l’alerte. */ ?>
                    <?php if ($retrait) { /* Affiche les informations de retrait. */ ?>
                        <h2><?= h($fiche['TitreLivre']) /* Rappelle le titre concerné. */ ?></h2>
                        <p>Exemplaire n° <?= $li /* Précise le numéro d’exemplaire. */ ?></p>
                        <?php if ($emprunte) { /* Demande le retour du livre avant le retrait. */ ?>
                            <p class="alerte-fiche"><strong>Livre emprunté</strong><br>Il faut enregistrer son retour avant de le retirer.</p>
                        <?php } elseif ($indisponible) { /* Signale un livre déjà retiré. */ ?>
                            <p class="alerte-fiche">Ce livre est déjà indisponible. Vous pouvez le remettre en circulation depuis sa fiche.</p>
                        <?php } else { /* Permet la confirmation du retrait. */ ?>
                            <p class="alerte-fiche">Les élèves ne pourront plus emprunter ce livre. Sa fiche et son historique resteront accessibles.</p>
                            <label><input type="checkbox" name="confirmation" value="oui" required> Je confirme le retrait de cet exemplaire.</label>
                        <?php } /* Termine le contrôle de disponibilité. */ ?>
                    <?php } else { /* Prépare l’ajout ou la modification. */ ?>
                        <h2><?php icone_bureau('livre'); /* Illustre les informations du livre. */ ?>Informations du livre</h2>
                        <label class="champ-fiche">Titre du livre
                            <input name="titre" maxlength="150" required value="<?= h($fiche['TitreLivre']) /* Préremplit le titre avec la valeur connue. */ ?>" placeholder="Saisir le titre">
                        </label>
                        <?php if ($ajout) { /* Indique le statut initial du nouveau livre. */ ?>
                            <p class="aide-fiche">Le nouvel exemplaire sera disponible dès son enregistrement.</p>
                        <?php } else { /* Détaille l’état de l’exemplaire existant. */ ?>
                            <p>Exemplaire n° <?= $li ?> · <strong><?= $emprunte ? 'Emprunté' : ($indisponible ? 'Indisponible' : 'Disponible') /* Affiche son numéro et sa disponibilité. */ ?></strong></p>
                            <?php if ($indisponible && !$emprunte) { /* Permet de réactiver un exemplaire retiré sans prêt actif. */ ?>
                                <label><input type="checkbox" name="reactiver" value="1"> Remettre ce livre en circulation</label>
                            <?php } /* Termine l’option de remise en circulation. */ ?>
                        <?php } /* Termine les informations d’état. */ ?>
                    <?php } /* Termine les champs de la fiche. */ ?>
                </div>
                <div class="actions-fiche">
                    <a href="<?= $ajout ? './' : '?id=' . $id ?>"><?= $bloque ? 'Retour à la liste' : 'Annuler' /* Revient à la liste ou à l’accueil sans sauvegarder. */ ?></a>
                    <?php if ($bloque) { /* Cherche une action possible malgré le blocage. */ ?>
                        <a class="action-fiche" href="?id=<?= $emprunte ? 3 : 15 ?>&amp;li=<?= $li ?>"><?= $emprunte ? 'Voir les emprunts' : 'Modifier la fiche' /* Ouvre les emprunts ou la fiche à modifier selon l’état. */ ?> →</a>
                    <?php } else { /* Autorise l’envoi du formulaire. */ ?>
                        <button type="submit" class="action-fiche"><?= $retrait ? 'Retirer le livre' : ($ajout ? 'Ajouter le livre' : 'Enregistrer les modifications') /* Nomme le bouton selon l’opération. */ ?></button>
                    <?php } /* Termine la zone d’actions. */ ?>
                </div>
            </form>
        <?php } /* Termine le rendu de la fiche ou du catalogue. */ ?>
    </main>
</div>
