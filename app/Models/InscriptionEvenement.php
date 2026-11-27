<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InscriptionEvenement extends Model
{
    protected $table = 'inscriptions_evenements';

    protected $fillable = ['evenement', 'jour', 'nom', 'email', 'telephone', 'entreprise', 'message'];
}
