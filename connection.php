<?php
/*
 * Connexion à MySQL en local ou sur un hébergement avec config/.env.
 *
 * Les anciennes fonctions mysql_connect(), mysql_query()... ont été supprimées
 * en PHP 7 : on utilise maintenant PDO (PHP Data Objects).
 * La variable $bdd est ensuite utilisée par toutes les pages du site.
 */

$fichierEnv = __DIR__ . '/config/.env'; /* Construit le chemin du fichier .env à partir du dossier de ce script. */

$local = PHP_SAPI === 'cli' || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true); /* Reconnaît la console et les requêtes locales. */
$variables = []; /* Prévoit les valeurs de WampServer en local uniquement. */

if (file_exists($fichierEnv) || !$local) { /* Exige le fichier de configuration pour les visiteurs distants. */
    if (!is_file($fichierEnv) || !is_readable($fichierEnv)) { /* Vérifie que PHP peut lire le fichier sur le serveur. */
        http_response_code(500); /* Signale une erreur de configuration au navigateur. */
        exit('Configuration MySQL absente ou illisible.'); /* Empêche une connexion avec les paramètres locaux. */
    } /* Termine le contrôle du fichier. */
    $variables = @parse_ini_file($fichierEnv, false, INI_SCANNER_RAW); /* Lit les valeurs sans afficher les avertissements du parseur au visiteur. */
    if ($variables === false) { /* Détecte une syntaxe incorrecte. */
        http_response_code(500); /* Signale l’erreur au navigateur. */
        exit('Format de configuration MySQL incorrect.'); /* Interrompt le traitement avant la connexion. */
    } /* Termine la vérification du format. */
    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $cle) { /* Le port MySQL reste facultatif. */
        if (!is_string($variables[$cle] ?? null) || (trim($variables[$cle]) === '' && !($local && $cle === 'DB_PASSWORD'))) { /* Accepte un mot de passe vide uniquement en local. */
            http_response_code(500); /* Signale que la configuration est incomplète. */
            exit('Configuration MySQL incomplète. Vérifiez ' . $cle . '.'); /* Indique la clé à corriger sans afficher sa valeur. */
        } /* Termine le contrôle du paramètre. */
    } /* Termine la vérification des clés obligatoires. */
} /* La configuration est prête pour la connexion. */

$serveur     = $variables['DB_HOST'] ?? 'localhost'; /* Lit l’hôte MySQL ou utilise le serveur local. */
$port        = $variables['DB_PORT'] ?? 3306; /* Prend le port configuré ou le port MySQL usuel. */        // WampServer : 3306 = MySQL, 3307 = MariaDB
$base        = $variables['DB_NAME'] ?? 'ecole'; /* Choisit la base indiquée, ecole par défaut. */
$utilisateur = $variables['DB_USER'] ?? 'root'; /* Récupère le compte MySQL, root par défaut. */
$motdepasse  = $variables['DB_PASSWORD'] ?? ''; /* Lit le mot de passe sans l’inscrire dans le code. */          // Mot de passe vide par défaut sous WampServer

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
    http_response_code(500); /* Signale l’échec de la connexion. */
    $codeMysql = (int) ($e->errorInfo[1] ?? 0); /* Récupère le numéro d’erreur du serveur MySQL. */
    error_log('Connexion MySQL impossible, code ' . $codeMysql); /* Journalise le code sans les identifiants. */
    exit('Connexion à la base de données impossible (code ' . $codeMysql . ').'); /* Masque les détails de la connexion. */
} /* Termine la gestion de la connexion. */

/* Si une requête SQL échoue plus tard (table absente, clé étrangère...),
 * on annule la transaction en cours et on affiche un message lisible au lieu d'une page blanche */
set_exception_handler(function ($e) use ($bdd) { /* Installe le traitement des exceptions non interceptées. */
    if ($bdd->inTransaction()) { /* Vérifie si des opérations restent à valider. */
        $bdd->rollBack(); /* Annule les écritures de la transaction interrompue. */
    } /* Termine la vérification de la transaction. */
    echo '<p class="message erreur">Erreur SQL : ' . htmlspecialchars($e->getMessage()) . '</p>'; /* Affiche le message d’erreur comme texte HTML sécurisé. */
}); /* Termine l’installation du gestionnaire. */
