<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Dossier de création d'entreprise suivi par un conseiller (voir App\Services\CreationDossiers). */
class DossierCreation extends Model
{
    protected $table = 'dossiers_creation';

    protected $guarded = ['id'];

    protected $hidden = ['code_hash'];

    protected $casts = [
        'formulaire' => 'array',
        'infos' => 'array',
        'devis_envoye_le' => 'datetime',
        'devis_accepte_le' => 'datetime',
        'immatricule_le' => 'datetime',
        'code_expire_le' => 'datetime',
        'derniere_relance_le' => 'datetime',
        'alerte_conseiller_le' => 'datetime',
        'relance_casier_le' => 'datetime',
    ];

    public function pieces()
    {
        return $this->hasMany(DossierPiece::class, 'dossier_id')->orderBy('ordre');
    }

    public function paiements()
    {
        return $this->hasMany(DossierPaiement::class, 'dossier_id')->latest();
    }

    public function documents()
    {
        return $this->hasMany(DossierDocument::class, 'dossier_id')->latest();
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

    /** Le paiement (ou l'acompte) a été validé : les démarches peuvent commencer. */
    public function estPaye(): bool
    {
        return $this->paiements()->where('statut', 'valide')->exists();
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
