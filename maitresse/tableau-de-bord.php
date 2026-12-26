<?php
if (!isset($_SESSION['maitresse'])) {
    header('Location: index.php');
    exit;
}

$requete = $bdd->prepare("
    SELECT e.PrenomEleve, e.NomEleve, e.ImageEleve, l.TitreLivre, p.DatePrevue,
           p.DatePrevue < :aujourdhui AS enRetard
    FROM emprunt p
    JOIN eleve e ON e.IdELEVE = p.IdELEVE
    JOIN livre l ON l.IdLIVRE = p.IdLIVRE
    WHERE p.DateRetour IS NULL
    ORDER BY p.DatePrevue, e.NomEleve, e.PrenomEleve, p.IdEMPRUNT
");
$requete->execute(['aujourdhui' => date('Y-m-d')]);
$emprunts = $requete->fetchAll(PDO::FETCH_ASSOC);
$limiteApercu = 5;

$indicateurs = [
    ['groupe', 'Élèves', (int) $bdd->query('SELECT COUNT(*) FROM eleve')->fetchColumn()],
    ['livre', 'Livres', (int) $bdd->query('SELECT COUNT(*) FROM livre')->fetchColumn()],
    ['pile', 'Emprunts en cours', count($emprunts)],
    ['heure', 'Retards', array_sum(array_column($emprunts, 'enRetard'))],
];
$consultations = [
    'pile' => 'Liste des livres empruntés par la classe',
    'enfant' => 'Liste des livres empruntés par un élève',
    'livre' => 'Liste des élèves qui ont emprunté un livre',
    'ecole' => 'Liste des livres qui ne sont pas à l’école',
];
function icone_bureau(string $nom): void
{
    echo '<svg aria-hidden="true"><use href="../images/tableau-de-bord.svg#' . h($nom) . '"/></svg>';
}
?>
<div class="bureau">
    <main id="contenu">
        <h1>Espace de la maîtresse</h1>
        <dl class="indicateurs">
            <?php foreach ($indicateurs as [$icone, $libelle, $nombre]) { ?>
                <div class="indicateur panneau">
                    <dt><?php icone_bureau($icone); ?><?= h($libelle) ?></dt>
                    <dd><?= $nombre ?></dd>
                </div>
            <?php } ?>
        </dl>
        <div class="bureau-grille">
            <section class="panneau apercu-emprunts" data-limite="<?= $limiteApercu ?>">
                <h2><?php icone_bureau('livre'); ?>Emprunts en cours</h2>
                <div class="outils-emprunts">
                    <label><?php icone_bureau('recherche'); ?>
                        <input type="search" aria-label="Rechercher un élève ou un livre" placeholder="Rechercher">
                    </label>
                    <button type="button" data-filtre="tous" aria-pressed="true">Tous</button>
                    <button type="button" data-filtre="retard" aria-pressed="false">En retard</button>
                </div>
                <table aria-label="Emprunts en cours">
                    <thead><tr><th>Élève</th><th>Livre</th><th>Retour prévu</th></tr></thead>
                    <tbody>
                        <?php foreach ($emprunts as $index => $emprunt) {
                            $photo = racine() . chemin_image('eleve', $emprunt['ImageEleve']);
                            $nom = $emprunt['PrenomEleve'] . ' ' . $emprunt['NomEleve'];
                            $datePrevue = $emprunt['DatePrevue'];
                        ?>
                            <tr<?= $index >= $limiteApercu ? ' hidden' : '' ?>>
                                <td><div class="emprunteur"><img src="<?= h($photo) ?>" alt=""><?= h($nom) ?></div></td>
                                <td><cite><?= h($emprunt['TitreLivre']) ?></cite></td>
                                <td><time datetime="<?= h($datePrevue) ?>"<?= $emprunt['enRetard'] ? ' class="en-retard" title="En retard"' : '' ?>><?= h(date_fr($datePrevue)) ?></time></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
                <p class="aucun-emprunt" role="status" <?= $emprunts ? 'hidden' : '' ?>>
                    <?= $emprunts ? 'Aucun emprunt ne correspond à ces critères.' : 'Aucun emprunt en cours.' ?>
                </p>
                <button type="button" class="voir-emprunts">
                    <span>Voir tous les emprunts</span> <span aria-hidden="true">→</span>
                </button>
            </section>
            <section class="panneau consultations">
                <h2><?php icone_bureau('pile'); ?>Consulter</h2>
                <?php foreach ($consultations as $icone => $texte) { ?>
                    <button type="button"><?php icone_bureau($icone); ?><?= h($texte) ?></button>
                <?php } ?>
            </section>
            <section class="panneau gestion-bureau">
                <h2><?php icone_bureau('gestion'); ?>Gestion</h2>
                <?php foreach ([['eleves', 'Élèves', 'Supprimer'], ['livre', 'Livres', 'Retirer']] as [$icone, $type, $action]) { ?>
                    <div>
                        <h3><?php icone_bureau($icone); ?><?= h($type) ?></h3>
                        <button type="button" class="actif">Ajouter</button>
                        <button type="button">Modifier</button>
                        <button type="button"><?= h($action) ?></button>
                    </div>
                <?php } ?>
            </section>
        </div>
    </main>
</div>
