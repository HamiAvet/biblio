<?php
//Lance la connexion avec la base de données et charge les fonctions
include "connection.php";
include "fonction.php";

//Paramétrage permettant de récupérer les données pour savoir sur quelle page on doit aller
//id => donne la page à afficher
//		1 : emprunt
//		2 : retour
//el => donne l'id de l'élève (IdELEVE)
//li => donne l'id du livre (IdLIVRE)
//
//(int) transforme la valeur en nombre entier : si quelqu'un tape n'importe quoi
//dans la barre d'adresse, on obtient 0 (protection contre l'injection SQL).
//?? 0 (PHP 7 et plus) donne 0 si la variable n'existe pas dans l'adresse.
$id = (int) ($_GET['id'] ?? 0);
$el = (int) ($_GET['el'] ?? 0);
$li = (int) ($_GET['li'] ?? 0);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<!-- Adapte l'affichage à la largeur de l'écran (tablette, téléphone) -->
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bibliothèque</title>
<link rel="icon" href="images/icone.png">
<link rel="stylesheet" href="styles.css">
<!-- defer : le script est exécuté une fois la page entièrement chargée -->
<script src="script.js" defer></script>
</head>
<body>
	<!-- L'application : un bandeau en haut, le contenu en dessous -->
	<div id="application">
		<!-- Le bandeau : identité de l'application et navigation -->
		<header id="bandeau">
			<div class="identite">
				<img class="logo" src="images/icone.png" alt="Logo">
				<div class="nom-app">
					<h1 class="titre">Bibliothèque <span>CP</span></h1>
					<p class="sous-titre">En avant les histoires !</p>
				</div>
			</div>

			<div class="navigation">
				<p class="date"><?php echo "Le " . jourdate_fr(date('Y-m-d-w')); ?></p>
				<div class="boutons-navigation">
					<!-- Espace maîtresse -->
					<a class="lien-maitresse" href="maitresse/">
						<img src="images/maitresse.png" alt="">
						Partie maîtresse
					</a>

					<!-- Étape précédente -->
					<?php
					$precedent = etape_precedente($id, $el, $li);
					if ($precedent != '') {
						echo '<a class="precedent" href="' . h($precedent) . '" title="Revenir à l\'étape d\'avant"><img src="images/precedent.png" alt="Précédent"></a>';
					}
					?>

					<!-- Retour à l'accueil -->
					<a class="accueil" href="?" title="Retour à l'accueil">
						<img src="images/accueil.png" alt="Accueil">
					</a>
				</div>
			</div>
		</header>
		<!-- Fil d'étapes (rempli par script.js selon l'adresse) -->
		<nav id="etapes" aria-label="Étapes"></nav>
		<!-- Corps de la page -->
		<main id="contenu">
			<!-- Définit la page qui doit être ouverte -->
			<?php
			switch ($id) {
				/* affiche la page d'accueil */
				case 0:
					include 'accueil.php';
					break;
				/* affiche la page d'emprunt d'un livre */
				case 1:
					switch ($el) {
						/* affiche la liste des élèves qui n'ont pas de livre */
						case 0:
							include 'eleve1.php';
							break;
						default:
							switch ($li) {
								/* affiche la liste des livres disponibles */
								case 0:
									include 'livre1.php';
									break;
								/* indique que le livre a été emprunté */
								default:
									include 'emprunt1.php';
									break;
							}
							break;
					}
					break;
				/* affiche la page de retour d'un livre */
				case 2:
					switch ($el) {
						/* affiche la liste des élèves qui ont un livre en cours d'emprunt */
						case 0:
							include 'eleve2.php';
							break;
						default:
							switch ($li) {
								/* affiche la liste des livres empruntés par l'élève */
								case 0:
									include 'livre2.php';
									break;
								/* indique que le livre a été rendu */
								default:
									include 'retour2.php';
									break;
							}
							break;
					}
					break;
				/* valeur inconnue : retour à l'accueil */
				default:
					include 'accueil.php';
					break;
			}
			?>
		</main>
	</div>
</body>
</html>
