<?php
// Préparation des trois pages avant l'envoi du bandeau HTML.
if (!isset($_SESSION['maitresse'])) { /* Refuse l’accès sans session de maîtresse. */
    header('Location: index.php'); /* Renvoie vers l’entrée de l’espace maîtresse. */
    exit; /* Arrête le script avant tout accès aux données. */
} /* Termine le contrôle de session. */

$ajout = $id === 10; /* Reconnaît la page de création d’un élève. */
$suppression = $id === 11; /* Identifie une demande de suppression. */
$erreurEleve = ''; /* Initialise le message de validation. */
$_SESSION['jetonEleves'] ??= bin2hex(random_bytes(32)); /* Crée une seule fois le jeton des formulaires élèves de la session. */

if ($ajout) { /* Prépare une nouvelle inscription. */
    $el = 0; /* Écarte tout identifiant fourni pour une création. */
    $dernier = 0; /* Initialise le plus grand numéro connu. */
    foreach ($bdd->query('SELECT CodeEleve FROM eleve')->fetchAll(PDO::FETCH_COLUMN) as $code) { /* Parcourt les codes déjà attribués. */
        if (preg_match('/^E([0-9]{1,9})$/i', $code, $numero)) { /* Isole les chiffres des codes commençant par E. */
            $dernier = max($dernier, (int) $numero[1]); /* Retient le numéro le plus élevé. */
        } /* Termine l’examen du format du code. */
    } /* Termine la recherche du dernier numéro. */
    $fiche = ['PrenomEleve' => '', 'NomEleve' => '', 'CodeEleve' => sprintf('E%03d', $dernier + 1), 'ImageEleve' => null]; /* Propose une fiche vide et le prochain code sur au moins trois chiffres. */
} elseif (!$el) { /* Prépare le choix de l’élève si aucun numéro n’est fourni. */
    $eleves = $bdd->query( /* Liste les élèves et repère les historiques à protéger. */ "
        SELECT e.IdELEVE, e.PrenomEleve, e.NomEleve, e.ImageEleve, e.CodeEleve,
               EXISTS (SELECT 1 FROM emprunt p WHERE p.IdELEVE = e.IdELEVE) AS historique
        FROM eleve e ORDER BY e.PrenomEleve, e.NomEleve, e.IdELEVE
    ")->fetchAll(PDO::FETCH_ASSOC); /* Charge les cartes dans l’ordre des prénoms. */
    return; /* Laisse la page afficher la liste sans traiter de fiche. */
} else { /* Traite un élève déjà sélectionné. */
    $requete = $bdd->prepare( /* Recherche son identité et le nombre total de ses prêts. */ "
        SELECT e.PrenomEleve, e.NomEleve, e.CodeEleve, e.ImageEleve,
               (SELECT COUNT(*) FROM emprunt p WHERE p.IdELEVE = e.IdELEVE) AS nbPrets
        FROM eleve e WHERE e.IdELEVE = ?
    "); /* Termine la sélection par numéro d’élève. */
    $requete->execute([$el]); /* Transmet le numéro de fiche. */
    $fiche = $requete->fetch(PDO::FETCH_ASSOC); /* Récupère ses champs et le compteur de prêts. */
    if (!$fiche) { /* Détecte une fiche inexistante. */
        rediriger('?id=' . $id, 'erreur', 'Cet élève ne figure plus dans la liste.'); /* Retourne à la liste avec une explication. */
    } /* Termine la vérification d’existence. */
} /* Termine la préparation de la liste ou de la fiche. */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { /* Distingue la consultation de l’envoi du formulaire. */
    return; /* Laisse afficher la fiche sans écriture. */
} /* Termine le contrôle du mode d’envoi. */

// Le formulaire doit correspondre à la fiche et à l'action affichées.
if (!is_string($_POST['jeton'] ?? null) || !hash_equals($_SESSION['jetonEleves'], $_POST['jeton']) /* Compare le jeton reçu à celui de la session. */
    || ($_POST['fiche'] ?? '') !== "$id-$el") { /* Vérifie aussi la correspondance entre action et élève. */
    $erreurEleve = 'Le formulaire a expiré. Vérifiez la fiche avant de réessayer.'; /* Signale un formulaire expiré ou incohérent. */
    return; /* Interrompt toute modification non validée. */
} /* Termine le contrôle de la soumission. */

if ($suppression) { /* Traite la suppression séparément des autres actions. */
    if (($_POST['confirmation'] ?? '') !== 'oui') { /* Exige la confirmation explicite de la maîtresse. */
        $erreurEleve = 'Cochez la case pour confirmer la suppression.'; /* Indique comment confirmer le retrait de la fiche. */
        return; /* Conserve l’élève en l’absence de confirmation. */
    } /* Termine le contrôle de confirmation. */
    // Revérifier les emprunts au moment de la suppression, y compris les livres rendus.
    $requete = $bdd->prepare( /* Prépare la suppression de l’élève demandé. */ 'DELETE FROM eleve WHERE IdELEVE = ?
        AND NOT EXISTS (SELECT 1 FROM emprunt WHERE IdELEVE = ?)'); /* Exclut toute fiche liée à un prêt, même rendu. */
    $requete->execute([$el, $el]); /* Utilise le même élève pour la suppression et la vérification. */
    if (!$requete->rowCount()) { /* Détecte une suppression sans effet. */
        rediriger('?id=11', 'erreur', 'Suppression impossible. La fiche a changé ou possède un historique.'); /* Renvoie à la liste avec la cause possible du refus. */
    } /* Termine la vérification de suppression. */
    rediriger('index.php', 'succes', 'La fiche de ' . $fiche['PrenomEleve'] . ' ' . $fiche['NomEleve'] . ' a été supprimée.'); /* Retourne au tableau de bord avec le nom de l’élève supprimé. */
} /* Termine le parcours de suppression. */

foreach (['PrenomEleve', 'NomEleve', 'CodeEleve'] as $champ) { /* Parcourt les trois champs obligatoires. */
    $fiche[$champ] = is_string($_POST[$champ] ?? null) ? trim($_POST[$champ]) : ''; /* Vérifie le type de la saisie et retire les espaces extérieurs. */
    if ($fiche[$champ] === '' || mb_strlen($fiche[$champ]) > 45) { /* Refuse une valeur vide ou dépassant la taille de sa colonne. */
        $erreurEleve = 'Renseignez le prénom, le nom et le code avec 1 à 45 caractères chacun.'; /* Précise la longueur autorisée. */
    } /* Termine le contrôle de longueur. */
} /* Termine le contrôle des champs. */
if ($erreurEleve) return; /* Réaffiche les valeurs en cas d’erreur. */

$doublon = $bdd->prepare('SELECT 1 FROM eleve WHERE CodeEleve = ? AND IdELEVE <> ?'); /* Recherche un autre élève utilisant le même code. */
$doublon->execute([$fiche['CodeEleve'], $el]); /* Fournit le code et l’identifiant à exclure. */
if ($doublon->fetchColumn()) { /* Détecte un code déjà attribué. */
    $erreurEleve = 'Ce code appartient déjà à un autre élève. Choisissez un code différent.'; /* Invite à choisir un code libre. */
    return; /* Évite d’écrire un doublon. */
} /* Termine le contrôle d’unicité. */

$photo = isset($_POST['retirerPhoto']) ? null : $fiche['ImageEleve']; /* Garde la photo existante sauf demande de retrait. */
require_once __DIR__ . '/image-fiche.php'; /* Charge le traitement commun des images. */
try { /* Isole les erreurs d’import. */
    $import = importer_image_fiche($_FILES['photo'] ?? null, 'eleve'); /* Importe le portrait éventuel dans le dossier des élèves. */
} catch (RuntimeException $e) { /* Intercepte le refus de l’image. */
    $erreurEleve = $e->getMessage(); /* Transmet le diagnostic au formulaire. */
    return; /* Évite l’enregistrement d’une fiche avec une photo refusée. */
} /* Termine l’import du portrait. */
$photo = $import ?? $photo; /* Donne priorité au nouveau fichier. */
$nouveauFichier = $import ? __DIR__ . '/../eleve/' . $import : null; /* Garde le chemin du nouveau portrait pour un éventuel nettoyage. */

$valeurs = [$fiche['PrenomEleve'], $fiche['NomEleve'], $fiche['CodeEleve'], $photo]; /* Ordonne les paramètres selon les colonnes SQL. */
try { /* Prépare le traitement des erreurs d’écriture. */
    if ($ajout) { /* Distingue une création d’une modification. */
        $requete = $bdd->prepare('INSERT INTO eleve (PrenomEleve, NomEleve, CodeEleve, ImageEleve) VALUES (?, ?, ?, ?)'); /* Prépare l’insertion des quatre champs. */
    } else { /* Traite une fiche existante. */
        $requete = $bdd->prepare('UPDATE eleve SET PrenomEleve = ?, NomEleve = ?, CodeEleve = ?, ImageEleve = ? WHERE IdELEVE = ?'); /* Limite la mise à jour à l’élève choisi. */
        $valeurs[] = $el; /* Ajoute le numéro de la fiche aux paramètres. */
    } /* Termine le choix de l’écriture. */
    $requete->execute($valeurs); /* Enregistre la fiche avec les valeurs contrôlées. */
} catch (PDOException $e) { /* Intercepte une erreur de stockage. */
    if ($nouveauFichier) unlink($nouveauFichier); /* Enlève uniquement le nouveau portrait resté sans fiche. */
    $erreurEleve = $e->getCode() === '23000' ? 'Ce code est déjà utilisé.' : 'La fiche n’a pas pu être enregistrée.'; /* Distingue une contrainte d’intégrité d’un autre échec SQL. */
    return; /* Revient au formulaire avec le diagnostic. */
} /* Termine la gestion de l’écriture. */
rediriger('index.php', 'succes', 'La fiche de ' . $fiche['PrenomEleve'] . ' ' . $fiche['NomEleve'] /* Prépare le retour au tableau de bord avec le nom saisi. */
    . ($ajout ? ' a été ajoutée.' : ' a été modifiée.')); /* Précise si la fiche a été créée ou modifiée. */
