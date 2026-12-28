<?php
/* ====================================================================
 * Fonctions utilisées dans plusieurs pages du site
 * ==================================================================== */

/* Nombre maximum de livres qu'un élève peut avoir en même temps */
const MAX_EMPRUNTS = 3; /* Limite les prêts simultanés par élève. */

function icone_bureau(string $nom): void /* Affiche une icône du tableau de bord. */
{ /* Ouvre le rendu de l’icône. */
    echo '<svg aria-hidden="true"><use href="' . racine() . 'images/tableau-de-bord.svg#' . h($nom) . '"/></svg>'; /* Construit l’adresse du symbole SVG depuis la racine. */
} /* Termine le rendu du symbole. */

/* Fonction donnant le mois en français (1 => janvier)
 * match est une nouveauté de PHP 8 : il remplace un switch et renvoie directement une valeur */
function mois_fr($mois) /* Convertit un numéro de mois en libellé français. */
{ /* Ouvre la conversion du mois. */
    return match ((int) $mois) { /* Choisit le mois après conversion en entier. */
        1  => 'janvier', /* Associe le mois 1 à janvier. */
        2  => 'février', /* Associe le mois 2 à février. */
        3  => 'mars', /* Associe le mois 3 à mars. */
        4  => 'avril', /* Associe le mois 4 à avril. */
        5  => 'mai', /* Associe le mois 5 à mai. */
        6  => 'juin', /* Associe le mois 6 à juin. */
        7  => 'juillet', /* Associe le mois 7 à juillet. */
        8  => 'août', /* Associe le mois 8 à août. */
        9  => 'septembre', /* Associe le mois 9 à septembre. */
        10 => 'octobre', /* Associe le mois 10 à octobre. */
        11 => 'novembre', /* Associe le mois 11 à novembre. */
        12 => 'décembre', /* Associe le mois 12 à décembre. */
        default => '', /* Renvoie un libellé vide si le mois est invalide. */
    }; /* Termine la correspondance des mois. */
} /* Termine la conversion du mois. */

/* Fonction donnant le jour de la semaine en français (0 => dimanche) */
function jour_fr($jour) /* Traduit le numéro du jour renvoyé par PHP. */
{ /* Ouvre la conversion du jour. */
    return match ((int) $jour) { /* Sélectionne le jour de la semaine par son numéro. */
        0 => 'dimanche', /* Associe le jour 0 à dimanche. */
        1 => 'lundi', /* Associe le jour 1 à lundi. */
        2 => 'mardi', /* Associe le jour 2 à mardi. */
        3 => 'mercredi', /* Associe le jour 3 à mercredi. */
        4 => 'jeudi', /* Associe le jour 4 à jeudi. */
        5 => 'vendredi', /* Associe le jour 5 à vendredi. */
        6 => 'samedi', /* Associe le jour 6 à samedi. */
        default => '', /* Ignore un numéro de jour inconnu. */
    }; /* Termine la correspondance des jours. */
} /* Termine la conversion du jour. */

/* Fonction donnant la date sous la forme suivante : 2 mai 2011
 * $val_date est au format anglais : aaaa-mm-jj */
function date_fr($val_date) /* Formate une date SQL pour la lecture en français. */
{ /* Commence la conversion de la date. */
    list($annee, $mois, $jour) = explode('-', $val_date); /* Sépare année, mois et jour. */
    return (int) $jour . ' ' . mois_fr($mois) . ' ' . $annee; /* Affiche le jour sans zéro, le mois en lettres et l’année. */
} /* Termine le formatage de la date. */

/* Fonction donnant la date sous la forme suivante : lundi 2 mai 2011
 * $val_date est au format aaaa-mm-jj-w (w = numéro du jour de la semaine) */
function jourdate_fr($val_date) /* Prépare la date complète du bandeau. */
{ /* Commence le formatage avec le jour de la semaine. */
    list($annee, $mois, $jour, $nb_jour) = explode('-', $val_date); /* Extrait aussi le numéro du jour de la semaine. */
    return jour_fr($nb_jour) . ' ' . (int) $jour . ' ' . mois_fr($mois) . ' ' . $annee; /* Fait précéder la date du nom du jour. */
} /* Termine le formatage du bandeau. */

/* Fonction protégeant un texte avant de l'afficher dans la page HTML
 * (évite qu'un nom contenant < ou > casse la page) */
function h($texte) /* Protège les textes insérés dans le HTML. */
{ /* Commence l’échappement. */
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8'); /* Encode les caractères réservés et les deux types de guillemets. */
} /* Termine l’échappement. */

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
function chemin_image($dossier, $nom) /* Détermine le fichier à afficher. */
{ /* Commence la recherche de l’image. */
    $chemin = $dossier . '/' . (string) $nom; /* Conserve les majuscules du nom enregistré pour retrouver le fichier sur le serveur. */
    if (empty($nom) || !file_exists(__DIR__ . '/' . $chemin)) { /* Détecte un nom vide ou un fichier introuvable. */
        $chemin = $dossier . '/SANS_IMAGE.png'; /* Utilise l’image de remplacement du dossier. */
    } /* Termine le choix de l’image. */
    return $chemin; /* Renvoie le chemin relatif obtenu. */
} /* Termine la recherche de l’image. */

/* Fonction donnant le chemin vers la racine du site :
 * '' pour les pages élèves, '../' pour les pages du dossier maitresse */
function racine() /* Détermine le préfixe des liens vers la racine. */
{ /* Commence la lecture du préfixe. */
    return defined('RACINE') ? RACINE : ''; /* Utilise le préfixe de la page ou une chaîne vide. */
} /* Termine la résolution du préfixe. */

/* Fonction créant le lien (image + texte) d'un élève ou d'un livre dans la grille
 * $lien    : adresse de la page suivante (ex : ?id=1&el=3)
 * $dossier : "eleve" ou "livre"
 * $image   : nom de l'image (peut être vide)
 * $texte   : texte affiché sous l'image
 * $detail  : (facultatif) petite ligne affichée sous le texte, ex : la date de retour prévue
 * $classe  : (facultatif) classe CSS ajoutée au lien, ex : "en-retard" pour l'afficher en rouge */
function case_grille($lien, $dossier, $image, $texte, $detail = '', $classe = '') /* Construit le lien HTML d’une case de grille. */
{ /* Prépare les éléments facultatifs de la case. */
    $petit = $detail !== '' ? '<small class="detail">' . h($detail) . '</small>' : ''; /* Ajoute une précision seulement si elle existe. */
    $plus  = $classe !== '' ? ' ' . h($classe) : ''; /* Prépare une classe supplémentaire, par exemple pour un retard. */
    /* S'il n'y a pas d'image, le texte est écrit plus gros (classe lien2) */
    if (empty($image)) { /* Prévoit une version sans illustration. */
        return '<a class="lien2' . $plus . '" href="' . h($lien) . '"><span>' /* Ouvre le lien textuel vers la destination fournie. */
        . h($texte) . '</span>' . $petit . '</a>'; /* Affiche le libellé protégé et le détail éventuel. */
    } /* Termine le cas sans illustration. */
    /* Le navigateur charge l'image seulement quand elle devient visible */
    return '<a class="lien1' . $plus . '" href="' . h($lien) . '">' /* Ouvre le lien illustré vers la destination fournie. */
         . '<img src="' . h(chemin_image($dossier, $image)) . '" alt="">' /* Ajoute l’image choisie pour la case. */
         . '<span>' . h($texte) . '</span>' . $petit . '</a>'; /* Ajoute le libellé et referme le lien. */
} /* Termine la construction de la case. */

/* Carte réservée au parcours élève : photo, prénom, nom et livres en cours. */
function case_eleve($lien, $image, $prenom, $nom, $nbLivres = 0, $selectionnee = false, $modeRetour = false) /* Prépare la carte cliquable d’un élève. */
{ /* Commence l’assemblage de la carte. */
    $classeSelection = $selectionnee ? ' selectionnee' : ''; /* Marque la sélection si cet élève est actif. */
    $badge = ''; /* Prévoit une carte sans compteur par défaut. */

    if ($nbLivres > 0) { /* Réserve le badge aux élèves ayant des prêts. */
        $iconeLivre = $modeRetour ? 'compte-etape-emprunter-2.png' : 'compte-etape-emprunter-1.png'; /* Choisit le pictogramme selon le parcours. */
        $badge = '<span class="badge-livres">' /* Ouvre le badge de comptage. */
               . '<img src="' . h(racine() . 'images/' . $iconeLivre) . '" alt="">' /* Insère le pictogramme à partir de la racine. */
               . h($nbLivres) /* Affiche le nombre de livres. */
               . '</span>'; /* Referme le badge. */
    } /* Termine la préparation du compteur. */

    return '<a class="carte-eleve' . $classeSelection . '" href="' . h($lien) . '">' /* Relie la carte à l’action prévue pour cet élève. */
         . '<div class="photo-eleve">' /* Ouvre la zone du portrait. */
         . '<img src="' . h(chemin_image('eleve', $image)) . '" alt="" loading="lazy">' /* Affiche la photo ou l’image de remplacement. */
         . '</div>' /* Referme la zone du portrait. */
         . '<div class="infos-eleve">' /* Ouvre la zone d’identité. */
         . '<span class="prenom-eleve">' . h($prenom) . '</span>' /* Affiche le prénom protégé. */
         . '<span class="nom-eleve">' . h($nom) . '</span>' /* Affiche le nom protégé. */
         . $badge /* Ajoute le compteur s’il existe. */
         . '</div>' /* Referme la zone d’identité. */
         . '</a>'; /* Termine le lien de la carte. */
} /* Termine la construction de la carte. */

/* Une seule grille responsive, sans cases vides ni lignes imposées par PHP. */
function afficher_grille_eleves($tableau) /* Affiche les cartes des élèves. */
{ /* Commence le rendu de la grille. */
    if (count($tableau) === 0) { /* Vérifie si la liste est vide. */
        afficher_grille($tableau); /* Délègue le message de liste vide à la grille commune. */
        return; /* Évite de produire un conteneur vide. */
    } /* Termine le cas de la liste vide. */

    echo '<div class="grille grille-eleves">'; /* Crée la grille adaptée aux portraits. */
    foreach ($tableau as $case) { /* Parcourt les cartes déjà construites. */
        echo $case; /* Insère la carte courante. */
    } /* Termine le parcours des cartes. */
    echo '</div>'; /* Referme la grille des élèves. */
} /* Termine le rendu des cartes. */

/* Fonction donnant l'adresse de l'étape précédente du parcours élève
 *   liste des élèves (el = 0)      => accueil
 *   liste des livres (li = 0)      => liste des élèves
 *   confirmation (el et li donnés) => liste des livres du même élève */
function etape_precedente($id, $el, $li) /* Calcule la destination du bouton précédent. */
{ /* Examine les choix déjà effectués. */
    if ($id == 0) { /* Reconnaît la page d’accueil. */
        return '';                  // déjà sur l'accueil : pas de bouton
    } /* Termine le cas de l’accueil. */
    if ($el == 0) { /* Détecte l’absence de sélection d’élève. */
        return '?'; /* Renvoie à l’accueil sans paramètres. */
    } /* Termine le cas sans élève. */
    if ($li == 0) { /* Vérifie si le livre reste à choisir. */
        return '?id=' . $id; /* Revient au choix de l’élève dans le même parcours. */
    } /* Termine le cas sans livre. */
    return '?id=' . $id . '&el=' . $el; /* Conserve l’élève pour revenir à ses livres. */
} /* Termine le calcul du lien précédent. */

/* Fonction affichant une liste de cases dans un tableau de $NbrCol colonnes
 * S'il n'y a rien à afficher, on affiche l'image "vide" */
function afficher_grille($tableau, $NbrCol = 7, $confirmer = '') /* Affiche des cases par rangées de largeur configurable. */
{ /* Commence le rendu de la grille commune. */
    if (count($tableau) == 0) { /* Vérifie si des cases sont disponibles. */
        echo '<div class="message vide">Aucun résultat</div>'; /* Signale l’absence de résultat. */
        return; /* Évite de dessiner une grille vide. */
    } /* Termine le cas sans résultat. */

    /* La grille est faite de blocs <div> mis en forme par CSS Grid (voir styles.css).
     * --colonnes transmet le nombre de colonnes à la feuille de style. */
    /* $confirmer (facultatif) : question posée par script.js avant d'ouvrir le lien
     * (utilisé par la maîtresse pour les suppressions) */
    $attribut = $confirmer ? ' data-confirmer="' . h($confirmer) . '"' : ''; /* Transmet au JavaScript la question de confirmation éventuelle. */
    echo '<div class="grille" style="--colonnes: ' . (int) $NbrCol . '"' . $attribut . '>'; /* Définit les colonnes CSS et ajoute la confirmation facultative. */
    /* array_chunk découpe le tableau en lignes de $NbrCol cases */
    foreach (array_chunk($tableau, $NbrCol) as $ligne) { /* Découpe les cases en rangées. */
        echo '<div class="ligne">'; /* Ouvre une rangée. */
        foreach ($ligne as $case) { /* Parcourt les cases de cette rangée. */
            echo '<div class="case">' . $case . '</div>'; /* Insère le contenu HTML de la case. */
        } /* Termine les cases remplies. */
        /* Complète la dernière ligne avec des cases vides */
        for ($i = count($ligne); $i < $NbrCol; $i++) { /* Calcule combien de places restent libres. */
            echo '<div class="case case-vide"></div>'; /* Ajoute une case vide pour maintenir l’alignement. */
        } /* Termine le remplissage de la rangée. */
        echo '</div>'; /* Referme la rangée. */
    } /* Termine le parcours des rangées. */
    echo '</div>'; /* Referme le conteneur de la grille. */
} /* Termine le rendu de la grille commune. */
