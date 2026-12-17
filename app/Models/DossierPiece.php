<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DossierPiece extends Model
{
    protected $table = 'dossier_pieces';

    protected $guarded = ['id'];

    protected $casts = ['fichiers' => 'array', 'recue_le' => 'datetime', 'validee_le' => 'datetime'];

    public function dossier()
    {
        return $this->belongsTo(DossierCreation::class, 'dossier_id');
    }
}
