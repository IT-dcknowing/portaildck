<?php

namespace Tests\Feature\Admin;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/** Outils communs aux tests des articles, actualités et médias du back-office. */
trait ContenusTestHelpers
{
    protected string $dossierMedias;

    protected function preparerMedias(): void
    {
        $this->dossierMedias = storage_path('framework/testing/medias-'.uniqid());
        config(['publications.medias.dossier' => $this->dossierMedias]);
    }

    protected function nettoyerMedias(): void
    {
        if (isset($this->dossierMedias) && is_dir($this->dossierMedias)) {
            \Illuminate\Support\Facades\File::deleteDirectory($this->dossierMedias);
        }
    }

    protected function admin(): User
    {
        $u = User::create([
            'name' => 'Admin Contenus', 'email' => 'contenus@example.test',
            'password' => 'motdepasse-solide-12', 'role' => 'admin',
        ]);
        $this->actingAs($u);

        return $u;
    }

    /** Vraie image PNG générée avec GD. */
    protected function imagePng(string $nom = 'photo.png', int $l = 640, int $h = 400): UploadedFile
    {
        $img = imagecreatetruecolor($l, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 215, 0));
        $chemin = tempnam(sys_get_temp_dir(), 'img');
        imagepng($img, $chemin);
        imagedestroy($img);

        return new UploadedFile($chemin, $nom, 'image/png', null, true);
    }

    protected function creerPublication(array $attrs = []): Publication
    {
        return Publication::create(array_merge([
            'type' => 'article',
            'titre' => 'Article de test',
            'slug' => 'article-de-test',
            'html' => '<h2>Intertitre</h2><p>Texte de l\'article.</p>',
            'statut' => 'publie',
            'publie_le' => now()->subHour(),
        ], $attrs));
    }
}
