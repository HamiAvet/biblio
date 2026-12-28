<?php
/*
 * Page de vérification : http://localhost/PartieWWW/verif.php
 * Elle contrôle que PHP 8 et la base "ecole" sont prêts pour l'application.
 */

// 
include "connection.php"; /* Vérifie la connexion en chargeant la configuration PDO. */
$ok = true; /* Suppose les contrôles réussis avant leur exécution. */

function ligne($bon, $texte) /* Déclare le rendu d’un résultat individuel. */
{ /* Ouvre le traitement d’un contrôle. */
    echo '<li class="' . ($bon ? 'ok' : 'erreur') . '">' . $texte . '</li>'; /* Affiche le diagnostic avec le style de réussite ou d’échec. */
    return $bon; /* Transmet le résultat au bilan général. */
} /* Termine la fonction de diagnostic. */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vérification</title>
<link rel="stylesheet" href="styles.css">
<link rel="icon" href="images/accueil.png">
</head>
<body>
<main id="verification">
<h1>Vérification de l'installation</h1>
<ul class="controles">
<?php
$ok &= ligne(PHP_MAJOR_VERSION >= 8, 'version de PHP : ' . PHP_VERSION); /* Vérifie la version minimale de PHP. */
$ok &= ligne(true, 'connexion à la base "ecole" : ' . $bdd->getAttribute(PDO::ATTR_SERVER_VERSION)); /* Confirme la connexion et indique le serveur actif. */

/* Nombre de lignes attendues dans chaque table après l'import de Init-Ecole-DB.sql */
foreach (['etat' => 3, 'eleve' => 27, 'livre' => 36] as $table => $attendu) { /* Parcourt les tables et leurs effectifs minimaux attendus. */
    try { /* Isole la vérification de chaque table. */
        $nb = $bdd->query("SELECT COUNT(*) FROM $table")->fetchColumn(); /* Compte les enregistrements de la table courante. */
        $ok &= ligne($nb >= $attendu, "table $table : $nb ligne(s) ($attendu attendues)"); /* Intègre la comparaison au bilan général. */
    } catch (PDOException $e) { /* Traite un échec de lecture de la table. */
        $ok &= ligne(false, "table $table absente : réimporte Init-Ecole-DB.sql"); /* Signale que les données doivent être vérifiées. */
    } /* Termine le contrôle de cette table. */
} /* Termine le parcours des tables de référence. */
try { /* Vérifie séparément la table des prêts. */
    $nb = $bdd->query("SELECT COUNT(*) FROM emprunt")->fetchColumn(); /* Compte les emprunts enregistrés. */
    ligne(true, "table emprunt : $nb emprunt(s)"); /* Affiche ce total, même si la table est vide. */
} catch (PDOException $e) { /* Traite une erreur de lecture des prêts. */
    $ok &= ligne(false, 'table emprunt absente : réimporte Init-Ecole-DB.sql'); /* Consigne l’échec dans le bilan. */
} /* Termine le contrôle des emprunts. */

/* Le site utilise les états 1 (Disponible) et 2 (Emprunté) */
$etats = $bdd->query("SELECT CdETAT FROM etat WHERE CdETAT IN (1, 2)")->fetchAll(PDO::FETCH_COLUMN); /* Recherche les deux états nécessaires aux prêts. */
$ok &= ligne(count($etats) == 2, 'états 1 (Disponible) et 2 (Emprunté) présents dans etat'); /* Vérifie la présence des codes disponible et emprunté. */

/* Les clés étrangères ne fonctionnent qu'avec le moteur InnoDB */
$moteur = $bdd->query( /* Interroge les métadonnées du moteur de stockage. */ "SELECT ENGINE FROM information_schema.TABLES
                       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'emprunt'")->fetchColumn(); /* Cible la table des emprunts de la base active. */
$ok &= ligne(strtoupper((string) $moteur) == 'INNODB', 'moteur de la table emprunt : ' . $moteur); /* Vérifie la prise en charge des transactions par InnoDB. */

$ok &= ligne(file_exists(__DIR__ . '/eleve/SANS_IMAGE.png') && file_exists(__DIR__ . '/livre/SANS_IMAGE.png'), /* Teste les chemins des images de référence. */
             'images des élèves et des livres présentes'); /* Décrit le résultat du test des images. */
?>
</ul>
<p class="bilan <?php echo $ok ? 'ok' : 'erreur'; ?>"><?php echo $ok ? 'Tout est prêt : <a href="index.php">lancer l\'application</a>' : 'Corrige les erreurs ci-dessus.'; /* Adapte le style du bilan et propose le lancement en cas de réussite. */ ?></p>
</main>
</body>
</html>
