<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Demande d'adhésion au CGA (formulaire en 5 étapes, document du 9 décembre 2026, §2).
 */
class AdhesionRequest extends Model
{
    /** Statuts du back-office (§4.2). */
    public const STATUTS = [
        'brouillon' => 'Brouillon',
        'ticket_emis' => 'Ticket émis',
        'paye' => 'Payé',
        'contrat_genere' => 'Contrat généré',
        'signe' => 'Signé',
        'integre' => 'Intégré',
        'a_rappeler' => 'À rappeler',
        'abandonne' => 'Abandonné',
        'refuse' => 'Refusé (hors éligibilité)',
    ];

    /** Régimes d'imposition en vigueur (§1 bis). */
    public const REGIMES = [
        'entreprenant' => "Entreprenant (taxe d'État de l'entreprenant, TEE)",
        'reel_simplifie' => 'Réel simplifié',
        'reel_normal' => 'Réel normal',
        'ne_sait_pas' => 'Je ne sais pas',
    ];

    public const FORMES = [
        'EI' => 'Entreprise individuelle',
        'SARL' => 'SARL',
        'SARLU' => 'SARL unipersonnelle',
        'SA' => 'SA',
        'SAS' => 'SAS',
        'SASU' => 'SASU',
        'SNC' => 'SNC',
        'GIE' => 'GIE',
        'Autre' => 'Autre forme',
    ];

    public const EXERCICES = [
        '01-12' => 'Janvier à décembre',
        '04-03' => 'Avril à mars',
        '07-06' => 'Juillet à juin',
        'autre' => 'Autre',
    ];

    public const CNPS = ['oui' => 'Oui', 'non' => 'Non', 'en_cours' => 'En cours'];

    /** Champs de chaque étape (l'étape 4 porte les pièces, l'étape 5 les acceptations). */
    public const CHAMPS = [
        1 => ['raison_sociale', 'sigle', 'forme_juridique', 'capital', 'rccm', 'ncc', 'siege_commune', 'siege_section', 'siege_parcelle', 'telephone', 'email'],
        2 => ['activites', 'code_activite', 'date_debut_activite', 'chiffre_affaires', 'regime', 'cdi', 'exercice_comptable'],
        3 => ['signataire_nom', 'signataire_qualite', 'signataire_telephone', 'signataire_email', 'nb_salaries', 'cnps_immatricule', 'cnps_numero'],
    ];

    protected $fillable = [
        'uuid', 'statut', 'etape',
        'raison_sociale', 'sigle', 'forme_juridique', 'capital', 'rccm', 'ncc', 'siege_commune', 'siege_section', 'siege_parcelle', 'telephone', 'email',
        'activites', 'code_activite', 'date_debut_activite', 'chiffre_affaires', 'regime', 'cdi', 'exercice_comptable',
        'signataire_nom', 'signataire_qualite', 'signataire_telephone', 'signataire_email', 'nb_salaries', 'cnps_immatricule', 'cnps_numero',
        'mois_avance', 'montants', 'accepte_contrat_at', 'accepte_frais_at', 'consentement_donnees_at', 'soumis_at',
        'doublon_signale', 'reprise_envoyee_at', 'ip', 'motif_refus',
    ];

    protected $casts = [
        'capital' => 'integer',
        'chiffre_affaires' => 'integer',
        'nb_salaries' => 'integer',
        'date_debut_activite' => 'date',
        'montants' => 'array',
        'doublon_signale' => 'boolean',
        'accepte_contrat_at' => 'datetime',
        'accepte_frais_at' => 'datetime',
        'consentement_donnees_at' => 'datetime',
        'soumis_at' => 'datetime',
        'reprise_envoyee_at' => 'datetime',
        'paye_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $demande) {
            $demande->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class)->latestOfMany();
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    /** Les statuts sont exigés des sociétés, pas d'une entreprise individuelle. */
    public function estSociete(): bool
    {
        return $this->forme_juridique !== null && $this->forme_juridique !== 'EI';
    }

    /** Pièces obligatoires pour cette demande. */
    public function piecesObligatoires(): array
    {
        return array_values(array_filter(
            ['rccm', 'statuts', 'piece_identite', 'dfe'],
            fn ($type) => $type !== 'statuts' || $this->estSociete()
        ));
    }

    public function piecesManquantes(): array
    {
        $presentes = $this->documents()->pluck('type')->all();

        return array_values(array_diff($this->piecesObligatoires(), $presentes));
    }

    /** Lien de reprise du brouillon (URL signée, 30 jours). */
    public function lienReprise(): string
    {
        return URL::temporarySignedRoute('cga.reprise', now()->addDays(30), ['adhesion' => $this->uuid]);
    }

    /** Identifiant comparable : majuscules, sans espaces, tirets, points ni barres. */
    public static function normaliserIdentifiant(?string $valeur): string
    {
        return strtoupper(preg_replace('/[\s\-.\/]+/u', '', (string) $valeur));
    }

    /**
     * Autres demandes portant le même NCC ou le même RCCM (hors demandes
     * abandonnées ou refusées). Comparaison sans espaces ni ponctuation.
     */
    public function doublons(): Builder
    {
        $expr = fn (string $col) => "UPPER(REPLACE(REPLACE(REPLACE(REPLACE({$col}, ' ', ''), '-', ''), '.', ''), '/', ''))";
        $ncc = self::normaliserIdentifiant($this->ncc);
        $rccm = self::normaliserIdentifiant($this->rccm);

        return self::query()
            ->whereKeyNot($this->getKey())
            ->whereNotIn('statut', ['abandonne', 'refuse'])
            ->where(function (Builder $q) use ($expr, $ncc, $rccm) {
                $q->whereRaw('1 = 0');
                if ($ncc !== '') {
                    $q->orWhereRaw($expr('ncc') . ' = ?', [$ncc]);
                }
                if ($rccm !== '') {
                    $q->orWhereRaw($expr('rccm') . ' = ?', [$rccm]);
                }
            });
    }

    /** Adresse du siège en une ligne : commune, section, parcelle. */
    public function adresseSiege(): string
    {
        return collect([
            $this->siege_commune,
            $this->siege_section ? 'section ' . $this->siege_section : null,
            $this->siege_parcelle ? 'parcelle ' . $this->siege_parcelle : null,
        ])->filter()->implode(', ');
    }
}
