<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/**
 * Pièce téléversée avec une demande d'adhésion. Stockée hors du dossier
 * public (disque « local » = storage/app/private), servie uniquement par
 * lien signé à durée limitée (route cga.piece).
 */
class Document extends Model
{
    /** Pièces du formulaire (§2, étape 4). */
    public const TYPES = [
        'rccm' => 'Registre de commerce (RCCM)',
        'statuts' => 'Statuts de la société',
        'piece_identite' => "Pièce d'identité du signataire",
        'dfe' => "Déclaration fiscale d'existence (DFE)",
        'liasse' => 'Dernière liasse fiscale',
    ];

    protected $fillable = ['adhesion_request_id', 'type', 'nom_original', 'disk', 'chemin', 'mime', 'taille', 'sha256'];

    public function adhesion(): BelongsTo
    {
        return $this->belongsTo(AdhesionRequest::class, 'adhesion_request_id');
    }

    public function libelle(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /** Lien signé, valable $minutes minutes. */
    public function lienSigne(int $minutes = 60): string
    {
        return URL::temporarySignedRoute('cga.piece', now()->addMinutes($minutes), ['document' => $this->id]);
    }

    public function tailleLisible(): string
    {
        return $this->taille >= 1048576
            ? number_format($this->taille / 1048576, 1, ',', ' ') . ' Mo'
            : max(1, (int) round($this->taille / 1024)) . ' Ko';
    }
}
