<?php
if (!isset($_SESSION['maitresse'])) { /* Refuse l’accès sans session de maîtresse. */
    header('Location: index.php'); /* Renvoie vers l’entrée de l’espace maîtresse. */
    exit; /* Arrête le script avant tout accès aux données. */
} /* Termine le contrôle de session. */

$requete = $bdd->prepare( /* Prépare la liste des prêts ouverts avec emprunteur et échéance. */ "
    SELECT e.PrenomEleve, e.NomEleve, e.ImageEleve, l.TitreLivre, p.DatePrevue,
           p.DatePrevue < :aujourdhui AS enRetard
    FROM emprunt p
    JOIN eleve e ON e.IdELEVE = p.IdELEVE
    JOIN livre l ON l.IdLIVRE = p.IdLIVRE
    WHERE p.DateRetour IS NULL
    ORDER BY p.DatePrevue, e.NomEleve, e.PrenomEleve, p.IdEMPRUNT
"); /* Termine la requête classée par échéance. */
$requete->execute(['aujourdhui' => date('Y-m-d')]); /* Transmet la date utilisée pour reconnaître les retards. */
$emprunts = $requete->fetchAll(PDO::FETCH_ASSOC); /* Charge tous les prêts pour la recherche et les compteurs. */
$limiteApercu = 5; /* Limite seulement l’aperçu à cinq lignes. */

$indicateurs = [ /* Regroupe icône, libellé et total pour chaque indicateur. */
    ['groupe', 'Élèves', (int) $bdd->query('SELECT COUNT(*) FROM eleve')->fetchColumn()], /* Compte les élèves inscrits. */
    ['livre', 'Livres', (int) $bdd->query('SELECT COUNT(*) FROM livre')->fetchColumn()], /* Compte les exemplaires du catalogue. */
    ['pile', 'Emprunts en cours', count($emprunts)], /* Compte les prêts non rendus. */
    ['heure', 'Retards', array_sum(array_column($emprunts, 'enRetard'))], /* Additionne les prêts dont la date limite est dépassée. */
]; /* Termine la liste des indicateurs. */
?>
<div class="bureau">
    <main id="contenu">
        <h1>Espace de la maîtresse</h1>
        <?php afficher_message(); /* Affiche le résultat de la dernière opération de gestion. */ ?>
        <dl class="indicateurs">
            <?php foreach ($indicateurs as [$icone, $libelle, $nombre]) { /* Décompose chaque indicateur en trois valeurs. */ ?>
                <div class="indicateur panneau">
                    <dt><?php icone_bureau($icone); ?><?= h($libelle) /* Associe son pictogramme à son nom. */ ?></dt>
                    <dd><?= $nombre /* Affiche la valeur calculée. */ ?></dd>
                </div>
            <?php } /* Termine la rangée de compteurs. */ ?>
        </dl>
        <div class="bureau-grille">
            <section class="panneau apercu-emprunts" data-limite="<?= $limiteApercu /* Communique la limite de l’aperçu au filtre JavaScript. */ ?>">
                <h2><?php icone_bureau('livre'); /* Identifie le panneau des prêts en cours. */ ?>Emprunts en cours</h2>
                <div class="outils-emprunts">
                    <label><?php icone_bureau('recherche'); /* Illustre la recherche par livre ou élève. */ ?>
                        <input type="search" aria-label="Rechercher un élève ou un livre" placeholder="Rechercher">
                    </label>
                    <button type="button" data-filtre="tous" aria-pressed="true">Tous</button>
                    <button type="button" data-filtre="retard" aria-pressed="false">En retard</button>
                </div>
                <table aria-label="Emprunts en cours">
                    <thead><tr><th>Élève</th><th>Livre</th><th>Retour prévu</th></tr></thead>
                    <tbody>
                        <?php foreach ($emprunts as $index => $emprunt) { /* Parcourt les prêts en conservant leur position. */
                            $photo = racine() . chemin_image('eleve', $emprunt['ImageEleve']); /* Construit le chemin de la photo du lecteur. */
                            $nom = $emprunt['PrenomEleve'] . ' ' . $emprunt['NomEleve']; /* Assemble le prénom et le nom. */
                            $datePrevue = $emprunt['DatePrevue']; /* Retient la date prévue pour cette ligne. */
                        ?>
                            <tr<?= $index >= $limiteApercu ? ' hidden' : '' /* Masque au départ les lignes au-delà du cinquième prêt. */ ?>>
                                <td><div class="emprunteur"><img src="<?= h($photo) ?>" alt=""><?= h($nom) /* Présente le portrait et le nom du lecteur. */ ?></div></td>
                                <td><cite><?= h($emprunt['TitreLivre']) /* Affiche le titre du livre. */ ?></cite></td>
                                <td><time datetime="<?= h($datePrevue) ?>"<?= $emprunt['enRetard'] ? ' class="en-retard" title="En retard"' : '' ?>><?= h(date_fr($datePrevue)) /* Formate la date et signale les retards au filtre et au lecteur. */ ?></time></td>
                            </tr>
                        <?php } /* Termine les lignes de l’aperçu. */ ?>
                    </tbody>
                </table>
                <p class="aucun-emprunt" role="status" <?= $emprunts ? 'hidden' : '' /* Cache le message lorsque la liste contient des prêts. */ ?>>
                    <?= $emprunts ? 'Aucun emprunt ne correspond à ces critères.' : 'Aucun emprunt en cours.' /* Distingue une recherche vide de l’absence de prêts. */ ?>
                </p>
                <a href="?id=5" class="voir-emprunts">
                    <span>Voir tous les emprunts</span> <span aria-hidden="true">→</span>
                </a>
            </section>
            <section class="panneau consultations">
                <h2><?php icone_bureau('pile'); /* Identifie les liens de consultation. */ ?>Consulter</h2>
                <a href="?id=1"><?php icone_bureau('pile'); /* Illustre le lien vers les prêts de la classe. */ ?>Liste des livres empruntés par la classe</a>
                <a href="?id=2"><?php icone_bureau('enfant'); /* Identifie la consultation par élève. */ ?>Liste des livres empruntés par un élève</a>
                <a href="?id=3"><?php icone_bureau('livre'); /* Identifie l’historique d’un livre. */ ?>Liste des élèves qui ont emprunté un livre</a>
                <a href="?id=4"><?php icone_bureau('pile'); /* Illustre le lien vers le catalogue complet. */ ?>Tous les livres</a>
            </section>
            <section class="panneau gestion-bureau">
                <h2><?php icone_bureau('gestion'); /* Identifie les commandes de gestion. */ ?>Gestion</h2>
                <div>
                    <h3><?php icone_bureau('eleves'); /* Repère les actions concernant les élèves. */ ?>Élèves</h3>
                    <a href="?id=10" class="actif">Ajouter</a>
                    <a href="?id=14">Modifier</a>
                    <a href="?id=11">Supprimer</a>
                </div>
                <div>
                    <h3><?php icone_bureau('livre'); /* Repère les actions concernant les livres. */ ?>Livres</h3>
                    <a href="?id=12" class="actif">Ajouter</a>
                    <a href="?id=15">Modifier</a>
                    <a href="?id=13">Retirer</a>
                </div>
            </section>
        </div>
    </main>
</div>
