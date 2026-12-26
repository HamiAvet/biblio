<?php
/* ====================================================================
 * Fonctions utilisées dans plusieurs pages du site
 * ==================================================================== */

/* Nombre maximum de livres qu'un élève peut avoir en même temps */
const MAX_EMPRUNTS = 3;

function icone_bureau(string $nom): void
{
    echo '<svg aria-hidden="true"><use href="' . racine() . 'images/tableau-de-bord.svg#' . h($nom) . '"/></svg>';
}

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
/*function chemin_image($dossier, $nom)
{
    $chemin = $dossier . '/' . strtolower((string) $nom) . '.png';
    if (empty($nom) || !file_exists(__DIR__ . '/' . $chemin)) {
        $chemin = $dossier . '/SANS_IMAGE.png';
    }
    /* RACINE est définie dans maitresse/index.php ('../') :
     * depuis le dossier maitresse, les images sont un dossier plus haut *
    return racine() . $chemin;
}*/
function chemin_image($dossier, $nom)
{
    $chemin = $dossier . '/' . strtolower((string) $nom);
    if (empty($nom) || !file_exists(__DIR__ . '/' . $chemin)) {
        $chemin = $dossier . '/SANS_IMAGE.png';
    }
    return $chemin;
}

/* Fonction donnant le chemin vers la racine du site :
 * '' pour les pages élèves, '../' pour les pages du dossier maitresse */
function racine()
{
    return defined('RACINE') ? RACINE : '';
}

/* Fonction créant le lien (image + texte) d'un élève ou d'un livre dans la grille
 * $lien    : adresse de la page suivante (ex : ?id=1&el=3)
 * $dossier : "eleve" ou "livre"
 * $image   : nom de l'image (peut être vide)
 * $texte   : texte affiché sous l'image
 * $detail  : (facultatif) petite ligne affichée sous le texte, ex : la date de retour prévue
 * $classe  : (facultatif) classe CSS ajoutée au lien, ex : "en-retard" pour l'afficher en rouge */
function case_grille($lien, $dossier, $image, $texte, $detail = '', $classe = '')
{
    $petit = $detail !== '' ? '<small class="detail">' . h($detail) . '</small>' : '';
    $plus  = $classe !== '' ? ' ' . h($classe) : '';
    /* S'il n'y a pas d'image, le texte est écrit plus gros (classe lien2) */
    if (empty($image)) {
        return '<a class="lien2' . $plus . '" href="' . h($lien) . '"><span>'
        . h($texte) . '</span>' . $petit . '</a>';
    }
    /* Le navigateur charge l'image seulement quand elle devient visible */
    return '<a class="lien1' . $plus . '" href="' . h($lien) . '">'
         . '<img src="' . h(chemin_image($dossier, $image)) . '" alt="">'
         . '<span>' . h($texte) . '</span>' . $petit . '</a>';
}

/* Carte réservée au parcours élève : photo, prénom, nom et livres en cours. */
function case_eleve($lien, $image, $prenom, $nom, $nbLivres = 0, $selectionnee = false, $modeRetour = false)
{
    $classeSelection = $selectionnee ? ' selectionnee' : '';
    $badge = '';

    if ($nbLivres > 0) {
        $iconeLivre = $modeRetour ? 'compte-etape-emprunter-2.png' : 'compte-etape-emprunter-1.png';
        $badge = '<span class="badge-livres">'
               . '<img src="' . h(racine() . 'images/' . $iconeLivre) . '" alt="">'
               . h($nbLivres)
               . '</span>';
    }

    return '<a class="carte-eleve' . $classeSelection . '" href="' . h($lien) . '">'
         . '<div class="photo-eleve">'
         . '<img src="' . h(chemin_image('eleve', $image)) . '" alt="" loading="lazy">'
         . '</div>'
         . '<div class="infos-eleve">'
         . '<span class="prenom-eleve">' . h($prenom) . '</span>'
         . '<span class="nom-eleve">' . h($nom) . '</span>'
         . $badge
         . '</div>'
         . '</a>';
}

/* Une seule grille responsive, sans cases vides ni lignes imposées par PHP. */
function afficher_grille_eleves($tableau)
{
    if (count($tableau) === 0) {
        afficher_grille($tableau);
        return;
    }

    echo '<div class="grille grille-eleves">';
    foreach ($tableau as $case) {
        echo $case;
    }
    echo '</div>';
}

/* Fonction donnant l'adresse de l'étape précédente du parcours élève
 *   liste des élèves (el = 0)      => accueil
 *   liste des livres (li = 0)      => liste des élèves
 *   confirmation (el et li donnés) => liste des livres du même élève */
function etape_precedente($id, $el, $li)
{
    if ($id == 0) {
        return '';                  // déjà sur l'accueil : pas de bouton
    }
    if ($el == 0) {
        return '?';
    }
    if ($li == 0) {
        return '?id=' . $id;
    }
    return '?id=' . $id . '&el=' . $el;
}

/* Fonction affichant une liste de cases dans un tableau de $NbrCol colonnes
 * S'il n'y a rien à afficher, on affiche l'image "vide" */
function afficher_grille($tableau, $NbrCol = 7, $confirmer = '')
{
    if (count($tableau) == 0) {
        echo '<div class="message vide">Aucun résultat</div>';
        return;
    }

    /* La grille est faite de blocs <div> mis en forme par CSS Grid (voir styles.css).
     * --colonnes transmet le nombre de colonnes à la feuille de style. */
    /* $confirmer (facultatif) : question posée par script.js avant d'ouvrir le lien
     * (utilisé par la maîtresse pour les suppressions) */
    $attribut = $confirmer ? ' data-confirmer="' . h($confirmer) . '"' : '';
    echo '<div class="grille" style="--colonnes: ' . (int) $NbrCol . '"' . $attribut . '>';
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

/* Fonction donnant la liste des images d'un dossier ("eleve" ou "livre")
 * sous la forme utilisée dans la base : image1.png => IMAGE1
 * Elle sert à remplir les listes déroulantes de la maîtresse. */
function liste_images($dossier)
{
    $images = [];
    foreach (glob(__DIR__ . '/' . $dossier . '/*.png') as $fichier) {
        $nom = strtoupper(basename($fichier, '.png'));
        if ($nom != 'SANS_IMAGE') {
            $images[] = $nom;
        }
    }
    /* natsort : tri "naturel" (IMAGE2 avant IMAGE10) */
    natsort($images);
    return array_values($images);
}

/* Fonction affichant la liste déroulante des images d'un dossier
 * $nom_champ : nom du champ du formulaire
 * $utilisees : images déjà attribuées (elles sont signalées dans la liste) */
function select_images($dossier, $nom_champ, $utilisees = [])
{
    echo '<select name="' . h($nom_champ) . '" id="' . h($nom_champ) . '" data-apercu="apercu-' . h($nom_champ) . '">';
    echo '<option value="" data-src="' . h(chemin_image($dossier, '')) . '">(pas d\'image)</option>';
    foreach (liste_images($dossier) as $image) {
        $deja = in_array($image, $utilisees) ? ' (déjà utilisée)' : '';
        echo '<option value="' . h($image) . '" data-src="' . h(chemin_image($dossier, $image)) . '">'
           . h(strtolower($image) . '.png' . $deja) . '</option>';
    }
    echo '</select>';
}
