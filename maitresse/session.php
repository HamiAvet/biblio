<?php
/* =====================================================================
   maitresse/session.php - La session et les messages de la maîtresse
   Inclus par index.php, connexion.php et deconnexion.php.
   Défi 1 : démarrer la session.
   Défi 3 : rediriger() et afficher_message() (le « message flash »).
   ===================================================================== */

/* Le cookie de session (PHPSESSID) :
   - httponly : JavaScript ne peut pas le lire ;
   - samesite Strict : le navigateur ne l'envoie pas si le formulaire
     vient d'un autre site. */
if (session_status() === PHP_SESSION_NONE) { /* Évite de démarrer deux fois la session. */
    session_set_cookie_params([ /* Définit les options du cookie avant l’ouverture. */
        'lifetime' => 0,            // le cookie disparaît à la fermeture du navigateur
        'path'     => '/', /* Partage le cookie sur les chemins du site. */
        'httponly' => true, /* Empêche la lecture du cookie par JavaScript. */
        'samesite' => 'Strict', /* Restreint l’envoi du cookie aux requêtes de même site. */
    ]); /* Termine la configuration du cookie. */
    session_start(); /* Ouvre ou reprend la session PHP. */
} /* Termine l’initialisation conditionnelle. */

/* Défi 3 : enregistre un message dans la session, puis redirige.
   $type vaut 'succes' ou 'erreur' (les classes CSS des messages). */
function rediriger(string $url, string $type = '', string $texte = ''): never /* Définit une redirection avec message facultatif. */
{ /* Commence le traitement de la redirection. */
    if ($texte != '') { /* Vérifie si une notification doit être conservée. */
        $_SESSION['message'] = ['type' => $type, 'texte' => $texte]; /* Stocke son type et son texte jusqu’à la prochaine page. */
    } /* Termine la sauvegarde éventuelle. */
    header('Location: ' . $url);    // « va plutôt à cette adresse »
    exit;                           // indispensable : on arrête le script ici
} /* Termine la fonction de redirection. */

/* Défi 3 : affiche le message une seule fois, puis l'efface. */
function afficher_message(): void /* Affiche la notification de la dernière opération. */
{ /* Commence la lecture de la notification. */
    if (isset($_SESSION['message'])) { /* Vérifie qu’un message est disponible. */
        $m = $_SESSION['message']; /* Copie le message avant de l’effacer. */
        unset($_SESSION['message']);            // un message flash ne s'affiche qu'une fois
        echo '<p class="message ' . htmlspecialchars($m['type']) . '">' /* Construit la classe du message à partir du type protégé. */
           . htmlspecialchars($m['texte']) . '</p>'; /* Affiche le texte échappé puis referme le paragraphe. */
    } /* Termine le cas où une notification existe. */
} /* Termine l’affichage des messages. */
