<?php
/* Enregistrement d'un nouveau livre */
$titre = trim($_POST['titre'] ?? '');
$image = trim($_POST['image'] ?? '');

if ($titre == '') {
    echo '<p class="message erreur">Veuillez saisir un titre de livre !</p>';
    echo '<p><a class="bouton" href="?id=12">‹ Revenir au formulaire</a></p>';
    return;
}
if (mb_strlen($titre) > 100) {
    echo '<p class="message erreur">Le titre ne doit pas dépasser 100 caractères.</p>';
    echo '<p><a class="bouton" href="?id=12">‹ Revenir au formulaire</a></p>';
    return;
}
if (!in_array($image, liste_images('livre'))) {
    $image = null;
}

/* Le titre est enregistré en majuscules, comme dans le jeu d'essai */
$titre = mb_strtoupper($titre, 'UTF-8');

/* Un nouveau livre arrive sur l'étagère : il est disponible (CdETAT = 1) */
$Req = $bdd->prepare("INSERT INTO LIVRE (TitreLivre, CdETAT, ImageLivre) VALUES (?, 1, ?)");
$Req->execute([$titre, $image]);
$nouveau = $bdd->lastInsertId();

echo '<section class="resultat ajout">';
echo '<figure class="fiche">';
echo '<img src="' . h(chemin_image('livre', $image)) . '" alt="">';
echo '<figcaption>' . h($titre) . '</figcaption>';
echo '</figure>';
echo '<p class="message succes">Le livre <b>' . h($titre) . '</b> a été enregistré (n° ' . (int) $nouveau . ') : il est disponible.</p>';
echo '<p><a class="bouton" href="?id=12">Ajouter un autre livre</a></p>';
echo '</section>';
