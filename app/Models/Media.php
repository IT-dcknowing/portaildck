<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Image de la bibliothèque de médias (ré-encodée en WebP à l'import).
 */
class Media extends Model
{
    protected $table = 'medias';

    protected $guarded = ['id'];

    protected $casts = [
        'poids' => 'integer',
        'largeur' => 'integer',
        'hauteur' => 'integer',
    ];

    public function auteur()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** URL d'affichage sur l'hôte courant. */
    public function urlAffichage(): string
    {
        return asset(ltrim($this->url, '/'));
    }

    /** URL absolue sur l'hôte canonique (Open Graph, données structurées). */
    public function urlCanonique(): string
    {
        return \App\Support\Seo::url($this->url);
    }

    /** Chemin physique du fichier. */
    public function chemin(): string
    {
        return rtrim((string) config('publications.medias.dossier'), '/').'/'.$this->fichier;
    }

    /** Nom lisible (nom d'origine sans extension). */
    public function getNomFichierAttribute(): string
    {
        return $this->nom_origine;
    }

    public function poidsLisible(): string
    {
        $o = (int) $this->poids;

        return $o >= 1048576 ? number_format($o / 1048576, 1, ',', ' ').' Mo' : max(1, (int) round($o / 1024)).' Ko';
    }

    /**
     * Publications (non supprimées) qui utilisent ce média : image principale,
     * image de partage, ou présence de son URL dans le HTML.
     *
     * @return Collection<int, array{publication: Publication, usage: string, bloquant: bool}>
     */
    public function usages(): Collection
    {
        // Nom de fichier généré (lettres, chiffres, tirets) : recherche LIKE sans caractère spécial.
        $nom = basename($this->fichier);

        return Publication::query()
            ->where(fn ($q) => $q->where('image_id', $this->id)
                ->orWhere('image_sociale_id', $this->id)
                ->orWhere('html', 'like', '%'.$nom.'%')
                ->orWhere('css', 'like', '%'.$nom.'%'))
            ->orderBy('titre')
            ->get()
            ->map(function (Publication $p) {
                $usages = [];
                if ((int) $p->image_id === $this->id) {
                    $usages[] = 'image principale';
                }
                if ((int) $p->image_sociale_id === $this->id) {
                    $usages[] = 'image de partage';
                }
                if (str_contains((string) $p->html, $this->url) || str_contains((string) $p->css, $this->url)) {
                    $usages[] = 'dans le contenu';
                }
                if (! $usages) {
                    return null;
                }

                return [
                    'publication' => $p,
                    'usage' => implode(', ', $usages),
                    // Publiée ou programmée : suppression refusée.
                    'bloquant' => $p->statut === 'publie',
                ];
            })
            ->filter()
            ->values();
    }
}
