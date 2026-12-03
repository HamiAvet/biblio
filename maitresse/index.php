<?php
/* =====================================================================
 * Espace de la maîtresse : consulter les emprunts et gérer les tables
 * ELEVE et LIVRE.
 * Ce dossier réutilise la connexion, les fonctions, la feuille de style,
 * le script et les images du site (un dossier plus haut : ../).
 * ===================================================================== */

/* Chemin vers la racine du site, utilisé par chemin_image() et afficher_grille() */
const RACINE = '../';

//Lance la connexion avec la base de données et charge les fonctions du site
include "../connection.php";
include "../fonction.php";

//Paramétrage permettant de savoir sur quelle page on doit aller
//id => donne la page à afficher
//		1 à 4   : consultation
//		10 à 13 : ajout / suppression
//el => donne l'id de l'élève (IdELEVE)
//li => donne l'id du livre (IdLIVRE)
$id = (int) ($_GET['id'] ?? 0);
$el = (int) ($_GET['el'] ?? 0);
$li = (int) ($_GET['li'] ?? 0);

/* Adresse de l'étape précédente (bouton ◀ du bandeau)
 *   accueil (id = 0)                     => pas de bouton
 *   liste, choix ou formulaire (el = li = 0) => accueil de la maîtresse
 *   résultat (el ou li donné)            => la liste ou le formulaire de la même page */
if ($id == 0) {
    $precedent = '';
} elseif ($el == 0 && $li == 0) {
    $precedent = '?';
} else {
    $precedent = '?id=' . $id;
}

/* Titre affiché en haut de chaque page (match : PHP 8) */
$titre = match ($id) {
    1  => 'Livres empruntés par la classe',
    2  => 'Livres empruntés par un élève',
    3  => 'Élèves qui ont emprunté un livre',
    4  => "Livres qui ne sont pas à l'école",
    10 => 'Ajouter un élève',
    11 => 'Supprimer un élève',
    12 => 'Ajouter un livre',
    13 => 'Retirer un livre',
    default => 'Espace de la maîtresse',
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bibliothèque – <?php echo h($titre); ?></title>
<link rel="icon" href="../images/accueil.png">
<!-- Même feuille de style et même script que la partie élève -->
<link rel="stylesheet" href="../styles.css">
<script src="../script.js" defer></script>
</head>
<!-- La classe "maitresse" indique à script.js et à styles.css qu'on est dans cet espace -->
<body class="maitresse">
	<div id="application">
		<header id="bandeau">
			<p class="date"><?php echo "Le " . jourdate_fr(date('Y-m-d-w')); ?></p>
			<?php
			/* Bouton « étape précédente » : même style et même touche Échap que la partie élève */
			if ($precedent != '') {
				echo '<a class="precedent" href="' . h($precedent) . '" title="Revenir à l\'étape d\'avant">◀</a>';
			}
			?>
			<a class="accueil" href="?" title="Accueil de la maîtresse"><img src="../images/accueil.png" alt="Accueil"></a>
		</header>
		<!-- Barre de navigation de la maîtresse -->
		<nav id="etapes" class="barre-maitresse" aria-label="Navigation">
			<span class="espace">👩‍🏫 Espace de la maîtresse</span>
			<a class="vers-eleves" href="../">Partie élèves ›</a>
		</nav>
		<main id="contenu">
			<?php if ($id != 0) { ?>
				<h1 class="titre-page"><?php echo h($titre); ?></h1>
			<?php } ?>
			<!-- Définit la page qui doit être ouverte -->
			<?php
			switch ($id) {
				/* affiche la liste des livres empruntés (emprunts en cours) */
				case 1:
					include 'admin1.php';
					break;
				/* livres empruntés par un élève */
				case 2:
					switch ($el) {
						/* choix de l'élève */
						case 0:
							include 'eleve2.php';
							break;
						/* historique de ses emprunts */
						default:
							include 'admin2.php';
							break;
					}
					break;
				/* élèves qui ont emprunté un livre */
				case 3:
					switch ($li) {
						/* choix du livre */
						case 0:
							include 'livre3.php';
							break;
						/* élèves qui l'ont emprunté */
						default:
							include 'admin3.php';
							break;
					}
					break;
				/* livres qui ne sont pas sur les étagères de l'école */
				case 4:
					include 'admin4.php';
					break;
				/* ajouter un élève */
				case 10:
					switch ($el) {
						/* formulaire de saisie */
						case 0:
							include 'eleve10.php';
							break;
						/* enregistrement */
						default:
							include 'admin10.php';
							break;
					}
					break;
				/* supprimer un élève */
				case 11:
					switch ($el) {
						/* choix de l'élève */
						case 0:
							include 'eleve11.php';
							break;
						/* suppression */
						default:
							include 'admin11.php';
							break;
					}
					break;
				/* ajouter un livre */
				case 12:
					switch ($li) {
						/* formulaire de saisie */
						case 0:
							include 'livre12.php';
							break;
						/* enregistrement */
						default:
							include 'admin12.php';
							break;
					}
					break;
				/* retirer un livre */
				case 13:
					switch ($li) {
						/* choix du livre */
						case 0:
							include 'livre13.php';
							break;
						/* retrait */
						default:
							include 'admin13.php';
							break;
					}
					break;
				/* page d'accueil (id = 0 ou valeur inconnue) */
				default:
					include 'accueil.php';
					break;
			}
			?>
		</main>
	</div>
</body>
</html>
