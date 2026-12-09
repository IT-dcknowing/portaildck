<?php

namespace App\Models;

use App\Support\Tarifs;
use Illuminate\Database\Eloquent\Model;

/**
 * Paramètre de prix (source unique). Lire via App\Support\Tarifs.
 * Toute écriture vide le cache des tarifs.
 */
class FeeSetting extends Model
{
    protected $table = 'fee_settings';

    protected $fillable = ['cle', 'valeur', 'type', 'libelle', 'groupe', 'unite', 'note', 'ordre'];

    protected static function booted(): void
    {
        static::saved(fn () => Tarifs::oublier());
        static::deleted(fn () => Tarifs::oublier());
    }

    /** Valeur typée : entier pour un montant ou un entier, nombre pour un taux, texte sinon. */
    public function valeurTypee(): int|float|string
    {
        return match ($this->type) {
            'montant', 'entier' => (int) $this->valeur,
            'taux' => (float) $this->valeur == (int) $this->valeur ? (int) $this->valeur : (float) $this->valeur,
            default => (string) $this->valeur,
        };
    }
}
