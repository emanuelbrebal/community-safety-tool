<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Denúncia de um morador contra um aviso publicado. */
class PublicationReport extends Model
{
    protected $fillable = ['publication_id', 'user_id'];
}
