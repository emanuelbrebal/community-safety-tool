<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Incident extends Model
{
    protected $table = 'incident_type';

    public $timestamps = false;

    protected $fillable = [
        'incident',
        'description',
        'urgency_id'
    ];

    /** Ordem da lista no formulário: alfabética, com "Outro" no fim. */
    public function scopeEmOrdem(Builder $query): void
    {
        $query->orderByRaw("incident = 'Outro'")->orderBy('incident');
    }

    public function urgency(): HasOne
    {
        return $this->hasOne(Urgency::class, 'id', 'urgency_id');
    }
}
