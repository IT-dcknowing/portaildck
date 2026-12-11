<?php

namespace App\Models;

use App\Support\Assainisseur;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

/**
 * Article (/ressources/{slug}) ou actualité du cabinet (/actualites/{slug})
 * rédigé en HTML depuis le back-office.
 *
 * Visible publiquement : statut « publie » ET publie_le <= maintenant.
 * Statut « publie » avec une date future : publication programmée.
 */
class Publication extends Model
{
    use SoftDeletes;

    public const TYPES = [
        'article' => 'Article',
        'actualite' => 'Actualité',
    ];

    public const STATUTS = [
        'brouillon' => 'Brouillon',
        'publie' => 'Publié',
        'archive' => 'Archivé',
    ];

    /** Champs repris dans chaque version (instantané complet du contenu). */
    public const CHAMPS_VERSION = [
        'titre', 'slug', 'titre_seo', 'meta_description', 'axe', 'html', 'css',
        'image_id', 'image_alt', 'image_sociale_id', 'statut', 'publie_le',
    ];

    /** Champs dont la modification crée une nouvelle version. */
    public const CHAMPS_CONTENU = [
        'titre', 'slug', 'titre_seo', 'meta_description', 'axe', 'html', 'css',
        'image_id', 'image_alt', 'image_sociale_id',
    ];

    protected $guarded = ['id', 'html_assaini', 'css_assaini'];

    protected $casts = [
        'publie_le' => 'datetime',
        'image_id' => 'integer',
        'image_sociale_id' => 'integer',
    ];

    protected static function booted(): void
    {
        // Rendu assaini recalculé à chaque enregistrement : le code saisi est conservé tel quel.
        static::saving(function (Publication $p) {
            if ($p->isDirty('html') || $p->html_assaini === null) {
                $p->html_assaini = Assainisseur::html((string) $p->html)['html'];
            }
            if ($p->exists && ($p->isDirty('css') || $p->isDirty('html') || $p->css_assaini === null)) {
                $p->css_assaini = $p->calculerCss();
            }
            if ($id = Auth::id()) {
                $p->updated_by = $id;
                if (! $p->exists) {
                    $p->created_by ??= $id;
                    $p->auteur_id ??= $id;
                }
            }
        });
        // À la création, l'identifiant (préfixe du CSS isolé) n'est connu qu'après l'insertion.
        static::created(function (Publication $p) {
            $p->css_assaini = $p->calculerCss();
            $p->saveQuietly();
        });
    }

    // ─── Relations ──────────────────────────────────────────────────────────

    public function image()
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function imageSociale()
    {
        return $this->belongsTo(Media::class, 'image_sociale_id');
    }

    public function versions()
    {
        return $this->hasMany(PublicationVersion::class)->orderByDesc('numero');
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function modifiePar()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // ─── Portées ────────────────────────────────────────────────────────────

    public function scopeDeType(Builder $q, string $type): Builder
    {
        return $q->where('type', $type);
    }

    /** Visibles publiquement maintenant. */
    public function scopeVisibles(Builder $q): Builder
    {
        return $q->where('statut', 'publie')->whereNotNull('publie_le')->where('publie_le', '<=', now());
    }

    // ─── États ──────────────────────────────────────────────────────────────

    public function estVisible(): bool
    {
        return $this->statut === 'publie' && $this->publie_le && ! $this->publie_le->isFuture() && ! $this->trashed();
    }

    public function estProgrammee(): bool
    {
        return $this->statut === 'publie' && $this->publie_le && $this->publie_le->isFuture();
    }

    /** brouillon · programme · publie · archive */
    public function etat(): string
    {
        return $this->estProgrammee() ? 'programme' : $this->statut;
    }

    public function libelleEtat(): string
    {
        return ['brouillon' => 'Brouillon', 'programme' => 'Programmé', 'publie' => 'Publié', 'archive' => 'Archivé'][$this->etat()] ?? $this->statut;
    }

    public function classeBadge(): string
    {
        return ['brouillon' => 'a-badge', 'programme' => 'a-badge a-badge-jaune', 'publie' => 'a-badge a-badge-vert', 'archive' => 'a-badge a-badge-noir'][$this->etat()] ?? 'a-badge';
    }

    // ─── Rendu ──────────────────────────────────────────────────────────────

    /** Classe du conteneur qui isole le CSS de la publication. */
    public function classeConteneur(): string
    {
        return 'dk-pub-'.($this->id ?: 'apercu');
    }

    /** CSS assaini et préfixé : champ CSS + blocs <style> éventuellement collés dans le HTML. */
    public function calculerCss(): string
    {
        $extrait = Assainisseur::html((string) $this->html)['css'];
        $css = trim((string) $this->css."\n".$extrait);

        return $css === '' ? '' : Assainisseur::css($css, '.'.$this->classeConteneur());
    }

    public function htmlAffiche(): string
    {
        return $this->html_assaini ?? Assainisseur::html((string) $this->html)['html'];
    }

    public function cssAffiche(): string
    {
        return $this->css_assaini ?? $this->calculerCss();
    }

    /** Chemin public de la page (/ressources/{slug} ou /actualites/{slug}). */
    public function chemin(): string
    {
        return ($this->type === 'article' ? '/ressources/' : '/actualites/').$this->slug;
    }

    public function urlPublique(): string
    {
        return url($this->chemin());
    }

    public function titrePage(): string
    {
        return trim((string) $this->titre_seo) !== '' ? trim($this->titre_seo) : $this->titre;
    }

    /** Résumé pour les listes et la meta description : meta description, sinon début du texte. */
    public function resume(int $limite = 220): string
    {
        $meta = trim((string) $this->meta_description);
        if ($meta !== '') {
            return $meta;
        }
        $texte = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('#<(h1|h2|h3|h4|figcaption|table)\b.*?</\1>#is', ' ', $this->htmlAffiche())), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return \Illuminate\Support\Str::limit($texte, $limite);
    }

    /** Instantané des champs de contenu (pour les versions). */
    public function instantane(): array
    {
        $d = [];
        foreach (self::CHAMPS_VERSION as $champ) {
            $v = $this->getAttribute($champ);
            $d[$champ] = $v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i:s') : $v;
        }

        return $d;
    }

    /** Enregistre une version (numéro suivant) avec l'administrateur courant. */
    public function enregistrerVersion(string $motif = 'modification'): PublicationVersion
    {
        $user = Auth::user();

        return $this->versions()->create([
            'numero' => (int) PublicationVersion::where('publication_id', $this->id)->max('numero') + 1,
            'motif' => $motif,
            'titre' => $this->titre,
            'donnees' => $this->instantane(),
            'user_id' => $user?->getAuthIdentifier(),
            'auteur' => $user ? mb_substr((string) ($user->name ?: $user->email), 0, 190) : null,
            'created_at' => now(),
        ]);
    }
}
