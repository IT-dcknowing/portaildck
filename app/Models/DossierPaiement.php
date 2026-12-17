<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DossierPaiement extends Model
{
    protected $table = 'dossier_paiements';

    protected $guarded = ['id'];

    protected $casts = ['traite_le' => 'datetime'];

    public function dossier()
    {
        return $this->belongsTo(DossierCreation::class, 'dossier_id');
    }
}
