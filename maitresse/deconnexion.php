<?php
/* =====================================================================
   maitresse/deconnexion.php - Se déconnecter
   Défi 1. Appelée par le bouton « Se déconnecter » du bandeau,
   en POST (défi 2 : une action qui change quelque chose = POST).
   ===================================================================== */

require __DIR__ . '/session.php'; /* Ouvre la session à fermer. */

if ($_SERVER['REQUEST_METHOD'] === 'POST') { /* Exige une soumission POST pour déconnecter le compte. */
    $_SESSION = [];                 // 1. on vide les variables de session
    session_destroy();              // 2. on détruit la session sur le serveur
    setcookie(session_name(), '', time() - 3600, '/');   // 3. on efface le cookie
} /* Termine le traitement de déconnexion. */

header('Location: connexion.php'); /* Redirige vers le formulaire de connexion. */
exit; /* Interrompt la page après la redirection. */