<?php
// Réencoder les fichiers importés sans conserver le nom ni les métadonnées d'origine.
function importer_image_fiche(?array $fichier, string $dossier): ?string
{
    if (!$fichier || $fichier['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($fichier['error'] !== UPLOAD_ERR_OK || $fichier['size'] > 2 * 1024 * 1024
        || !is_uploaded_file($fichier['tmp_name'])) {
        throw new RuntimeException('Import impossible. Choisissez une image de 2 Mo maximum.');
    }
    if (!extension_loaded('gd')) {
        throw new RuntimeException('L’extension PHP GD est nécessaire pour importer une image.');
    }
    $infos = @getimagesize($fichier['tmp_name']);
    if (!$infos || !in_array($infos[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)
        || $infos[0] * $infos[1] > 16000000) {
        throw new RuntimeException('Utilisez une image JPEG ou PNG de 16 mégapixels maximum.');
    }
    $image = @imagecreatefromstring(file_get_contents($fichier['tmp_name']));
    if (!$image) throw new RuntimeException('Impossible de lire cette image.');

    [$largeur, $hauteur] = $infos;
    if ($dossier === 'eleve') {
        $largeur = $hauteur = min($largeur, $hauteur);
        $w = $h = 400;
    } else {
        // Garder la couverture entière, y compris les titres en bordure.
        $ratio = min(1, 900 / max($largeur, $hauteur));
        $w = max(1, (int) round($largeur * $ratio));
        $h = max(1, (int) round($hauteur * $ratio));
    }
    $sortie = imagecreatetruecolor($w, $h);
    imagefill($sortie, 0, 0, imagecolorallocate($sortie, 255, 255, 255));
    imagecopyresampled($sortie, $image, 0, 0, intdiv($infos[0] - $largeur, 2),
        intdiv($infos[1] - $hauteur, 2), $w, $h, $largeur, $hauteur);
    $nom = bin2hex(random_bytes(16)) . '.jpg';
    $chemin = __DIR__ . '/../' . $dossier . '/' . $nom;
    if (!@imagejpeg($sortie, $chemin, 90) || !is_file($chemin) || !filesize($chemin)) {
        throw new RuntimeException('Impossible d’enregistrer l’image. Vérifiez le dossier ' . $dossier . '.');
    }
    return $nom;
}
