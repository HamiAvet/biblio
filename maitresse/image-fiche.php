<?php
// Réencoder les fichiers importés sans conserver le nom ni les métadonnées d'origine.
function importer_image_fiche(?array $fichier, string $dossier): ?string /* Importe une image facultative et renvoie le nom enregistré. */
{ /* Commence le traitement du fichier reçu. */
    if (!$fichier || $fichier['error'] === UPLOAD_ERR_NO_FILE) return null; /* Conserve la fiche sans nouvel import si aucun fichier n’est fourni. */
    if ($fichier['error'] !== UPLOAD_ERR_OK || $fichier['size'] > 2 * 1024 * 1024 /* Vérifie le résultat du transfert et la limite de deux mégaoctets. */
        || !is_uploaded_file($fichier['tmp_name'])) { /* Exige un fichier temporaire reçu par PHP. */
        throw new RuntimeException('Import impossible. Choisissez une image de 2 Mo maximum.'); /* Signale un échec de transfert ou de taille. */
    } /* Termine le contrôle du transfert. */
    if (!extension_loaded('gd')) { /* Vérifie la présence de la bibliothèque graphique. */
        throw new RuntimeException('L’extension PHP GD est nécessaire pour importer une image.'); /* Explique quelle extension manque au serveur. */
    } /* Termine le contrôle de GD. */
    $infos = @getimagesize($fichier['tmp_name']); /* Lit les dimensions et le type réels du fichier. */
    if (!$infos || !in_array($infos[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true) /* Accepte uniquement les formats JPEG et PNG reconnus. */
        || $infos[0] * $infos[1] > 16000000) { /* Limite la surface décodée à seize millions de pixels. */
        throw new RuntimeException('Utilisez une image JPEG ou PNG de 16 mégapixels maximum.'); /* Rappelle les formats et dimensions acceptés. */
    } /* Termine la vérification du format. */
    $image = @imagecreatefromstring(file_get_contents($fichier['tmp_name'])); /* Décode les octets en image manipulable par GD. */
    if (!$image) throw new RuntimeException('Impossible de lire cette image.'); /* Interrompt le traitement si le décodage échoue. */

    [$largeur, $hauteur] = $infos; /* Extrait les dimensions d’origine. */
    if ($dossier === 'eleve') { /* Distingue les portraits des couvertures. */
        $largeur = $hauteur = min($largeur, $hauteur); /* Définit un carré à partir du côté le plus court. */
        $w = $h = 400; /* Fixe le portrait final à 400 pixels de côté. */
    } else { /* Conserve les proportions d’une couverture. */
        // Garder la couverture entière, y compris les titres en bordure.
        $ratio = min(1, 900 / max($largeur, $hauteur)); /* Limite le grand côté à 900 pixels sans agrandir l’image. */
        $w = max(1, (int) round($largeur * $ratio)); /* Calcule la largeur finale avec un minimum d’un pixel. */
        $h = max(1, (int) round($hauteur * $ratio)); /* Calcule la hauteur selon le même rapport. */
    } /* Termine le choix des dimensions. */
    $sortie = imagecreatetruecolor($w, $h); /* Crée la surface de destination en couleurs vraies. */
    imagefill($sortie, 0, 0, imagecolorallocate($sortie, 255, 255, 255)); /* Remplace les zones transparentes par du blanc. */
    imagecopyresampled($sortie, $image, 0, 0, intdiv($infos[0] - $largeur, 2), /* Centre horizontalement la zone à redimensionner. */
        intdiv($infos[1] - $hauteur, 2), $w, $h, $largeur, $hauteur); /* Centre verticalement et précise les dimensions source et cible. */
    $nom = bin2hex(random_bytes(16)) . '.jpg'; /* Attribue un nom aléatoire indépendant du nom fourni. */
    $chemin = __DIR__ . '/../' . $dossier . '/' . $nom; /* Place le JPEG dans le dossier choisi par le traitement appelant. */
    if (!@imagejpeg($sortie, $chemin, 90) || !is_file($chemin) || !filesize($chemin)) { /* Vérifie que le JPEG produit existe et contient des données. */
        throw new RuntimeException('Impossible d’enregistrer l’image. Vérifiez le dossier ' . $dossier . '.'); /* Indique le dossier à vérifier en cas d’échec. */
    } /* Termine la vérification du fichier enregistré. */
    return $nom; /* Fournit à la fiche le nom à stocker en base. */
} /* Termine le traitement de l’image. */
