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
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../connection.php';
include "../fonction.php";

//Paramétrage permettant de savoir sur quelle page on doit aller
//id => donne la page à afficher
//		1 à 5   : consultation
//		10 à 15 : gestion des élèves et des livres
//el => donne l'id de l'élève (IdELEVE)
//li => donne l'id du livre (IdLIVRE)
$id = (int) ($_GET['id'] ?? 0);
$el = (int) ($_GET['el'] ?? 0);
$li = (int) ($_GET['li'] ?? 0);

$precedent = match ($id) {
    2 => '?',
    5 => $el > 0 ? '?id=2&el=' . $el : '?',
    11, 14 => $el ? '?id=' . $id : '?',
    13, 15 => $li ? '?id=' . $id : '?',
    default => etape_precedente($id, $el, $li),
};

/* Titre affiché en haut de chaque page (match : PHP 8) */
$titre = match ($id) {
    1  => 'Liste des livres empruntés par la classe',
    2  => 'Liste des livres empruntés par un élève',
    3  => 'Liste des élèves qui ont emprunté un livre',
    4  => 'Tous les livres',
    5  => $el > 0 ? 'Historique des emprunts de l’élève' : 'Tous les emprunts',
    10 => 'Ajouter un élève',
    11 => 'Supprimer un élève',
    12 => 'Ajouter un livre',
    13 => 'Retirer un livre',
    14 => 'Modifier un élève',
    15 => 'Modifier un livre',
    default => 'Espace de la maîtresse',
};

if (isset($_SESSION['maitresse']) && in_array($id, [10, 11, 14], true)) {
    require __DIR__ . '/gestion-eleves.php';
}
if (isset($_SESSION['maitresse']) && in_array($id, [12, 13, 15], true)) {
    require __DIR__ . '/gestion-livres.php';
}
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
				<div class="identite">
					<img class="logo" src="../images/icone.png" alt="Logo">
					<div class="nom-app">
						<h1 class="titre">Bibliothèque <span>CP</span></h1>
						<p class="sous-titre">En avant les histoires !</p>
					</div>
				</div>

				<div class="navigation">
					<p class="date"><?php echo "Le " . jourdate_fr(date('Y-m-d-w')); ?></p>
					<div class="boutons-navigation">
						<?php if (isset($_SESSION['maitresse'])) { ?>
							<form method="post" action="deconnexion.php">
								<button class="deconnexion" type="submit">
									<svg aria-hidden="true"><use href="../images/tableau-de-bord.svg#sortie"/></svg>
									Déconnexion
								</button>
							</form>
						<?php } else { ?>
							<a class="lien-eleves" href="../">
								<img src="../images/eleve.png" alt="">
								Partie élèves
							</a>
						<?php } ?>
						<!-- Étape précédente -->
						<?php
						if ($precedent != '') {
							echo '<a class="precedent" href="' . h($precedent) . '" title="Revenir à l\'étape d\'avant"><img src="../images/precedent.png" alt="Précédent"></a>';
						}
						?>
						<!-- Retour à l'accueil -->
						<a class="accueil" href="?" title="Retour à l'accueil">
							<img src="../images/accueil.png" alt="Accueil">
						</a>
					</div>
				</div>
			</header>
			<?php if (isset($_SESSION['maitresse'])) {
				$page = match ($id) {
					1 => 'livres-empruntes-par-classe.php',
					2 => 'livres-empruntes-par-eleve.php',
					3 => 'eleves-ayant-emprunte-livre.php',
					4 => 'tous-livres.php',
					5 => $el > 0 ? 'historique-eleve.php' : 'emprunts.php',
					10, 11, 14 => 'formulaire-eleve.php',
					12, 13, 15 => 'formulaire-livre.php',
					default => 'tableau-de-bord.php',
				};
				require __DIR__ . '/' . $page;
			} else { ?>
			<main id="contenu">
					<form class="connexion-maitresse" action="connexion.php" method="post" aria-labelledby="titre-connexion">
						<div class="cadenas"><img src="../images/lock.png" alt=""></div>
						<h2 id="titre-connexion">Espace de la maîtresse</h2>
						<p>Connectez-vous pour gérer la bibliothèque.</p>
						<?php if (!empty($erreur)) { ?>
							<div role="alert" class="erreur-connexion" tabindex="-1" autofocus>
								<div>
									<strong><?= h($erreur) ?></strong>
									Vérifiez votre identifiant, puis ressaisissez votre mot de passe en respectant les majuscules et les minuscules.
								</div>
							</div>
						<?php } ?>
						<label for="login">Identifiant</label>
						<div class="champ">
							<img src="../images/user.png" alt="">
							<input id="login" name="login" autocomplete="username" placeholder="Votre identifiant" value="<?= h($login ?? '') ?>" required>
						</div>
						<label for="mdp">Mot de passe</label>
						<div class="champ">
							<img src="../images/lock.png" alt="">
							<input type="password" id="mdp" name="mdp" autocomplete="current-password" placeholder="Votre mot de passe" required>
							<button type="button" class="voir-mdp" aria-controls="mdp" aria-label="Afficher le mot de passe" aria-pressed="false" hidden>
								<?php if (is_file(__DIR__ . '/../images/eye.png')) { ?>
									<img src="../images/eye.png" alt="">
								<?php } else { ?>
									<svg viewBox="0 0 24 24" aria-hidden="true">
										<path d="M1 12Q12 -3 23 12Q12 27 1 12Z"/>
										<circle cx="12" cy="12" r="3"/>
										<path class="barre" d="M3 3L21 21"/>
									</svg>
								<?php } ?>
							</button>
						</div>
						<button type="submit">Se connecter <img src="../images/suivant.png" alt=""></button>
					</form>
			</main>
			<?php } ?>
		</div>
	</body>
</html>
