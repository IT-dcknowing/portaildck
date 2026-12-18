<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Demande de formalisation suivie par e-mail (voir App\Services\CreationDossiers
 * et docs/creation/automatisation-formalisation.md).
 */
class DossierCreation extends Model
{
    protected $table = 'dossiers_creation';

    protected $guarded = ['id'];

    protected $casts = [
        'formulaire' => 'array',
        'pieces_recues' => 'array',
        'confirmation_prevue_le' => 'datetime',
        'confirmation_envoyee_le' => 'datetime',
        'confirmation_verrou_le' => 'datetime',
        'confirmation_alerte_le' => 'datetime',
        'derniere_reponse_le' => 'datetime',
        'attente_depuis_le' => 'datetime',
        'alerte_sans_reponse_le' => 'datetime',
    ];

    public function messages()
    {
        return $this->hasMany(DossierMessage::class, 'dossier_id')->orderBy('date_message')->orderBy('id');
    }

    public function evenements()
    {
        return $this->hasMany(DossierEvenement::class, 'dossier_id')->latest('created_at')->latest('id');
    }

    public function conseiller()
    {
        return $this->belongsTo(User::class, 'conseiller_id');
    }

    public function libelleStatut(): string
    {
        return config('creation.statuts.'.$this->statut, $this->statut);
    }

    public function libelleForme(): string
    {
        return config('creation.formes.'.$this->forme, strtoupper((string) $this->forme));
    }

    public function estTermine(): bool
    {
        return in_array($this->statut, config('creation.statuts_termines', []), true);
    }

    /** L'envoi automatique de la confirmation a échoué jusqu'au nombre maximal de tentatives. */
    public function confirmationEnEchec(): bool
    {
        return ! $this->confirmation_envoyee_le
            && $this->confirmation_tentatives >= (int) config('creation.confirmation.tentatives_max', 5);
    }

    public function scopeFiltrer($q, array $f)
    {
        if (! empty($f['statut'])) {
            $q->where('statut', $f['statut']);
        }
        if (! empty($f['conseiller'])) {
            $f['conseiller'] === 'aucun' ? $q->whereNull('conseiller_id') : $q->where('conseiller_id', (int) $f['conseiller']);
        }
        if (($t = trim((string) ($f['q'] ?? ''))) !== '') {
            $like = '%'.mb_substr($t, 0, 100).'%';
            $q->where(fn ($w) => $w->where('reference', 'like', $like)->orWhere('client_nom', 'like', $like)
                ->orWhere('client_email', 'like', $like)->orWhere('denomination', 'like', $like));
        }
        match ($f['vue'] ?? null) {
            'non_lues' => $q->whereHas('messages', fn ($m) => $m->where('sens', 'entrant')->whereNull('lu_le')),
            'a_examiner' => $q->whereIn('statut', ['reponse_recue', 'documents_recus']),
            'echecs' => $q->whereNull('confirmation_envoyee_le')->where('confirmation_tentatives', '>', 0),
            'en_cours' => $q->whereNotIn('statut', config('creation.statuts_termines', [])),
            default => null,
        };

        return $q;
    }

    public static function prochaineReference(?Carbon $date = null): string
    {
        $annee = (int) ($date ?? now())->copy()->timezone('Africa/Abidjan')->format('Y');
        $numero = DB::transaction(function () use ($annee) {
            DB::table('sequences_annuelles')->insertOrIgnore([
                'cle' => 'creation', 'annee' => $annee, 'valeur' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('sequences_annuelles')->where(['cle' => 'creation', 'annee' => $annee])
                ->update(['valeur' => DB::raw('valeur + 1'), 'updated_at' => now()]);

            return (int) DB::table('sequences_annuelles')->where(['cle' => 'creation', 'annee' => $annee])->value('valeur');
        }, 5);

        return sprintf('CRE-%d-%05d', $annee, $numero);
    }
}
