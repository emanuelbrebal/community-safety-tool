<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Voto de aprovação de um morador em um aviso. */
class PublicationApproval extends Model
{
    protected $fillable = ['publication_id', 'user_id'];
}
