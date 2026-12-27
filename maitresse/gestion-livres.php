<?php
if (!isset($_SESSION['maitresse'])) {
    header('Location: index.php');
    exit;
}

$ajout = $id === 12;
$retrait = $id === 13;
$erreurLivre = '';
$_SESSION['jetonLivres'] ??= bin2hex(random_bytes(32));

if ($ajout) {
    $li = 0;
    $fiche = ['TitreLivre' => '', 'ImageLivre' => null, 'CdEtat' => 1, 'pret' => 0];
} else {
    $sql = "SELECT l.IdLIVRE, l.TitreLivre, l.ImageLivre, l.CdEtat,
                   EXISTS (SELECT 1 FROM emprunt p WHERE p.IdLIVRE = l.IdLIVRE AND p.DateRetour IS NULL) AS pret
            FROM livre l";
    if (!$li) {
        $livres = $bdd->query($sql . ' ORDER BY l.TitreLivre, l.IdLIVRE')->fetchAll(PDO::FETCH_ASSOC);
        return;
    }
    $requete = $bdd->prepare($sql . ' WHERE l.IdLIVRE = ?');
    $requete->execute([$li]);
    $fiche = $requete->fetch(PDO::FETCH_ASSOC);
    if (!$fiche) rediriger('?id=' . $id, 'erreur', 'Ce livre ne figure plus dans le catalogue.');
}

$emprunte = $fiche['pret'] || $fiche['CdEtat'] == 2;
$indisponible = $fiche['CdEtat'] == 3;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

if (!is_string($_POST['jeton'] ?? null) || !hash_equals($_SESSION['jetonLivres'], $_POST['jeton'])
    || ($_POST['fiche'] ?? '') !== "$id-$li") {
    $erreurLivre = 'Le formulaire a expiré. Vérifiez la fiche avant de réessayer.';
    return;
}

if ($retrait) {
    if ($emprunte || $indisponible) return;
    if (($_POST['confirmation'] ?? '') !== 'oui') {
        $erreurLivre = 'Confirmez le retrait du livre en cochant la case.';
        return;
    }
    $requete = $bdd->prepare('UPDATE livre SET CdEtat = 3 WHERE IdLIVRE = ? AND CdEtat = 1
        AND NOT EXISTS (SELECT 1 FROM emprunt WHERE IdLIVRE = ? AND DateRetour IS NULL)');
    $requete->execute([$li, $li]);
    if (!$requete->rowCount()) {
        rediriger('?id=13', 'erreur', 'Le livre n’est plus disponible. Aucun retrait effectué.');
    }
    rediriger('index.php', 'succes', '« ' . $fiche['TitreLivre'] . ' » a été retiré des prêts.');
}

$fiche['TitreLivre'] = is_string($_POST['titre'] ?? null) ? trim($_POST['titre']) : '';
if ($fiche['TitreLivre'] === '' || mb_strlen($fiche['TitreLivre']) > 150) {
    $erreurLivre = 'Saisissez un titre de 1 à 150 caractères.';
    return;
}

require_once __DIR__ . '/image-fiche.php';
try {
    $import = importer_image_fiche($_FILES['photo'] ?? null, 'livre');
} catch (RuntimeException $e) {
    $erreurLivre = $e->getMessage();
    return;
}
$couverture = $import ?? (isset($_POST['retirerPhoto']) ? null : $fiche['ImageLivre']);
$reactiver = !$ajout && $indisponible && !$emprunte && isset($_POST['reactiver']);
try {
    if ($ajout) {
        $requete = $bdd->prepare('INSERT INTO livre (TitreLivre, ImageLivre, CdEtat) VALUES (?, ?, 1)');
        $requete->execute([$fiche['TitreLivre'], $couverture]);
    } else {
        // Une correction du titre ou de la couverture ne modifie pas un prêt.
        $sql = $reactiver
            ? 'UPDATE livre SET TitreLivre = ?, ImageLivre = ?, CdEtat = 1 WHERE IdLIVRE = ? AND CdEtat = 3
               AND NOT EXISTS (SELECT 1 FROM emprunt WHERE IdLIVRE = ? AND DateRetour IS NULL)'
            : 'UPDATE livre SET TitreLivre = ?, ImageLivre = ? WHERE IdLIVRE = ?';
        $requete = $bdd->prepare($sql);
        $valeurs = [$fiche['TitreLivre'], $couverture, $li];
        if ($reactiver) $valeurs[] = $li;
        $requete->execute($valeurs);
        if ($reactiver && !$requete->rowCount()) {
            if ($import) unlink(__DIR__ . '/../livre/' . $import);
            rediriger('?id=15', 'erreur', 'La disponibilité a changé. Vérifiez la fiche du livre.');
        }
    }
} catch (PDOException $e) {
    if ($import) unlink(__DIR__ . '/../livre/' . $import);
    $erreurLivre = 'La fiche du livre n’a pas pu être enregistrée.';
    return;
}
$message = $ajout ? 'ajouté au catalogue' : ($reactiver ? 'remis en circulation' : 'modifié');
rediriger('index.php', 'succes', '« ' . $fiche['TitreLivre'] . ' » a été ' . $message . '.');
