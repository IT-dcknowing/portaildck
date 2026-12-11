<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Entrée du journal des activités. Ajout seul : une entrée enregistrée ne
 * peut être ni modifiée ni supprimée par l'application.
 */
class JournalActivite extends Model
{
    protected $table = 'journal_activites';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'details' => 'array',
        'created_at' => 'datetime',
    ];

    public const CATEGORIES = [
        'admin' => 'Administration',
        'formulaire' => 'Formulaires',
        'technique' => 'Technique',
    ];

    public const RESULTATS = [
        'succes' => 'Succès',
        'echec' => 'Échec',
        'erreur' => 'Erreur',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Le journal des activités ne peut pas être modifié.'));
        static::deleting(fn () => throw new LogicException('Le journal des activités ne peut pas être supprimé.'));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
