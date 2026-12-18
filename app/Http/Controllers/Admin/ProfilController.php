<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Journal;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * « Mon profil » : nom, WhatsApp et photo du conseiller (nom et WhatsApp en signature
 * des e-mails de suivi des demandes de formalisation). La photo est recadrée en carré et enregistrée en
 * WebP dans public/medias/conseillers (publique par nature).
 */
class ProfilController extends Controller
{
    public const DOSSIER_PHOTOS = 'medias/conseillers';

    private const TAILLE = 480;

    public function edit(Request $request)
    {
        return view('admin.profil', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]{8,30}$/'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'retirer_photo' => ['nullable', 'boolean'],
        ], ['whatsapp.regex' => 'Le numéro WhatsApp ne doit contenir que des chiffres (indicatif +225 conseillé).'], ['name' => 'nom', 'whatsapp' => 'WhatsApp']);

        $user = $request->user();
        $user->name = trim($data['name']);
        $user->whatsapp = filled($data['whatsapp'] ?? null) ? trim($data['whatsapp']) : null;

        if ($request->hasFile('photo')) {
            $ancienne = $user->photo;
            $user->photo = $this->enregistrerPhoto($request->file('photo'), $user->id);
            $this->supprimerPhoto($ancienne);
        } elseif ($request->boolean('retirer_photo')) {
            $this->supprimerPhoto($user->photo);
            $user->photo = null;
        }
        $user->save();
        Journal::admin('profil.modification', ['type' => 'User', 'id' => $user->id, 'libelle' => 'Profil du conseiller']);

        return redirect()->route('admin.profil')->with('status', 'Profil enregistré.');
    }

    /** Recadrage carré centré, 480 px, WebP qualité 82 (GD). Retourne le chemin public (/medias/conseillers/…). */
    private function enregistrerPhoto(UploadedFile $fichier, int $userId): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($fichier->getRealPath()));
        if (! $source) {
            throw ValidationException::withMessages(['photo' => "Cette image n'a pas pu être lue."]);
        }
        $l = imagesx($source);
        $h = imagesy($source);
        $cote = min($l, $h);
        $taille = min(self::TAILLE, $cote);
        $carre = imagecreatetruecolor($taille, $taille);
        imagealphablending($carre, false);
        imagesavealpha($carre, true);
        imagecopyresampled($carre, $source, 0, 0, intdiv($l - $cote, 2), intdiv($h - $cote, 2), $taille, $taille, $cote, $cote);

        $dossier = public_path(self::DOSSIER_PHOTOS);
        File::ensureDirectoryExists($dossier);
        $nom = $userId.'-'.Str::lower(Str::random(10)).'.webp';
        imagewebp($carre, $dossier.'/'.$nom, 82);
        imagedestroy($source);
        imagedestroy($carre);

        return '/'.self::DOSSIER_PHOTOS.'/'.$nom;
    }

    private function supprimerPhoto(?string $chemin): void
    {
        $prefixe = '/'.self::DOSSIER_PHOTOS.'/';
        if ($chemin && str_starts_with($chemin, $prefixe) && ! str_contains($chemin, '..')) {
            File::delete(public_path(ltrim($chemin, '/')));
        }
    }
}
