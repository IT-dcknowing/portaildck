<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DossierDocument extends Model
{
    protected $table = 'dossier_documents';

    protected $guarded = ['id'];

    protected $casts = [];

    public function dossier()
    {
        return $this->belongsTo(DossierCreation::class, 'dossier_id');
    }
}
