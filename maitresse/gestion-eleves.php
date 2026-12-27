<?php
// Préparation des trois pages avant l'envoi du bandeau HTML.
if (!isset($_SESSION['maitresse'])) {
    header('Location: index.php');
    exit;
}

$ajout = $id === 10;
$suppression = $id === 11;
$erreurEleve = '';
$_SESSION['jetonEleves'] ??= bin2hex(random_bytes(32));

if ($ajout) {
    $el = 0;
    $dernier = 0;
    foreach ($bdd->query('SELECT CodeEleve FROM eleve')->fetchAll(PDO::FETCH_COLUMN) as $code) {
        if (preg_match('/^E([0-9]{1,9})$/i', $code, $numero)) {
            $dernier = max($dernier, (int) $numero[1]);
        }
    }
    $fiche = ['PrenomEleve' => '', 'NomEleve' => '', 'CodeEleve' => sprintf('E%03d', $dernier + 1), 'ImageEleve' => null];
} elseif (!$el) {
    $eleves = $bdd->query("
        SELECT e.IdELEVE, e.PrenomEleve, e.NomEleve, e.ImageEleve, e.CodeEleve,
               EXISTS (SELECT 1 FROM emprunt p WHERE p.IdELEVE = e.IdELEVE) AS historique
        FROM eleve e ORDER BY e.PrenomEleve, e.NomEleve, e.IdELEVE
    ")->fetchAll(PDO::FETCH_ASSOC);
    return;
} else {
    $requete = $bdd->prepare("
        SELECT e.PrenomEleve, e.NomEleve, e.CodeEleve, e.ImageEleve,
               (SELECT COUNT(*) FROM emprunt p WHERE p.IdELEVE = e.IdELEVE) AS nbPrets
        FROM eleve e WHERE e.IdELEVE = ?
    ");
    $requete->execute([$el]);
    $fiche = $requete->fetch(PDO::FETCH_ASSOC);
    if (!$fiche) {
        rediriger('?id=' . $id, 'erreur', 'Cet élève ne figure plus dans la liste.');
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

// Le formulaire doit correspondre à la fiche et à l'action affichées.
if (!is_string($_POST['jeton'] ?? null) || !hash_equals($_SESSION['jetonEleves'], $_POST['jeton'])
    || ($_POST['fiche'] ?? '') !== "$id-$el") {
    $erreurEleve = 'Le formulaire a expiré. Vérifiez la fiche avant de réessayer.';
    return;
}

if ($suppression) {
    if (($_POST['confirmation'] ?? '') !== 'oui') {
        $erreurEleve = 'Cochez la case pour confirmer la suppression.';
        return;
    }
    // Revérifier les emprunts au moment de la suppression, y compris les livres rendus.
    $requete = $bdd->prepare('DELETE FROM eleve WHERE IdELEVE = ?
        AND NOT EXISTS (SELECT 1 FROM emprunt WHERE IdELEVE = ?)');
    $requete->execute([$el, $el]);
    if (!$requete->rowCount()) {
        rediriger('?id=11', 'erreur', 'Suppression impossible. La fiche a changé ou possède un historique.');
    }
    rediriger('index.php', 'succes', 'La fiche de ' . $fiche['PrenomEleve'] . ' ' . $fiche['NomEleve'] . ' a été supprimée.');
}

foreach (['PrenomEleve', 'NomEleve', 'CodeEleve'] as $champ) {
    $fiche[$champ] = is_string($_POST[$champ] ?? null) ? trim($_POST[$champ]) : '';
    if ($fiche[$champ] === '' || mb_strlen($fiche[$champ]) > 45) {
        $erreurEleve = 'Renseignez le prénom, le nom et le code avec 1 à 45 caractères chacun.';
    }
}
if ($erreurEleve) return;

$doublon = $bdd->prepare('SELECT 1 FROM eleve WHERE CodeEleve = ? AND IdELEVE <> ?');
$doublon->execute([$fiche['CodeEleve'], $el]);
if ($doublon->fetchColumn()) {
    $erreurEleve = 'Ce code appartient déjà à un autre élève. Choisissez un code différent.';
    return;
}

$photo = isset($_POST['retirerPhoto']) ? null : $fiche['ImageEleve'];
require_once __DIR__ . '/image-fiche.php';
try {
    $import = importer_image_fiche($_FILES['photo'] ?? null, 'eleve');
} catch (RuntimeException $e) {
    $erreurEleve = $e->getMessage();
    return;
}
$photo = $import ?? $photo;
$nouveauFichier = $import ? __DIR__ . '/../eleve/' . $import : null;

$valeurs = [$fiche['PrenomEleve'], $fiche['NomEleve'], $fiche['CodeEleve'], $photo];
try {
    if ($ajout) {
        $requete = $bdd->prepare('INSERT INTO eleve (PrenomEleve, NomEleve, CodeEleve, ImageEleve) VALUES (?, ?, ?, ?)');
    } else {
        $requete = $bdd->prepare('UPDATE eleve SET PrenomEleve = ?, NomEleve = ?, CodeEleve = ?, ImageEleve = ? WHERE IdELEVE = ?');
        $valeurs[] = $el;
    }
    $requete->execute($valeurs);
} catch (PDOException $e) {
    if ($nouveauFichier) unlink($nouveauFichier);
    $erreurEleve = $e->getCode() === '23000' ? 'Ce code est déjà utilisé.' : 'La fiche n’a pas pu être enregistrée.';
    return;
}
rediriger('index.php', 'succes', 'La fiche de ' . $fiche['PrenomEleve'] . ' ' . $fiche['NomEleve']
    . ($ajout ? ' a été ajoutée.' : ' a été modifiée.'));
