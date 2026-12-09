<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Journal des actions (qui, quand, quoi) sur les demandes, tickets et paiements.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['auditable_type', 'auditable_id', 'action', 'acteur', 'user_id', 'ip', 'details'];

    protected $casts = ['details' => 'array'];

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /** Enregistre une action. L'acteur « demandeur » garde l'adresse IP de la requête. */
    public static function noter(?Model $objet, string $action, string $acteur = 'systeme', array $details = []): self
    {
        return self::create([
            'auditable_type' => $objet?->getMorphClass(),
            'auditable_id' => $objet?->getKey(),
            'action' => $action,
            'acteur' => $acteur,
            'ip' => $acteur === 'demandeur' ? request()->ip() : null,
            'details' => $details ?: null,
        ]);
    }
}
