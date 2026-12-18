<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** E-mail échangé avec le prospect : envoyé par le cabinet ou reçu en réponse. */
class DossierMessage extends Model
{
    protected $table = 'dossier_messages';

    protected $guarded = ['id'];

    protected $casts = [
        'pieces_jointes' => 'array',
        'pieces_ignorees' => 'array',
        'details' => 'array',
        'date_message' => 'datetime',
        'lu_le' => 'datetime',
    ];

    public function dossier()
    {
        return $this->belongsTo(DossierCreation::class, 'dossier_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function estEntrant(): bool
    {
        return $this->sens === 'entrant';
    }
}
