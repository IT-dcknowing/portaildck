<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Soumission d'un formulaire public, conservée telle qu'envoyée
 * (module « Demandes » du back-office). Pas de suppression depuis l'application.
 */
class Demande extends Model
{
    protected $table = 'demandes';

    protected $guarded = ['id'];

    protected $casts = [
        'payload' => 'array',
        'libelles' => 'array',
        'lu_le' => 'datetime',
        'provenance_le' => 'datetime',
    ];

    /** Fuseau d'affichage des dates (cabinet à Abidjan). */
    public const TZ = 'Africa/Abidjan';

    public static function types(): array
    {
        return (array) config('demandes.types', []);
    }

    public function libelleType(): string
    {
        return self::types()[$this->type] ?? $this->type_libelle ?? $this->type;
    }

    public function estLue(): bool
    {
        return $this->lu_le !== null;
    }

    public function lecteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lu_par');
    }

    /** Libellé d'un champ : instantané enregistré, puis catalogue actuel, sinon null (la clé sera affichée). */
    public function libelleChamp(string $cle): ?string
    {
        return $this->libelles[$cle]
            ?? config('demandes.libelles_par_type.'.$this->type.'.'.$cle)
            ?? config('demandes.libelles.'.$cle);
    }

    /** Catalogue des libellés connus pour un type (instantané enregistré avec la demande). */
    public static function libellesPour(string $type, array $payload): array
    {
        $catalogue = (array) config('demandes.libelles_par_type.'.$type, []) + (array) config('demandes.libelles', []);

        return array_intersect_key($catalogue, $payload);
    }

    /** Provenance marketing renseignée (clé => valeur). */
    public function provenance(): array
    {
        return array_filter([
            'utm_source' => $this->utm_source,
            'utm_medium' => $this->utm_medium,
            'utm_campaign' => $this->utm_campaign,
            'utm_term' => $this->utm_term,
            'utm_content' => $this->utm_content,
            'gclid' => $this->gclid,
            'fbclid' => $this->fbclid,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * Référence suivante DEM-AAAA-NNNNN : séquence annuelle partagée avec la
     * table sequences_annuelles (clé « demande »), incrément atomique.
     */
    public static function prochaineReference(?Carbon $date = null): string
    {
        $annee = (int) ($date ?? now())->copy()->timezone(self::TZ)->format('Y');

        $numero = DB::transaction(function () use ($annee) {
            DB::table('sequences_annuelles')->insertOrIgnore([
                'cle' => 'demande', 'annee' => $annee, 'valeur' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('sequences_annuelles')->where(['cle' => 'demande', 'annee' => $annee])
                ->update(['valeur' => DB::raw('valeur + 1'), 'updated_at' => now()]);

            return (int) DB::table('sequences_annuelles')->where(['cle' => 'demande', 'annee' => $annee])->value('valeur');
        }, 5);

        return sprintf('DEM-%d-%05d', $annee, $numero);
    }

    /**
     * Filtres de la liste et de l'export : q, du, au (dates locales d'Abidjan),
     * type, offre, etat (lu / non_lu).
     */
    public function scopeFiltrer(Builder $query, array $f): Builder
    {
        if (($q = trim((string) ($f['q'] ?? ''))) !== '') {
            $like = '%'.mb_substr($q, 0, 100).'%';
            $query->where(function (Builder $w) use ($like) {
                foreach (['reference', 'nom', 'entreprise', 'email', 'telephone', 'offre_libelle', 'payload'] as $col) {
                    $w->orWhere($col, 'like', $like);
                }
            });
        }
        if ($du = self::date($f['du'] ?? null)) {
            $query->where('created_at', '>=', $du->startOfDay()->utc());
        }
        if ($au = self::date($f['au'] ?? null)) {
            $query->where('created_at', '<=', $au->endOfDay()->utc());
        }
        if (! empty($f['type'])) {
            $query->where('type', (string) $f['type']);
        }
        if (! empty($f['offre'])) {
            $query->where('offre_cle', (string) $f['offre']);
        }
        if (($f['etat'] ?? '') === 'non_lu') {
            $query->whereNull('lu_le');
        } elseif (($f['etat'] ?? '') === 'lu') {
            $query->whereNotNull('lu_le');
        }

        return $query;
    }

    private static function date(mixed $valeur): ?Carbon
    {
        if (! is_string($valeur) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $valeur, self::TZ);
        } catch (\Throwable) {
            return null;
        }
    }

    /** JSON lisible en base (accents non échappés) : la recherche texte fonctionne sur les réponses. */
    protected function asJson($value, $flags = 0)
    {
        return parent::asJson($value, $flags | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
