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
				<h1 class="titre-page">Page de la maîtresse : en développement</h1>
			</main>
		</div>
	</body>
</html>
