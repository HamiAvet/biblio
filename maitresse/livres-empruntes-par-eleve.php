<?php
if (!isset($_SESSION['maitresse'])) { /* Refuse l’accès sans session de maîtresse. */
    header('Location: index.php'); /* Renvoie vers l’entrée de l’espace maîtresse. */
    exit; /* Arrête le script avant tout accès aux données. */
} /* Termine le contrôle de session. */

$eleves = $bdd->query( /* Charge les élèves en indiquant ceux qui ont un prêt ouvert. */ "
    SELECT e.IdELEVE, e.PrenomEleve, e.NomEleve, e.ImageEleve,
           EXISTS (SELECT 1 FROM emprunt p WHERE p.IdELEVE = e.IdELEVE AND p.DateRetour IS NULL) AS aDesPrets
    FROM eleve e
    ORDER BY e.PrenomEleve, e.NomEleve, e.IdELEVE
")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC); /* Indexe la liste par numéro d’élève. */

// À l'ouverture, privilégier le premier élève ayant un emprunt en cours.
if (!$el && $eleves) { /* Cherche un choix initial si aucun identifiant n’est fourni. */
    $el = array_key_first(array_filter($eleves, fn($eleve) => $eleve['aDesPrets'])) ?? array_key_first($eleves); /* Privilégie le premier emprunteur actif ou le premier inscrit. */
} /* Termine la sélection automatique. */
$selection = $eleves[$el] ?? null; /* Retrouve la fiche demandée ou constate son absence. */
$prets = []; /* Initialise la liste des prêts. */
if ($selection) { /* Vérifie l’existence du lecteur avant la requête. */
    $requete = $bdd->prepare( /* Recherche les livres encore détenus par cet élève. */ "
        SELECT l.TitreLivre, l.ImageLivre, p.DateDebut, p.DatePrevue,
               p.DatePrevue < :jour AS enRetard
        FROM emprunt p JOIN livre l ON l.IdLIVRE = p.IdLIVRE
        WHERE p.IdELEVE = :eleve AND p.DateRetour IS NULL
        ORDER BY p.DatePrevue, p.IdEMPRUNT
    "); /* Termine la requête par ordre d’échéance. */
    $requete->execute(['jour' => date('Y-m-d'), 'eleve' => $el]); /* Fournit le jour de référence et le numéro d’élève. */
    $prets = $requete->fetchAll(PDO::FETCH_ASSOC); /* Récupère les prêts actifs. */
} /* Termine la lecture des prêts. */
$nombre = count($prets); /* Compte les livres à rendre. */
$retards = array_sum(array_column($prets, 'enRetard')); /* Additionne les retards de l’élève. */
?>
<div class="bureau historique prets-eleve">
    <main id="contenu">
        <h1><?= h($titre) /* Affiche le titre de la page. */ ?></h1>
        <section class="panneau" aria-label="Emprunts de l’élève">
            <?php if (!$selection) { /* Détecte l’absence de fiche. */ ?>
                <p class="aucun-emprunt"><?= $eleves ? 'Élève introuvable.' : 'Aucun élève inscrit.' /* Distingue une classe vide d’un identifiant inconnu. */ ?></p>
            <?php } else { /* Affiche les informations du lecteur choisi. */ ?>
                <form method="get" class="choix-livre">
                    <input type="hidden" name="id" value="2">
                    <label for="eleve-consulte">Choisir un élève</label>
                    <div class="selecteur-livre">
                        <img src="<?= h(racine() . chemin_image('eleve', $selection['ImageEleve'])) /* Affiche la photo de l’élève sélectionné. */ ?>" alt="">
                        <select id="eleve-consulte" name="el">
                            <?php foreach ($eleves as $numero => $eleve) { /* Construit les choix de la liste des élèves. */ ?>
                                <option value="<?= (int) $numero ?>"<?= $numero == $el ? ' selected' : '' /* Attribue le numéro et maintient la sélection courante. */ ?>>
                                    <?= h($eleve['PrenomEleve'] . ' ' . $eleve['NomEleve']) /* Affiche le prénom puis le nom. */ ?>
                                </option>
                            <?php } /* Termine le sélecteur. */ ?>
                        </select>
                    </div>
                    <noscript><button type="submit">Afficher</button></noscript>
                    <strong><?= $nombre ?> <?= $nombre > 1 ? 'livres empruntés' : 'livre emprunté' /* Accorde le nombre de livres non rendus. */ ?></strong>
                    <strong><?= $retards /* Indique combien de prêts dépassent leur échéance. */ ?> en retard</strong>
                </form>
                <?php if ($prets) { /* Réserve le tableau aux élèves ayant des prêts. */ ?>
                    <div class="liste-prets" tabindex="0" role="region" aria-label="Livres à rendre">
                        <table>
                            <thead><tr>
                                <th scope="col">Livre</th>
                                <th scope="col">Emprunté le</th>
                                <th scope="col">Retour prévu</th>
                                <th scope="col">Statut</th>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($prets as $pret) { /* Affiche une ligne par livre à rendre. */ ?>
                                    <tr>
                                        <td><div class="livre-pret">
                                            <img src="<?= h(racine() . chemin_image('livre', $pret['ImageLivre'])) /* Charge la couverture correspondante. */ ?>" alt="">
                                            <cite><?= h($pret['TitreLivre']) /* Inscrit le titre du livre. */ ?></cite>
                                        </div></td>
                                        <?php foreach (['DateDebut', 'DatePrevue'] as $colonne) { /* Parcourt la date du prêt et sa date limite. */ ?>
                                            <td><time datetime="<?= h($pret[$colonne]) ?>"><?= h(implode('/', array_reverse(explode('-', $pret[$colonne])))) /* Présente la date en français en conservant la valeur ISO. */ ?></time></td>
                                        <?php } /* Termine les colonnes de dates. */ ?>
                                        <td><span class="statut-pret <?= $pret['enRetard'] ? 'retard' : 'cours' /* Choisit la couleur du statut. */ ?>">
                                            <?php icone_bureau('heure'); /* Insère l’horloge. */ ?>
                                            <?= $pret['enRetard'] ? 'En retard' : 'En cours' /* Indique le retard ou le prêt en cours. */ ?>
                                        </span></td>
                                    </tr>
                                <?php } /* Termine la liste des emprunts. */ ?>
                            </tbody>
                        </table>
                    </div>
                <?php } else { /* Présente le message sans livre à rendre. */ ?>
                    <p class="aucun-emprunt">Cet élève n’a aucun livre à rendre.</p>
                <?php } /* Termine l’affichage des prêts actifs. */ ?>
                <a class="voir-emprunts" href="?id=5&amp;el=<?= (int) $el /* Ouvre l’historique complet de cet élève. */ ?>">
                    <?php icone_bureau('historique'); /* Illustre le lien vers les emprunts passés. */ ?> Voir l’historique de cet élève <span aria-hidden="true">→</span>
                </a>
            <?php } /* Termine la fiche du lecteur. */ ?>
        </section>
    </main>
</div>
