<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** E-mail reçu qu'aucun dossier ne permet de rattacher automatiquement. */
class EmailNonRattache extends Model
{
    protected $table = 'emails_non_rattaches';

    protected $guarded = ['id'];

    protected $casts = [
        'pieces_jointes' => 'array',
        'pieces_ignorees' => 'array',
        'date_message' => 'datetime',
        'traite_le' => 'datetime',
    ];

    public const MOTIFS = [
        'inconnu' => 'Aucune référence ni adresse connue',
        'plusieurs_dossiers' => 'Expéditeur lié à plusieurs dossiers ouverts',
        'non_remise' => 'Avis de non-remise (adresse du prospect injoignable ?)',
    ];

    public function dossier()
    {
        return $this->belongsTo(DossierCreation::class, 'dossier_id');
    }

    public function scopeATraiter($q)
    {
        return $q->whereNull('traite_le');
    }
}
