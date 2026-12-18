<?php
/* =====================================================================
   maitresse/deconnexion.php - Se déconnecter
   Défi 1. Appelée par le bouton « Se déconnecter » du bandeau,
   en POST (défi 2 : une action qui change quelque chose = POST).
   ===================================================================== */

require __DIR__ . '/session.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];                 // 1. on vide les variables de session
    session_destroy();              // 2. on détruit la session sur le serveur
    setcookie(session_name(), '', time() - 3600, '/');   // 3. on efface le cookie
}

header('Location: connexion.php');
exit;