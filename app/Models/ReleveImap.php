<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Progression de la relève IMAP d'une boîte (dernier UID examiné). */
class ReleveImap extends Model
{
    protected $table = 'releves_imap';

    protected $guarded = ['id'];

    protected $casts = [
        'uid_validite' => 'integer',
        'dernier_uid' => 'integer',
        'uid_en_echec' => 'integer',
        'echecs' => 'integer',
        'derniere_releve_le' => 'datetime',
    ];
}
