<?php
if (!isset($_SESSION['maitresse'])) {
    header('Location: index.php');
    exit;
}

$identite = $bdd->prepare('SELECT PrenomEleve, NomEleve FROM eleve WHERE IdELEVE = ?');
$identite->execute([$el]);
$eleve = $identite->fetch(PDO::FETCH_ASSOC);
if (!$eleve) {
    echo '<main id="contenu"><h1>Élève introuvable</h1></main>';
    return;
}

$nom = trim($eleve['PrenomEleve'] . ' ' . $eleve['NomEleve']);
$prefixe = preg_match('/^[aàâäeéèêëiîïoôöuùûüyœ]/iu', $nom) ? 'd’' : 'de ';
$requete = $bdd->prepare("
    SELECT l.TitreLivre, l.ImageLivre, p.DateDebut, p.DatePrevue, p.DateRetour,
           CASE WHEN p.DateRetour IS NOT NULL THEN 'rendu'
                WHEN p.DatePrevue < :jour THEN 'retard'
                ELSE 'cours' END AS statut
    FROM emprunt p JOIN livre l ON l.IdLIVRE = p.IdLIVRE
    WHERE p.IdELEVE = :eleve
    ORDER BY p.DateRetour IS NOT NULL, p.DateDebut DESC, p.IdEMPRUNT DESC
");
$requete->execute(['jour' => date('Y-m-d'), 'eleve' => $el]);
$prets = $requete->fetchAll(PDO::FETCH_ASSOC);
$mois = [];
foreach ($prets as $pret) {
    $cle = substr($pret['DateDebut'], 0, 7);
    $mois[$cle] = ucfirst(mois_fr(substr($cle, 5))) . ' ' . substr($cle, 0, 4);
}
krsort($mois);
$statuts = ['cours' => 'En cours', 'retard' => 'En retard', 'rendu' => 'Rendu'];
$totaux = array_count_values(array_column($prets, 'statut'));
$totaux[''] = count($prets);
?>
<div class="bureau historique historique-eleve">
    <main id="contenu">
        <h1>Historique des emprunts <?= h($prefixe . $nom) ?></h1>
        <section class="panneau" aria-label="Historique individuel">
            <div class="outils-emprunts">
                <div class="filtres-statut">
                    <?php foreach (['' => 'Tous', 'cours' => 'En cours', 'retard' => 'En retard', 'rendu' => 'Rendus'] as $code => $libelle) { ?>
                        <button type="button" data-statut="<?= $code ?>" aria-pressed="<?= $code === '' ? 'true' : 'false' ?>">
                            <?= $libelle ?> (<span><?= $totaux[$code] ?? 0 ?></span>)
                        </button>
                    <?php } ?>
                </div>
                <label><?php icone_bureau('calendrier'); ?>
                    <select class="periode" aria-label="Mois de l’emprunt">
                        <option value="">Toutes les périodes</option>
                        <?php foreach ($mois as $cle => $libelle) { ?>
                            <option value="<?= h($cle) ?>"><?= h($libelle) ?></option>
                        <?php } ?>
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
                        <?php foreach ($prets as $pret) {
                            $etat = $pret['statut'];
                        ?>
                            <tr data-statut="<?= $etat ?>" data-mois="<?= h(substr($pret['DateDebut'], 0, 7)) ?>">
                                <td><div class="livre-pret">
                                    <img loading="lazy" src="<?= h(racine() . chemin_image('livre', $pret['ImageLivre'])) ?>" alt="">
                                    <cite><?= h($pret['TitreLivre']) ?></cite>
                                </div></td>
                                <?php foreach (['DateDebut', 'DatePrevue', 'DateRetour'] as $colonne) { ?>
                                    <td><?= $pret[$colonne] ? h(implode('/', array_reverse(explode('-', $pret[$colonne])))) : '—' ?></td>
                                <?php } ?>
                                <td><span class="statut-pret <?= $etat ?>">
                                    <?php icone_bureau($etat === 'rendu' ? 'disponible' : 'heure'); ?>
                                    <?= $statuts[$etat] ?>
                                </span></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <p class="aucun-emprunt" role="status" <?= $prets ? 'hidden' : '' ?>>
                <?= $prets ? 'Aucun emprunt ne correspond à ces critères.' : 'Cet élève n’a encore emprunté aucun livre.' ?>
            </p>
        </section>
    </main>
</div>
