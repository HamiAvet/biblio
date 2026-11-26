<?php
/* ====================================================================
 * Fonctions utilisées dans plusieurs pages du site
 * ==================================================================== */

/* Fonction donnant le mois en français (1 => janvier)
 * match est une nouveauté de PHP 8 : il remplace un switch et renvoie directement une valeur */
function mois_fr($mois)
{
    return match ((int) $mois) {
        1  => 'janvier',
        2  => 'février',
        3  => 'mars',
        4  => 'avril',
        5  => 'mai',
        6  => 'juin',
        7  => 'juillet',
        8  => 'août',
        9  => 'septembre',
        10 => 'octobre',
        11 => 'novembre',
        12 => 'décembre',
        default => '',
    };
}

/* Fonction donnant le jour de la semaine en français (0 => dimanche) */
function jour_fr($jour)
{
    return match ((int) $jour) {
        0 => 'dimanche',
        1 => 'lundi',
        2 => 'mardi',
        3 => 'mercredi',
        4 => 'jeudi',
        5 => 'vendredi',
        6 => 'samedi',
        default => '',
    };
}

/* Fonction donnant la date sous la forme suivante : 2 mai 2011
 * $val_date est au format anglais : aaaa-mm-jj */
function date_fr($val_date)
{
    list($annee, $mois, $jour) = explode('-', $val_date);
    return (int) $jour . ' ' . mois_fr($mois) . ' ' . $annee;
}

/* Fonction donnant la date sous la forme suivante : lundi 2 mai 2011
 * $val_date est au format aaaa-mm-jj-w (w = numéro du jour de la semaine) */
function jourdate_fr($val_date)
{
    list($annee, $mois, $jour, $nb_jour) = explode('-', $val_date);
    return jour_fr($nb_jour) . ' ' . (int) $jour . ' ' . mois_fr($mois) . ' ' . $annee;
}

/* Fonction transformant une date française (jj/mm/aaaa) en date anglaise (aaaa-mm-jj) */
function datefr2en($val_date)
{
    $date = DateTime::createFromFormat('d/m/Y', $val_date);
    return $date ? $date->format('Y-m-d') : '';
}

/* Fonction protégeant un texte avant de l'afficher dans la page HTML
 * (évite qu'un nom contenant < ou > casse la page) */
function h($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

/* Fonction donnant le chemin de l'image d'un élève ou d'un livre
 * $dossier : "eleve" ou "livre"
 * $nom     : valeur de la colonne ImageEleve ou ImageLivre (ex : IMAGE1 => eleve/image1.png)
 * Si l'image n'existe pas, on affiche l'image SANS_IMAGE.png du dossier */
function chemin_image($dossier, $nom)
{
    $chemin = $dossier . '/' . strtolower((string) $nom) . '.png';
    if (empty($nom) || !file_exists(__DIR__ . '/' . $chemin)) {
        $chemin = $dossier . '/SANS_IMAGE.png';
    }
    return $chemin;
}

/* Fonction créant le lien (image + texte) d'un élève ou d'un livre dans la grille
 * $lien    : adresse de la page suivante (ex : ?id=1&el=3)
 * $dossier : "eleve" ou "livre"
 * $image   : nom de l'image (peut être vide)
 * $texte   : texte affiché sous l'image */
function case_grille($lien, $dossier, $image, $texte)
{
    /* S'il n'y a pas d'image, le texte est écrit plus gros (classe lien2) */
    if (empty($image)) {
        return '<a class="lien2" href="' . h($lien) . '">' . h($texte) . '</a>';
    }
    /* loading="lazy" : le navigateur charge l'image seulement quand elle devient visible */
    return '<a class="lien1" href="' . h($lien) . '">'
         . '<img src="' . h(chemin_image($dossier, $image)) . '" alt="" loading="lazy">'
         . '<span>' . h($texte) . '</span></a>';
}

/* Fonction affichant une liste de cases dans un tableau de $NbrCol colonnes
 * S'il n'y a rien à afficher, on affiche l'image "vide" */
function afficher_grille($tableau, $NbrCol = 7)
{
    if (count($tableau) == 0) {
        echo '<div class="vide"><img src="images/vide.gif" alt="Aucun résultat"></div>';
        return;
    }

    /* La grille est faite de blocs <div> mis en forme par CSS Grid (voir styles.css).
     * --colonnes transmet le nombre de colonnes à la feuille de style. */
    echo '<div class="grille" style="--colonnes: ' . (int) $NbrCol . '">';
    /* array_chunk découpe le tableau en lignes de $NbrCol cases */
    foreach (array_chunk($tableau, $NbrCol) as $ligne) {
        echo '<div class="ligne">';
        foreach ($ligne as $case) {
            echo '<div class="case">' . $case . '</div>';
        }
        /* Complète la dernière ligne avec des cases vides */
        for ($i = count($ligne); $i < $NbrCol; $i++) {
            echo '<div class="case case-vide"></div>';
        }
        echo '</div>';
    }
    echo '</div>';
}
