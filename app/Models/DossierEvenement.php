<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Historique d'un dossier de création : ajout seul. */
class DossierEvenement extends Model
{
    protected $table = 'dossier_evenements';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['details' => 'array', 'created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException("L'historique d'un dossier ne peut pas être modifié."));
    }

    public function dossier()
    {
        return $this->belongsTo(DossierCreation::class, 'dossier_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
