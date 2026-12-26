<?php
// Vérification du compte et affichage du formulaire commun en cas d’erreur.
require __DIR__ . '/session.php';
require_once __DIR__ . "/../connection.php";

/* Déjà connectée : inutile de se reconnecter */
if (isset($_SESSION['maitresse'])) {
    header('Location: index.php');
    exit;
}

$login  = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $mdp   = $_POST['mdp'] ?? '';           // pas de trim : un espace peut faire partie du mot de passe

    /* 1. On cherche le compte (requête préparée : pas d'injection SQL) */
    $Req = $bdd->prepare("SELECT LoginMaitresse, MdpMaitresse
                          FROM MAITRESSE WHERE LoginMaitresse = ?");
    $Req->execute([$login]);
    $compte = $Req->fetch();

    /* 2. password_verify() recalcule le hash du mot de passe tapé
          et le compare à celui de la base. */
    if ($compte && password_verify($mdp, $compte['MdpMaitresse'])) {
        session_regenerate_id(true);            // nouveau numéro de session après la connexion
        $_SESSION['maitresse'] = $compte['LoginMaitresse'];
        header('Location: index.php');
        exit;
    }

    /* 3. Même message si l'identifiant OU le mot de passe est faux :
          on ne dit pas à un pirate quel identifiant existe. */
    $erreur = 'Identifiant ou mot de passe incorrect.';
}

require __DIR__ . '/index.php';
