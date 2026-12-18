<?php
/* Images déjà attribuées à un élève (pour les signaler dans la liste) */
$utilisees = $bdd->query("SELECT ImageEleve FROM ELEVE WHERE ImageEleve IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
?>
<!-- Formulaire d'ajout d'un élève : les données sont envoyées à admin10.php (id=10&el=1) -->
<form class="formulaire" action="?id=10&el=1" method="post">
	<div class="champs">
		<label for="nom">Nom de l'élève</label>
		<!-- required et maxlength : le navigateur vérifie avant l'envoi (45 = taille de NomEleve) -->
		<input type="text" id="nom" name="nom" maxlength="45" required autofocus class="majuscules">

		<label for="prenom">Prénom de l'élève</label>
		<input type="text" id="prenom" name="prenom" maxlength="45" required>

		<label for="image">Image de l'élève</label>
		<?php select_images('eleve', 'image', $utilisees); ?>
	</div>
	<!-- Aperçu de l'image choisie (mis à jour par script.js) -->
	<figure class="apercu">
		<img id="apercu-image" src="<?php echo h(chemin_image('eleve', '')); ?>" alt="Aperçu de l'image">
		<figcaption>Aperçu</figcaption>
	</figure>
	<button type="submit" class="bouton">Enregistrer</button>
</form>
