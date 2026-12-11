<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Instantané d'une publication (ajout seul : une version n'est jamais modifiée).
 */
class PublicationVersion extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'donnees' => 'array',
        'created_at' => 'datetime',
    ];

    public const MOTIFS = [
        'creation' => 'Création',
        'modification' => 'Modification',
        'restauration' => 'Restauration',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Une version enregistrée ne peut pas être modifiée.'));
    }

    public function publication()
    {
        return $this->belongsTo(Publication::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
