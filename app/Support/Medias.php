<?php

namespace App\Support;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Import des images de la bibliothèque de médias : contrôle du format réel,
 * ré-encodage en WebP (GD), largeur limitée, métadonnées supprimées (le
 * ré-encodage ne recopie ni EXIF ni profil), écriture dans public/medias/.
 */
class Medias
{
    /**
     * Importe une image. Lève une RuntimeException (message en français) si le
     * fichier est refusé ou ne peut pas être traité.
     */
    public static function importer(UploadedFile $fichier, ?string $alt = null): Media
    {
        $cfg = config('publications.medias');

        if (! $fichier->isValid()) {
            throw new RuntimeException('Le fichier n\'a pas pu être reçu (taille maximale du serveur dépassée ?).');
        }
        $extension = strtolower($fichier->getClientOriginalExtension());
        if (! in_array($extension, $cfg['extensions'], true)) {
            throw new RuntimeException('Format refusé : seules les images JPG, PNG, WebP et GIF sont acceptées (SVG refusé).');
        }
        if ($fichier->getSize() > $cfg['poids_max_ko'] * 1024) {
            throw new RuntimeException('Image trop lourde : '.round($cfg['poids_max_ko'] / 1024).' Mo maximum.');
        }

        // Vraie image ? Le type est lu dans le contenu, pas dans le nom du fichier.
        $chemin = $fichier->getRealPath();
        $infos = @getimagesize($chemin);
        if (! $infos || ! in_array($infos['mime'] ?? '', $cfg['mimes'], true)) {
            throw new RuntimeException('Le fichier n\'est pas une image JPG, PNG, WebP ou GIF valide.');
        }
        [$largeur, $hauteur] = $infos;
        if ($largeur < 1 || $hauteur < 1 || $largeur * $hauteur > 50_000_000) {
            throw new RuntimeException('Dimensions de l\'image non prises en charge (50 mégapixels maximum).');
        }

        $source = @imagecreatefromstring((string) file_get_contents($chemin));
        if (! $source) {
            throw new RuntimeException('Image illisible ou endommagée.');
        }

        try {
            $source = self::orienter($source, $chemin, $infos['mime']);
            $image = self::redimensionner($source, (int) $cfg['largeur_max']);

            $nom = Str::limit(Str::slug(pathinfo($fichier->getClientOriginalName(), PATHINFO_FILENAME)), 60, '') ?: 'image';
            $relatif = now()->format('Y/m').'/'.trim($nom, '-').'-'.Str::lower(Str::random(8)).'.webp';
            $cible = rtrim($cfg['dossier'], '/').'/'.$relatif;
            if (! is_dir(dirname($cible)) && ! @mkdir(dirname($cible), 0755, true) && ! is_dir(dirname($cible))) {
                throw new RuntimeException('Le dossier des médias n\'est pas accessible en écriture.');
            }
            if (! imagewebp($image, $cible, (int) $cfg['qualite_webp'])) {
                throw new RuntimeException('La conversion en WebP a échoué.');
            }
            clearstatcache(true, $cible);

            return Media::create([
                'fichier' => $relatif,
                'url' => rtrim($cfg['url'], '/').'/'.$relatif,
                'nom_origine' => mb_substr($fichier->getClientOriginalName(), 0, 255),
                'mime' => 'image/webp',
                'poids' => (int) filesize($cible),
                'largeur' => imagesx($image),
                'hauteur' => imagesy($image),
                'alt' => $alt !== null && trim($alt) !== '' ? mb_substr(trim($alt), 0, 500) : null,
                'uploaded_by' => Auth::id(),
            ]);
        } finally {
            if (isset($image) && $image !== $source) {
                imagedestroy($image);
            }
            imagedestroy($source);
        }
    }

    /** Supprime le fichier physique d'un média (la ligne est supprimée par l'appelant). */
    public static function supprimerFichier(Media $media): void
    {
        $chemin = $media->chemin();
        // Garde-fou : uniquement dans le dossier des médias.
        $dossier = realpath((string) config('publications.medias.dossier'));
        $reel = realpath($chemin);
        if ($dossier && $reel && str_starts_with($reel, $dossier.DIRECTORY_SEPARATOR) && is_file($reel)) {
            @unlink($reel);
        }
    }

    /** Photos de téléphone : applique l'orientation EXIF avant de la supprimer. */
    private static function orienter(\GdImage $image, string $chemin, string $mime): \GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($chemin);
        $angle = [3 => 180, 6 => -90, 8 => 90][(int) ($exif['Orientation'] ?? 1)] ?? 0;
        if ($angle === 0) {
            return $image;
        }
        $tournee = imagerotate($image, $angle, 0);
        if ($tournee) {
            imagedestroy($image);

            return $tournee;
        }

        return $image;
    }

    private static function redimensionner(\GdImage $source, int $largeurMax): \GdImage
    {
        $l = imagesx($source);
        $h = imagesy($source);
        $palette = ! imageistruecolor($source);

        if ($l <= $largeurMax && ! $palette) {
            imagealphablending($source, false);
            imagesavealpha($source, true);

            return $source;
        }

        $nl = min($l, $largeurMax);
        $nh = max(1, (int) round($h * $nl / $l));
        $dest = imagecreatetruecolor($nl, $nh);
        imagealphablending($dest, false);
        imagesavealpha($dest, true);
        imagefill($dest, 0, 0, imagecolorallocatealpha($dest, 0, 0, 0, 127));
        imagecopyresampled($dest, $source, 0, 0, 0, 0, $nl, $nh, $l, $h);

        return $dest;
    }
}
