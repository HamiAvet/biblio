<?php
// Vérification du compte et affichage du formulaire commun en cas d’erreur.
require __DIR__ . '/session.php'; /* Démarre ou reprend la session de la maîtresse. */
require_once __DIR__ . "/../connection.php"; /* Ouvre la connexion PDO commune une seule fois. */

/* Déjà connectée : inutile de se reconnecter */
if (isset($_SESSION['maitresse'])) { /* Détecte une session déjà authentifiée. */
    header('Location: index.php'); /* Dirige la maîtresse vers son tableau de bord. */
    exit; /* Arrête la page après la redirection. */
} /* Termine le contrôle de session. */

$login  = ''; /* Prépare un champ d’identifiant vide. */
$erreur = ''; /* Masque l’alerte au premier affichage. */

if ($_SERVER['REQUEST_METHOD'] === 'POST') { /* Vérifie les identifiants uniquement à l’envoi du formulaire. */
    $login = trim($_POST['login'] ?? ''); /* Retire les espaces autour de l’identifiant. */
    $mdp   = $_POST['mdp'] ?? '';           // pas de trim : un espace peut faire partie du mot de passe

    /* 1. On cherche le compte (requête préparée : pas d'injection SQL) */
    $Req = $bdd->prepare( /* Prépare la recherche du compte et de son empreinte. */ "SELECT LoginMaitresse, MdpMaitresse
                          FROM MAITRESSE WHERE LoginMaitresse = ?"); /* Limite la requête au compte demandé. */
    $Req->execute([$login]); /* Transmet l’identifiant séparément du SQL. */
    $compte = $Req->fetch(); /* Récupère le compte ou false s’il est absent. */

    /* 2. password_verify() recalcule le hash du mot de passe tapé
          et le compare à celui de la base. */
    if ($compte && password_verify($mdp, $compte['MdpMaitresse'])) { /* Compare le mot de passe à l’empreinte enregistrée. */
        session_regenerate_id(true);            // nouveau numéro de session après la connexion
        $_SESSION['maitresse'] = $compte['LoginMaitresse']; /* Mémorise le compte connecté sans son mot de passe. */
        header('Location: index.php'); /* Dirige la maîtresse vers son tableau de bord. */
        exit; /* Arrête la page après la redirection. */
    } /* Termine le traitement d’une connexion réussie. */

    /* 3. Même message si l'identifiant OU le mot de passe est faux :
          on ne dit pas à un pirate quel identifiant existe. */
    $erreur = 'Identifiant ou mot de passe incorrect.'; /* Signale l’échec sans révéler quel champ est incorrect. */
} /* Termine la vérification du formulaire. */

require __DIR__ . '/index.php'; /* Réaffiche la page avec le message éventuel. */
