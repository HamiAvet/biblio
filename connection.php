<?php
/*
 * Connexion à la base de données MySQL "ecole" (WampServer).
 *
 * Les anciennes fonctions mysql_connect(), mysql_query()... ont été supprimées
 * en PHP 7 : on utilise maintenant PDO (PHP Data Objects).
 * La variable $bdd est ensuite utilisée par toutes les pages du site.
 */
$serveur     = getenv('DB_HOST') ?: 'localhost'; /* Lit l’hôte MySQL ou utilise le serveur local. */
$port        = getenv('DB_PORT') ?: 3306; /* Prend le port configuré ou le port MySQL usuel. */        // WampServer : 3306 = MySQL, 3307 = MariaDB
$base        = getenv('DB_NAME') ?: 'ecole'; /* Choisit la base indiquée, ecole par défaut. */
$utilisateur = getenv('DB_USER') ?: 'root'; /* Récupère le compte MySQL, root par défaut. */
$motdepasse  = getenv('DB_PASSWORD') ?: ''; /* Lit le mot de passe sans l’inscrire dans le code. */          // Mot de passe vide par défaut sous WampServer

// Les dates (emprunt, retour, bandeau) sont calculées à l'heure française
date_default_timezone_set('Europe/Paris'); /* Aligne les dates de prêt sur l’heure de Paris. */

try { /* Isole une éventuelle erreur de connexion. */
    $bdd = new PDO( /* Crée la connexion partagée par les requêtes. */
        "mysql:host=$serveur;port=$port;dbname=$base;charset=utf8mb4", /* Indique le serveur, la base et l’encodage des caractères. */
        $utilisateur, /* Transmet le nom du compte à PDO. */
        $motdepasse, /* Fournit son mot de passe. */
        [ /* Regroupe les options de connexion. */
            // En cas d'erreur SQL, PDO lève une exception (au lieu de rester silencieux)
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, /* Transforme les erreurs SQL en exceptions. */
            // Les lignes sont renvoyées sous forme de tableau associatif : $ligne['NomEleve']
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, /* Permet de lire les résultats par nom de colonne. */
        ] /* Termine les options PDO. */
    ); /* Termine l’ouverture de la connexion. */
} catch (PDOException $e) { /* Traite l’échec de la connexion MySQL. */
    die('<p class="message erreur">Erreur de connexion à la base de données "' . $base . '" (port ' . $port . ') : ' /* Arrête la page en précisant la base et le port. */
        . htmlspecialchars($e->getMessage()) . '<br>Vérifie que WampServer est vert, que la base "ecole" existe ' /* Affiche le diagnostic en échappant le texte reçu. */
        . 'et que le port correspond au SGBD où tu as importé Ecole.sql (MySQL = 3306, MariaDB = 3307).</p>'); /* Rappelle comment vérifier le port du serveur. */
} /* Termine la gestion de la connexion. */

/* Si une requête SQL échoue plus tard (table absente, clé étrangère...),
 * on annule la transaction en cours et on affiche un message lisible au lieu d'une page blanche */
set_exception_handler(function ($e) use ($bdd) { /* Installe le traitement des exceptions non interceptées. */
    if ($bdd->inTransaction()) { /* Vérifie si des opérations restent à valider. */
        $bdd->rollBack(); /* Annule les écritures de la transaction interrompue. */
    } /* Termine la vérification de la transaction. */
    echo '<p class="message erreur">Erreur SQL : ' . htmlspecialchars($e->getMessage()) . '</p>'; /* Affiche le message d’erreur comme texte HTML sécurisé. */
}); /* Termine l’installation du gestionnaire. */
