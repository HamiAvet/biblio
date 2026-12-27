<?php
if (!isset($_SESSION['maitresse'])) { /* Refuse l’accès sans session de maîtresse. */
    header('Location: index.php'); /* Renvoie vers l’entrée de l’espace maîtresse. */
    exit; /* Arrête le script avant tout accès aux données. */
} /* Termine le contrôle de session. */

$identite = $bdd->prepare('SELECT PrenomEleve, NomEleve FROM eleve WHERE IdELEVE = ?'); /* Prépare la lecture du nom et du prénom. */
$identite->execute([$el]); /* Cible l’identifiant fourni par la fiche. */
$eleve = $identite->fetch(PDO::FETCH_ASSOC); /* Lit l’identité du lecteur. */
if (!$eleve) { /* Détecte un identifiant sans élève associé. */
    echo '<main id="contenu"><h1>Élève introuvable</h1></main>'; /* Informe que l’élève est introuvable. */
    return; /* Évite la recherche d’un historique sans élève. */
} /* Termine la vérification d’identité. */

$nom = trim($eleve['PrenomEleve'] . ' ' . $eleve['NomEleve']); /* Assemble le prénom et le nom sans espace extérieur. */
$prefixe = preg_match('/^[aàâäeéèêëiîïoôöuùûüyœ]/iu', $nom) ? 'd’' : 'de '; /* Adapte la préposition devant une voyelle. */
$requete = $bdd->prepare( /* Recherche tous les prêts de ce lecteur avec leur statut. */ "
    SELECT l.TitreLivre, l.ImageLivre, p.DateDebut, p.DatePrevue, p.DateRetour,
           CASE WHEN p.DateRetour IS NOT NULL THEN 'rendu'
                WHEN p.DatePrevue < :jour THEN 'retard'
                ELSE 'cours' END AS statut
    FROM emprunt p JOIN livre l ON l.IdLIVRE = p.IdLIVRE
    WHERE p.IdELEVE = :eleve
    ORDER BY p.DateRetour IS NOT NULL, p.DateDebut DESC, p.IdEMPRUNT DESC
"); /* Termine le classement des prêts ouverts puis rendus. */
$requete->execute(['jour' => date('Y-m-d'), 'eleve' => $el]); /* Fournit le jour de référence et le numéro d’élève. */
$prets = $requete->fetchAll(PDO::FETCH_ASSOC); /* Récupère les résultats par nom de colonne. */
$mois = []; /* Prépare la liste des mois. */
foreach ($prets as $pret) { /* Examine chaque prêt pour établir les périodes. */
    $cle = substr($pret['DateDebut'], 0, 7); /* Extrait l’année et le mois du début du prêt. */
    $mois[$cle] = ucfirst(mois_fr(substr($cle, 5))) . ' ' . substr($cle, 0, 4); /* Associe un libellé français à chaque mois distinct. */
} /* Termine le recensement des périodes. */
krsort($mois); /* Trie les mois du plus récent au plus ancien. */
$statuts = ['cours' => 'En cours', 'retard' => 'En retard', 'rendu' => 'Rendu']; /* Définit les libellés de statut. */
$totaux = array_count_values(array_column($prets, 'statut')); /* Compte les emprunts par statut. */
$totaux[''] = count($prets); /* Calcule le total toutes catégories confondues. */
?>
<div class="bureau historique historique-eleve">
    <main id="contenu">
        <h1>Historique des emprunts <?= h($prefixe . $nom) /* Personnalise le titre avec le nom du lecteur. */ ?></h1>
        <section class="panneau" aria-label="Historique individuel">
            <div class="outils-emprunts">
                <div class="filtres-statut">
                    <?php foreach (['' => 'Tous', 'cours' => 'En cours', 'retard' => 'En retard', 'rendu' => 'Rendus'] as $code => $libelle) { /* Prépare les quatre filtres disponibles. */ ?>
                        <button type="button" data-statut="<?= $code ?>" aria-pressed="<?= $code === '' ? 'true' : 'false' /* Associe chaque bouton à son statut et active Tous. */ ?>">
                            <?= $libelle ?> (<span><?= $totaux[$code] ?? 0 /* Affiche son libellé et son compteur initial. */ ?></span>)
                        </button>
                    <?php } /* Termine les boutons de filtrage. */ ?>
                </div>
                <label><?php icone_bureau('calendrier'); /* Affiche le calendrier des périodes. */ ?>
                    <select class="periode" aria-label="Mois de l’emprunt">
                        <option value="">Toutes les périodes</option>
                        <?php foreach ($mois as $cle => $libelle) { /* Parcourt les mois de prêt. */ ?>
                            <option value="<?= h($cle) ?>"><?= h($libelle) /* Associe la valeur technique au mois affiché. */ ?></option>
                        <?php } /* Termine les options de période. */ ?>
                    </select>
                </label>
            </div>
            <div class="liste-prets" tabindex="0" role="region" aria-label="Livres empruntés">
                <table>
                    <thead><tr>
                        <th scope="col">Livre</th>
                        <th scope="col">Emprunté le</th>
                        <th scope="col">Retour prévu</th>
                        <th scope="col">Rendu le</th>
                        <th scope="col">Statut</th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($prets as $pret) { /* Affiche une ligne par prêt de cet élève. */
                            $etat = $pret['statut']; /* Lit le statut calculé par la requête. */
                        ?>
                            <tr data-statut="<?= $etat ?>" data-mois="<?= h(substr($pret['DateDebut'], 0, 7)) /* Expose le statut et le mois aux filtres JavaScript. */ ?>">
                                <td><div class="livre-pret">
                                    <img loading="lazy" src="<?= h(racine() . chemin_image('livre', $pret['ImageLivre'])) /* Affiche la couverture à la demande. */ ?>" alt="">
                                    <cite><?= h($pret['TitreLivre']) /* Inscrit le titre du livre. */ ?></cite>
                                </div></td>
                                <?php foreach (['DateDebut', 'DatePrevue', 'DateRetour'] as $colonne) { /* Parcourt les dates de début, d’échéance et de retour. */ ?>
                                    <td><?= $pret[$colonne] ? h(implode('/', array_reverse(explode('-', $pret[$colonne])))) : '—' /* Convertit la date en français ou indique un retour encore absent. */ ?></td>
                                <?php } /* Termine les dates de la ligne. */ ?>
                                <td><span class="statut-pret <?= $etat /* Applique le style du statut. */ ?>">
                                    <?php icone_bureau($etat === 'rendu' ? 'disponible' : 'heure'); /* Utilise une coche pour un retour et une horloge sinon. */ ?>
                                    <?= $statuts[$etat] /* Affiche le statut correspondant. */ ?>
                                </span></td>
                            </tr>
                        <?php } /* Termine l’historique du lecteur. */ ?>
                    </tbody>
                </table>
            </div>
            <p class="aucun-emprunt" role="status" <?= $prets ? 'hidden' : '' /* Masque le message vide si des prêts existent. */ ?>>
                <?= $prets ? 'Aucun emprunt ne correspond à ces critères.' : 'Cet élève n’a encore emprunté aucun livre.' /* Distingue une recherche vide d’un historique vierge. */ ?>
            </p>
        </section>
    </main>
</div>
