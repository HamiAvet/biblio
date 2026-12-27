<?php
/* =====================================================================
 * Espace de la maîtresse : consulter les emprunts et gérer les tables
 * ELEVE et LIVRE.
 * Ce dossier réutilise la connexion, les fonctions, la feuille de style,
 * le script et les images du site (un dossier plus haut : ../).
 * ===================================================================== */

/* Chemin vers la racine du site, utilisé par chemin_image() et afficher_grille() */
const RACINE = '../'; /* Permet aux pages de remonter au dossier commun du site. */

//Lance la connexion avec la base de données et charge les fonctions du site
require_once __DIR__ . '/session.php'; /* Reprend la session avant tout affichage. */
require_once __DIR__ . '/../connection.php'; /* Charge la connexion à la base sans la dupliquer. */
include "../fonction.php"; /* Importe les fonctions partagées avec le parcours élève. */

//Paramétrage permettant de savoir sur quelle page on doit aller
//id => donne la page à afficher
//		1 à 5   : consultation
//		10 à 15 : gestion des élèves et des livres
//el => donne l'id de l'élève (IdELEVE)
//li => donne l'id du livre (IdLIVRE)
$id = (int) ($_GET['id'] ?? 0); /* Lit le numéro de page, zéro pour le tableau de bord. */
$el = (int) ($_GET['el'] ?? 0); /* Récupère le numéro d’élève ou zéro sans sélection. */
$li = (int) ($_GET['li'] ?? 0); /* Récupère le numéro de livre ou zéro sans sélection. */

$precedent = match ($id) { /* Adapte le lien précédent à la page demandée. */
    2 => '?', /* Revient des prêts individuels au tableau de bord. */
    5 => $el > 0 ? '?id=2&el=' . $el : '?', /* Restaure l’élève consulté ou revient à l’accueil général. */
    11, 14 => $el ? '?id=' . $id : '?', /* Revient à la liste des élèves ou au tableau de bord. */
    13, 15 => $li ? '?id=' . $id : '?', /* Revient à la liste des livres ou au tableau de bord. */
    default => etape_precedente($id, $el, $li), /* Délègue les autres parcours au calcul commun. */
}; /* Termine le choix de la destination. */

/* Titre affiché en haut de chaque page (match : PHP 8) */
$titre = match ($id) { /* Associe un titre à chaque numéro de page. */
    1  => 'Liste des livres empruntés par la classe', /* Identifie les prêts actifs de la classe. */
    2  => 'Liste des livres empruntés par un élève', /* Nomme la consultation par lecteur. */
    3  => 'Liste des élèves qui ont emprunté un livre', /* Nomme la consultation des lecteurs d’un livre. */
    4  => 'Tous les livres', /* Identifie le catalogue complet. */
    5  => $el > 0 ? 'Historique des emprunts de l’élève' : 'Tous les emprunts', /* Distingue l’historique individuel du registre général. */
    10 => 'Ajouter un élève', /* Identifie la création d’une fiche élève. */
    11 => 'Supprimer un élève', /* Identifie la suppression d’une fiche élève. */
    12 => 'Ajouter un livre', /* Identifie la création d’un exemplaire. */
    13 => 'Retirer un livre', /* Identifie le retrait des prêts. */
    14 => 'Modifier un élève', /* Identifie la correction des données d’un élève. */
    15 => 'Modifier un livre', /* Identifie la modification d’un livre. */
    default => 'Espace de la maîtresse', /* Nomme l’espace par défaut. */
}; /* Termine le choix du titre. */

if (isset($_SESSION['maitresse']) && in_array($id, [10, 11, 14], true)) { /* Réserve le traitement des élèves aux pages autorisées après connexion. */
    require __DIR__ . '/gestion-eleves.php'; /* Prépare les fiches élèves avant l’envoi du HTML. */
} /* Termine le traitement préalable des élèves. */
if (isset($_SESSION['maitresse']) && in_array($id, [12, 13, 15], true)) { /* Vérifie la session et les trois pages de gestion du catalogue. */
    require __DIR__ . '/gestion-livres.php'; /* Traite les livres avant toute redirection éventuelle. */
} /* Termine le traitement préalable du catalogue. */
?>
<!DOCTYPE html>
<html lang="fr">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<title>Bibliothèque – <?php echo h($titre); /* Affiche le titre protégé dans l’onglet. */ ?></title>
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
					<p class="date"><?php echo "Le " . jourdate_fr(date('Y-m-d-w')); /* Affiche la date française du bandeau. */ ?></p>
					<div class="boutons-navigation">
						<?php if (isset($_SESSION['maitresse'])) { /* Réserve la déconnexion à une session active. */ ?>
							<form method="post" action="deconnexion.php">
								<button class="deconnexion" type="submit">
									<svg aria-hidden="true"><use href="../images/tableau-de-bord.svg#sortie"/></svg>
									Déconnexion
								</button>
							</form>
						<?php } else { /* Propose l’espace élèves avant connexion. */ ?>
							<a class="lien-eleves" href="../">
								<img src="../images/eleve.png" alt="">
								Partie élèves
							</a>
						<?php } /* Termine le choix du bouton de navigation. */ ?>
						<!-- Étape précédente -->
						<?php
						if ($precedent != '') { /* Vérifie qu’un retour est possible. */
							echo '<a class="precedent" href="' . h($precedent) . '" title="Revenir à l\'étape d\'avant"><img src="../images/precedent.png" alt="Précédent"></a>'; /* Affiche le bouton vers la destination calculée. */
						} /* Termine l’affichage du bouton précédent. */
						?>
						<!-- Retour à l'accueil -->
						<a class="accueil" href="?" title="Retour à l'accueil">
							<img src="../images/accueil.png" alt="Accueil">
						</a>
					</div>
				</div>
			</header>
			<?php if (isset($_SESSION['maitresse'])) { /* Réserve les pages de gestion aux sessions connectées. */
				$page = match ($id) { /* Détermine le fichier à inclure dans une liste fixe. */
					1 => 'livres-empruntes-par-classe.php', /* Affiche les livres encore empruntés par la classe. */
					2 => 'livres-empruntes-par-eleve.php', /* Affiche les prêts de l’élève sélectionné. */
					3 => 'eleves-ayant-emprunte-livre.php', /* Affiche les lecteurs successifs d’un livre. */
					4 => 'tous-livres.php', /* Présente les exemplaires et leur disponibilité. */
					5 => $el > 0 ? 'historique-eleve.php' : 'emprunts.php', /* Choisit le registre complet ou l’historique d’un élève. */
					10, 11, 14 => 'formulaire-eleve.php', /* Partage le formulaire des trois actions sur les élèves. */
					12, 13, 15 => 'formulaire-livre.php', /* Partage le formulaire des trois actions sur les livres. */
					default => 'tableau-de-bord.php', /* Utilise le tableau de bord pour les autres valeurs. */
				}; /* Termine la sélection du fichier. */
				require __DIR__ . '/' . $page; /* Insère la page choisie sous le bandeau. */
			} else { /* Affiche le formulaire si la maîtresse est déconnectée. */ ?>
			<main id="contenu">
					<form class="connexion-maitresse" action="connexion.php" method="post" aria-labelledby="titre-connexion">
						<div class="cadenas"><img src="../images/lock.png" alt=""></div>
						<h2 id="titre-connexion">Espace de la maîtresse</h2>
						<p>Connectez-vous pour gérer la bibliothèque.</p>
						<?php if (!empty($erreur)) { /* Vérifie la présence d’un message de connexion. */ ?>
							<div role="alert" class="erreur-connexion" tabindex="-1" autofocus>
								<div>
									<strong><?= h($erreur) /* Affiche l’erreur comme texte protégé. */ ?></strong>
									Vérifiez votre identifiant, puis ressaisissez votre mot de passe en respectant les majuscules et les minuscules.
								</div>
							</div>
						<?php } /* Termine l’alerte de connexion. */ ?>
						<label for="login">Identifiant</label>
						<div class="champ">
							<img src="../images/user.png" alt="">
							<input id="login" name="login" autocomplete="username" placeholder="Votre identifiant" value="<?= h($login ?? '') /* Conserve l’identifiant après un essai infructueux. */ ?>" required>
						</div>
						<label for="mdp">Mot de passe</label>
						<div class="champ">
							<img src="../images/lock.png" alt="">
							<input type="password" id="mdp" name="mdp" autocomplete="current-password" placeholder="Votre mot de passe" required>
							<button type="button" class="voir-mdp" aria-controls="mdp" aria-label="Afficher le mot de passe" aria-pressed="false" hidden>
								<?php if (is_file(__DIR__ . '/../images/eye.png')) { /* Privilégie l’icône locale de visibilité du mot de passe. */ ?>
									<img src="../images/eye.png" alt="">
								<?php } else { /* Utilise le dessin SVG si le fichier manque. */ ?>
									<svg viewBox="0 0 24 24" aria-hidden="true">
										<path d="M1 12Q12 -3 23 12Q12 27 1 12Z"/>
										<circle cx="12" cy="12" r="3"/>
										<path class="barre" d="M3 3L21 21"/>
									</svg>
								<?php } /* Termine la sélection de l’icône. */ ?>
							</button>
						</div>
						<button type="submit">Se connecter <img src="../images/suivant.png" alt=""></button>
					</form>
			</main>
			<?php } /* Termine le choix entre connexion et espace privé. */ ?>
		</div>
	</body>
</html>
