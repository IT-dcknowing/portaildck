<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/**
 * Ticket d'adhésion au CGA (§3.1) : référence TCK-CGA-{AAAA}-{NNNN},
 * montants figés au moment de l'émission, date limite, relances.
 */
class Ticket extends Model
{
    public const STATUTS = [
        'emis' => 'En attente de paiement',
        'paye' => 'Payé',
        'abandonne' => 'Abandonné',
        'annule' => 'Annulé',
    ];

    protected $fillable = [
        'adhesion_request_id', 'reference', 'annee', 'numero', 'statut',
        'droit_adhesion', 'socle_mensuel', 'mois_avance', 'socle_avance', 'total', 'cotisation_annuelle', 'cotisation_mensuelle', 'detail',
        'emis_at', 'expire_at', 'relance_1_at', 'relance_2_at', 'abandonne_at',
    ];

    protected $casts = [
        'detail' => 'array',
        'emis_at' => 'datetime',
        'expire_at' => 'datetime',
        'relance_1_at' => 'datetime',
        'relance_2_at' => 'datetime',
        'abandonne_at' => 'datetime',
        'paye_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function adhesion(): BelongsTo
    {
        return $this->belongsTo(AdhesionRequest::class, 'adhesion_request_id');
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    /** Lien signé vers la page du ticket, valable jusqu'à 30 jours après la date limite. */
    public function lien(): string
    {
        return URL::temporarySignedRoute('cga.ticket', $this->expire_at->copy()->addDays(30), ['ticket' => $this->reference]);
    }

    public function lienPdf(): string
    {
        return URL::temporarySignedRoute('cga.ticket.pdf', $this->expire_at->copy()->addDays(30), ['ticket' => $this->reference]);
    }
}
