<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Publication extends Model
{
    protected $table = 'publications';

    public $timestamps = true;

    public const VOTING = 'em_votacao';
    public const APPROVED = 'aprovado';
    public const REJECTED = 'rejeitado';

    /** Dias que um aviso fica em votação antes de expirar. */
    public const VOTING_DAYS = 7;

    /** Aprovações de moradores que publicam o aviso sem o síndico. */
    public const APPROVALS_NEEDED = 3;

    protected $fillable = [
        'title',
        'user_id',
        'message',
        'incident_id',
        'urgency_id',
        'incident_date',
        'incident_time',
        'anonymous',
        'active',
        'solved',
        'community_id',
        'status',
        'voting_started_at',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'voting_started_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(PublicationApproval::class);
    }

    public function votingEndsAt(): \Carbon\CarbonInterface
    {
        return ($this->voting_started_at ?? $this->created_at)->copy()->addDays(self::VOTING_DAYS);
    }

    public function isExpired(): bool
    {
        return $this->status === self::VOTING && $this->votingEndsAt()->isPast();
    }

    public function isOpenForVoting(): bool
    {
        return $this->active && $this->status === self::VOTING && ! $this->isExpired();
    }


    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function incident(): HasOne
    {
        return $this->hasOne(Incident::class, 'id', 'incident_id');
    }

    public function urgency(): HasOne
    {
        return $this->hasOne(Urgency::class, 'id', 'urgency_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(PublicationMedia::class);
    }

    public function address(): HasOne
    {
        return $this->hasOne(PublicationAddress::class);
    }

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class, 'community_id', 'id');
    }
}
