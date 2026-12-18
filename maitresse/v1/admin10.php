<?php
/* Enregistrement d'un nouvel élève
 * trim() retire les espaces au début et à la fin de la saisie */
$nom    = trim($_POST['nom'] ?? '');
$prenom = trim($_POST['prenom'] ?? '');
$image  = trim($_POST['image'] ?? '');

/* Vérifications (le navigateur vérifie déjà, mais on ne fait jamais confiance au formulaire) */
if ($nom == '' || $prenom == '') {
    echo '<p class="message erreur">Veuillez saisir un nom et un prénom !</p>';
    echo '<p><a class="bouton" href="?id=10">‹ Revenir au formulaire</a></p>';
    return;
}
if (mb_strlen($nom) > 45 || mb_strlen($prenom) > 45) {
    echo '<p class="message erreur">Le nom et le prénom ne doivent pas dépasser 45 caractères.</p>';
    echo '<p><a class="bouton" href="?id=10">‹ Revenir au formulaire</a></p>';
    return;
}
/* L'image doit faire partie de la liste ; sinon pas d'image (NULL dans la base) */
if (!in_array($image, liste_images('eleve'))) {
    $image = null;
}

/* Le nom est enregistré en majuscules, comme dans le jeu d'essai
 * mb_strtoupper gère les accents (é => É) */
$nom = mb_strtoupper($nom, 'UTF-8');

/* Requête préparée : les ? sont remplacés par les valeurs, sans risque d'injection SQL */
$Req = $bdd->prepare("INSERT INTO ELEVE (NomEleve, PrenomEleve, ImageEleve) VALUES (?, ?, ?)");
$Req->execute([$nom, $prenom, $image]);

/* lastInsertId() donne le numéro (AUTO_INCREMENT) attribué au nouvel élève */
$nouveau = $bdd->lastInsertId();

echo '<section class="resultat ajout">';
echo '<figure class="fiche">';
echo '<img src="' . h(chemin_image('eleve', $image)) . '" alt="">';
echo '<figcaption>' . h($prenom . ' ' . $nom) . '</figcaption>';
echo '</figure>';
echo '<p class="message succes">L\'élève <b>' . h($prenom . ' ' . $nom) . '</b> a été enregistré (n° ' . (int) $nouveau . ').</p>';
echo '<p><a class="bouton" href="?id=10">Ajouter un autre élève</a></p>';
echo '</section>';
